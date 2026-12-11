<?php
/** File: src/Wiki/WikiReferences.php — Versione componente: 0.2.0 — 2026-12-07.
 * Indice derivato tipizzato; asset verificati nel contesto autorizzativo di origine.
 * Non basta conoscere un UUID. Scrittura sotto la barriera del servizio. WIKI_API.md.
 */
namespace MyVueFramework\Wiki;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;
use MyVueFramework\Wiki\Policies\WikiPolicy;
final class WikiReferences
{
    public function __construct(private WikiStore $store,private WikiPolicy $policy,private WikiPrincipal $principals){}
    public function assets(array $document): array
    {
        $out=[];$walk=function($n)use(&$walk,&$out){if(isset($n['attrs']['asset_uuid']))$out[]=['asset'=>$n['attrs']['asset_uuid'],'block'=>$n['attrs']['id'],'relation'=>$n['type']==='myWikiImage'?'image':(in_array($n['type'],['myWikiAudio','myWikiVideo'],true)?'media':'attachment')];foreach($n['content']??[] as $child)$walk($child);};$walk($document['document']);return $out;
    }
    public function authorize(Authenticatable $user,object $book,string $join,array $document,?WikiPolicy $policy=null): void
    {
        $policy??=$this->policy;
        $actor=$this->principals->identity($user)??throw new WikiException('identita-non-utilizzabile',403);
        foreach($this->assets($document) as $ref){
            $asset=$this->store->table('assets')->where('book_uuid',$book->uuid)->where('uuid',$ref['asset'])->where('status','ready')->whereNull('deleted_at')->first();if(!$asset)throw new WikiException('asset-non-disponibile',403);
            $op=$this->store->table('operations')->where('uuid',$asset->operation_uuid)->where('book_uuid',$book->uuid)->first();
            $checkpoint=$op?json_decode($op->checkpoint_json,true):[];
            if($op&&$op->actor_type===$actor['type']&&$op->actor_key===$actor['key']&&(($checkpoint['join_uuid']??null)===$join||($op->type==='import'&&$book->visibility==='personal'&&$book->owner_type===$actor['type']&&$book->owner_key===$actor['key'])))continue;
            $allowed=false;
            foreach($this->store->table('references')->where('book_uuid',$book->uuid)->where('target_asset_uuid',$asset->uuid)->where('source_kind','revision')->get() as $r){
                $rev=$this->store->table('revisions')->where('uuid',$r->source_revision_uuid)->first();if(!$rev)continue;
                foreach($this->store->table('joins')->where('book_uuid',$book->uuid)->where('node_uuid',$rev->node_uuid)->whereNull('deleted_at')->pluck('uuid') as $source){
                    try{$policy->asset($user,$book,$asset,$rev,$source,$source!==$join);$allowed=true;break 2;}catch(WikiException){}
                }
            }
            if(!$allowed)throw new WikiException('asset-non-autorizzato-nel-contesto',403);
        }
    }
    public function rebuild(Authenticatable $user,string $book,int $version): array
    {
        return $this->store->mutate($book,$version,function($b)use($user){
            $this->policy->authorize($user,$b,'administer');
            if($this->store->table('operations')->where('book_uuid',$b->uuid)->whereNotIn('state',['completed','failed'])->exists())throw new WikiException('attendere-le-operazioni-prima-di-ricostruire',409);
            foreach($this->store->table('nodes')->where('book_uuid',$b->uuid)->cursor() as $n){$doc=json_decode($n->content_json,true,512,JSON_THROW_ON_ERROR);app(\MyVueFramework\Wiki\Content\DocumentSchema::class)->validate($doc);$this->replace($b->uuid,'node',$n->uuid,$doc);}
            foreach($this->store->table('revisions')->where('book_uuid',$b->uuid)->where('kind','node')->cursor() as $r){$doc=json_decode($r->payload_json,true,512,JSON_THROW_ON_ERROR)['content'];app(\MyVueFramework\Wiki\Content\DocumentSchema::class)->validate($doc);$this->replace($b->uuid,'revision',$r->uuid,$doc);}
            foreach($this->store->table('drafts')->where('book_uuid',$b->uuid)->cursor() as $d){$doc=json_decode($d->content_json,true,512,JSON_THROW_ON_ERROR);app(\MyVueFramework\Wiki\Content\DocumentSchema::class)->validate($doc);$this->replace($b->uuid,'draft',$d->uuid,$doc);}
            foreach($this->store->table('publications')->where('book_uuid',$b->uuid)->cursor() as $p){$manifest=json_decode($p->manifest_json,true,512,JSON_THROW_ON_ERROR);foreach($manifest['assets']??[] as $asset=>$hash){$key=hash('sha256',$p->uuid.$asset);if(!$this->store->table('references')->where('book_uuid',$b->uuid)->where('reference_key',$key)->exists())$this->store->table('references')->insert(['uuid'=>(string)Str::uuid(),'book_uuid'=>$b->uuid,'source_kind'=>'publication','source_publication_uuid'=>$p->uuid,'target_kind'=>'asset','target_book_uuid'=>$b->uuid,'target_asset_uuid'=>$asset,'relation'=>'snapshot','reference_key'=>$key,'created_at'=>now('UTC')]);}}
            return ['rebuilt'=>true,'book_version'=>$b->lock_version];
        });
    }
    public function replace(string $book,string $kind,string $id,array $document): void
    {
        if(!in_array($kind,['node','revision','draft'],true))throw new WikiException('sorgente-indice-non-valida');
        $column='source_'.$kind.'_uuid';$this->store->table('references')->where('book_uuid',$book)->where($column,$id)->delete();
        foreach($this->assets($document) as $r)$this->store->table('references')->insert(['uuid'=>(string)Str::uuid(),'book_uuid'=>$book,'source_kind'=>$kind,$column=>$id,'source_block_uuid'=>$r['block'],'target_kind'=>'asset','target_book_uuid'=>$book,'target_asset_uuid'=>$r['asset'],'relation'=>$r['relation'],'reference_key'=>hash('sha256',json_encode([$kind,$id,$r],JSON_THROW_ON_ERROR)),'created_at'=>now('UTC')]);
    }
}
