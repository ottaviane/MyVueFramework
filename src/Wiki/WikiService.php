<?php
/** File: src/Wiki/WikiService.php — Versione componente: 0.2.0 — 2026-12-07.
 * Fondamenta A: opere personali, nodi, salvataggi CAS, bozze e proprietà controllata.
 * Endpoint delegati al controller; niente Storage IO, migration o account automatici.
 * Servizi applicativi successivi devono usare la stessa barriera e Policy. WIKI_API.md.
 */
namespace MyVueFramework\Wiki;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use MyVueFramework\Wiki\Content\DocumentSchema;
use MyVueFramework\Wiki\Policies\WikiPolicy;

final class WikiService
{
    public function __construct(public readonly WikiStore $store,private WikiPrincipal $principals,private WikiPolicy $policy,private DocumentSchema $schema) {}
    private function actor(?Authenticatable $user): array
    {
        return $this->principals->identity($user) ?? throw new WikiException('identita-non-utilizzabile',403);
    }
    private function title(string $title): string
    {
        $title=trim($title);
        if ($title==='' || mb_strlen($title)>255 || str_contains($title,"\0")) throw new WikiException('titolo-obbligatorio-massimo-255-caratteri');
        return $title;
    }
    private function json(mixed $value): string { return $this->schema->canonical($value); }
    private function stamp(array $actor): array
    {
        return ['created_by_type'=>$actor['type'],'created_by_key'=>$actor['key'],'updated_by_type'=>$actor['type'],'updated_by_key'=>$actor['key'],'created_at'=>now('UTC'),'updated_at'=>now('UTC')];
    }
    public function createBook(Authenticatable $user,string $title,?string $allocatedUuid=null): object
    {
        $this->store->requireReady(); $actor=$this->actor($user); $title=$this->title($title);
        if (!$this->policy->create($user)) throw new WikiException('creazione-opere-non-autorizzata',403);
        if($allocatedUuid!==null&&!Str::isUuid($allocatedUuid))throw new WikiException('identificativo-opera-non-valido');
        return $this->store->db()->transaction(function()use($actor,$title,$allocatedUuid){
            $id=$allocatedUuid??(string)Str::uuid();
            $this->store->table('books')->insert(array_merge($this->stamp($actor),[
                'uuid'=>$id,'title'=>$title,'metadata_json'=>'{}','typography_json'=>'{}','print_profile_json'=>'{}',
                'owner_type'=>$actor['type'],'owner_key'=>$actor['key'],'status'=>'active','visibility'=>'personal','editorial_mode'=>'simple',
                'lock_version'=>1,'mutation_sequence'=>1,'policy_version'=>1,
            ]));
            return $this->store->book($id);
        });
    }
    public function createNode(Authenticatable $user,string $book,int $version,string $title,?string $parent=null): array
    {
        $actor=$this->actor($user); $title=$this->title($title);
        return $this->store->mutate($book,$version,function($b)use($user,$actor,$title,$parent){
            $this->policy->authorize($user,$b,'organize',$parent);
            if ($parent!==null && $this->store->table('joins')->where('uuid',$parent)->value('kind')!=='content') throw new WikiException('destinazione-non-valida');
            $node=(string)Str::uuid(); $join=(string)Str::uuid(); $content=$this->schema->empty();
            $this->store->table('nodes')->insert(array_merge($this->stamp($actor),[
                'uuid'=>$node,'book_uuid'=>$b->uuid,'title'=>$title,'schema_version'=>DocumentSchema::VERSION,
                'content_json'=>$this->json($content),'search_text'=>'','lock_version'=>1,'search_index_version'=>1,'references_version'=>1,
            ]));
            $position=$this->store->table('joins')->where('book_uuid',$b->uuid)->where('parent_uuid',$parent)->max('sort_key');
            $this->store->table('joins')->insert(array_merge($this->stamp($actor),[
                'uuid'=>$join,'book_uuid'=>$b->uuid,'node_uuid'=>$node,'parent_uuid'=>$parent,'kind'=>'content',
                'editorial_role'=>'section','sort_key'=>(int)$position+1,'numbering_mode'=>'inherited','reader_visible'=>true,'lock_version'=>1,
            ]));
            $revision=$this->revision($b,$node,$title,null,$content,$actor,null);
            $this->store->table('nodes')->where('uuid',$node)->update(['head_revision_uuid'=>$revision]);
            return ['book_version'=>$b->lock_version,'node_uuid'=>$node,'join_uuid'=>$join,'node_version'=>1,'revision_uuid'=>$revision];
        });
    }
    private function revision(object $book,string $node,string $title,?string $description,array $content,array $actor,?string $base): string
    {
        $access=[];
        foreach ($this->store->table('joins')->where('book_uuid',$book->uuid)->where('node_uuid',$node)->whereNull('deleted_at')->pluck('uuid') as $join) $access[$join]=$this->policy->fingerprint($book,$join);
        // Indice derivato scritto nello stesso commit della revisione.
        $payload=['title'=>$title,'description'=>$description,'content'=>$content,'access'=>$access];
        $id=(string)Str::uuid();
        $this->store->table('revisions')->insert([
            'uuid'=>$id,'book_uuid'=>$book->uuid,'node_uuid'=>$node,'kind'=>'node','scope_key'=>$node,
            'sequence'=>$book->mutation_sequence,'schema_version'=>DocumentSchema::VERSION,'payload_json'=>$this->json($payload),
            'search_text'=>$title.' '.$this->schema->text($content),'content_hash'=>$this->schema->hash($payload),'references_version'=>1,
            'base_revision_uuid'=>$base,'created_by_type'=>$actor['type'],'created_by_key'=>$actor['key'],'created_at'=>now('UTC'),
        ]);
        app(WikiReferences::class)->replace($book->uuid,'revision',$id,$content);
        return $id;
    }
    public function saveNode(Authenticatable $user,string $book,string $join,int $version,string $title,array $content,?string $description=null): array
    {
        $actor=$this->actor($user); $title=$this->title($title); $this->schema->validate($content);
        if ($description!==null && (mb_strlen($description)>10000 || str_contains($description,"\0"))) throw new WikiException('descrizione-non-valida');
        return $this->store->mutate($book,null,function($b)use($user,$actor,$join,$version,$title,$content,$description){
            $this->policy->authorize($user,$b,'edit',$join);
            $pos=$this->store->table('joins')->where('book_uuid',$b->uuid)->where('uuid',$join)->whereNull('deleted_at')->first();
            if (!$pos || $pos->kind!=='content') throw new WikiException('posizione-non-modificabile');
            $node=$this->store->table('nodes')->where('book_uuid',$b->uuid)->where('uuid',$pos->node_uuid)->whereNull('deleted_at')->first();
            if (!$node || $node->lock_version!==$version) throw new WikiException('conflitto-rileggere-il-documento',409);
            app(WikiReferences::class)->authorize($user,$b,$join,$content);
            $fingerprint=$this->policy->fingerprint($b,$join);
            foreach ($this->store->table('joins')->where('book_uuid',$b->uuid)->where('node_uuid',$node->uuid)->whereNull('deleted_at')->pluck('uuid') as $other) {
                if ($this->policy->fingerprint($b,$other)!==$fingerprint) throw new WikiException('condivisione-con-autorizzazioni-differenti',409);
                $this->policy->authorize($user,$b,'edit',$other);
            }
            $revision=$this->revision($b,$node->uuid,$title,$description,$content,$actor,$node->head_revision_uuid);
            $n=$this->store->table('nodes')->where('uuid',$node->uuid)->where('lock_version',$version)->update([
                'title'=>$title,'description'=>$description,'content_json'=>$this->json($content),'search_text'=>$title.' '.$this->schema->text($content),
                'head_revision_uuid'=>$revision,'lock_version'=>$version+1,'updated_by_type'=>$actor['type'],'updated_by_key'=>$actor['key'],'updated_at'=>now('UTC'),
            ]);
            if ($n!==1) throw new WikiException('conflitto-rileggere-il-documento',409);
            app(WikiReferences::class)->replace($b->uuid,'node',$node->uuid,$content);
            return ['book_version'=>$b->lock_version,'node_version'=>$version+1,'revision_uuid'=>$revision,'content_hash'=>$this->schema->hash($content)];
        });
    }
    public function saveDraft(Authenticatable $user,string $book,string $join,string $workspace,int $base,int $version,string $submission,string $title,array $content,?string $description=null): array
    {
        $actor=$this->actor($user); $title=$this->title($title); $this->schema->validate($content);
        foreach ([$workspace,$submission] as $id) if (!Str::isUuid($id)) throw new WikiException('identificativo-non-valido');
        if ($base<1 || $version<0 || ($description!==null && mb_strlen($description)>10000)) throw new WikiException('bozza-non-valida');
        return $this->store->mutate($book,null,function($b)use($user,$actor,$join,$workspace,$base,$version,$submission,$title,$content,$description){
            $this->policy->authorize($user,$b,'edit',$join);
            $node=$this->store->table('joins')->where('book_uuid',$b->uuid)->where('uuid',$join)->where('kind','content')->whereNull('deleted_at')->value('node_uuid');
            if (!$node || !$this->store->table('nodes')->where('uuid',$node)->whereNull('deleted_at')->exists()) throw new WikiException('contenuto-non-disponibile',404);
            app(WikiReferences::class)->authorize($user,$b,$join,$content);
            $q=fn()=>$this->store->table('drafts')->where('book_uuid',$b->uuid)->where('node_uuid',$node)->where('actor_type',$actor['type'])->where('actor_key',$actor['key'])->where('workspace_uuid',$workspace);
            $old=$q()->first();
            if ($old && $old->last_submission_id===$submission) {
                if ($old->content_json!==$this->json($content) || $old->title!==$title || $old->description!==$description || $old->base_node_version!==$base) throw new WikiException('submission-riutilizzata-con-altro-contenuto',409);
                return ['draft_uuid'=>$old->uuid,'draft_version'=>$old->draft_version,'submission_id'=>$submission];
            }
            if (($old?->draft_version??0)!==$version) throw new WikiException('conflitto-bozza',409);
            $values=['base_node_version'=>$base,'draft_version'=>$version+1,'schema_version'=>DocumentSchema::VERSION,'content_json'=>$this->json($content),'title'=>$title,'description'=>$description,'last_submission_id'=>$submission,'references_version'=>1,'saved_at'=>now('UTC'),'updated_at'=>now('UTC')];
            $id=$old?->uuid??(string)Str::uuid();
            if ($old) $q()->where('draft_version',$version)->update($values);
            else $this->store->table('drafts')->insert(array_merge($values,['uuid'=>$id,'book_uuid'=>$b->uuid,'node_uuid'=>$node,'actor_type'=>$actor['type'],'actor_key'=>$actor['key'],'workspace_uuid'=>$workspace,'created_at'=>now('UTC')]));
            app(WikiReferences::class)->replace($b->uuid,'draft',$id,$content);
            return ['draft_uuid'=>$id,'draft_version'=>$version+1,'submission_id'=>$submission];
        });
    }
    public function drafts(Authenticatable $user,string $book,string $join): array
    {
        $actor=$this->actor($user); $b=$this->store->book($book); $this->policy->authorize($user,$b,'edit',$join);
        $node=$this->store->table('joins')->where('book_uuid',$book)->where('uuid',$join)->whereNull('deleted_at')->value('node_uuid');
        return $this->store->table('drafts')->where('book_uuid',$book)->where('node_uuid',$node)->where('actor_type',$actor['type'])->where('actor_key',$actor['key'])->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>',now('UTC')))->orderByDesc('saved_at')->get()->map(fn($r)=>(array)$r)->all();
    }
    public function changeVisibility(Authenticatable $user,string $book,int $version,string $visibility,bool $confirmed): array
    {
        $actor=$this->actor($user);
        if (!$confirmed || !in_array($visibility,['personal','restricted','authenticated','public'],true)) throw new WikiException('confermare-conseguenze-visibilita');
        return $this->store->mutate($book,$version,function($b)use($user,$actor,$visibility){
            $this->policy->authorize($user,$b,'administer');
            // Tornare a personal non lascia regole di condivisione latenti da riattivare in futuro.
            if ($visibility==='personal' && $this->store->table('permissions')->where('book_uuid',$b->uuid)->exists()) throw new WikiException('rimuovere-esplicitamente-le-condivisioni-prima-di-personal',409);
            $this->store->table('books')->where('uuid',$b->uuid)->update(['visibility'=>$visibility,'policy_version'=>$b->policy_version+1,'updated_by_type'=>$actor['type'],'updated_by_key'=>$actor['key']]);
            $this->metadataRevision($b,$actor,['operation'=>'visibility','before'=>$b->visibility,'after'=>$visibility]);
            return ['book_version'=>$b->lock_version,'visibility'=>$visibility];
        });
    }
    private function metadataRevision(object $book,array $actor,array $change): void
    {
        $snapshot=(array)$this->store->book($book->uuid);
        $payload=['book'=>$snapshot,'change'=>$change];
        $this->store->table('revisions')->insert(['uuid'=>(string)Str::uuid(),'book_uuid'=>$book->uuid,'kind'=>'metadata','scope_key'=>$book->uuid,'sequence'=>$book->mutation_sequence,'schema_version'=>'1.0.0','payload_json'=>$this->json($payload),'content_hash'=>$this->schema->hash($payload),'references_version'=>1,'created_by_type'=>$actor['type'],'created_by_key'=>$actor['key'],'created_at'=>now('UTC')]);
    }
    public function transferOwner(Authenticatable $user,string $book,int $version,string $targetType,string $targetKey,string $reason,bool $recovery=false): array
    {
        $actor=$this->actor($user); $reason=trim($reason);
        if ($reason==='' || mb_strlen($reason)>1000) throw new WikiException('motivazione-trasferimento-obbligatoria');
        $target=$this->principals->resolve($targetType,$targetKey);
        if (!$target || $this->principals->identity($target)!==['type'=>$targetType,'key'=>$targetKey]) throw new WikiException('nuovo-proprietario-non-utilizzabile');
        return $this->store->mutate($book,$version,function($b)use($user,$actor,$targetType,$targetKey,$reason,$recovery){
            $owner=$actor['type']===$b->owner_type && $actor['key']===$b->owner_key;
            if ($recovery) {
                if (!config('myvue-framework.wiki.ownership_recovery',false) || $this->principals->ownerUsable($b) || !Gate::has('myvue.wiki.recover-owner') || !Gate::forUser($user)->allows('myvue.wiki.recover-owner',[$b->uuid])) throw new WikiException('recupero-proprieta-non-autorizzato',403);
            } elseif (!$owner) throw new WikiException('solo-il-proprietario-puo-trasferire',403);
            $this->store->table('books')->where('uuid',$b->uuid)->update(['owner_type'=>$targetType,'owner_key'=>$targetKey,'policy_version'=>$b->policy_version+1,'updated_by_type'=>$actor['type'],'updated_by_key'=>$actor['key']]);
            $this->metadataRevision($b,$actor,['operation'=>'transfer-owner','recovery'=>$recovery,'reason'=>$reason,'before'=>[$b->owner_type,$b->owner_key],'after'=>[$targetType,$targetKey]]);
            return ['book_version'=>$b->lock_version,'owner_transferred'=>true]; // Nessun contenuto restituito al recuperatore.
        });
    }
}
