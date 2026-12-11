<?php
/** File: src/Wiki/WikiLibrary.php — Versione componente: 0.2.0 — 2026-12-08.
 * Biblioteca, contesti lettura, struttura e ACL; Policy prima di qualsiasi DTO/conteggio.
 * Albero da metadati aggregati, contesto Policy volatile per lettura; nessun corpo caricato.
 * WIKI_API.md. Nessun bypass amministrativo, mapping utenti o scrittura di file HOST.
 */
namespace MyVueFramework\Wiki;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;
use MyVueFramework\Wiki\Policies\WikiPolicy;
use MyVueFramework\Wiki\Content\DocumentSchema;
final class WikiLibrary
{
    public function __construct(private WikiStore $store,private WikiPolicy $policy,private WikiPrincipal $principals,private WikiService $service,private DocumentSchema $schema) {}
    public function catalog(?Authenticatable $user): array
    {
        $this->store->requireReady();$items=[];
        foreach($this->store->table('books')->whereNull('deleted_at')->orderBy('title')->cursor() as $b) if($this->policy->allows($user,$b,'read')) $items[]=$this->bookDto($user,$b);
        return ['books'=>$items,'count'=>count($items),'can_create'=>$this->policy->create($user)];
    }
    private function bookDto(?Authenticatable $user,object $b,?WikiPolicy $policy=null): array
    {
        $policy??=$this->policy;$a=[];foreach(WikiPolicy::ACTIONS as $action)$a[$action]=$policy->allows($user,$b,$action);
        return ['pdf_endpoint'=>config('myvue-framework.pdf_render.enabled')&&config('myvue-pdf.routes.enabled')?url(config('myvue-pdf.routes.prefix','myvue/pdf')):null,'uuid'=>$b->uuid,'title'=>$b->title,'description'=>$b->description,'version'=>(int)$b->lock_version,'visibility'=>$b->visibility,'editorial_mode'=>$b->editorial_mode,'typography'=>json_decode($b->typography_json,true),'print_profile'=>json_decode($b->print_profile_json,true),'publication'=>$b->current_publication_uuid,'settings'=>app(WikiSettings::class)->public(),'abilities'=>$a];
    }
    public function tree(?Authenticatable $user,string $id): array
    {
        return $this->policy->withReadContext($user,fn(WikiPolicy $policy)=>$this->readTree($user,$id,$policy));
    }
    private function readTree(?Authenticatable $user,string $id,WikiPolicy $policy): array
    {
        $b=$this->store->book($id);$policy->authorize($user,$b,'read');$rows=[];
        $publication=$this->publication($b);$editor=$policy->allows($user,$b,'edit');
        $nodeRows=$this->store->table('nodes')->where('book_uuid',$id)->whereNull('deleted_at')->get(['uuid','title','head_revision_uuid'])->keyBy('uuid');
        $publishedTitles=(!$editor&&$b->editorial_mode==='editorial')?$this->store->table('revisions')->where('book_uuid',$id)->whereIn('uuid',array_values($publication['nodes']??[]))->get(['uuid','payload_json->title as title','payload_json->access as access'])->keyBy('uuid'):collect();
        $positions=$this->store->table('joins')->where('book_uuid',$id)->whereNull('deleted_at')->orderBy('sort_key')->orderBy('uuid')->get();
        $positionCounts=$positions->filter(fn($j)=>$j->node_uuid!==null)->countBy('node_uuid');
        $linkIds=$positions->where('kind','link')->pluck('target_join_uuid')->filter()->unique()->values()->all();
        $targets=collect();foreach(array_chunk($linkIds,500) as $ids)foreach($this->store->table('joins')->whereIn('uuid',$ids)->where('kind','content')->whereNull('deleted_at')->get() as $target)$targets[$target->uuid]=$target;
        $targetBooks=[];
        foreach($positions as $j){
            if(!$policy->allows($user,$b,'read',$j->uuid))continue;
            if(!$editor&&$b->editorial_mode==='editorial'&&!isset($publication['positions'][$j->uuid]))continue;
            if($j->kind==='link'){$target=$targets[$j->target_join_uuid]??null;if(!$target||$target->book_uuid!==$j->target_book_uuid)continue;try{if(!array_key_exists($j->target_book_uuid,$targetBooks)){try{$targetBooks[$j->target_book_uuid]=$this->store->book($j->target_book_uuid);}catch(WikiException){$targetBooks[$j->target_book_uuid]=null;}}$targetBook=$targetBooks[$j->target_book_uuid];if(!$targetBook||!$policy->allows($user,$targetBook,'read',$target->uuid))continue;}catch(WikiException){continue;}$rows[]=['id'=>$j->uuid,'parentId'=>$j->parent_uuid,'label'=>$j->label??'Collegamento','kind'=>'link','target_book_uuid'=>$j->target_book_uuid,'target_join_uuid'=>$j->target_join_uuid,'draggable'=>$policy->allows($user,$b,'organize',$j->uuid)];continue;}
            $node=$nodeRows[$j->node_uuid]??null;if(!$node)continue;$label=$node->title;
            if(!$editor&&$b->editorial_mode==='editorial'){$revision=$publishedTitles[$publication['nodes'][$j->node_uuid]??'']??null;if(!$revision)continue;$access=is_array($revision->access)?$revision->access:json_decode($revision->access,true);if(($publication['access'][$j->uuid]??$access[$j->uuid]??null)!==$policy->fingerprint($b,$j->uuid))continue;$label=$revision->title;}
            $rows[]=['id'=>$j->uuid,'parentId'=>$j->parent_uuid,'label'=>$label,'kind'=>'content','node_uuid'=>$j->node_uuid,'draggable'=>$policy->allows($user,$b,'organize',$j->uuid),'shared'=>(int)($positionCounts[$j->node_uuid]??0)>1];
        }
        // Un figlio non è esposto se il suo contesto padre non è consultabile.
        do {$before=count($rows);$ids=array_fill_keys(array_column($rows,'id'),true);$rows=array_values(array_filter($rows,fn($r)=>$r['parentId']===null||isset($ids[$r['parentId']])));}while(count($rows)!==$before);
        $children=[];foreach($rows as $row)$children[$row['parentId']??'root'][]=$row;$ordered=[];$stack=array_reverse($children['root']??[]);while($stack){$row=array_pop($stack);$ordered[]=$row;foreach(array_reverse($children[$row['id']]??[]) as $child)$stack[]=$child;}
        return ['book'=>$this->bookDto($user,$b,$policy),'nodes'=>$ordered];
    }
    public function publication(object $b): array
    {
        if(!$b->current_publication_uuid)return [];
        $p=$this->store->table('publications')->where('book_uuid',$b->uuid)->where('uuid',$b->current_publication_uuid)->where('status','ready')->first();
        return $p?json_decode($p->manifest_json,true,512,JSON_THROW_ON_ERROR):[];
    }
    public function content(?Authenticatable $user,string $id,string $join,bool $editing=false,?string $revision=null): array
    {
        $b=$this->store->book($id);$this->policy->authorize($user,$b,'read',$join);if($editing)$this->policy->authorize($user,$b,'edit',$join);
        $j=$this->store->table('joins')->where('book_uuid',$id)->where('uuid',$join)->whereNull('deleted_at')->first();
        if(!$j||$j->kind!=='content')throw new WikiException('selezionare-un-contenuto');
        $n=$this->store->table('nodes')->where('book_uuid',$id)->where('uuid',$j->node_uuid)->whereNull('deleted_at')->first();
        if(!$n)throw new WikiException('contenuto-non-disponibile',404);
        $version=$n->head_revision_uuid;
        if(!$editing&&$b->editorial_mode==='editorial')$version=$this->publication($b)['nodes'][$n->uuid]??null;
        $version=$revision??$version;
        if(!$version)throw new WikiException('contenuto-non-pubblicato',404);
        $r=$this->store->table('revisions')->where('book_uuid',$id)->where('node_uuid',$n->uuid)->where('uuid',$version)->first();
        if(!$r)throw new WikiException('revisione-non-disponibile',404);
        if($revision!==null||(!$editing&&$b->editorial_mode==='editorial'))$this->policy->revision($user,$b,$r,$join);
        $p=json_decode($r->payload_json,true,512,JSON_THROW_ON_ERROR);
        if(!$editing&&$b->editorial_mode==='simple'&&$r->uuid!==$n->head_revision_uuid)throw new WikiException('revisione-non-pubblicata',403);
        $abilities=[];foreach(WikiPolicy::ACTIONS as $action)$abilities[$action]=$this->policy->allows($user,$b,$action,$join);
        return ['book_uuid'=>$id,'join_uuid'=>$join,'node_uuid'=>$n->uuid,'title'=>$p['title'],'description'=>$p['description']??null,'content'=>$p['content'],'html'=>$this->schema->html($p['content']),'node_version'=>(int)$n->lock_version,'revision_uuid'=>$r->uuid,'book_version'=>(int)$b->lock_version,'abilities'=>$abilities];
    }
    /** Ordine/selezioni condivisi fra biblioteca persistente e guida compilata. */
    public function selectPdfPositions(array $positions,array $selection,callable $readable,callable $exportable,?array $published=null): array
    {
            $scope=$selection['scope']??'book';if(!in_array($scope,['book','section','subtree','multiple'],true))throw new WikiException('selezione-pdf-non-valida');
            $all=collect($positions);$by=$all->keyBy('uuid');$children=[];
            foreach($all as $j)$children[$j->parent_uuid??''][]=$j->uuid;
            $order=[];$stack=array_reverse($children['']??[]);$seen=[];
            while($stack){$uuid=array_pop($stack);if(isset($seen[$uuid]))throw new WikiException('gerarchia-non-valida');$seen[$uuid]=true;$order[]=$uuid;foreach(array_reverse($children[$uuid]??[]) as $child)$stack[]=$child;}
            if(count($seen)!==count($all))throw new WikiException('gerarchia-non-valida');
            $wanted=[];$roots=$scope==='book'?[]:($scope==='multiple'?($selection['items']??[]):[['id'=>$selection['id']??null,'descendants'=>$scope==='subtree']]);
            if($scope!=='book'&&(!$roots||count($roots)>500))throw new WikiException('selezione-pdf-non-valida');
            foreach($roots as $root){$uuid=$root['id']??'';if(!is_string($uuid)||!isset($by[$uuid]))throw new WikiException('accesso-non-consentito',403);if(!$readable($uuid))throw new WikiException('accesso-non-consentito',403);$todo=[$uuid];while($todo){$u=array_pop($todo);$wanted[$u]=true;if($root['descendants']??false)foreach($children[$u]??[] as $child)$todo[]=$child;}}
            $selected=[];
            foreach($order as $uuid){$j=$by[$uuid];if($j->kind!=='content'||($scope!=='book'&&!isset($wanted[$uuid])))continue;if(!$readable($uuid))continue;
                if($published!==null&&!in_array($uuid,$published,true))continue;
                if(!$exportable($uuid))throw new WikiException('accesso-non-consentito',403);$selected[]=$j;}
            foreach($roots as $root)if(!in_array($root['id'],array_map(fn($j)=>$j->uuid,$selected),true))throw new WikiException('accesso-non-consentito',403);
            if(!$selected)throw new WikiException('selezione-pdf-vuota');
        return $selected;
    }
    /** Snapshot PDF: corpi aggregati solo per la selezione, Policy unica e contesto volatile.
     * source.kind=saved|published|draft; editor override JSON per join, nessuna save/revisione.
     */
    public function exportSnapshot(Authenticatable $user,string $id,array $selection,array $source=[]): array
    {
        return $this->policy->withReadContext($user,function(WikiPolicy $policy)use($user,$id,$selection,$source){
            $b=$this->store->book($id);$policy->authorize($user,$b,'export');$policy->authorize($user,$b,'read');
            $kind=$source['kind']??'saved';if(!in_array($kind,['saved','published','draft'],true))throw new WikiException('sorgente-pdf-non-valida');
            $all=$this->store->table('joins')->where('book_uuid',$id)->whereNull('deleted_at')->orderBy('sort_key')->orderBy('uuid')->get();$pub=$this->publication($b);
            $selected=$this->selectPdfPositions($all->all(),$selection,fn($uuid)=>$policy->allows($user,$b,'read',$uuid),fn($uuid)=>$policy->allows($user,$b,'export',$uuid),$kind==='published'?($pub['joins']??array_keys($pub['positions']??[])):null);
            $nodes=collect();foreach(array_chunk(array_values(array_unique(array_map(fn($j)=>$j->node_uuid,$selected))),128) as $ids)foreach($this->store->table('nodes')->where('book_uuid',$id)->whereIn('uuid',$ids)->whereNull('deleted_at')->get(['uuid','head_revision_uuid','lock_version']) as $n)$nodes[$n->uuid]=$n;
            $revisionIds=[];foreach($selected as $j){$n=$nodes[$j->node_uuid]??throw new WikiException('contenuto-non-disponibile',404);$rev=$kind==='published'?($pub['nodes'][$n->uuid]??null):$n->head_revision_uuid;if(!$rev)throw new WikiException('contenuto-non-pubblicato');$revisionIds[$rev]=true;}
            $revisions=[];$bytes=0;
            foreach(array_chunk(array_keys($revisionIds),32) as $ids)foreach($this->store->table('revisions')->where('book_uuid',$id)->whereIn('uuid',$ids)->cursor() as $r){$bytes+=strlen($r->payload_json);if($bytes>config('myvue-pdf.html_bytes',4194304))throw new WikiException('documento-pdf-troppo-grande',413);$revisions[$r->uuid]=$r;}
            $overrides=$source['overrides']??[];if(!is_array($overrides)||array_diff(array_keys($overrides),array_map(fn($j)=>$j->uuid,$selected)))throw new WikiException('bozza-non-valida');
            if($overrides&&$kind!=='draft')throw new WikiException('bozza-non-valida');
            if($kind==='draft'&&count($overrides)<count($selected)&&!($source['mixed_confirmed']??false))throw new WikiException('confermare-bozze-e-revisioni-salvate');
            $actor=$this->principals->identity($user);$draftIds=[];foreach($overrides as $o)if(isset($o['draft_uuid']))$draftIds[]=$o['draft_uuid'];
            $drafts=$draftIds?$this->store->table('drafts')->where('book_uuid',$id)->whereIn('uuid',$draftIds)->where('actor_type',$actor['type'])->where('actor_key',$actor['key'])->get()->keyBy('uuid'):collect();
            $items=[];$assetIds=[];
            foreach($selected as $j){$n=$nodes[$j->node_uuid];$r=$revisions[$kind==='published'?$pub['nodes'][$n->uuid]:$n->head_revision_uuid]??throw new WikiException('revisione-non-disponibile');$policy->revision($user,$b,$r,$j->uuid);$payload=json_decode($r->payload_json,true,512,JSON_THROW_ON_ERROR);$draft=false;$origin=null;
                if(isset($overrides[$j->uuid])){$o=$overrides[$j->uuid];$policy->authorize($user,$b,'edit',$j->uuid);$draft=true;
                    if(isset($o['draft_uuid'])){$d=$drafts[$o['draft_uuid']]??throw new WikiException('bozza-non-disponibile',403);if($d->node_uuid!==$n->uuid||($d->expires_at!==null&&strtotime($d->expires_at)<time())||(int)$d->draft_version!==(int)($o['draft_version']??-1)||(int)$d->base_node_version!==(int)$n->lock_version)throw new WikiException('conflitto-bozza',409);$payload=['title'=>$d->title,'content'=>json_decode($d->content_json,true,512,JSON_THROW_ON_ERROR)];$origin=['kind'=>'persistent','uuid'=>$d->uuid,'workspace'=>$d->workspace_uuid];}
                    else{if((int)($o['base_version']??-1)!==(int)$n->lock_version||!is_array($o['content']??null)||!is_string($o['title']??null)||mb_strlen($o['title'])>255)throw new WikiException('conflitto-bozza',409);$payload=['title'=>$o['title'],'content'=>$o['content']];$origin=['kind'=>'editor'];}
                    $this->schema->validate($payload['content']);app(WikiReferences::class)->authorize($user,$b,$j->uuid,$payload['content'],$policy);
                }
                foreach(app(WikiReferences::class)->assets($payload['content']) as $ref)$assetIds[$ref['asset']]=true;
                $items[]=['join'=>$j->uuid,'parent'=>$j->parent_uuid,'order'=>$j->sort_key,'node'=>$n->uuid,'base_version'=>(int)$n->lock_version,'revision'=>$r->uuid,'title'=>$payload['title'],'content'=>$payload['content'],'draft'=>$draft,'origin'=>$origin,'fingerprint'=>$policy->fingerprint($b,$j->uuid)];
            }
            $assets=collect();foreach(array_chunk(array_keys($assetIds),128) as $ids)foreach($this->store->table('assets')->where('book_uuid',$id)->whereIn('uuid',$ids)->get() as $a)$assets[$a->uuid]=$a;
            foreach($items as $item)foreach(app(WikiReferences::class)->assets($item['content']) as $ref){$a=$assets[$ref['asset']]??throw new WikiException('asset-non-disponibile',403);if($item['draft'])$policy->draftAsset($user,$b,$a,$item['join'],$item['content']);else $policy->asset($user,$b,$a,$revisions[$item['revision']],$item['join'],true);}
            return ['book'=>$id,'title'=>$b->title,'source'=>$kind,'publication'=>$kind==='published'?$b->current_publication_uuid:null,'items'=>$items,'assets'=>$assets->map(fn($a)=>(array)$a)->all(),'draft_count'=>count(array_filter($items,fn($i)=>$i['draft']))];
        });
    }
    /** Rivalutazione di uno snapshot immutabile: nessuna rilettura della bozza più recente. */
    public function authorizeExportSnapshot(Authenticatable $user,array $snapshot): array
    {
        return $this->policy->withReadContext($user,function(WikiPolicy $policy)use($user,$snapshot){
            $b=$this->store->book($snapshot['book']);$policy->authorize($user,$b,'export');$policy->authorize($user,$b,'read');
            if($snapshot['source']==='published'&&$b->current_publication_uuid!==$snapshot['publication'])throw new WikiException('edizione-pdf-cambiata',409);
            $ids=array_column($snapshot['items'],'join');$positions=collect();foreach(array_chunk($ids,128) as $chunk)foreach($this->store->table('joins')->where('book_uuid',$b->uuid)->whereIn('uuid',$chunk)->whereNull('deleted_at')->get() as $j)$positions[$j->uuid]=$j;
            $nodes=collect();foreach(array_chunk(array_unique(array_column($snapshot['items'],'node')),128) as $chunk)foreach($this->store->table('nodes')->where('book_uuid',$b->uuid)->whereIn('uuid',$chunk)->whereNull('deleted_at')->get(['uuid','lock_version']) as $n)$nodes[$n->uuid]=$n;
            $revisions=collect();foreach(array_chunk(array_unique(array_column($snapshot['items'],'revision')),32) as $chunk)foreach($this->store->table('revisions')->where('book_uuid',$b->uuid)->whereIn('uuid',$chunk)->cursor() as $r)$revisions[$r->uuid]=$r;
            $assetIds=array_keys($snapshot['assets']);$assets=collect();foreach(array_chunk($assetIds,128) as $chunk)foreach($this->store->table('assets')->where('book_uuid',$b->uuid)->whereIn('uuid',$chunk)->get() as $a)$assets[$a->uuid]=$a;
            $actor=$this->principals->identity($user);
            foreach($snapshot['items'] as $item){$j=$positions[$item['join']]??null;$n=$nodes[$item['node']]??null;
                if(!$j||!$n||$j->node_uuid!==$item['node']||$j->parent_uuid!==$item['parent']||(string)$j->sort_key!==(string)$item['order']||($snapshot['source']!=='published'&&(int)$n->lock_version!==$item['base_version']))throw new WikiException('sorgente-pdf-cambiata',409);
                foreach(['read','export'] as $action)$policy->authorize($user,$b,$action,$item['join']);
                if(!hash_equals($item['fingerprint'],$policy->fingerprint($b,$item['join'])))throw new WikiException('autorizzazioni-pdf-cambiate',403);
                $rev=$revisions[$item['revision']]??throw new WikiException('revisione-non-disponibile',403);$policy->revision($user,$b,$rev,$item['join']);
                if($item['draft']){$policy->authorize($user,$b,'edit',$item['join']);if(($item['origin']['kind']??null)==='persistent'){
                    $draft=$this->store->table('drafts')->where('uuid',$item['origin']['uuid'])->where('book_uuid',$b->uuid)->where('node_uuid',$item['node'])->where('actor_type',$actor['type'])->where('actor_key',$actor['key'])->where('workspace_uuid',$item['origin']['workspace'])->first();
                    if(!$draft||($draft->expires_at!==null&&strtotime($draft->expires_at)<time()))throw new WikiException('bozza-non-disponibile',403);
                }}
                foreach(app(WikiReferences::class)->assets($item['content']) as $ref){$a=$assets[$ref['asset']]??throw new WikiException('asset-non-disponibile',403);$before=$snapshot['assets'][$a->uuid];if($a->sha256!==$before['sha256']||$a->object_key!==$before['object_key']||$a->disk!==$before['disk'])throw new WikiException('asset-pdf-cambiato',409);
                    if($item['draft'])$policy->draftAsset($user,$b,$a,$item['join'],$item['content']);else $policy->asset($user,$b,$a,$rev,$item['join'],true);
                }
            }
            return $assets->map(fn($a)=>(array)$a)->all();
        });
    }
    private function audit(object $b,Authenticatable $user,string $kind,array $payload): void
    {
        $actor=$this->principals->identity($user)??throw new WikiException('identita-non-utilizzabile',403);
        $this->store->table('revisions')->insert(['uuid'=>(string)Str::uuid(),'book_uuid'=>$b->uuid,'kind'=>$kind,'scope_key'=>$b->uuid,'sequence'=>$b->mutation_sequence,'schema_version'=>'1.0.0','payload_json'=>$this->schema->canonical($payload),'content_hash'=>$this->schema->hash($payload),'references_version'=>1,'created_by_type'=>$actor['type'],'created_by_key'=>$actor['key'],'created_at'=>now('UTC')]);
    }
    private function sharingSafe(object $b): void
    {
        $seen=[];
        foreach($this->store->table('joins')->where('book_uuid',$b->uuid)->where('kind','content')->whereNull('deleted_at')->get() as $j){
            $fp=$this->policy->fingerprint($b,$j->uuid);
            if(isset($seen[$j->node_uuid])&&$seen[$j->node_uuid]!==$fp)throw new WikiException('condivisione-con-autorizzazioni-differenti-creare-copia',409);
            $seen[$j->node_uuid]=$fp;
        }
    }
    public function move(Authenticatable $user,string $id,int $version,string $join,?string $parent,int $order,bool $confirmed=false): array
    {
        return $this->store->mutate($id,$version,function($b)use($user,$join,$parent,$order,$confirmed){
            $this->policy->authorize($user,$b,'organize',$join);$this->policy->authorize($user,$b,'organize',$parent);
            $j=$this->store->table('joins')->where('book_uuid',$b->uuid)->where('uuid',$join)->whereNull('deleted_at')->first();
            $subtree=[];$nodeIds=[];$todo=[$join];while($todo){$id=array_pop($todo);if(isset($subtree[$id]))throw new WikiException('gerarchia-non-valida');$this->policy->authorize($user,$b,'organize',$id);$subtree[$id]=$this->policy->fingerprint($b,$id);$entry=$this->store->table('joins')->where('uuid',$id)->first();if($entry->node_uuid)$nodeIds[$entry->node_uuid]=true;foreach($this->store->table('joins')->where('book_uuid',$b->uuid)->where('parent_uuid',$id)->whereNull('deleted_at')->pluck('uuid') as $child)$todo[]=$child;}
            $seen=[$join=>true];$next=$parent;
            while($next!==null){if(isset($seen[$next]))throw new WikiException('spostamento-creerebbe-un-ciclo');$seen[$next]=true;$p=$this->store->table('joins')->where('book_uuid',$b->uuid)->where('uuid',$next)->whereNull('deleted_at')->first();if(!$p||$p->kind!=='content'||isset($nodeIds[$p->node_uuid]))throw new WikiException('destinazione-non-valida');$next=$p->parent_uuid;}
            $this->store->table('joins')->where('uuid',$join)->update(['parent_uuid'=>$parent,'sort_key'=>max(0,$order),'lock_version'=>$j->lock_version+1,'updated_at'=>now('UTC')]);
            $peers=$this->store->table('joins')->where('book_uuid',$b->uuid)->where('parent_uuid',$parent)->where('uuid','<>',$join)->whereNull('deleted_at')->orderBy('sort_key')->orderBy('uuid')->pluck('uuid')->all();array_splice($peers,min(max(0,$order),count($peers)),0,[$join]);foreach($peers as $index=>$uuid)$this->store->table('joins')->where('uuid',$uuid)->update(['sort_key'=>$index]);
            foreach($subtree as $uuid=>$before){if($this->policy->fingerprint($b,$uuid)!==$before){$this->policy->authorize($user,$b,'read',$uuid);$this->policy->authorize($user,$b,'administer',$uuid);if(!$confirmed)throw new WikiException('spostamento-modifica-autorizzazioni',409);}}
            $this->sharingSafe($b);$this->audit($b,$user,'structure',['positions'=>$this->store->table('joins')->where('book_uuid',$b->uuid)->whereNull('deleted_at')->get()->map(fn($r)=>(array)$r)->all()]);
            return ['book_version'=>$b->lock_version];
        });
    }
    public function remove(Authenticatable $user,string $id,int $version,string $join): array
    {
        return $this->store->mutate($id,$version,function($b)use($user,$join){
            $todo=[$join];$seen=[];
            while($todo){$current=array_pop($todo);if(isset($seen[$current]))throw new WikiException('gerarchia-non-valida');$seen[$current]=true;$this->policy->authorize($user,$b,'organize',$current);foreach($this->store->table('joins')->where('book_uuid',$b->uuid)->where('parent_uuid',$current)->whereNull('deleted_at')->pluck('uuid') as $child)$todo[]=$child;}
            $this->store->table('joins')->where('book_uuid',$b->uuid)->whereIn('uuid',array_keys($seen))->update(['deleted_at'=>now('UTC'),'updated_at'=>now('UTC')]);
            $this->audit($b,$user,'structure',['removed_positions'=>array_keys($seen)]);
            return ['book_version'=>$b->lock_version,'removed'=>count($seen)];
        });
    }
    public function link(Authenticatable $user,string $id,int $version,string $targetBook,string $targetJoin,?string $parent): array
    {
        $target=$this->store->book($targetBook);$this->policy->authorize($user,$target,'read',$targetJoin);
        if(!$this->store->table('joins')->where('book_uuid',$targetBook)->where('uuid',$targetJoin)->where('kind','content')->whereNull('deleted_at')->exists())throw new WikiException('destinazione-collegamento-non-valida');
        return $this->store->mutate($id,$version,function($b)use($user,$targetBook,$targetJoin,$parent){
            $this->policy->authorize($user,$b,'organize',$parent);if($parent!==null&&$this->store->table('joins')->where('book_uuid',$b->uuid)->where('uuid',$parent)->value('kind')!=='content')throw new WikiException('destinazione-non-valida');
            $uuid=(string)Str::uuid();$this->store->table('joins')->insert(['uuid'=>$uuid,'book_uuid'=>$b->uuid,'parent_uuid'=>$parent,'kind'=>'link','target_book_uuid'=>$targetBook,'target_join_uuid'=>$targetJoin,'label'=>'Collegamento','editorial_role'=>'section','sort_key'=>(int)$this->store->table('joins')->where('book_uuid',$b->uuid)->where('parent_uuid',$parent)->max('sort_key')+1,'numbering_mode'=>'none','reader_visible'=>true,'lock_version'=>1,'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);$this->audit($b,$user,'structure',['link'=>$uuid]);return ['join_uuid'=>$uuid,'book_version'=>$b->lock_version];
        });
    }
    public function share(Authenticatable $user,string $id,int $version,string $source,?string $parent): array
    {
        return $this->store->mutate($id,$version,function($b)use($user,$source,$parent){
            $this->policy->authorize($user,$b,'edit',$source);$this->policy->authorize($user,$b,'organize',$parent);
            $s=$this->store->table('joins')->where('book_uuid',$b->uuid)->where('uuid',$source)->where('kind','content')->whereNull('deleted_at')->first();if(!$s)throw new WikiException('contenuto-non-disponibile',404);
            $seen=[];$next=$parent;while($next!==null){if(isset($seen[$next]))throw new WikiException('gerarchia-non-valida');$seen[$next]=true;$p=$this->store->table('joins')->where('book_uuid',$b->uuid)->where('uuid',$next)->where('kind','content')->whereNull('deleted_at')->first();if(!$p||$p->node_uuid===$s->node_uuid)throw new WikiException('destinazione-non-valida');$next=$p->parent_uuid;}
            $copy=(array)$s;$copy['uuid']=(string)Str::uuid();$copy['parent_uuid']=$parent;$copy['sort_key']=((int)$this->store->table('joins')->where('book_uuid',$b->uuid)->where('parent_uuid',$parent)->max('sort_key'))+1;$copy['lock_version']=1;$copy['created_at']=$copy['updated_at']=now('UTC');
            $this->store->table('joins')->insert($copy);$this->sharingSafe($b);$head=$this->store->table('nodes')->where('uuid',$s->node_uuid)->first();$this->service->saveNode($user,$b->uuid,$copy['uuid'],$head->lock_version,$head->title,json_decode($head->content_json,true),$head->description);$this->audit($b,$user,'structure',['shared'=>$copy['uuid'],'source'=>$source]);return ['join_uuid'=>$copy['uuid'],'book_version'=>$this->store->book($b->uuid)->lock_version];
        });
    }
    public function metadata(Authenticatable $user,string $id,int $version,array $input): array
    {
        return $this->store->mutate($id,$version,function($b)use($user,$input){
            $this->policy->authorize($user,$b,'administer');$values=[];
            if(isset($input['title'])){if(!is_string($input['title'])||trim($input['title'])===''||mb_strlen($input['title'])>255)throw new WikiException('titolo-non-valido');$values['title']=trim($input['title']);}
            if(isset($input['editorial_mode'])){if(!in_array($input['editorial_mode'],['simple','editorial'],true))throw new WikiException('modalita-non-valida');$values['editorial_mode']=$input['editorial_mode'];}
            foreach(['typography','print_profile'] as $name)if(isset($input[$name])){
                $v=$input[$name];$pdfDefault=null;if($name==='print_profile'&&isset($v['pdf'])){$pdfDefault=$v['pdf'];if(!is_array($pdfDefault)||array_diff(array_keys($pdfDefault),['profile','revision','overrides']))throw new WikiException('profilo-non-valido');app(\MyVueFramework\Pdf\PdfProfiles::class)->resolve($user,$pdfDefault['profile']??'', $pdfDefault['revision']??null);app(\MyVueFramework\Pdf\PdfService::class)->validateProfile($pdfDefault['overrides']??[]);unset($v['pdf']);}
                if(!is_array($v)||array_diff(array_keys($v),['font','font_size','line_height','measure','paper','margin_mm']))throw new WikiException('profilo-non-valido');
                foreach($v as $k=>$x){$ok=match($k){'font'=>in_array($x,['serif','sans-serif','monospace'],true),'paper'=>in_array($x,['A4','A5','Letter'],true),'font_size'=>is_numeric($x)&&$x>=10&&$x<=24,'line_height'=>is_numeric($x)&&$x>=1&&$x<=2.5,'measure'=>is_numeric($x)&&$x>=30&&$x<=100,'margin_mm'=>is_numeric($x)&&$x>=5&&$x<=50,default=>false};if(!$ok)throw new WikiException('profilo-non-valido');}
                if($pdfDefault!==null)$v['pdf']=$pdfDefault;
                $values[$name==='typography'?'typography_json':'print_profile_json']=$this->schema->canonical($v);
            }
            $values['updated_at']=now('UTC');$this->store->table('books')->where('uuid',$b->uuid)->update($values);$this->audit($b,$user,'metadata',['changes'=>$values]);return ['book_version'=>$b->lock_version];
        });
    }
    public function permissionList(Authenticatable $user,string $id): array
    {
        $b=$this->store->book($id);$this->policy->authorize($user,$b,'administer');
        return ['items'=>$this->store->table('permissions')->where('book_uuid',$id)->get(['scope','join_uuid','action','subject_type','subject_alias','subject_key'])->map(fn($r)=>(array)$r)->all()];
    }
    public function recipients(Authenticatable $user,string $id,string $query): array
    {
        $b=$this->store->book($id);$this->policy->authorize($user,$b,'administer');$callback=config('myvue-framework.wiki.share_targets');
        if(!$callback)return ['available'=>false,'items'=>[],'message'=>'La directory dei destinatari non è predisposta dall’applicazione HOST. Configurare il contratto wiki.share_targets per offrire una scelta guidata.'];
        $items=app()->call($callback,['user'=>$user,'query'=>mb_substr($query,0,100),'book'=>$id]);$out=[];
        foreach(array_slice(is_array($items)?$items:[],0,50) as $r)if(in_array($r['type']??null,['user','group'],true)&&is_string($r['key']??null)&&is_string($r['label']??null))$out[]=['type'=>$r['type'],'alias'=>$r['alias']??null,'key'=>$r['key'],'label'=>mb_substr($r['label'],0,255)];
        return ['available'=>true,'items'=>$out];
    }
    public function permissions(Authenticatable $user,string $id,int $version,array $rules): array
    {
        if(count($rules)>500)throw new WikiException('troppe-regole');
        return $this->store->mutate($id,$version,function($b)use($user,$rules){
            $this->policy->authorize($user,$b,'administer');if($b->visibility==='personal'&&$rules)throw new WikiException('passare-esplicitamente-a-restricted');
            $this->store->table('permissions')->where('book_uuid',$b->uuid)->delete();
            foreach($rules as $r){$scope=$r['scope']??null;$subject=$r['subject_type']??null;$action=$r['action']??null;$join=$r['join_uuid']??null;
                if(!in_array($scope,['book','join'],true)||!in_array($subject,['user','group','public','authenticated'],true)||!in_array($action,WikiPolicy::ACTIONS,true))throw new WikiException('regola-non-valida');
                if($scope==='join'&&!$this->store->table('joins')->where('book_uuid',$b->uuid)->where('uuid',$join)->whereNull('deleted_at')->exists())throw new WikiException('ramo-non-valido');
                $alias=$subject==='user'?($r['subject_alias']??null):null;$key=in_array($subject,['user','group'],true)?($r['subject_key']??null):null;
                if($subject==='user'&&(!is_string($alias)||!is_string($key)||!$this->principals->resolve($alias,$key)))throw new WikiException('identita-non-risolta');
                if($subject==='group'&&(!is_string($key)||!Str::isUuid($key)||!app(\MyVueFramework\Groups\GroupsService::class)->store->groups()->where('uuid',$key)->exists()))throw new WikiException('gruppo-non-risolto');
                $this->store->table('permissions')->insert(['uuid'=>(string)Str::uuid(),'book_uuid'=>$b->uuid,'scope'=>$scope,'scope_key'=>$scope==='book'?$b->uuid:$join,'join_uuid'=>$scope==='book'?null:$join,'action'=>$action,'subject_type'=>$subject,'subject_alias'=>$alias,'subject_key'=>$key,'subject_digest'=>hash('sha256',$this->schema->canonical([$subject,$alias,$key])),'effect'=>$scope==='book'?'grant':'restrict','created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
            }
            $this->sharingSafe($b);$this->store->table('books')->where('uuid',$b->uuid)->update(['policy_version'=>$b->policy_version+1]);$this->audit($b,$user,'metadata',['permissions_replaced'=>count($rules)]);return ['book_version'=>$b->lock_version];
        });
    }
    public function history(Authenticatable $user,string $id,string $join): array
    {
        $b=$this->store->book($id);$this->policy->authorize($user,$b,'edit',$join);$node=$this->store->table('joins')->where('uuid',$join)->where('book_uuid',$id)->value('node_uuid');$out=[];
        foreach($this->store->table('revisions')->where('book_uuid',$id)->where('node_uuid',$node)->orderByDesc('sequence')->limit(100)->get() as $r){try{$this->policy->revision($user,$b,$r,$join);}catch(WikiException){continue;}$out[]=['uuid'=>$r->uuid,'sequence'=>$r->sequence,'created_at'=>$r->created_at];}return $out;
    }
    public function restore(Authenticatable $user,string $id,string $join,int $version,string $revision): array
    {
        $source=$this->content($user,$id,$join,true,$revision);
        return $this->store->db()->transaction(function()use($user,$id,$join,$version,$source,$revision){$result=$this->service->saveNode($user,$id,$join,$version,$source['title'],$source['content'],$source['description']);$this->store->table('revisions')->where('uuid',$result['revision_uuid'])->update(['restores_revision_uuid'=>$revision]);return $result;});
    }
    public function search(?Authenticatable $user,string $id,string $query): array
    {
        if(mb_strlen($query)>200)throw new WikiException('ricerca-troppo-lunga');$out=[];if(trim($query)==='')return ['items'=>[],'count'=>0];
        $book=$this->store->book($id);$this->policy->authorize($user,$book,'read');$pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$query).'%';
        $revIds=$book->editorial_mode==='editorial'?array_values($this->publication($book)['nodes']??[]):$this->store->table('nodes')->where('book_uuid',$id)->whereNull('deleted_at')->pluck('head_revision_uuid')->all();
        $candidates=$this->store->table('revisions')->where('book_uuid',$id)->whereIn('uuid',$revIds)->whereRaw("search_text LIKE ? ESCAPE '!'",[$pattern])->cursor(['uuid','node_uuid']);
        foreach($candidates as $revision){foreach($this->store->table('joins')->where('book_uuid',$id)->where('node_uuid',$revision->node_uuid)->whereNull('deleted_at')->pluck('uuid') as $join){
            if(!$this->policy->allows($user,$book,'read',$join))continue;
            try{$c=$this->content($user,$id,$join);}catch(WikiException){continue;}
            if($c['revision_uuid']!==$revision->uuid)continue;$text=$this->schema->text($c['content']);$position=mb_stripos($text,$query);$out[]=['join_uuid'=>$join,'title'=>$c['title'],'excerpt'=>mb_substr($text,$position===false?0:max(0,$position-60),180)];if(count($out)>=100)break 2;
        }}return ['items'=>$out,'count'=>count($out),'limited'=>count($out)===100];
    }
}
