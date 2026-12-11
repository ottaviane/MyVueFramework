<?php
/** File: src/Pdf/PdfService.php — 0.2.1 — 2026-12-11.
 * PDF First: servizio Laravel senza DB/auth/MyWiki, artefatti privati e renderer confinato.
 * API/profili/limiti/consenso runtime: PDF_API.md. Nessun fallback permissivo.
 */
namespace MyVueFramework\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
final class PdfService
{
    public function catalog(): array {return json_decode(file_get_contents(dirname(__DIR__,2).'/resources/pdf/profiles.json'),true,512,JSON_THROW_ON_ERROR);}
    public function validateProfile(array $values): array
    {
        $fields=$this->catalog()['fields'];if(array_diff(array_keys($values),array_keys($fields)))throw new PdfException('profile-invalid');
        foreach($values as $k=>$v){$f=$fields[$k];$ok=match($f['type']){
            'boolean'=>is_bool($v),'enum'=>in_array($v,$f['values'],true),
            'number'=>is_numeric($v)&&!is_bool($v)&&is_finite((float)$v)&&$v>=$f['min']&&$v<=$f['max']&&(!($f['integer']??false)||floor((float)$v)==$v),
            'string'=>is_string($v)&&mb_strlen($v)<=$f['max']&&!preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/',$v),default=>false};if(!$ok)throw new PdfException('profile-invalid');if($f['type']==='number')$values[$k]=($f['integer']??false)?(int)$v:(float)$v;if(in_array($k,['header','footer'],true)&&preg_match('/\{(?!title\}|subtitle\}|author\}|date\}|version\})[^}]*\}/',$v))throw new PdfException('profile-invalid');}
        return $values;
    }
    public function profile(string $id='technical',array $overrides=[]): array
    {
        $p=$this->catalog()['profiles'][$id]??throw new PdfException('profile-invalid');
        return array_replace($p['values'],$this->validateProfile($overrides));
    }
    private function cfg(string $key,mixed $default=null): mixed {return config('myvue-pdf.'.$key,$default);}
    private function root(): string
    {
        $root=$this->cfg('root')??storage_path('app/private/myvue/pdf');
        if(!is_string($root)||!str_starts_with($root,'/')||is_link($root))throw new PdfException('storage-invalid',503);
        if(!is_dir($root)&&!mkdir($root,0700,true)&&!is_dir($root))throw new PdfException('storage-unavailable',503);
        $resolved=realpath($root)?:throw new PdfException('storage-unavailable',503);
        $public=[public_path(),storage_path('app/public')];foreach(config('filesystems.disks',[]) as $disk)if(($disk['visibility']??null)==='public'&&is_string($disk['root']??null))$public[]=$disk['root'];
        foreach($public as $path){$path=rtrim(realpath($path)?:$path,'/');if($resolved===$path||str_starts_with($resolved,$path.'/'))throw new PdfException('private-storage-required',503);}return $resolved;
    }
    public function runtime(): array
    {
        $launcher=$this->cfg('launcher');if(!is_string($launcher)||$launcher==='')throw new PdfException('trusted-launcher-required',503);
        $runtime=$this->cfg('runtime');$bwrap=$this->cfg('bubblewrap');
        if(PHP_OS_FAMILY!=='Linux'||!class_exists(Process::class)||!is_string($runtime)||!str_starts_with($runtime,'/')||!is_dir($runtime)||!is_string($bwrap)||!str_starts_with($bwrap,'/')||!is_executable($bwrap)||!is_executable($runtime.'/bin/python'))throw new PdfException('renderer-unavailable',503);
        if($this->cfg('shared')&&is_writable($runtime))throw new PdfException('shared-runtime-must-be-readonly',503);
        if($this->cfg('shared'))foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($runtime,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::SELF_FIRST) as $entry)if(is_writable($entry->getPathname()))throw new PdfException('shared-runtime-must-be-readonly',503);
        if($this->cfg('shared')&&!$this->cfg('shared_pool'))throw new PdfException('shared-pool-required',503);
        $launcher=$this->cfg('launcher');
        if($launcher!==null){
            if(!is_string($launcher)||!str_starts_with($launcher,'/')||!is_file($launcher)||is_link($launcher)||!is_executable($launcher)||(fileperms($launcher)&06000)!==0)throw new PdfException('trusted-launcher-unavailable',503);
            for($p=$launcher;;$p=dirname($p)){if(is_link($p)||fileowner($p)!==0||(fileperms($p)&0022)!==0)throw new PdfException('trusted-launcher-permissions',503);if($p==='/')break;}
        }
        return ['runtime'=>realpath($runtime),'bubblewrap'=>$bwrap,'launcher'=>$launcher];
    }
    private function lock(string $path,int $slots=1): mixed
    {
        for($i=0;$i<max(1,$slots);$i++){
            $file=$path.'.'.$i;if(is_link($file))throw new PdfException('storage-invalid');
            $h=fopen($file,'c');if($h&&flock($h,LOCK_EX|LOCK_NB))return $h;if($h)fclose($h);
        }
        throw new PdfException('concurrency-limit',429);
    }
    private function remove(string $path): void
    {
        if(is_link($path)||is_file($path)){unlink($path);return;}
        if(!is_dir($path))return;foreach(new \FilesystemIterator($path) as $p)$this->remove($p->getPathname());rmdir($path);
    }
    private function atomic(string $file,array $data): void
    {file_put_contents($file.'.tmp',json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),LOCK_EX);chmod($file.'.tmp',0600);rename($file.'.tmp',$file);}
    private function key(): string {return (string)config('app.key')?:throw new PdfException('application-key-required',503);}
    public function artifact(string $id,bool $expired=false): array
    {
        if(!Str::isUuid($id))throw new PdfException('artifact-invalid',404);
        $dir=$this->root().'/'.$id;if(is_link($dir)||!is_file($dir.'/receipt.json'))throw new PdfException('artifact-invalid',404);
        $a=json_decode(file_get_contents($dir.'/receipt.json'),true,512,JSON_THROW_ON_ERROR);$sig=$a['signature']??'';unset($a['signature']);
        if(!hash_equals(hash_hmac('sha256',json_encode($a,JSON_THROW_ON_ERROR),$this->key()),$sig))throw new PdfException('artifact-invalid',404);
        if(!$expired&&$a['expires_at']<time())throw new PdfException('artifact-expired',410);
        if(!is_file($dir.'/artifact.pdf')||is_link($dir.'/artifact.pdf')||!hash_equals($a['sha256'],hash_file('sha256',$dir.'/artifact.pdf')))throw new PdfException('artifact-invalid',404);
        return $a;
    }
    /** Il chiamante applica la propria Policy immediatamente prima di questa risposta. */
    public function response(string $id,bool $download=false,string $filename='documento.pdf')
    {
        $this->artifact($id);$filename=preg_replace('/[^\pL\pN ._-]/u','_',basename($filename));
        return response()->file($this->root().'/'.$id.'/artifact.pdf',['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'])->setContentDisposition($download?'attachment':'inline',$filename,'documento.pdf');
    }
    public function release(array $artifact): void
    {$id=$artifact['id']??'';$this->artifact($id,true);$h=$this->lock($this->root().'/lock-'.$id);try{$this->remove($this->root().'/'.$id);}finally{fclose($h);}}
    public function cleanup(): int
    {
        $n=0;foreach(glob($this->root().'/*/receipt.json') as $f){$a=json_decode(file_get_contents($f),true);if(($a['expires_at']??PHP_INT_MAX)<time())try{$this->release(['id'=>basename(dirname($f))]);$n++;}catch(PdfException){}}
        foreach(glob($this->root().'/*',GLOB_ONLYDIR) as $dir){$id=basename($dir);if(!Str::isUuid($id)||is_link($dir)||is_file($dir.'/receipt.json')||filemtime($dir)+max((int)$this->cfg('ttl_seconds',1800),(int)$this->cfg('timeout',45)*2)>=time())continue;$stamp=is_file($dir.'/staging.json')?json_decode(file_get_contents($dir.'/staging.json'),true):null;if(!$stamp||!hash_equals(hash_hmac('sha256',$id.'|'.($stamp['created_at']??''),$this->key()),$stamp['signature']??''))continue;try{$h=$this->lock($this->root().'/lock-'.$id);}catch(PdfException){continue;}try{$this->remove($dir);if(is_file($this->root().'/reserve-'.$id))unlink($this->root().'/reserve-'.$id);$n++;}finally{fclose($h);}}
        foreach(glob($this->root().'/reserve-*') as $f){$id=substr(basename($f),8);if(!Str::isUuid($id)||filemtime($f)+max(120,(int)$this->cfg('timeout',45)*2)>=time())continue;try{$h=$this->lock($this->root().'/lock-'.$id);}catch(PdfException){continue;}try{unlink($f);}finally{fclose($h);}}
        return $n;
    }
    public function renderView(string $registeredView,array $data=[],array $options=[]): array
    {$view=$this->cfg('views',[])[$registeredView]??throw new PdfException('view-not-registered');return $this->renderHtml(view($view,$data)->render(),$options);}
    public function renderHtml(string $trustedHtml,array $options=[]): array
    {
        if(!config('myvue-framework.pdf_render.enabled',false))throw new PdfException('module-disabled',503);
        if(array_diff(array_keys($options),['profile','overrides','resources','identity','idempotency_key','metadata']))throw new PdfException('options-invalid');
        $runtime=$this->runtime();if(strlen($trustedHtml)>$this->cfg('html_bytes',4194304))throw new PdfException('html-budget',413);
        $p=$this->profile($options['profile']??'technical',$options['overrides']??[]);
        $resources=$options['resources']??[];if($p['logo']!==''&&!isset($this->cfg('logos',[])[$p['logo']]))throw new PdfException('logo-not-registered');if($p['logo']!==''&&isset($this->cfg('logos',[])[$p['logo']]))$resources[$p['logo']]=$this->cfg('logos',[])[$p['logo']];$fonts=$this->cfg('fonts',[]);
        foreach(['sans','sans-bold','serif','mono'] as $name)if(!isset($fonts[$name]))throw new PdfException('font-not-configured',503);
        $total=0;$map=[];
        foreach(array_merge($resources,array_combine(array_map(fn($k)=>'font-'.$k,array_keys($fonts)),array_values($fonts))) as $id=>$r){
            if(!is_string($id)||!preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$id)||!is_array($r)||!is_string($r['path']??null)||is_link($r['path'])||!is_file($r['path']))throw new PdfException('resource-invalid');
            $path=realpath($r['path']);$size=filesize($path);$hash=hash_file('sha256',$path);if(isset($r['sha256'])&&!hash_equals($r['sha256'],$hash))throw new PdfException('resource-changed',409);
            $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path);$font=str_starts_with($id,'font-');
            if(!$font&&!in_array($mime,['image/png','image/jpeg'],true))throw new PdfException('resource-mime');
            if($font&&!in_array($mime,['font/ttf','application/x-font-ttf','application/x-font-sfnt','font/sfnt','application/font-sfnt'],true))throw new PdfException('font-invalid');
            if(!$font){$im=@getimagesize($path);if(!$im||$im[0]*$im[1]>$this->cfg('image_pixels',16000000))throw new PdfException('image-budget',413);}
            $total+=$size;if($size>$this->cfg('asset_bytes',10485760)||$total>$this->cfg('resource_bytes',33554432))throw new PdfException('resource-budget',413);
            $map[$id]=['path'=>$path,'sha256'=>$hash,'bytes'=>$size,'mime'=>$mime,'filename'=>$hash.($font?'.ttf':($mime==='image/png'?'.png':'.jpg'))];
        }
        $hash=hash('sha256',json_encode([$trustedHtml,$p,array_map(fn($r)=>$r['sha256'],$map),$options['identity']??null,$options['metadata']??[]],JSON_THROW_ON_ERROR));
        $root=$this->root();$key=$options['idempotency_key']??null;
        if($key!==null&&(!is_string($key)||!Str::isUuid($key)))throw new PdfException('idempotency-key-invalid');
        $id=$key??(string)Str::uuid();$lock=$this->lock($root.'/lock-'.$id);$slot=null;$pool=null;$created=false;$dir=$root.'/'.$id;
        try{
            if(is_file($dir.'/receipt.json')){$a=$this->artifact($id);if(!hash_equals($hash,$a['input_hash']))throw new PdfException('operation-conflict',409);return $a;}
            $quota=$this->lock($root.'/quota');try{$used=0;foreach(glob($root.'/*/artifact.pdf') as $f)$used+=filesize($f);foreach(glob($root.'/reserve-*') as $f)$used+=(int)file_get_contents($f);if($used+($this->cfg('pdf_bytes',33554432)+$this->cfg('html_bytes',4194304)+$this->cfg('resource_bytes',33554432))>$this->cfg('quota_bytes',268435456))throw new PdfException('artifact-quota',429);file_put_contents($root.'/reserve-'.$id,(string)($this->cfg('pdf_bytes',33554432)+$this->cfg('html_bytes',4194304)+$this->cfg('resource_bytes',33554432)));}finally{fclose($quota);} 
            $slot=$this->lock($root.'/renderer-slot',(int)$this->cfg('concurrency',1));
            if($this->cfg('shared')){
                $shared=$this->cfg('shared_pool');if(!is_string($shared)||!str_starts_with($shared,'/')||!is_dir($shared)||is_link($shared))throw new PdfException('shared-pool-required',503);
                $pool=$this->lock($shared.'/renderer-slot',(int)$this->cfg('shared_slots',1));
            }
            if(file_exists($dir))throw new PdfException('operation-incomplete',409);
            mkdir($dir,0700);$created=true;$stamp=['id'=>$id,'created_at'=>time()];$stamp['signature']=hash_hmac('sha256',$id.'|'.$stamp['created_at'],$this->key());$this->atomic($dir.'/staging.json',$stamp);foreach(['resources','cache','home'] as $d)mkdir($dir.'/'.$d,0700);
            $manifest=[];foreach($map as $rid=>$r){copy($r['path'],$dir.'/resources/'.$r['filename']);if(!hash_equals($r['sha256'],hash_file('sha256',$dir.'/resources/'.$r['filename'])))throw new PdfException('resource-changed',409);$manifest[$rid]=array_diff_key($r,['path'=>true]);}
            $resourceUrl=function($value)use($manifest){if(!str_starts_with($value,'pdf-resource:'))return $value;$rid=substr($value,13);if(!isset($manifest[$rid]))throw new PdfException('resource-missing');return 'file:///job/resources/'.$manifest[$rid]['filename'];};
            // Solo attributi URI e url() CSS: il codice documentale escapato resta testo.
            $dom=new \DOMDocument();$dom->loadHTML('<?xml encoding="utf-8" ?>'.$trustedHtml,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
            foreach($dom->getElementsByTagName('*') as $node){foreach(['src','href','poster','data','xlink:href'] as $attr)if($node->hasAttribute($attr))$node->setAttribute($attr,$resourceUrl($node->getAttribute($attr)));if($node->hasAttribute('style'))$node->setAttribute('style',preg_replace_callback('~url\([\x22\x27]?(pdf-resource:[A-Za-z0-9_-]+)[\x22\x27]?\)~',fn($m)=>'url('.$resourceUrl($m[1]).')',$node->getAttribute('style')));}
            $trustedHtml=$dom->saveHTML();
            $html=$this->document($trustedHtml,$p,$manifest);file_put_contents($dir.'/input.html',$html);chmod($dir.'/input.html',0600);
            $this->atomic($dir.'/manifest.json',['resources'=>$manifest,'limits'=>['cpu'=>(int)$this->cfg('cpu_seconds',40),'memory'=>(int)$this->cfg('address_space_mib',768)*1048576,'output'=>(int)$this->cfg('pdf_bytes',33554432),'pixels'=>(int)$this->cfg('image_pixels',16000000)]]);
            file_put_contents($dir.'/fonts.conf','<?xml version="1.0"?><fontconfig><dir>/job/resources</dir><cachedir>/job/cache</cachedir></fontconfig>');
            $args=[$runtime['launcher'],'--render',$id];$process=new Process($args,$dir,array_fill_keys(array_keys(getenv()),false));$process->setTimeout((float)$this->cfg('timeout',45));
            $renderStarted=hrtime(true);try{$process->run();}catch(\Symfony\Component\Process\Exception\ProcessTimedOutException){$process->stop(.1,9);throw new PdfException('render-timeout',504);}
            if(!$process->isSuccessful()||!is_file($dir.'/artifact.pdf')||filesize($dir.'/artifact.pdf')<100||filesize($dir.'/artifact.pdf')>$this->cfg('pdf_bytes',33554432)||file_get_contents($dir.'/artifact.pdf',false,null,0,5)!=='%PDF-')throw new PdfException(trim($process->getErrorOutput())==='internal-link-unresolved'?'internal-link-unresolved':'render-failed',503);
            $result=json_decode(file_get_contents($dir.'/result.json'),true,512,JSON_THROW_ON_ERROR);if(($result['version']??null)!=='70.0'||!is_int($result['pages']??null)||$result['pages']<1)throw new PdfException('artifact-invalid',503);
            $a=['id'=>$id,'mime'=>'application/pdf','bytes'=>filesize($dir.'/artifact.pdf'),'sha256'=>hash_file('sha256',$dir.'/artifact.pdf'),'input_hash'=>$hash,'pages'=>$result['pages'],'engine'=>'weasyprint','engine_version'=>'70.0','metrics'=>['render_seconds'=>(hrtime(true)-$renderStarted)/1e9,'worker_peak_kib'=>$result['rss_kib']??null],'profile'=>$p,'metadata'=>$options['metadata']??[],'created_at'=>time(),'expires_at'=>time()+(int)$this->cfg('ttl_seconds',1800)];
            $receipt=$a;$receipt['signature']=hash_hmac('sha256',json_encode($a,JSON_THROW_ON_ERROR),$this->key());$this->atomic($dir.'/receipt.json',$receipt);
            foreach(['resources','cache','home'] as $d)$this->remove($dir.'/'.$d);foreach(['input.html','manifest.json','fonts.conf','result.json'] as $f)if(is_file($dir.'/'.$f))unlink($dir.'/'.$f);
            return $a;
        }catch(\Throwable $e){if($created&&is_dir($dir)&&!is_file($dir.'/receipt.json'))$this->remove($dir);throw $e instanceof PdfException?$e:new PdfException('render-failed',503);}
        finally{if(is_file($root.'/reserve-'.$id))unlink($root.'/reserve-'.$id);foreach([$pool,$slot,$lock] as $h)if(is_resource($h))fclose($h);}
    }
    public function inspect(bool $selfCheck=false): array
    {
        $issues=[];$version=null;$deployment=['mode'=>$this->cfg('launcher')?'trusted-launcher':'unconfigured','verified'=>false];
        try{$r=$this->runtime();$files=glob($r['runtime'].'/lib/python*/site-packages/weasyprint-*.dist-info/METADATA');if(count($files)!==1||!preg_match('/^Version: (.+)$/m',file_get_contents($files[0]),$m)||trim($m[1])!=='70.0')$issues[]='Runtime WeasyPrint 70.0 non verificato';else $version='70.0';}catch(PdfException $e){$issues[]=$e->reason;}
        if($this->cfg('launcher')&&!$issues){try{$probe=new Process([$r['launcher'],'--check'],null,array_fill_keys(array_keys(getenv()),false));$probe->setTimeout(10);$probe->run();$d=json_decode($probe->getOutput(),true);if(!$probe->isSuccessful()||!is_array($d)||($d['ready']??false)!==true||!hash_equals(hash_file('sha256',dirname(__DIR__,2).'/resources/pdf/runtime/render.py'),$d['renderer_sha256']??'')||!hash_equals(hash_file('sha256',dirname(__DIR__,2).'/resources/pdf/deployment/launcher.py'),$d['launcher_sha256']??''))throw new PdfException('trusted-launcher-check-required');$deployment=array_replace($deployment,$d,['verified'=>true]);}catch(\Throwable){$issues[]='Lanciatore non verificato nel contesto corrente: usare identità/profilo del servizio dedicato.';}}
        elseif(!$this->cfg('launcher'))$deployment['warning']='Generazione disabilitata: è obbligatorio predisporre il lanciatore fidato e il runtime qualificato.';
        foreach(['sans','sans-bold','serif','mono'] as $name){$f=$this->cfg('fonts',[])[$name]??null;if(!is_array($f)||!is_file($f['path']??''))$issues[]='Font registrato mancante: '.$name;}
        $check=null;
        if($selfCheck&&!$issues){try{$a=$this->renderHtml('<h1>Verifica PDF</h1><p>Unicode: È Ω Я</p>',['overrides'=>['title'=>'Verifica PDF','cover'=>false,'toc'=>false]]);$check=['pages'=>$a['pages'],'sha256'=>$a['sha256']];$this->release($a);}catch(PdfException $e){$issues[]=$e->reason;}}
        return ['ready'=>!$issues,'version'=>$version,'issues'=>array_values(array_unique($issues)),'checks'=>$selfCheck?'generazione confinata effettiva':'metadati statici; native e sandbox effettive richiedono self-check','self_check'=>$check,'deployment'=>$deployment,'profiles'=>app(PdfProfiles::class)->ready(),'queue_configured'=>(bool)$this->cfg('queue.enabled',false),'shared_pool_configured'=>(bool)$this->cfg('shared_pool')];
    }
    private function document(string $body,array $p,array $resources): string
    {
        $e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $dom=new \DOMDocument();$dom->loadHTML('<?xml encoding="utf-8" ?>'.$body,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        $toc='';$index=0;
        foreach((new \DOMXPath($dom))->query('//h1|//h2|//h3|//h4|//h5|//h6') as $h){
            $level=(int)substr($h->tagName,1);if(!$h->hasAttribute('id'))$h->setAttribute('id','pdf-heading-'.++$index);
            if($level<=$p['toc_depth'])$toc.='<p class="toc-level-'.$level.'"><a href="#'.$e($h->getAttribute('id')).'">'.$e($h->textContent).'</a></p>';
        }
        // Header righe dichiarate: struttura semantica, nessuna stima/suddivisione delle altezze.
        foreach($dom->getElementsByTagName('table') as $table){$row=null;foreach($table->childNodes as $child)if($child instanceof \DOMElement&&$child->tagName==='tr'){$row=$child;break;}
            if($row){$cells=iterator_to_array($row->childNodes);$all=true;$count=0;foreach($cells as $c)if($c instanceof \DOMElement){$count++;if($c->tagName!=='th')$all=false;}if($all&&$count){$head=$dom->createElement('thead');$table->insertBefore($head,$row);$head->appendChild($row);}}
        }
        $inner=$dom->getElementsByTagName('body')->item(0);$body='';if($inner)foreach($inner->childNodes as $node)$body.=$dom->saveHTML($node);
        $font=fn($id)=>'file:///job/resources/'.$resources['font-'.$id]['filename'];
        $faces='';foreach(['sans'=>'PdfSans','sans-bold'=>'PdfSans','serif'=>'PdfSerif','mono'=>'PdfMono'] as $id=>$name)$faces.='@font-face{font-family:'.$name.';font-weight:'.($id==='sans-bold'?'bold':'normal').';src:url("'.$font($id).'")}';
        $header=$e(strtr($p['header'],array_combine(array_map(fn($k)=>'{'.$k.'}',['title','subtitle','author','date','version']),array_map(fn($k)=>$p[$k],['title','subtitle','author','date','version']))));
        $footer=$e(strtr($p['footer'],['{subtitle}'=>$p['subtitle'],'{title}'=>$p['title'],'{author}'=>$p['author'],'{date}'=>$p['date'],'{version}'=>$p['version']]));
        $number=$p['page_numbers']?'"Pagina " counter(page) " di " counter(pages)':'none';
        $css=$faces.'@page{size:'.$p['paper'].' '.$p['orientation'].';margin:'.$p['margin_top'].'mm '.$p['margin_right'].'mm '.$p['margin_bottom'].'mm '.$p['margin_left'].'mm;@top-left{content:element(pdfheader)}@bottom-left{content:element(pdffooter)}@bottom-right{content:'.$number.';font:8pt PdfSans}}';
        if($p['cover'])$css.='@page:first{@top-left{content:none}@bottom-left{content:none}'.(!$p['cover_number']?'@bottom-right{content:none}':'').'}';
        $css.='body{margin:0;color:#20242a;font:'.$p['font_size'].'pt '.($p['font']==='serif'?'PdfSerif':'PdfSans').';line-height:'.$p['line_height'].'}h1{font-size:'.($p['font_size']*$p['heading_scale']).'pt}h2{font-size:'.($p['font_size']*1.25).'pt}h1,h2,h3,h4,h5,h6{break-after:avoid}.pdf-cover,.pdf-toc{break-after:page}.pdf-cover h1,.pdf-toc h1{bookmark-level:none}.pdf-toc a::after{content:leader(".") target-counter(attr(href),page)}header{position:running(pdfheader);font:8pt PdfSans}footer{position:running(pdffooter);font:8pt PdfSans}table{width:100%;border-collapse:collapse;font-size:.9em}td,th{border:1px solid #777;padding:4px}thead{display:table-header-group}img{max-width:100%;height:auto}pre{font:9pt PdfMono;white-space:pre-wrap;overflow-wrap:break-word;background:#f2f2f2;padding:8px}pre code{font:inherit}p{orphans:3;widows:3}.wiki-page-break{break-before:page}.pdf-section{'.($p['chapter_break']?'break-before:page;':'').'}';
        $css.='.pdf-cover{padding-top:32mm}.pdf-cover h1{font-size:30pt;line-height:1.15;margin:0 0 12mm}.pdf-cover p{font-size:12pt;line-height:1.6;margin:4mm 0}.pdf-cover p:first-of-type{font-size:15pt}.pdf-toc p{margin:2.5mm 0;line-height:1.25}.pdf-toc a{color:inherit;text-decoration:none}.toc-level-1{font-size:12pt;font-weight:bold;margin-top:5mm!important}.toc-level-2{font-size:10pt;padding-left:5mm}.toc-level-3{font-size:9pt;padding-left:10mm}.toc-level-4,.toc-level-5,.toc-level-6{font-size:9pt;padding-left:15mm}h2,h3,h4{line-height:1.25;margin-top:1.1em;margin-bottom:.45em}h1{line-height:1.2;margin-bottom:.7em}table{margin:.8em 0;table-layout:fixed}td,th{overflow-wrap:anywhere}td code,th code{white-space:normal;overflow-wrap:anywhere}th{background:#f1f3f5}td p,th p{margin:.25em 0}pre{margin:1em 0;tab-size:4}figure{margin:1em 0;break-inside:avoid}figcaption{font:9pt PdfSans;line-height:1.3;margin-top:3mm}a{color:inherit;text-decoration:underline}';
        if($p['chapter_numbers'])$css.='body{counter-reset:chapter}.pdf-section>h1::before{counter-increment:chapter;content:counter(chapter) ". "}';
        $water='';if($p['watermark']!==''){$water='<div class="pdf-watermark">'.$e($p['watermark']).'</div>';$css.='.pdf-watermark{position:fixed;top:40%;left:10%;transform:rotate(-30deg);font:64pt PdfSans;color:rgba(30,30,30,.12);z-index:-1}';}
        $cover='';if($p['cover']){if($p['logo']!==''&&!isset($resources[$p['logo']]))throw new PdfException('logo-not-registered');$cover='<div class="pdf-cover">'.($p['logo']!==''?'<img style="max-width:60mm" src="file:///job/resources/'.$resources[$p['logo']]['filename'].'">':'').'<h1>'.$e($p['title']).'</h1><p>'.$e($p['subtitle']).'</p><p>'.$e($p['author']).'</p><p>'.$e($p['date']).' '.$e($p['version']).'</p></div>';}
        return '<!doctype html><html><head><meta charset="utf-8"><title>'.$e($p['title']).'</title><meta name="author" content="'.$e($p['author']).'"><style>'.$css.'</style></head><body><header>'.$header.'</header><footer>'.$footer.'</footer>'.$water.$cover.($p['toc']?'<div class="pdf-toc"><h1>Indice</h1>'.$toc.'</div>':'').$body.'</body></html>';
    }
}
