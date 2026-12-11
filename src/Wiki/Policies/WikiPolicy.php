<?php
/** File: src/Wiki/Policies/WikiPolicy.php — Versione componente: 0.3.0 — 2026-12-08.
 * Fail-closed: regole correnti, occorrenza esplicita e nessun bypass ADMIN/DEVELOPER.
 * Storico soltanto tramite una posizione ancora valida dello stesso contenuto.
 * Asset autorizzati mediante una reference del contesto, mai soltanto per UUID/opera.
 */
namespace MyVueFramework\Wiki\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use MyVueFramework\Wiki\{WikiException,WikiStore,WikiPrincipal};

final class WikiPolicy
{
    public const ACTIONS=['read','download','contribute','edit','organize','publish','export','administer'];
    public function __construct(private WikiStore $store,private WikiPrincipal $principals) {}
    /** Dati indicizzati soltanto nel callback di lettura. Nessuna cache sul servizio
     * originale o tra richieste; non usare il contesto per operazioni di scrittura.
     * Tutte le decisioni continuano a passare da allows()/fingerprint().
     */
    private ?array $reading = null;
    public function withReadContext(?Authenticatable $user,callable $reader): mixed
    {
        $this->store->requireReady();
        $policy=clone $this;
        $policy->reading=['user'=>$user,'actor'=>$this->principals->identity($user),'groups'=>null,'books'=>[],'positions'=>[],'rules'=>[]];
        try { return $reader($policy); }
        finally { $policy->reading=null; }
    }
    private function currentBook(string $id): object
    {
        if($this->reading===null)return $this->store->book($id);
        return $this->reading['books'][$id]??=$this->store->book($id);
    }
    private function position(object $book,string $join): ?object
    {
        if($this->reading===null)return $this->store->table('joins')->where('book_uuid',$book->uuid)->where('uuid',$join)->whereNull('deleted_at')->first();
        if(!isset($this->reading['positions'][$book->uuid]))$this->reading['positions'][$book->uuid]=$this->store->table('joins')->where('book_uuid',$book->uuid)->whereNull('deleted_at')->get()->keyBy('uuid');
        return $this->reading['positions'][$book->uuid][$join]??null;
    }
    private function readRules(object $book): \Illuminate\Support\Collection
    {
        return $this->reading['rules'][$book->uuid]??=$this->store->table('permissions')->where('book_uuid',$book->uuid)->orderBy('action')->orderBy('subject_digest')->get();
    }
    private function fingerprintRules(object $book,?string $join): array
    {
        $fields=['action','subject_type','subject_alias','subject_key','effect'];
        if($this->reading===null){
            $query=$this->store->table('permissions')->where('book_uuid',$book->uuid);
            $query=$join===null?$query->where('scope','book'):$query->where('join_uuid',$join);
            return $query->orderBy('action')->orderBy('subject_digest')->get($fields)->map(fn($r)=>(array)$r)->all();
        }
        $rules=$join===null?$this->readRules($book)->where('scope','book'):$this->readRules($book)->where('join_uuid',$join);
        return $rules->map(function($row)use($fields){$out=[];foreach($fields as $field)$out[$field]=$row->$field;return $out;})->values()->all();
    }
    private function nodeMeta(object $book,string $uuid): ?object
    {
        if($this->reading===null)return $this->store->table('nodes')->where('book_uuid',$book->uuid)->where('uuid',$uuid)->whereNull('deleted_at')->first(['uuid','head_revision_uuid']);
        if(!isset($this->reading['nodes'][$book->uuid]))$this->reading['nodes'][$book->uuid]=$this->store->table('nodes')->where('book_uuid',$book->uuid)->whereNull('deleted_at')->get(['uuid','head_revision_uuid'])->keyBy('uuid');
        return $this->reading['nodes'][$book->uuid][$uuid]??null;
    }
    private function currentPublication(object $book): ?object
    {
        if($this->reading===null)return $this->store->table('publications')->where('book_uuid',$book->uuid)->where('uuid',$book->current_publication_uuid)->where('status','ready')->first();
        if(!array_key_exists($book->uuid,$this->reading['publications']??[]))$this->reading['publications'][$book->uuid]=$this->store->table('publications')->where('book_uuid',$book->uuid)->where('uuid',$book->current_publication_uuid)->where('status','ready')->first();
        return $this->reading['publications'][$book->uuid];
    }
    /** Bozza: stessa Policy, nessuna revisione fittizia o diritto derivato dal solo UUID. */
    public function draftAsset(Authenticatable $user,object $book,object $asset,string $join,array $document): void
    {
        foreach(['read','edit','export','download'] as $action)$this->authorize($user,$book,$action,$join);
        if($asset->book_uuid!==$book->uuid||$asset->deleted_at!==null||$asset->status!=='ready')throw new WikiException('asset-non-autorizzato',403);
        if($this->reading!==null&&$this->reading['user']!==$user){$fresh=clone $this;$fresh->reading=null;$fresh->draftAsset($user,$book,$asset,$join,$document);return;}
        $key=$join.'|'.app(\MyVueFramework\Wiki\Content\DocumentSchema::class)->hash($document);
        if($this->reading===null||!isset($this->reading['draftReferences'][$key])){app(\MyVueFramework\Wiki\WikiReferences::class)->authorize($user,$book,$join,$document,$this);if($this->reading!==null)$this->reading['draftReferences'][$key]=true;}
    }
    public function read(?Authenticatable $user,object $book,?string $join=null): bool { return $this->allows($user,$book,'read',$join); }
    public function download(?Authenticatable $user,object $book,?string $join=null): bool { return $this->allows($user,$book,'download',$join); }
    public function contribute(?Authenticatable $user,object $book,?string $join=null): bool { return $this->allows($user,$book,'contribute',$join); }
    public function edit(?Authenticatable $user,object $book,?string $join=null): bool { return $this->allows($user,$book,'edit',$join); }
    public function organize(?Authenticatable $user,object $book,?string $join=null): bool { return $this->allows($user,$book,'organize',$join); }
    public function publish(?Authenticatable $user,object $book,?string $join=null): bool { return $this->allows($user,$book,'publish',$join); }
    public function export(?Authenticatable $user,object $book,?string $join=null): bool { return $this->allows($user,$book,'export',$join); }
    public function administer(?Authenticatable $user,object $book,?string $join=null): bool { return $this->allows($user,$book,'administer',$join); }
    private function matches(object $rule,?array $actor,array $groups): bool
    {
        return match($rule->subject_type){
            'public'=>true, 'authenticated'=>$actor!==null,
            'user'=>$actor!==null && $rule->subject_alias===$actor['type'] && $rule->subject_key===$actor['key'],
            'group'=>$actor!==null && in_array($rule->subject_key,$groups,true), default=>false,
        };
    }
    public function allows(?Authenticatable $user,object $book,string $action,?string $join=null): bool
    {
        if($this->reading!==null && $this->reading['user']!==$user){$fresh=clone $this;$fresh->reading=null;return $fresh->allows($user,$book,$action,$join);}
        $book=$this->currentBook($book->uuid);
        if (!in_array($action,self::ACTIONS,true) || $book->deleted_at!==null) return false;
        $actor=$this->reading!==null?$this->reading['actor']:$this->principals->identity($user);
        if ($user && !$actor) return false; // Disabilitato/irrisolvibile non diventa anonimo pubblico.
        $owner=$actor && $actor['type']===$book->owner_type && $actor['key']===$book->owner_key;
        if ($book->visibility==='personal' && !$owner) return false;
        $rules=$this->reading!==null?$this->readRules($book)->where('action',$action):$this->store->table('permissions')->where('book_uuid',$book->uuid)->where('action',$action)->get();
        // La risoluzione dei gruppi serve soltanto a regole che li nominano.
        // Appartenenze fresche per operazione; nel contesto solo riuso volatile.
        $groups=[];if($rules->contains(fn($rule)=>$rule->subject_type==='group'))$groups=$this->reading!==null?($this->reading['groups']??=$this->principals->groups($user)):$this->principals->groups($user);
        $allowed=$owner || ($action==='read' && ($book->visibility==='public' || ($book->visibility==='authenticated' && $actor)));
        if (!$allowed && $book->visibility!=='personal') foreach($rules as $r) if ($r->scope==='book' && $r->effect==='grant' && $this->matches($r,$actor,$groups)) $allowed=true;
        if (!$allowed) return false;
        $visited=[];
        while ($join!==null) {
            if (isset($visited[$join])) return false;
            $visited[$join]=true;
            $row=$this->position($book,$join);
            if (!$row || ($action==='read' && !$row->reader_visible)) return false;
            $restrictions=$rules->filter(fn($r)=>$r->scope==='join' && $r->effect==='restrict' && $r->join_uuid===$join);
            if ($restrictions->isNotEmpty() && !$restrictions->contains(fn($r)=>$this->matches($r,$actor,$groups))) return false;
            $join=$row->parent_uuid;
        }
        return true;
    }
    public function authorize(?Authenticatable $user,object $book,string $action,?string $join=null): void
    {
        if (!$this->allows($user,$book,$action,$join)) throw new WikiException('accesso-non-consentito',403);
    }
    public function create(?Authenticatable $user): bool
    {
        return $this->principals->identity($user)!==null && Gate::has('myvue.wiki.create') && Gate::forUser($user)->allows('myvue.wiki.create');
    }
    public function revision(?Authenticatable $user,object $book,object $revision,string $join,string $action='read'): object
    {
        $this->authorize($user,$book,$action,$join);
        $position=$this->position($book,$join);
        if (!$position || $position->kind!=='content' || $revision->book_uuid!==$book->uuid || $revision->kind!=='node' || $position->node_uuid!==$revision->node_uuid) throw new WikiException('contesto-storico-non-autorizzato',403);
        if (!$this->nodeMeta($book,$position->node_uuid)) throw new WikiException('contesto-storico-non-autorizzato',403);
        $payload=json_decode($revision->payload_json,true,512,JSON_THROW_ON_ERROR);
        $current=$this->nodeMeta($book,$position->node_uuid)?->head_revision_uuid;
        $editor=$this->allows($user,$book,'edit',$join);
        $currentHead=$current===$revision->uuid && ($book->editorial_mode==='simple' || $editor);
        $access=$payload['access'][$join]??null;
        // L'edizione può pubblicare una revisione nata prima di un cambio ACL.
        // Il contesto è quello verificato dal pubblicatore, non un'autorizzazione persistente:
        // policy corrente e fingerprint devono comunque coincidere a ogni lettura.
        if (!$editor && $book->editorial_mode==='editorial') {
            $pub=$this->currentPublication($book);
            $manifest=$pub?json_decode($pub->manifest_json,true,512,JSON_THROW_ON_ERROR):[];
            if (($manifest['nodes'][$position->node_uuid]??null)!==$revision->uuid || !in_array($join,$manifest['joins']??[],true)) throw new WikiException('revisione-non-pubblicata',403);
            $access=$manifest['access'][$join]??$access; // Edizioni precedenti: stesso controllo storico.
        }
        if (!$currentHead && $access!==$this->fingerprint($book,$join)) throw new WikiException('contesto-storico-modificato',403);
        if (!$editor && $book->editorial_mode!=='editorial' && $current!==$revision->uuid) throw new WikiException('storico-non-autorizzato',403);
        return $position;
    }
    public function fingerprint(object $book,string $join): string
    {
        $book=$this->currentBook($book->uuid); $chain=[]; $seen=[];
        while ($join!==null) {
            if (isset($seen[$join])) throw new WikiException('gerarchia-non-valida');
            $seen[$join]=true;
            $row=$this->position($book,$join);
            if (!$row) throw new WikiException('contesto-non-disponibile',403);
            $rules=$this->fingerprintRules($book,$join);
            if ($rules) $chain[]=$rules;
            $join=$row->parent_uuid;
        }
        $grants=$this->fingerprintRules($book,null);
        return hash('sha256',json_encode([$book->owner_type,$book->owner_key,$book->visibility,$grants,$chain],JSON_THROW_ON_ERROR));
    }
    public function asset(?Authenticatable $user,object $book,object $asset,object $revision,string $join,bool $download=false): void
    {
        $this->revision($user,$book,$revision,$join,'read');
        if ($download) $this->authorize($user,$book,'download',$join);
        $reference=false;
        if($this->reading!==null){if(!isset($this->reading['assetReferences'][$book->uuid])){$index=[];foreach($this->store->table('references')->where('book_uuid',$book->uuid)->whereNotNull('source_revision_uuid')->get(['source_revision_uuid','target_asset_uuid']) as $row)$index[$row->source_revision_uuid.'|'.$row->target_asset_uuid]=true;$this->reading['assetReferences'][$book->uuid]=$index;}$reference=isset($this->reading['assetReferences'][$book->uuid][$revision->uuid.'|'.$asset->uuid]);}
        else $reference=$this->store->table('references')->where('book_uuid',$book->uuid)->where('source_revision_uuid',$revision->uuid)->where('target_asset_uuid',$asset->uuid)->exists();
        if ($asset->book_uuid!==$book->uuid || $asset->status!=='ready' || $asset->deleted_at!==null || !$reference) throw new WikiException('asset-non-autorizzato',403);
    }
}
