<?php
/** File: src/Wiki/WikiPdfExport.php — 0.1.1 — 2026-12-08.
 * Coordinatore PDF: snapshot server immutabili, selezioni join, Policy/Library esistenti.
 * Guida senza DB Wiki; journal Wiki per opere persistenti, Queue Laravel opt-in. PDF_API.md.
 */
namespace MyVueFramework\Wiki;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\{Auth,Storage,Queue};
use Illuminate\Support\Str;
use MyVueFramework\Pdf\{PdfService,PdfProfiles,PdfException};
use MyVueFramework\Wiki\Content\DocumentSchema;
final class WikiPdfExport
{
    private ?array $exampleManifest=null;
    public function __construct(private PdfService $pdf,private PdfProfiles $profiles,private WikiLibrary $library,private WikiPrincipal $principals,private WikiOperations $operations,private WikiStore $store,private DocumentSchema $schema){}
    private function dir(string $id,bool $create=false): string
    {
        if(!Str::isUuid($id))throw new PdfException('plan-invalid',404);$base=storage_path('app/private/myvue/wiki/operations');
        if($create&&!is_dir($base))mkdir($base,0700,true);$dir=$base.'/'.$id;if(is_link($dir))throw new PdfException('plan-invalid');
        if($create&&!is_dir($dir))mkdir($dir,0700);return $dir;
    }
    private function actor(Authenticatable $user,bool $guide): array
    {
        if(!$guide)return $this->principals->identity($user)??throw new WikiException('identita-non-utilizzabile',403);
        if(app()->bound(\MyVueFramework\Groups\Contracts\GroupUsers::class)){$adapter=app(\MyVueFramework\Groups\Contracts\GroupUsers::class);$stored=$adapter->find((string)$user->getAuthIdentifier());if(!$stored||get_class($stored)!==get_class($user)||!$adapter->enabled($stored))throw new PdfException('access-denied',403);}
        return ['type'=>get_class($user),'key'=>(string)$user->getAuthIdentifier()];
    }
    private function write(array $p): void
    {
        $dir=$this->dir($p['id'],true);$json=json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$out=['payload'=>$p,'signature'=>hash_hmac('sha256',$json,(string)config('app.key'))];
        file_put_contents($dir.'/pdf-plan.tmp',json_encode($out,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),LOCK_EX);chmod($dir.'/pdf-plan.tmp',0600);rename($dir.'/pdf-plan.tmp',$dir.'/pdf-plan.json');
    }
    private function load(Authenticatable $user,string $id): array
    {
        $f=$this->dir($id).'/pdf-plan.json';if(!is_file($f))throw new PdfException('plan-invalid',404);$d=json_decode(file_get_contents($f),true,512,JSON_THROW_ON_ERROR);$p=$d['payload'];
        if(!hash_equals(hash_hmac('sha256',json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),(string)config('app.key')),$d['signature'])||$this->actor($user,$p['guide'])!==$p['actor'])throw new PdfException('plan-access-denied',403);
        if($p['expires_at']<time())throw new PdfException('plan-expired',410);return $p;
    }
    private function editorial(Authenticatable $user,array $editorial): array
    {
        $id=$editorial['profile']??config('myvue-pdf.default_profile','technical');$profile=$this->profiles->resolve($user,$id,$editorial['revision']??null);
        return ['profile_id'=>$id,'profile_revision'=>$profile['revision']??$profile['version'],'base'=>$profile['base_profile_id']??$id,'values'=>array_replace($profile['values'],$this->pdf->validateProfile(array_replace(config('myvue-pdf.default_overrides',[]),$editorial['overrides']??[])))];
    }
    public function plan(Authenticatable $user,string $book,array $selection,array $source=[],array $editorial=[]): array
    {
        if(!config('myvue-framework.pdf_render.enabled'))throw new PdfException('module-disabled',503);
        $guide=$book==='guide';if(!$guide){$b=$this->store->book($book);$d=json_decode($b->print_profile_json,true)['pdf']??[];$editorial=array_replace($d,$editorial,['overrides'=>array_replace($d['overrides']??[],$editorial['overrides']??[])]);}$actor=$this->actor($user,$guide);$profile=$this->editorial($user,$editorial);
        if($guide){
            if(!config('myvue-pdf.guide_export'))throw new PdfException('guide-export-disabled',403);
            $bundle=app(WikiGuide::class)->bundle();$positions=array_map(fn($p)=>(object)($p+['kind'=>'content']),$bundle['positions']);
            $selected=$this->library->selectPdfPositions($positions,$selection,fn()=>true,fn()=>true);$items=[];
            foreach($selected as $j){$n=$bundle['nodes'][$j->node_uuid];$items[]=['join'=>$j->uuid,'parent'=>$j->parent_uuid,'order'=>$j->sort_key??0,'node'=>$j->node_uuid,'revision'=>$this->schema->hash($n['content']),'title'=>$n['title'],'content'=>$n['content'],'draft'=>false,'origin'=>null];}
            $snapshot=['book'=>'guide','title'=>$bundle['book']['title'],'source'=>'published','items'=>$items,'assets'=>[],'draft_count'=>0,'guide_hash'=>hash('sha256',$this->schema->canonical($bundle))];
        }else $snapshot=$this->library->exportSnapshot($user,$book,$selection,$source);
        if($snapshot['draft_count']&&!isset($editorial['overrides']['watermark']))$profile['values']['watermark']='BOZZA';
        if($profile['values']['title']==='')$profile['values']['title']=$snapshot['title'];
        $key=$editorial['idempotency_key']??(string)Str::uuid();if(!Str::isUuid($key))throw new PdfException('idempotency-key-invalid');
        $op=null;if(!$guide)$op=$this->operations->begin($user,$book,'export',['format'=>'pdf','snapshot_sha256'=>hash('sha256',$this->schema->canonical($snapshot)),'editorial'=>$profile,'include_attachments'=>($editorial['include_attachments']??false)===true],$key);
        $id=$op?->uuid??(string)\Ramsey\Uuid\Uuid::uuid5(\Ramsey\Uuid\Uuid::NAMESPACE_URL,hash_hmac('sha256',json_encode([$actor,$key],JSON_THROW_ON_ERROR),(string)config('app.key')));
        if(is_file($this->dir($id).'/pdf-plan.json')){$old=$this->load($user,$id);if($this->schema->hash([$old['snapshot'],$old['editorial'],$old['include_attachments']])!==$this->schema->hash([$snapshot,$profile,($editorial['include_attachments']??false)===true]))throw new PdfException('operation-conflict',409);return $this->status($user,$id);}
        $plan=['id'=>$id,'guide'=>$guide,'actor'=>$actor,'provider'=>config('auth.guards.'.config('auth.defaults.guard').'.provider'),'snapshot'=>$snapshot,'editorial'=>$profile,'include_attachments'=>($editorial['include_attachments']??false)===true,'status'=>'planned','artifact'=>null,'annex'=>null,'created_at'=>time(),'expires_at'=>time()+(int)config('myvue-pdf.ttl_seconds',1800)];
        if(strlen($this->schema->canonical($snapshot))>(int)config('myvue-pdf.html_bytes',4194304))throw new PdfException('budget-exceeded',413);
        $this->write($plan);return $this->status($user,$id);
    }
    private function revalidate(Authenticatable $user,array $p): void
    {
        $this->actor($user,$p['guide']);$this->profiles->resolve($user,$p['editorial']['profile_id'],(string)$p['editorial']['profile_revision']);
        if($p['guide']){if(!config('myvue-pdf.guide_export')||!hash_equals($p['snapshot']['guide_hash'],hash('sha256',$this->schema->canonical(app(WikiGuide::class)->bundle()))))throw new PdfException('guide-changed',409);}
        else $this->library->authorizeExportSnapshot($user,$p['snapshot']);
    }
    public function status(Authenticatable $user,string $id): array
    {
        $p=$this->load($user,$id);$this->revalidate($user,$p);$a=$p['artifact']?$this->pdf->artifact($p['artifact']):null;
        return ['id'=>$id,'status'=>$p['status'],'source'=>$p['snapshot']['source'],'sections'=>count($p['snapshot']['items']),'draft_count'=>$p['snapshot']['draft_count'],'profile'=>$p['editorial']['values'],'artifact'=>$a?array_intersect_key($a,array_flip(['id','sha256','bytes','pages','expires_at'])):null,'annex'=>$p['annex']?['bytes'=>$p['annex']['bytes'],'warning'=>'Fascicolo separato: firme, annotazioni e segnalibri degli allegati non garantiti.']:null,'async_required'=>count($p['snapshot']['items'])>config('myvue-pdf.sync_sections',30)||strlen($this->schema->canonical($p['snapshot']))>config('myvue-pdf.sync_bytes',262144)];
    }
    public function generate(Authenticatable $user,string $id,bool $fromWorker=false): array
    {
        $p=$this->load($user,$id);$this->revalidate($user,$p);$status=$this->status($user,$id);
        if($p['status']==='completed')return $status;
        if(!$fromWorker&&$status['async_required']){
            $connection=config('myvue-pdf.queue.connection')?:config('queue.default');
            if(!config('myvue-pdf.queue.enabled')||config('queue.connections.'.$connection.'.driver')==='sync')throw new PdfException('queue-worker-required',422);
            $queueLock=fopen($this->dir($id).'/pdf.lock','c');if(!$queueLock||!flock($queueLock,LOCK_EX|LOCK_NB))throw new PdfException('operation-running',409);
            try{$p=$this->load($user,$id);if(in_array($p['status'],['queued','rendering','completed'],true))return $this->status($user,$id);if($p['status']!=='planned')throw new PdfException('new-plan-required',409);$p['status']='queued';$this->write($p);
                try{Queue::connection($connection)->push(new \MyVueFramework\Wiki\Jobs\WikiPdfJob($id,$p['guide'],$p['actor'],$p['provider']),null,config('myvue-pdf.queue.name','default'));}catch(\Throwable){$p['status']='uncertain';$this->write($p);throw new PdfException('queue-outcome-uncertain',503);}
                return $this->status($user,$id);
            }finally{fclose($queueLock);}
        }
        $dir=$this->dir($id);$lock=fopen($dir.'/pdf.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new PdfException('operation-running',409);
        $op=null;
        try{
            $p=$this->load($user,$id);if($p['status']==='completed')return $this->status($user,$id);if(in_array($p['status'],['failed','uncertain'],true))throw new PdfException('new-plan-required',409);
            $this->revalidate($user,$p);$p['status']='rendering';$this->write($p);
            if(!$p['guide']){$op=$this->store->table('operations')->where('uuid',$id)->first();if($op->state==='planned')$op=$this->operations->transition($op,'staging');}
            $resources=[];$pdfs=[];$staging=$dir.'/pdf-resources';if(!is_dir($staging))mkdir($staging,0700);
            foreach($p['snapshot']['assets'] as $asset){if(!in_array($asset['detected_mime'],['image/png','image/jpeg'],true)&&!($p['include_attachments']&&$asset['detected_mime']==='application/pdf'))continue;
                if(config('filesystems.disks.'.$asset['disk'].'.visibility')!=='private')throw new PdfException('private-storage-required',503);$path=$staging.'/'.$asset['uuid'];$input=Storage::disk($asset['disk'])->readStream($asset['object_key']);if(!is_resource($input))throw new PdfException('asset-unavailable');$out=fopen($path,'wb');try{stream_copy_to_stream($input,$out,(int)config('myvue-pdf.asset_bytes',10485760)+1);}finally{fclose($input);fclose($out);}if(!hash_equals($asset['sha256'],hash_file('sha256',$path)))throw new PdfException('asset-changed',409);
                if($asset['detected_mime']==='application/pdf')$pdfs[]=$path;else $resources[$asset['uuid']]=['path'=>$path,'sha256'=>$asset['sha256']];
            }
            $html=$this->project($p['snapshot']['items'],$resources);
            $a=$this->pdf->renderHtml($html,['profile'=>$p['editorial']['base'],'overrides'=>$p['editorial']['values'],'resources'=>$resources,'identity'=>$p['actor'],'idempotency_key'=>$id,'metadata'=>['source'=>$p['snapshot']['source'],'snapshot'=>hash('sha256',$this->schema->canonical($p['snapshot']))]]);
            $this->revalidate($user,$p);$p['artifact']=$a['id'];
            if($pdfs){$target=$dir.'/annex.pdf';app(\MyVueFramework\Pdf\PdfMerger::class)->unisciENumeraPdf($pdfs,$target);$p['annex']=['bytes'=>filesize($target),'sha256'=>hash_file('sha256',$target)];}
            if($op){if($op->state==='staging')$op=$this->operations->transition($op,'validated');if($op->state==='validated')$op=$this->operations->transition($op,'committed',[],['artifact'=>$a['id'],'sha256'=>$a['sha256']]);if($op->state==='committed')$this->operations->transition($op,'completed',[],['artifact'=>$a['id'],'sha256'=>$a['sha256']]);}
            $p['status']='completed';$this->write($p);foreach(glob($staging.'/*') as $f)unlink($f);rmdir($staging);return $this->status($user,$id);
        }catch(\Throwable $e){$p['status']='failed';$this->write($p);if($op&&in_array($op->state,['staging','validated'],true))try{$this->operations->transition($op,'failed');}catch(\Throwable){}throw $e;}
        finally{fclose($lock);}
    }
    private function project(array $items,array &$resources): string
    {
        $html='';$depths=[];foreach($items as $item){$e=fn($s)=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
                $body=$this->schema->html($item['content'],null,['anchor_prefix'=>'mywiki-join-'.$item['join'],'omit_leading_title'=>$item['title'],
                    'media_renderer'=>function($n)use($resources,$e){$a=$n['attrs'];$label=$e($a['caption']??$a['label']??$a['alt']??'Allegato');if($n['type']==='myWikiImage'&&!isset($resources[$a['asset_uuid']]))throw new PdfException('image-format-unsupported');return $n['type']==='myWikiImage'&&isset($resources[$a['asset_uuid']])?'<figure><img src="pdf-resource:'.$a['asset_uuid'].'" alt="'.$label.'"'.(isset($a['width'])?' width="'.(int)$a['width'].'"':'').'><figcaption>'.$label.'</figcaption></figure>':'<p>Allegato: '.$label.' (consultabile nell’applicativo di origine)</p>';},
                    'example_renderer'=>function($attrs)use(&$resources){return $this->example($attrs,$resources);}]);
                $level=min(6,($depths[$item['parent']]??0)+1);$depths[$item['join']]=$level;
                $html.='<section class="pdf-section" id="mywiki-join-'.$item['join'].'"><h'.$level.'>'.$e($item['title']).'</h'.$level.'>'.$body.'</section>';
            }
        // Un rimando fuori dalla selezione non è una destinazione PDF inesistente.
        // Mantiene etichetta e significato, dichiarando esplicitamente il confine dell'estratto.
        $dom=new \DOMDocument();$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$xpath=new \DOMXPath($dom);$targets=[];foreach($xpath->query('//*[@id]') as $node)$targets[$node->getAttribute('id')]=true;
        foreach($dom->getElementsByTagName('a') as $link){$href=$link->getAttribute('href');if(str_starts_with($href,'#')&&!isset($targets[rawurldecode(substr($href,1))])){$section=$link->parentNode;while($section instanceof \DOMElement&&$section->tagName!=='section')$section=$section->parentNode;$local=$section instanceof \DOMElement?$section->getAttribute('id').'-'.rawurldecode(substr($href,1)):'';if(isset($targets[$local])){$link->setAttribute('href','#'.$local);continue;}$link->removeAttribute('href');$link->appendChild($dom->createTextNode(' (sezione non inclusa nel PDF)'));}}
        $out='';foreach($dom->getElementsByTagName('body')->item(0)->childNodes as $node)$out.=$dom->saveHTML($node);return $out;
    }
    /** Fonte pubblica compilata, senza identità o tabelle Wiki. Nessun contenuto DB privato. */
    public function renderGuide(array $selection=[],array $editorial=[]): array
    {
        if(!config('myvue-pdf.guide_export'))throw new PdfException('guide-export-disabled',403);$bundle=app(WikiGuide::class)->bundle();$positions=array_map(fn($p)=>(object)($p+['kind'=>'content']),$bundle['positions']);$chosen=$this->library->selectPdfPositions($positions,$selection,fn()=>true,fn()=>true);$items=[];
        foreach($chosen as $j){$n=$bundle['nodes'][$j->node_uuid];$items[]=['join'=>$j->uuid,'parent'=>$j->parent_uuid,'title'=>$n['title'],'content'=>$n['content']];}
        $resources=[];$html=$this->project($items,$resources);return $this->pdf->renderHtml($html,['profile'=>$editorial['profile']??config('myvue-pdf.default_profile','technical'),'overrides'=>array_replace(['title'=>$bundle['book']['title']],config('myvue-pdf.default_overrides',[]),$editorial['overrides']??[]),'resources'=>$resources,'metadata'=>['source'=>'public-compiled-guide','guide_sha256'=>hash('sha256',$this->schema->canonical($bundle))]]);
    }
    public function download(Authenticatable $user,string $id,bool $download=false,bool $annex=false)
    {
        $p=$this->load($user,$id);$this->revalidate($user,$p);if($p['status']!=='completed')throw new PdfException('artifact-not-ready',409);
        if($annex){$this->pdf->artifact($p['artifact']);$f=$this->dir($id).'/annex.pdf';if(!$p['annex']||!is_file($f)||!hash_equals($p['annex']['sha256'],hash_file('sha256',$f)))throw new PdfException('artifact-invalid',404);return response()->file($f,['Cache-Control'=>'private, no-store'])->setContentDisposition('attachment','allegati.pdf');}
        return $this->pdf->response($p['artifact'],$download,'documento.pdf');
    }
    public function executeQueued(string $id,bool $guide,array $actor,?string $provider): void
    {
        try{$user=$guide?Auth::createUserProvider($provider)?->retrieveById($actor['key']):$this->principals->resolve($actor['type'],$actor['key']);if(!$user)throw new PdfException('actor-unavailable',403);$this->generate($user,$id,true);}catch(\Throwable $e){$this->failQueued($id,$actor);throw $e;}
    }
    /** Solo bookkeeping del Job nativo: mai concessione di diritti o consegna di contenuti. */
    public function failQueued(string $id,array $actor): void
    {
        $h=null;try{$dir=$this->dir($id);$f=$dir.'/pdf-plan.json';if(!is_file($f))return;$h=fopen($dir.'/pdf.lock','c');if(!$h||!flock($h,LOCK_EX|LOCK_NB))return;$d=json_decode(file_get_contents($f),true);$p=$d['payload']??null;if(!$p||$p['actor']!==$actor||!hash_equals(hash_hmac('sha256',json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),(string)config('app.key')),$d['signature']??''))return;if(in_array($p['status'],['queued','rendering'],true)){$p['status']='failed';$this->write($p);if(!$p['guide']){$op=$this->store->table('operations')->where('uuid',$id)->first();if($op&&in_array($op->state,['planned','staging','validated'],true))$this->operations->transition($op,'failed');}}}catch(\Throwable){}finally{if(is_resource($h))fclose($h);}
    }
    public function reconcile(Authenticatable $user,string $id): bool
    {
        $p=$this->load($user,$id);$this->revalidate($user,$p);$op=$this->store->table('operations')->where('uuid',$id)->first();$r=json_decode($op->result_json??'{}',true);$a=$this->pdf->artifact($r['artifact']??'');if(!hash_equals($r['sha256']??'',$a['sha256']))return false;
        $p['artifact']=$a['id'];$p['status']='completed';$this->write($p);return true;
    }
    public function cleanup(): int
    {
        $base=storage_path('app/private/myvue/wiki/operations');$n=0;
        foreach(glob($base.'/*/pdf-plan.json') as $f){$d=json_decode(file_get_contents($f),true);$p=$d['payload']??null;if(!$p||($p['expires_at']??PHP_INT_MAX)>=time()||!hash_equals(hash_hmac('sha256',json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),(string)config('app.key')),$d['signature']??''))continue;
            $dir=$this->dir($p['id']);$h=fopen($dir.'/pdf.lock','c');if(!$h||!flock($h,LOCK_EX|LOCK_NB)){if($h)fclose($h);continue;}try{foreach(glob($dir.'/pdf-resources/*') as $r)if(is_file($r)||is_link($r))unlink($r);if(is_dir($dir.'/pdf-resources'))rmdir($dir.'/pdf-resources');foreach(['annex.pdf','pdf-plan.tmp','pdf-plan.json'] as $name)if(is_file($dir.'/'.$name))unlink($dir.'/'.$name);$n++;}finally{fclose($h);}}
        return $n;
    }
    private function example(array $attrs,array &$resources): string
    {
        $root=dirname(__DIR__,2).'/documentation/Wiki/pdf-examples';$file=$root.'/manifest.json';$e=fn($v)=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        if(!is_file($file))throw new PdfException('example-static-not-built',503);$manifest=$this->exampleManifest??json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);$key=$attrs['example_key'];$entry=null;
        foreach($this->exampleManifest===null?($manifest['sources']??[]):[] as $relative=>$expected){if(!preg_match('~^(resources/(js|css)/|documentation/Wiki/((examples|contracts)\.json|pdf-capture-entry\.js|pdf-fixtures/technical-sample\.(pdf|json))$)~',$relative)||str_contains($relative,'..'))throw new PdfException('example-static-invalid');$source=dirname(__DIR__,2).'/'.$relative;if(!is_file($source)||!hash_equals($expected,hash_file('sha256',$source)))throw new PdfException('example-static-stale',503);}
        $this->exampleManifest=$manifest;
        foreach($manifest['examples'][$key]??[] as $state)if($this->schema->canonical($attrs['props']??[])===$this->schema->canonical($state['props']??[])){$entry=$state;break;}
        if(!$entry)throw new PdfException('example-state-not-captured');
        if(($entry['representation']??'image')==='code')return '<p>'.$e($entry['caption']).'</p><pre><code>'.$e($entry['code']).'</code></pre>'.(!empty($entry['result'])?'<p>Risultato della fixture documentale:</p><pre>'.$e($entry['result']).'</pre>':'');
        if(!preg_match('/^[a-f0-9]{24}\.png$/D',$entry['file']??''))throw new PdfException('example-static-invalid');$png=$root.'/'.$entry['file'];if(!is_file($png)||!hash_equals($entry['sha256'],hash_file('sha256',$png)))throw new PdfException('example-static-invalid');$id='example-'.substr(hash('sha256',$key.$this->schema->canonical($attrs['props']??[])),0,24);$resources[$id]=['path'=>$png,'sha256'=>$entry['sha256']];
        return '<figure><img src="pdf-resource:'.$id.'"><figcaption>'.$e($entry['caption']).'</figcaption></figure><pre><code>'.$e($entry['code']).'</code></pre>';
    }
}
