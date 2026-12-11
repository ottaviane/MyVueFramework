<?php
/** File: src/Wiki/WikiPortability.php — Versione componente: 0.1.1 — 2026-12-08.
 * .mywiki v1: edizione consultabile, piano import privato, hash/quote/UUID rimappati.
 * Nessun extractTo, SQL dump, identità/ACL importate o overwrite di opere esistenti.
 * Copie fisiche indipendenti; IO fuori transazioni. WIKI_API.md.
 */
namespace MyVueFramework\Wiki;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use MyVueFramework\Wiki\Policies\WikiPolicy;
use MyVueFramework\Wiki\Content\DocumentSchema;
final class WikiPortability
{
    public function __construct(private WikiStore $store,private WikiPolicy $policy,private WikiLibrary $library,private WikiService $service,private WikiOperations $operations,private WikiPrincipal $principals,private DocumentSchema $schema){}
    private function directory(string $id): string
    {
        if(!Str::isUuid($id))throw new WikiException('operazione-non-valida');$base=storage_path('app/private/myvue/wiki/operations');if(!is_dir($base)&&!mkdir($base,0700,true)&&!is_dir($base))throw new WikiException('staging-privato-non-disponibile',503);$dir=$base.'/'.$id;if(!is_dir($dir)&&!mkdir($dir,0700)&&!is_dir($dir))throw new WikiException('staging-privato-non-disponibile',503);return $dir;
    }
    private function zip(): \ZipArchive { if(!class_exists(\ZipArchive::class))throw new WikiException('estensione-zip-necessaria',503);return new \ZipArchive(); }
    public function export(Authenticatable $user,string $book,int $version,?string $key=null,?string $root=null): array
    {
        $b=$this->store->book($book);$this->policy->authorize($user,$b,'export');$op=$this->operations->begin($user,$book,'export',['version'=>$version,'root'=>$root],$key);
        if($op->state==='completed')return ['operation_uuid'=>$op->uuid];if($op->state!=='planned')throw new WikiException('verificare-operazione-precedente',409);$op=$this->operations->transition($op,'staging');
        $manifest=$this->store->mutate($book,$version,function($fresh)use($user,$op,$root){
            $this->policy->authorize($user,$fresh,'export');$tree=$this->library->tree($user,$fresh->uuid);$m=['format'=>'mywiki','version'=>'1.0.0','book'=>['title'=>$fresh->title,'typography'=>json_decode($fresh->typography_json,true),'print_profile'=>json_decode($fresh->print_profile_json,true)],'nodes'=>[],'positions'=>[],'assets'=>[]];
            if($root!==null){$this->policy->authorize($user,$fresh,'read',$root);$selected=[$root=>true];do{$before=count($selected);foreach($tree['nodes'] as $row)if(isset($selected[$row['parentId']??'']))$selected[$row['id']]=true;}while(count($selected)!==$before);$tree['nodes']=array_values(array_filter($tree['nodes'],fn($row)=>isset($selected[$row['id']])));if(!$tree['nodes'])throw new WikiException('ramo-non-disponibile',403);}
            foreach($tree['nodes'] as $row){$this->policy->authorize($user,$fresh,'export',$row['id']);$j=$this->store->table('joins')->where('uuid',$row['id'])->first();$m['positions'][]=['uuid'=>$j->uuid,'parent_uuid'=>$j->uuid===$root?null:$j->parent_uuid,'kind'=>$j->kind,'node_uuid'=>$j->node_uuid,'label'=>$j->label,'sort_key'=>$j->sort_key,'target_book_uuid'=>$j->target_book_uuid,'target_join_uuid'=>$j->target_join_uuid];if($j->kind!=='content')continue;
                $c=$this->library->content($user,$fresh->uuid,$j->uuid);$m['nodes'][$j->node_uuid]=['revision_uuid'=>$c['revision_uuid'],'title'=>$c['title'],'description'=>$c['description'],'content'=>$c['content']];
                foreach(app(WikiReferences::class)->assets($c['content']) as $ref){$a=$this->store->table('assets')->where('uuid',$ref['asset'])->first();$r=$this->store->table('revisions')->where('uuid',$c['revision_uuid'])->first();$this->policy->asset($user,$fresh,$a,$r,$j->uuid,true);$m['assets'][$a->uuid]=['name'=>$a->original_name,'kind'=>$a->kind,'mime'=>$a->detected_mime,'size'=>$a->byte_size,'sha256'=>$a->sha256];
                    $pin=['uuid'=>(string)Str::uuid(),'book_uuid'=>$fresh->uuid,'source_kind'=>'operation','source_operation_uuid'=>$op->uuid,'target_kind'=>'asset','target_book_uuid'=>$fresh->uuid,'target_asset_uuid'=>$a->uuid,'relation'=>'pin','reference_key'=>hash('sha256',$op->uuid.$a->uuid),'created_at'=>now('UTC')];if(!$this->store->table('references')->where('book_uuid',$fresh->uuid)->where('reference_key',$pin['reference_key'])->exists())$this->store->table('references')->insert($pin);
                }
            }return $m;
        });
        $dir=$this->directory($op->uuid);$path=$dir.'/edition.mywiki';$z=$this->zip();if($z->open($path,\ZipArchive::CREATE|\ZipArchive::OVERWRITE)!==true)throw new WikiException('archivio-non-disponibile',503);
        $total=0;try{
            foreach($manifest['assets'] as $id=>$a){$total+=(int)$a['size'];if($total>(config('myvue-framework.config.enabled')?app(WikiSettings::class)->bytes('archive'):config('myvue-framework.wiki.limits.archive_bytes',67108864)))throw new WikiException('archivio-troppo-grande',413);$record=$this->store->table('assets')->where('uuid',$id)->first();$stream=Storage::disk($record->disk)->readStream($record->object_key);$file=$dir.'/'.$id;$out=fopen($file,'wb');try{if(!is_resource($stream)||!is_resource($out))throw new WikiException('allegato-non-disponibile',503);stream_copy_to_stream($stream,$out);}finally{if(is_resource($stream))fclose($stream);if(is_resource($out))fclose($out);}if(!hash_equals($a['sha256'],hash_file('sha256',$file)))throw new WikiException('checksum-allegato-non-valido',409);$z->addFile($file,'assets/'.$id);}
            $json=$this->schema->canonical($manifest);if(strlen($json)>10485760)throw new WikiException('manifest-troppo-grande',413);$z->addFromString('manifest.json',$json);
        }finally{$z->close();}
        $op=$this->operations->transition($op,'validated',['archive_sha256'=>hash_file('sha256',$path)]);
        $this->store->mutate($book,null,function($fresh)use($user,$manifest,$op){foreach($manifest['positions'] as $p){$this->policy->authorize($user,$fresh,'read',$p['uuid']);$this->policy->authorize($user,$fresh,'export',$p['uuid']);if($p['kind']==='content'){$r=$this->store->table('revisions')->where('uuid',$manifest['nodes'][$p['node_uuid']]['revision_uuid'])->first();$this->policy->revision($user,$fresh,$r,$p['uuid']);}}$this->operations->transition($op,'committed',[],['archive_ready'=>true]);});
        $op=$this->operations->transition($this->store->table('operations')->where('uuid',$op->uuid)->first(),'completed',[],['archive_ready'=>true]);$this->store->table('references')->where('source_operation_uuid',$op->uuid)->delete();return ['operation_uuid'=>$op->uuid];
    }
    public function duplicate(Authenticatable $user,string $book,int $version,?string $root=null): array
    {
        $export=$this->export($user,$book,$version,null,$root);$archive=$this->directory($export['operation_uuid']).'/edition.mywiki';
        $plan=$this->planImport($user,new UploadedFile($archive,'opera.mywiki','application/zip',null,true));
        return $this->import($user,$plan['operation_uuid'],true);
    }
    public function planGuide(Authenticatable $user): array
    {
        $guide=app(WikiGuide::class)->bundle();$id=(string)Str::uuid();$dir=$this->directory($id);$z=$this->zip();$path=$dir.'/guide.mywiki';if($z->open($path,\ZipArchive::CREATE|\ZipArchive::OVERWRITE)!==true)throw new WikiException('staging-guida-non-disponibile',503);
        $z->addFromString('manifest.json',$this->schema->canonical(['format'=>'mywiki','version'=>'1.0.0','book'=>['title'=>$guide['book']['title'],'typography'=>[],'print_profile'=>[]],'nodes'=>$guide['nodes'],'positions'=>$guide['positions'],'assets'=>[]]));$z->close();
        return $this->planImport($user,new UploadedFile($path,'guida.mywiki','application/zip',null,true));
    }
    public function download(Authenticatable $user,string $id)
    {
        $status=$this->operations->status($user,$id);if($status['state']!=='completed')throw new WikiException('archivio-non-pronto',409);$op=$this->store->table('operations')->where('uuid',$id)->where('type','export')->first()??throw new WikiException('archivio-non-disponibile',404);$b=$this->store->book($op->book_uuid);$this->policy->authorize($user,$b,'export');
        $file=$this->directory($id).'/edition.mywiki';if(!is_file($file)||!hash_equals(json_decode($op->checkpoint_json,true)['archive_sha256']??'',hash_file('sha256',$file)))throw new WikiException('archivio-non-verificabile',409);
        // Verifica nuovamente tutti i contesti esportati: una revoca annulla il download.
        $z=$this->zip();$z->open($file);$m=json_decode($z->getFromName('manifest.json'),true,512,JSON_THROW_ON_ERROR);$z->close();foreach($m['positions'] as $p){$this->policy->authorize($user,$b,'read',$p['uuid']);$this->policy->authorize($user,$b,'export',$p['uuid']);if($p['kind']==='content'){$revision=$this->store->table('revisions')->where('uuid',$m['nodes'][$p['node_uuid']]['revision_uuid']??null)->first();if(!$revision)throw new WikiException('edizione-non-verificabile',403);$this->policy->revision($user,$b,$revision,$p['uuid']);}if($m['assets'])$this->policy->authorize($user,$b,'download',$p['uuid']);}
        return response()->download($file,'opera.mywiki',['Content-Type'=>'application/zip','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
    public function planImport(Authenticatable $user,UploadedFile $file): array
    {
        if(!$this->policy->create($user))throw new WikiException('importazione-non-autorizzata',403);if(!$file->isValid()||$file->getSize()>(config('myvue-framework.config.enabled')?app(WikiSettings::class)->bytes('archive'):config('myvue-framework.wiki.limits.archive_bytes',67108864)))throw new WikiException('archivio-troppo-grande',413);
        $op=$this->operations->begin($user,null,'import',['archive_sha256'=>hash_file('sha256',$file->getRealPath())]);$op=$this->operations->transition($op,'staging');$dir=$this->directory($op->uuid);$z=$this->zip();if($z->open($file->getRealPath())!==true)throw new WikiException('archivio-non-valido');$total=0;$names=[];
        try{
            if($z->numFiles>5000)throw new WikiException('troppi-elementi-archivio');
            for($i=0;$i<$z->numFiles;$i++){$st=$z->statIndex($i);$name=$st['name'];$fold=mb_strtolower($name);$os=0;$attr=0;$z->getExternalAttributesIndex($i,$os,$attr);
                if(isset($names[$fold])||!preg_match('~^(manifest\.json|assets/[a-f0-9-]{36})$~D',$name)||(($attr>>16)&0170000)===0120000)throw new WikiException('percorso-o-tipo-archivio-non-consentito');$names[$fold]=true;$total+=$st['size'];if($total>(config('myvue-framework.config.enabled')?app(WikiSettings::class)->bytes('archive'):config('myvue-framework.wiki.limits.archive_bytes',67108864))||($st['size']>1048576&&$st['size']>max(1,$st['comp_size'])*100))throw new WikiException('limiti-archivio-superati',413);
            }
            $st=$z->statName('manifest.json');if(!$st||$st['size']>10485760)throw new WikiException('manifest-non-valido');$m=json_decode($z->getFromName('manifest.json'),true,128,JSON_THROW_ON_ERROR);
            if(($m['format']??null)!=='mywiki'||($m['version']??null)!=='1.0.0'||!is_array($m['nodes']??null)||!is_array($m['positions']??null)||!is_array($m['assets']??null)||count($m['nodes'])>2000||count($m['positions'])>5000)throw new WikiException('formato-archivio-non-supportato');
            if(!is_string($m['book']['title']??null)||trim($m['book']['title'])===''||mb_strlen($m['book']['title'])>255)throw new WikiException('titolo-opera-non-valido');
            foreach($m['nodes'] as $id=>$n){if(!Str::isUuid($id)||!is_array($n)||!is_array($n['content']??null)||!is_string($n['title']??null)||trim($n['title'])===''||mb_strlen($n['title'])>255)throw new WikiException('nodo-archivio-non-valido');$this->schema->validate($n['content']);foreach(app(WikiReferences::class)->assets($n['content']) as $r)if(!isset($m['assets'][$r['asset']]))throw new WikiException('riferimento-asset-mancante');}
            $positions=[];foreach($m['positions'] as $p){if(!is_array($p)||!is_string($p['node_uuid']??null)||(($p['parent_uuid']??null)!==null&&!is_string($p['parent_uuid']))||!Str::isUuid($p['uuid']??'')||isset($positions[$p['uuid']])||($p['kind']??null)!=='content'||!isset($m['nodes'][$p['node_uuid']??'']))throw new WikiException('posizione-archivio-non-supportata');$positions[$p['uuid']]=$p;}
            foreach($positions as $p){$seen=[];$nodeSeen=[];$cursor=$p;while($cursor){if(isset($seen[$cursor['uuid']])||isset($nodeSeen[$cursor['node_uuid']]))throw new WikiException('ciclo-nell-archivio');$seen[$cursor['uuid']]=true;$nodeSeen[$cursor['node_uuid']]=true;$parent=$cursor['parent_uuid']??null;if($parent!==null&&!isset($positions[$parent]))throw new WikiException('genitore-mancante');$cursor=$parent===null?null:$positions[$parent];}}
            foreach($m['assets'] as $id=>$a){if(!Str::isUuid($id)||!is_array($a)||!is_string($a['sha256']??null)||!is_int($a['size']??null)||$a['size']<0||!is_string($a['kind']??null)||!is_string($a['mime']??null)||!isset($names['assets/'.$id])||!preg_match('/^[a-f0-9]{64}$/D',$a['sha256']??''))throw new WikiException('asset-archivio-non-valido');$input=$z->getStream('assets/'.$id);$out=fopen($dir.'/'.$id,'wb');if(!is_resource($input)||!is_resource($out))throw new WikiException('asset-archivio-non-valido');try{stream_copy_to_stream($input,$out);}finally{fclose($input);fclose($out);}if(!hash_equals($a['sha256'],hash_file('sha256',$dir.'/'.$id))||filesize($dir.'/'.$id)!==(int)$a['size'])throw new WikiException('checksum-archivio-non-valido');$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($dir.'/'.$id);if($a['size']>(config('myvue-framework.config.enabled')?app(WikiSettings::class)->bytes('asset'):config('myvue-framework.wiki.limits.asset_bytes',20971520))||app(WikiAssets::class)->kindForMime($mime)!==$a['kind']||!is_string($a['name']??null)||mb_strlen($a['name'])>255||preg_match('/[\x00-\x1f\x7f]/u',$a['name']))throw new WikiException('asset-archivio-non-valido');if($mime!==$a['mime']||!in_array($mime,['image/png','image/jpeg','image/webp','image/gif','application/pdf','audio/mpeg','audio/ogg','audio/wav','audio/x-wav','video/mp4','video/webm','video/ogg','text/plain','application/zip','application/octet-stream','application/vnd.openxmlformats-officedocument.wordprocessingml.document'],true)||!in_array($a['kind'],['image','document','audio','video','attachment'],true))throw new WikiException('mime-archivio-non-valido');}
            if(count($names)!==count($m['assets'])+1)throw new WikiException('file-non-dichiarati-nell-archivio');file_put_contents($dir.'/manifest.json',$this->schema->canonical($m),LOCK_EX);
        }catch(\JsonException){throw new WikiException('json-archivio-non-valido');}finally{$z->close();}
        $this->operations->transition($op,'validated',['manifest_sha256'=>hash_file('sha256',$dir.'/manifest.json')]);return ['operation_uuid'=>$op->uuid,'title'=>$m['book']['title'],'nodes'=>count($m['nodes']),'positions'=>count($m['positions']),'assets'=>count($m['assets']),'changes'=>['Nuova opera personale indipendente','Nuovi identificativi e copie fisiche degli allegati','Nessun utente, gruppo o permesso HOST importato','Nessuna sovrascrittura di opere esistenti']];
    }
    public function import(Authenticatable $user,string $operation,bool $confirmed): array
    {
        $state=$this->operations->status($user,$operation);if($state['state']==='completed')return $state['result'];if(!$confirmed||$state['state']!=='validated'||!$this->policy->create($user))throw new WikiException('confermare-il-piano-importazione',403);
        $op=$this->store->table('operations')->where('uuid',$operation)->where('type','import')->first()??throw new WikiException('operazione-non-valida');$dir=$this->directory($operation);$checkpoint=json_decode($op->checkpoint_json,true);if(!hash_equals($checkpoint['manifest_sha256'],hash_file('sha256',$dir.'/manifest.json')))throw new WikiException('piano-importazione-modificato',409);
        $m=json_decode(file_get_contents($dir.'/manifest.json'),true,128,JSON_THROW_ON_ERROR);$book=(string)Str::uuid();$assetMap=[];$nodeMap=[];$joinMap=[];$disk=app(WikiAssets::class)->disk();$diskName=config('myvue-framework.wiki.disk');
        foreach($m['assets'] as $old=>$a){$new=(string)Str::uuid();$assetMap[$old]=$new;$key='books/'.$book.'/'.$a['kind'].'/'.$new;$input=fopen($dir.'/'.$old,'rb');try{$ok=$disk->put($key,$input,['visibility'=>'private']);}finally{fclose($input);}if(!$ok||$disk->size($key)!==$a['size'])throw new WikiException('copia-asset-non-verificata',503);$stream=$disk->readStream($key);$ctx=hash_init('sha256');hash_update_stream($ctx,$stream);fclose($stream);if(!hash_equals($a['sha256'],hash_final($ctx)))throw new WikiException('copia-asset-non-verificata',503);}
        foreach($m['nodes'] as $old=>$n)$nodeMap[$old]=(string)Str::uuid();foreach($m['positions'] as $p)$joinMap[$p['uuid']]=(string)Str::uuid();
        return $this->store->db()->transaction(function()use($user,$op,$m,$book,$assetMap,$nodeMap,$joinMap,$diskName){
            $fresh=$this->store->table('operations')->where('uuid',$op->uuid)->where('lock_version',$op->lock_version)->first();if(!$fresh||$fresh->state!=='validated')throw new WikiException('importazione-concorrente',409);
            $this->service->createBook($user,$m['book']['title'],$book);$this->store->table('operations')->where('uuid',$op->uuid)->update(['book_uuid'=>$book]);
            $profile=array_intersect_key($m['book'],array_flip(['typography','print_profile']));if($profile)$this->library->metadata($user,$book,1,$profile);
            foreach($m['assets'] as $old=>$a){$uuid=$assetMap[$old];$object='books/'.$book.'/'.$a['kind'].'/'.$uuid;$this->store->table('assets')->insert(['uuid'=>$uuid,'book_uuid'=>$book,'kind'=>$a['kind'],'disk'=>$diskName,'object_key'=>$object,'object_locator_hash'=>hash('sha256',json_encode([$diskName,$object])),'original_name'=>mb_substr($a['name'],0,255),'detected_mime'=>$a['mime'],'byte_size'=>$a['size'],'sha256'=>$a['sha256'],'metadata_json'=>'{}','status'=>'ready','operation_uuid'=>$op->uuid,'created_by_type'=>$op->actor_type,'created_by_key'=>$op->actor_key,'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);}
            foreach($m['nodes'] as $old=>$n)$this->store->table('nodes')->insert(['uuid'=>$nodeMap[$old],'book_uuid'=>$book,'title'=>$n['title'],'description'=>$n['description']??null,'schema_version'=>'1.0.0','content_json'=>$this->schema->canonical($this->schema->empty()),'search_text'=>'','lock_version'=>1,'references_version'=>1,'search_index_version'=>1,'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
            $pending=$m['positions'];while($pending){$progress=false;foreach($pending as $i=>$p){if($p['parent_uuid']!==null&&!$this->store->table('joins')->where('uuid',$joinMap[$p['parent_uuid']])->exists())continue;$this->store->table('joins')->insert(['uuid'=>$joinMap[$p['uuid']],'book_uuid'=>$book,'node_uuid'=>$nodeMap[$p['node_uuid']],'parent_uuid'=>$p['parent_uuid']===null?null:$joinMap[$p['parent_uuid']],'kind'=>'content','editorial_role'=>'section','sort_key'=>(int)$p['sort_key'],'numbering_mode'=>'inherited','reader_visible'=>true,'lock_version'=>1,'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);unset($pending[$i]);$progress=true;}if(!$progress)throw new WikiException('struttura-non-importabile');}
            foreach($m['nodes'] as $old=>$n){$content=$n['content'];$walk=function(&$node)use(&$walk,$assetMap){if(isset($node['attrs']['id']))$node['attrs']['id']=(string)Str::uuid();if(isset($node['attrs']['asset_uuid']))$node['attrs']['asset_uuid']=$assetMap[$node['attrs']['asset_uuid']];if(isset($node['content']))foreach($node['content'] as &$child)$walk($child);};$walk($content['document']);$join=$this->store->table('joins')->where('book_uuid',$book)->where('node_uuid',$nodeMap[$old])->value('uuid');if(!$join)throw new WikiException('nodo-privo-di-posizioni');$this->service->saveNode($user,$book,$join,1,$n['title'],$content,$n['description']??null);}
            $result=['book_uuid'=>$book,'independent'=>true];$op=$this->store->table('operations')->where('uuid',$op->uuid)->first();$op=$this->operations->transition($op,'committed',[],$result);$this->operations->transition($op,'completed',[],$result);return $result;
        });
    }
}
