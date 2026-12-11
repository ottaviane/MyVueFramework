<?php
/** File: src/Routes/RouteWorkspace.php — Versione 0.3.0 — 2026-12-08.
 * Servizi condivisi CLI/HTTP: catalogo, piani firmati, acquisizione esplicita, backup/hash/lock/journal.
 * Sorgenti solo da CLI autorizzata, mai FPM; PHP nativo resta autorità. API: ROUTES_API.md.
 */
namespace MyVueFramework\Routes;

use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Services\Installer\SafeFileWriter;

final class RouteWorkspace
{
    private const DIRECTORY='storage/app/myvue-framework/routes';
    public function __construct(private RouteSource $source,private RouteCatalog $catalog,private SafeFileWriter $files,private GroupsService $groups) {}

    public function authorize(?Authenticatable $actor): void
    {
        abort_unless(config('myvue-framework.routes.enabled'),404);
        $this->groups->authorize($actor,'developer');
    }

    public function writable(bool $console=false): void
    {
        if(!app()->environment(['local','development','testing']) || !config('myvue-framework.routes.write_enabled') || ($console && (PHP_SAPI!=='cli' || !app()->runningInConsole() || !config('myvue-framework.groups.console_writes')))) abort(403,'Scritture MyRoutes disabilitate: occorrono ambiente di sviluppo e consenso HOST esplicito; applicazione solo da console.');
    }

    private function key(): string
    {
        $key=config('app.key'); if(!is_string($key)||strlen($key)<16) throw new \RuntimeException('APP_KEY HOST necessaria per firmare piani e journal.'); return $key;
    }
    private function read(string $name,array $default=[]): array
    {
        $path=$this->files->path(self::DIRECTORY.'/'.$name.'.json'); if(!is_file($path))return $default;
        if(filesize($path)>16777216)throw new \RuntimeException('Journal oltre il limite.');
        $envelope=json_decode(file_get_contents($path),true,64,JSON_THROW_ON_ERROR);
        if(!isset($envelope['data'],$envelope['signature'])||!hash_equals(hash_hmac('sha256',json_encode($envelope['data'],JSON_THROW_ON_ERROR),$this->key()),$envelope['signature']))throw new \RuntimeException('Firma piano/journal non valida.');
        return $envelope['data'];
    }
    private function save(string $name,array $data): void
    {
        $dir=$this->files->path(self::DIRECTORY); if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new \RuntimeException('Archivio privato non creabile.'); chmod($dir,0700);
        $content=json_encode(['data'=>$data,'signature'=>hash_hmac('sha256',json_encode($data,JSON_THROW_ON_ERROR),$this->key())],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        $path=$this->files->path(self::DIRECTORY.'/'.$name.'.json'); $tmp=tempnam($dir,'.journal-');
        try {if($tmp===false||file_put_contents($tmp,$content,LOCK_EX)!==strlen($content)||!chmod($tmp,0600)||!rename($tmp,$path))throw new \RuntimeException('Journal non salvato.');}finally{if($tmp&&is_file($tmp))unlink($tmp);}
    }

    public function enumMap(?Authenticatable $actor): array
    {
        $plan=app(\MyVueFramework\Groups\EnumGenerator::class)->plan($actor);
        if(!$plan['synchronized']) return ['synchronized'=>false,'values'=>[],'message'=>'Generare gli enum MyGroups da console prima di usarne i riferimenti.'];
        $map=[]; $ast=$this->source->ast($plan['operations'][0]['content']); $finder=new \PhpParser\NodeFinder;
        foreach($finder->findInstanceOf($ast,\PhpParser\Node\Stmt\Enum_::class) as $e) foreach($e->stmts as $case) if($case instanceof \PhpParser\Node\Stmt\EnumCase) $map[$e->namespacedName->toString().'::'.$case->name->toString()]=$this->source->literal($case->expr);
        return ['synchronized'=>true,'values'=>$map];
    }

    public function scan(?Authenticatable $actor): array
    {
        $this->authorize($actor); $files=$this->catalog->sourceFiles(); $owned=$this->read('ownership'); $enum=$this->enumMap($actor);
        $projection=$this->catalog->project($files,$enum['values']); $runtime=$this->catalog->runtime(); $matches=[];
        foreach($projection['rows'] as $r) $matches[$this->catalog->fingerprint($r)][]=['path'=>$r['path']??null,'node'=>$r['node']??null,'readOnly'=>$r['readOnly']??false];
        foreach($runtime as &$r) {
            $hits=$matches[$this->catalog->fingerprint($r)]??[];
            $r['source']=count($hits)===1?$hits[0]:null;
            $r['classification']=str_starts_with($r['name']??'','myvue.')?'SYSTEM':($r['source']? (isset($owned[$r['source']['path']])?'MANAGED':'ACQUIRABLE'):'READ_ONLY');
            if(count($hits)>1)$r['classification']='CONFLICT';
            elseif($r['source']['readOnly']??false)$r['classification']='READ_ONLY';
        } unset($r);
        foreach($files as $path=>&$file) {
            $file['classification']=!$file['editable']?'READ_ONLY':(isset($owned[$path])?'MANAGED':'ACQUIRABLE');
            $file['errors']=array_values(array_filter($projection['issues'],fn($issue)=>($issue['path']??null)===$path && $issue['level']==='error'));
            if($file['errors'])$file['classification']='READ_ONLY';
            $file['externallyChanged']=isset($owned[$path])&&$owned[$path]!==$file['hash'];
            // A plain source edit is reparsed, never overwritten from stale metadata.
        } unset($file);
        return ['version'=>'0.1.0','files'=>array_values($files),'routes'=>$runtime,'issues'=>$projection['issues'],'controllers'=>$this->catalog->controllers(),
            'middleware'=>$this->catalog->middleware(),'groups'=>$this->groups->exportStructure($actor),'enums'=>$enum,
            'writeEnabled'=>app()->environment(['local','development','testing'])&&config('myvue-framework.routes.write_enabled'),
            'writeMode'=>'Anteprima web; applicazione sorgenti da console autorizzata.','sourceOfTruth'=>'PHP Laravel nativo'];
    }

    private function snapshot(array $files,array $controllers): array
    {
        $hashes=[]; foreach($files as $path=>$file)$hashes[$path]=$file['hash'];
        foreach($controllers as $c) if(isset($c['hash']))$hashes[$c['path']]=$c['hash'];
        foreach(['composer.json','composer.lock','bootstrap/app.php',config('myvue-framework.groups.enums.php')] as $path) if(is_string($path)&&is_file($this->files->path($path)))$hashes[$path]=hash_file('sha256',$this->files->path($path));
        ksort($hashes); return $hashes;
    }

    private function cleanNodes(array $nodes,array $old): array
    {
        $known=[]; $walk=function($items)use(&$walk,&$known){foreach($items as $n){$known[$n['id']]=$n['comments']??[]; $walk($n['children']??[]);}}; $walk($old);
        $ids=[]; $sanitize=function($items,$depth=0)use(&$sanitize,$known,&$ids){
            if($depth>24||count($items)>2000)throw new \RuntimeException('Albero oltre il limite.'); $out=[];
            foreach($items as $n) {
                if(!is_array($n)||!in_array($n['kind']??null,['route','group','include'],true))throw new \RuntimeException('Nodo non supportato.');
                if(!is_string($n['id']??null)||isset($ids[$n['id']]))throw new \RuntimeException('Identificativi dei nodi assenti o duplicati.');$ids[$n['id']]=true;
                $n=array_intersect_key($n,array_flip(['id','kind','ops','children','target','once']));
                $n['comments']=$known[$n['id']??'']??[];
                if(isset($n['children']))$n['children']=$sanitize($n['children'],$depth+1);
                $out[]=$n;
            }return $out;
        }; return $sanitize($nodes);
    }

    private function document(array $nodes,string $preamble=''): string
    {
        return "<?php\n".($preamble?"\n$preamble\n":"/** MyRoutes 0.1.0 — rotte native Laravel; modificabili anche senza editor. */\n")."\n".$this->source->render($nodes);
    }
    private function custom(string $path): void
    {
        $this->catalog->routePath($path); if(!str_starts_with($path,'routes/custom/'))throw new \RuntimeException('I file gestiti devono risiedere in routes/custom/.');
    }

    /** Payload strutturato, mai PHP inviato dal browser. Nessuna scrittura in questa funzione. */
    public function preview(?Authenticatable $actor,array $request): array
    {
        $this->authorize($actor); $this->writable();
        if(($request['action']??null)==='navigation')return $this->navigationPlan($actor,$request);
        if(($request['action']??null)==='application')return app(\MyVueFramework\Navigation\NativeSources::class)->withoutPersistentCache(fn()=> $this->navigationPlan($actor,$request));
        if(strlen(json_encode($request,JSON_THROW_ON_ERROR))>1048576)throw new \RuntimeException('Richiesta oltre 1 MiB.');
        $files=$this->catalog->sourceFiles(); $controllers=$this->catalog->controllers(); $before=$this->snapshot($files,$controllers); $owned=$this->read('ownership'); $after=[]; $ownership=$owned;
        if(in_array($request['action']??'', ['controller','action'],true)) {
            $o=app(ControllerSource::class)->preview($request); $o['diff']=$this->diff($o['old'],$o['after']);
            if(array_key_exists($o['path'],$before)&&$before[$o['path']]!==$o['before'])abort(409,'Controller cambiato durante l’analisi.');
            $before[$o['path']]=$o['before'];
            $plan=['version'=>1,'action'=>$request['action'],'created'=>time(),'actor'=>(string)$actor->getAuthIdentifier(),'snapshot'=>$before,'operations'=>[$o], 'runtimeDigest'=>hash('sha256',json_encode($this->catalog->runtime(),JSON_THROW_ON_ERROR)),'middlewareDigest'=>hash('sha256',json_encode($this->catalog->middleware(),JSON_THROW_ON_ERROR)),'contexts'=>config('myvue-framework.routes.contexts'),'roots'=>config('myvue-framework.routes.roots'),'groupsRevision'=>$this->groups->revision(),'ownershipBefore'=>$owned,'ownershipAfter'=>$owned,'previous'=>[],'proposed'=>[],'native'=>[],'diagnostics'=>[],'securityChanged'=>true,'valid'=>true];
            $plan['digest']=hash('sha256',json_encode(array_diff_key($plan,['created'=>true]),JSON_THROW_ON_ERROR)); return $plan;
        }
        $action=$request['action']??(($request['format']??null)==='myvue.routes.exchange.v1'?'bundle':'replace'); $path=$request['path']??''; if($action!=='bundle')$this->catalog->routePath($path);
        $entry=$files[$path]??null;
        if($action==='bundle') {
            $bundle=$request['files']??[]; if(!$bundle||count($bundle)>100)throw new \RuntimeException('Interscambio vuoto o oltre 100 file.');
            foreach($bundle as $item) {
                $p=$item['path']??'';$this->custom($p);$existing=$files[$p]??null;
                if(!$existing||!$existing['editable']||!isset($owned[$p])||isset($after[$p]))throw new \RuntimeException('Importazione ammessa solo per file gestiti statici già affidati, senza duplicati.');
                $after[$p]=$this->document($this->cleanNodes($item['nodes']??[],$existing['nodes']),$existing['preamble']);
            }
        } elseif($action==='acquire') {
            if(!$entry)throw new \RuntimeException('Sorgente non censito.');
            $target=$request['target']??''; $this->custom($target);
            if(is_file($this->files->path($target)))throw new \RuntimeException('Destinazione già esistente.');
            $node=null; foreach($entry['nodes'] as $n)if($n['id']===($request['node']??null))$node=$n;
            if(!$node||!empty($node['readOnly'])||!in_array($node['kind'],['group','route'],true))throw new \RuntimeException('Acquisizione consentita solo per dichiarazioni statiche complete al livello radice.');
            // Original statement and imports retained byte-for-byte; no dependency on outer variables.
            $code=file_get_contents($this->files->path($path));
            if(str_contains($code,'__halt_compiler'))throw new \RuntimeException('Sorgente con halt compiler: sola lettura.');
            $statement=substr($code,$node['start'],$node['end']-$node['start']+1);
            $after[$target]="<?php\n".$entry['preamble']."\n".$statement."\n";
            $relative=$this->relativeInclude($path,$target);
            $replacement='require __DIR__ . '.var_export($relative,true).';';
            $after[$path]=substr_replace($code,$replacement,$node['start'],$node['end']-$node['start']+1);
            $ownership[$target]='pending';
        } elseif($action==='create') {
            $this->custom($path); if(is_file($this->files->path($path)))throw new \RuntimeException('File esistente.');
            $parent=$request['parent']??''; $parentEntry=$files[$parent]??null;
            if(!$parentEntry||array_filter($parentEntry['nodes'],fn($n)=>$n['kind']==='unknown'))throw new \RuntimeException('Per collegare un nuovo file occorre un genitore interamente statico; acquisire prima un gruppo.');
            $after[$path]=$this->document($this->cleanNodes($request['nodes']??[],[]));
            $code=file_get_contents($this->files->path($parent));
            if(str_contains($code,'?>'))throw new \RuntimeException('Tag PHP di chiusura: collegamento manuale.');
            $after[$parent]=rtrim($code)."\nrequire __DIR__ . ".var_export($this->relativeInclude($parent,$path),true).";\n";
            $ownership[$path]='pending';
        } elseif($action==='transfer') {
            $this->custom($path); $target=$request['target']??''; $this->custom($target); $destination=$files[$target]??null;
            if(!$entry||!$destination||!$entry['editable']||!$destination['editable']||!isset($owned[$path],$owned[$target])||$path===$target||$entry['context']!==$destination['context'])throw new \RuntimeException('Trasferimento consentito solo tra file gestiti statici nello stesso contesto WEB/API.');
            $ids=$request['nodes']??[]; if(!$ids||!is_array($ids)||count($ids)>2000)throw new \RuntimeException('Selezionare i nodi da trasferire.');
            $moved=[]; $remaining=$entry['nodes'];
            $extract=function($items)use(&$extract,&$moved,$ids){$result=[];foreach($items as $node){if(in_array($node['id'],$ids,true)){if(!in_array($node['kind'],['group','route'],true))throw new \RuntimeException('Trasferimento di include non consentito.'); $moved[]=$node;continue;}if(isset($node['children']))$node['children']=$extract($node['children']);$result[]=$node;}return $result;};
            $remaining=$extract($remaining); if(!$moved)throw new \RuntimeException('Nodi non trovati.');
            $after[$path]=$this->document($remaining,$entry['preamble']);
            $after[$target]=$this->document(array_merge($destination['nodes'],$moved),$destination['preamble']);
        } elseif(in_array($action,['move','delete'],true)) {
            $this->custom($path); if(!$entry||!$entry['editable']||!isset($owned[$path]))throw new \RuntimeException('File non affidato o dinamico.');
            $target=$request['target']??null;
            if($action==='move') { $this->custom($target); if(is_file($this->files->path($target)))throw new \RuntimeException('Destinazione esistente.'); }
            // Includes in a moved file use __DIR__; relocation must preserve their actual destinations.
            if($action==='delete'&&count($entry['nodes']))throw new \RuntimeException('Eliminazione consentita solo per file vuoti; spostare prima le rotte.');
            $references=0;
            foreach($files as $p=>$f) foreach($f['nodes'] as $n)if($n['kind']==='include'&&$this->catalog->included($p,$n['target'])===$path) {
                $code=$after[$p]??file_get_contents($this->files->path($p));
                // Multiple incoming includes are rejected by sourceFiles, so positions remain reliable.
                $replacement=$action==='move'?'require __DIR__ . '.var_export($this->relativeInclude($p,$target),true).';':'';
                $after[$p]=substr_replace($code,$replacement,$n['start'],$n['end']-$n['start']+1); $references++;
            }
            if($references!==1)throw new \RuntimeException('Riferimento al file non univoco.');
            if($action==='move') {
                $nodes=$entry['nodes']; foreach($nodes as &$n)if($n['kind']==='include')$n['target']=$this->relativeInclude($target,$this->catalog->included($path,$n['target'])); unset($n);
                $after[$target]=$this->document($nodes,$entry['preamble']);$ownership[$target]='pending';
            }
            $after[$path]=null; unset($ownership[$path]);
        } elseif($action==='replace') {
            $this->custom($path); if(!$entry||!$entry['editable']||!isset($owned[$path]))throw new \RuntimeException('Acquisire esplicitamente il file/gruppo prima di modificarlo.');
            $after[$path]=$this->document($this->cleanNodes($request['nodes']??[],$entry['nodes']),$entry['preamble']);
        } else throw new \RuntimeException('Operazione non disponibile.');
        foreach($after as $p=>$content)if($content!==null) {
            $this->source->ast($content);
            if(str_starts_with($p,'routes/custom/')&&!$this->source->analyze($content)['editable'])throw new \RuntimeException('Il PHP proposto contiene strutture non gestibili: mantenere il file in sola lettura.');
        }
        $next=$this->catalog->sourceFiles($after); $enum=$this->enumMap($actor);
        $old=$this->catalog->project($files,$enum['values']); $new=$this->catalog->project($next,$enum['values']);
        $diagnostics=$this->validateRows($new['rows'],$controllers);
        $native=$this->nativePreview($old,$new);
        $diagnostics=array_merge($diagnostics,$native['issues']);
        foreach(array_merge($old['issues'],$new['issues']) as $issue)$diagnostics[]=$issue;
        foreach($diagnostics as &$issue)if($issue['level']==='warning'&&in_array($issue['message'],$request['intentionalWarnings']??[],true))$issue['level']='intentional';unset($issue);
        foreach($after as $p=>$c)if(isset($ownership[$p])&&$c!==null)$ownership[$p]=hash('sha256',$c);
        $operations=[]; foreach($after as $p=>$c) {
            $actual=$this->files->path($p); $current=is_file($actual)?file_get_contents($actual):null;
            $currentHash=$current===null?null:hash('sha256',$current);
            if(array_key_exists($p,$before)&&$before[$p]!==$currentHash)abort(409,'Sorgente cambiato durante l’analisi: rileggere.');
            $before[$p]=$currentHash;
            if($c!==$current)$operations[]=['path'=>$p,'before'=>$before[$p],'after'=>$c,'old'=>$current,'diff'=>$this->diff($current,$c)];
        }
        $plan=['version'=>1,'action'=>$action,'created'=>time(),'actor'=>(string)$actor->getAuthIdentifier(),'snapshot'=>$before,'operations'=>$operations,
            'runtimeDigest'=>hash('sha256',json_encode($this->catalog->runtime(),JSON_THROW_ON_ERROR)),'middlewareDigest'=>hash('sha256',json_encode($this->catalog->middleware(),JSON_THROW_ON_ERROR)),'contexts'=>config('myvue-framework.routes.contexts'),'roots'=>config('myvue-framework.routes.roots'),'groupsRevision'=>$this->groups->revision(),'ownershipBefore'=>$owned,'ownershipAfter'=>$ownership,'previous'=>$old['rows'],'proposed'=>$new['rows'],'native'=>$native['rows'],
            'diagnostics'=>$diagnostics,'securityChanged'=>$old['rows']!==$new['rows'],'valid'=>!array_filter($diagnostics,fn($i)=>$i['level']==='error')];
        $plan['digest']=hash('sha256',json_encode(array_diff_key($plan,['created'=>true]),JSON_THROW_ON_ERROR)); return $plan;
    }

    private function relativeInclude(string $from,string $to): string
    {
        // Forward-only includes keep paths comprehensible and prevent traversal/circular parent links.
        $directory=dirname($from).'/'; if(!str_starts_with($to,$directory))throw new \RuntimeException('Spostamento richiede include con risalita: scegliere un genitore comune, senza attraversare contesti WEB/API.');
        return '/'.substr($to,strlen($directory));
    }

    private function diff(?string $before,?string $after): string
    {
        if($before===$after)return ''; // Exact old/new text always included; no external executable.
        return "--- precedente\n+++ proposto\n".implode("\n",array_map(fn($l)=>'-'.$l,explode("\n",$before??'')))."\n".implode("\n",array_map(fn($l)=>'+'.$l,explode("\n",$after??'')));
    }

    private function validateRows(array $rows,array $controllers): array
    {
        $issues=[];$names=[];$keys=[];$classes=[];foreach($controllers as $c)if(isset($c['class'])) {
            if(isset($classes[$c['class']]))$issues[]=['level'=>'error','message'=>'Classe controller duplicata: '.$c['class']];$classes[$c['class']]=$c;
        }
        $middleware=$this->catalog->middleware(); $known=array_merge(array_keys($middleware['aliases']),array_keys($middleware['groups']));
        foreach($rows as $r) {
            if(!empty($r['readOnly']))continue;
            if($r['name']!==null) {if(isset($names[$r['name']]))$issues[]=['level'=>'error','message'=>'Nome duplicato: '.$r['name']];$names[$r['name']]=true;}
            foreach($r['methods'] as $method) {
                $key=$r['domain'].'|'.$method.'|'.$r['uri'];
                if(isset($keys[$key]))$issues[]=['level'=>'error','message'=>'Metodo/URI/dominio duplicato: '.$key];$keys[$key]=true;
            }
            preg_match_all('/\{([^}]+)\}/',$r['uri'],$parameters);$optional=false;$seen=[];
            foreach($parameters[1] as $p) {
                $name=rtrim($p,'?'); if(!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D',$name)||isset($seen[$name])||($optional&&!str_ends_with($p,'?')))$issues[]=['level'=>'error','message'=>'Parametri non validi: '.$r['uri']];
                $seen[$name]=true; $optional=$optional||str_ends_with($p,'?');
            }
            [$class,$method]=array_pad(explode('@',ltrim($r['action'],'\\'),2),2,'__invoke');
            if(isset($classes[$class])) {if(!in_array($method,$classes[$class]['actions'],true))$issues[]=['level'=>'error','message'=>'Azione non presente nel controller statico: '.$r['action']];}
            elseif(empty($r['nativeInertia'])&&!str_starts_with($class,'Illuminate\\Routing\\'))$issues[]=['level'=>'error','message'=>'Controller non dimostrato dal catalogo HOST: '.$class];
            foreach((array)$r['middleware'] as $mw) {
                if(!is_string($mw)){$issues[]=['level'=>'error','message'=>'Middleware non statico.'];continue;}
                $alias=explode(':',$mw,2)[0];
                $canonical=ltrim($alias,'\\');$classFile=false;
                if(str_contains($canonical,'\\')&&preg_match('/\A[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)+\z/D',$canonical))foreach(\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader)if($file=$loader->findFile($canonical)){$classFile=is_file($file);break;}
                if(!in_array($alias,$known,true)&&!in_array($canonical,array_values($middleware['aliases']),true)&&!$classFile)$issues[]=['level'=>'error','message'=>'Middleware non registrato/non risolvibile staticamente: '.$alias];
                if(str_starts_with($mw,'myvue.groups:')) {
                    $parts=explode(',',substr($mw,strlen('myvue.groups:')));$mode=array_shift($parts);
                    if(!in_array($mode,['group','any','all','admin','developer'],true)||(!in_array($mode,['admin','developer'],true)&&!$parts)||($mode==='group'&&count($parts)!==1)||(in_array($mode,['admin','developer'],true)&&count($parts)!==0))$issues[]=['level'=>'error','message'=>'Autorizzazione MyGroups incompleta.'];
                    foreach($parts as $uuid)if(!\Illuminate\Support\Str::isUuid($uuid)||!in_array($uuid,array_column($this->groups->rows(),'uuid'),true))$issues[]=['level'=>'error','message'=>'UUID gruppo non valido.'];
                }
            }
        }
        // Native route cache preparation rejects closures / invalid serialization without writing any cache.
        return $issues;
    }

    private function nativePreview(array $old,array $new): array
    {
        $runtime=$this->catalog->runtime();$oldHashes=array_count_values(array_map($this->catalog->fingerprint(...),$old['rows']));$indices=[];$issues=[];
        foreach($oldHashes as $fingerprint=>$count) {
            $hits=[];foreach($runtime as $i=>$r)if($this->catalog->fingerprint($r)===$fingerprint)$hits[]=$i;
            if(count($hits)!==$count||$count!==1)$issues[]=['level'=>'error','message'=>'Origine/contesto non dimostrabile nella RouteCollection HOST. Acquisizione bloccata; verificare roots/contexts e rotte dinamiche.'];
            $indices=array_merge($indices,$hits);
        }
        sort($indices);
        if($indices && $indices!==range(min($indices),max($indices)))$issues[]=['level'=>'error','message'=>'Rotte statiche intercalate a codice dinamico: ordine non dimostrabile; mantenute in sola lettura.'];
        if(!$indices&&$new['rows'])$issues[]=['level'=>'error','message'=>'Manca un ancoraggio statico nella RouteCollection: affidare prima una rotta HOST esistente.'];
        $collection=new \Illuminate\Routing\RouteCollection;
        $original=app('router')->getRoutes()->getRoutes();$insert=$indices?min($indices):count($original);
        foreach($original as $i=>$route) {
            if($i===$insert)foreach($new['collection'] as $replacement)$collection->add(clone $replacement);
            if(!in_array($i,$indices,true))$collection->add(clone $route);
        }
        if($insert===count($original))foreach($new['collection'] as $replacement)$collection->add(clone $replacement);
        $rows=[];foreach($collection as $r)$rows[]=$this->catalog->row($r,count($rows));
        // Check cache compatibility only on the proposed static routes; native closures elsewhere remain HOST-owned.
        try {foreach($new['collection'] as $r){if($r->getActionName()==='Closure')continue;$clone=clone $r;$clone->prepareForSerialization();
            $compiled=$clone->getCompiled();if($compiled&&@preg_match($compiled->getRegex(),'')===false)throw new \RuntimeException('Vincolo regex non valido.');}}
        catch(\Throwable){$issues[]=['level'=>'error','message'=>'Rotte proposte non serializzabili dalla cache nativa Laravel.'];}
        $keys=[];
        foreach(array_merge(array_values(array_filter($runtime,fn($r)=>!in_array($r['order'],$indices,true))),$new['rows']) as $r)foreach($r['methods'] as $method){
            $key=($r['domain']??'').'|'.$method.'|'.$r['uri'];
            if(isset($keys[$key]))$issues[]=['level'=>'error','message'=>'Conflitto metodo/URI/dominio con rotta HOST: '.$key];$keys[$key]=true;
        }
        $names=[];foreach($rows as $r)if($r['name']!==null){if(isset($names[$r['name']]))$issues[]=['level'=>'error','message'=>'Conflitto nome con rotta HOST: '.$r['name']];$names[$r['name']]=true;}
        foreach($rows as $i=>$r) foreach(array_slice($rows,0,$i) as $previous) {
            if(!array_intersect($previous['methods'],$r['methods']))continue;
            if($previous['domain']!==$r['domain']) {
                if(($previous['domain']===null||$r['domain']===null||str_contains($previous['domain'],'{')||str_contains($r['domain'],'{'))&&$previous['uri']===$r['uri'])$issues[]=['level'=>'warning','message'=>'Possibile sovrapposizione di domini per '.$r['uri'].': verificare hostname con Inspector.'];
                continue;
            }
            if($previous['uri']!==$r['uri']&&preg_replace('/\{[^}]+\}/','{}',$previous['uri'])===preg_replace('/\{[^}]+\}/','{}',$r['uri']))$issues[]=['level'=>'warning','message'=>'Parametri con nomi diversi ma pattern URI sovrapposto: '.$previous['uri'].' / '.$r['uri'].'. Vincoli da verificare con Inspector.'];
            $pattern=preg_replace('/\\\{[^}]+\\\}/','[^/]+',preg_quote($previous['uri'],'~'));
            if($previous['uri']!==$r['uri']&&str_contains($previous['uri'],'{')&&!str_contains($r['uri'],'{')&&preg_match('~\A'.$pattern.'\z~D',$r['uri']))$issues[]=['level'=>'warning','message'=>'Possibile precedenza dinamica: '.$previous['uri'].' prima di '.$r['uri'].'. Verificare con Inspector; where non simulati da questo avviso.'];
        }
        return ['rows'=>$rows,'issues'=>$issues];
    }

    public function prepare(?Authenticatable $actor,array $request,?string $expectedDigest=null): array
    {
        $plan=$this->preview($actor,$request);
        if($expectedDigest!==null&&!hash_equals($expectedDigest,$plan['digest']))abort(409,'L’anteprima è cambiata: rileggere e confermare il nuovo confronto.');
        if(!$plan['valid'])throw new \RuntimeException('Anteprima non valida: correggere gli errori prima di preparare.');
        $id=bin2hex(random_bytes(16));$this->save('plan-'.$id,$plan+['phase'=>'prepared']);
        return ['id'=>$id,'digest'=>$plan['digest'],'command'=>'php artisan myvue:routes apply --plan='.$id.' --actor='.escapeshellarg((string)$actor->getAuthIdentifier()).' --digest='.$plan['digest'],'plan'=>$plan];
    }

    public function apply(?Authenticatable $actor,string $id,string $digest,bool $securityConfirmed): array
    {
        $this->authorize($actor);$this->writable(true);$this->id($id);
        $dir=$this->files->path(self::DIRECTORY);if(!is_dir($dir))throw new \RuntimeException('Piano inesistente.');
        $lockPath=$this->files->path(self::DIRECTORY.'/workspace.lock');$lock=fopen($lockPath,'c');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new \RuntimeException('Altra operazione MyRoutes in corso.');chmod($lockPath,0600);
        try {
            $active=$this->read('active');if($active&&($active['id']??null)!==$id)throw new \RuntimeException('Journal interrotto presente: ripristinare il piano '.$active['id'].' prima di altre applicazioni.');
            $plan=$this->read('plan-'.$id);if(!$plan||!hash_equals($plan['digest'],$digest)||$plan['actor']!==(string)$actor->getAuthIdentifier()||time()-$plan['created']>3600)throw new \RuntimeException('Piano scaduto, autore diverso o digest non confermato.');
            if($plan['phase']==='complete')return ['id'=>$id,'phase'=>'complete','unchanged'=>true];
            if($plan['phase']!=='prepared')throw new \RuntimeException('Journal interrotto: eseguire restore prima di una nuova anteprima.');
            if($plan['securityChanged']&&!$securityConfirmed)throw new \RuntimeException('Confermare esplicitamente le conseguenze su URI, middleware, autorizzazioni e ordine.');
            foreach($plan['snapshot'] as $path=>$hash)if((is_file($this->files->path($path))?hash_file('sha256',$this->files->path($path)):null)!==$hash)throw new \RuntimeException('Sorgente cambiato dopo anteprima: '.$path);
            // Detect new files, new includes and controller catalog additions as well as edited files.
            $current=$this->snapshot($this->catalog->sourceFiles(),$this->catalog->controllers());
            foreach($current as $path=>$hash)if(!array_key_exists($path,$plan['snapshot']))throw new \RuntimeException('Catalogo cambiato: rileggere i sorgenti.');
            if(hash('sha256',json_encode($this->catalog->runtime(),JSON_THROW_ON_ERROR))!==$plan['runtimeDigest']||hash('sha256',json_encode($this->catalog->middleware(),JSON_THROW_ON_ERROR))!==$plan['middlewareDigest'])throw new \RuntimeException('Router o middleware HOST cambiati: rigenerare anteprima.');
            if(config('myvue-framework.routes.contexts')!==$plan['contexts']||config('myvue-framework.routes.roots')!==$plan['roots'])throw new \RuntimeException('Contesto HOST cambiato: rigenerare anteprima.');
            if(isset($plan['navigationWatch'])) {
                $watch=app(\MyVueFramework\Navigation\NavigationWorkspace::class)->watch($actor,$plan['navigationModule']);$expected=$plan['navigationWatch'];ksort($expected);
                if($watch!==$expected||config('myvue-framework.pages')!==$plan['navigationConfiguration'])throw new \RuntimeException('Catalogo frontend cambiato: rigenerare anteprima.');
            }
            if(isset($plan['applicationStamp'])&&!hash_equals($plan['applicationStamp'],app(\MyVueFramework\ApplicationDesign\ApplicationWorkspace::class)->stamp($actor)))throw new \RuntimeException('Contesto ApplicationDesign cambiato: rigenerare il piano.');
            if($this->groups->revision()!==$plan['groupsRevision'])throw new \RuntimeException('Gruppi cambiati: rigenerare anteprima.');
            if($this->read('ownership')!==$plan['ownershipBefore'])throw new \RuntimeException('Affidamenti cambiati: rigenerare anteprima.');
            $plan['backup']=$this->files->backup(array_column($plan['operations'],'path'));$plan['phase']='applying';$this->save('plan-'.$id,$plan);$this->save('active',['id'=>$id]);
            try {
                foreach($plan['operations'] as $operation)$this->writeOperation($operation,false);
                $plan['phase']='verifying';$this->save('plan-'.$id,$plan);
                foreach($plan['operations'] as $o) {
                    $path=$this->files->path($o['path']);
                    if(($o['after']===null?null:hash('sha256',$o['after']))!==(is_file($path)?hash_file('sha256',$path):null))throw new \RuntimeException('Verifica finale hash fallita.');
                    if($o['after']!==null) {
                        if(str_ends_with($path,'.php'))$this->source->ast(file_get_contents($path));
                        else app(\MyVueFramework\Navigation\NativeSources::class)->parse(file_get_contents($path),str_ends_with($path,'.vue')?'vue':(str_ends_with($path,'/Bootstrap.js')?'script':'definitions'));
                    }
                }
                $this->catalog->sourceFiles();
                $this->save('ownership',$plan['ownershipAfter']);$plan['phase']='complete';$this->save('plan-'.$id,$plan);$this->save('active',[]);
            } catch(\Throwable $e) {
                $plan['phase']='partial';$this->save('plan-'.$id,$plan);
                try {$this->rollback($plan);$plan['phase']='rolled-back';$this->save('plan-'.$id,$plan);$this->save('active',[]);}catch(\Throwable){throw new \RuntimeException('Operazione interrotta; rollback incompleto. Journal preservato: eseguire restore dopo avere risolto permessi/concorrenza.');}
                throw new \RuntimeException('Operazione annullata e sorgenti ripristinati: '.$e->getMessage());
            }
            return ['id'=>$id,'phase'=>$plan['phase'],'backup'=>$plan['backup'],'note'=>'Verifica funzionale e route cache HOST restano manuali; cache di produzione non modificata.'];
        } finally {flock($lock,LOCK_UN);fclose($lock);}
    }

    private function writeOperation(array $o,bool $restore): void
    {
        $path=$this->files->path($o['path']);$desired=$restore?$o['old']:$o['after'];$expected=$restore?($o['after']===null?null:hash('sha256',$o['after'])):$o['before'];
        $hash=is_file($path)?hash_file('sha256',$path):null;$desiredHash=$desired===null?null:hash('sha256',$desired);
        if($hash===$desiredHash)return;
        if($hash!==$expected)throw new \RuntimeException('Concorrenza rilevata: '.$o['path']);
        if($desired===null){if(!unlink($path))throw new \RuntimeException('Eliminazione non riuscita.');return;}
        $operation=$this->files->operation($o['path'],$desired,'MyRoutes: '.($restore?'ripristino':'applicazione'));
        if(($operation['before']??null)!==$expected)throw new \RuntimeException('Modifica concorrente rilevata prima della scrittura.');
        $result=$this->files->apply([$operation]);
        if(($result[0]['status']??'BLOCKED')==='BLOCKED')throw new \RuntimeException($result[0]['reason']??'Scrittura bloccata.');
    }
    private function rollback(array $plan): void
    {
        foreach(array_reverse($plan['operations']) as $o)$this->writeOperation($o,true);
        $this->save('ownership',$plan['ownershipBefore']);
    }
    public function restore(?Authenticatable $actor,string $id): array
    {
        $this->authorize($actor);$this->writable(true);$this->id($id);
        $lock=fopen($this->files->path(self::DIRECTORY.'/workspace.lock'),'c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new \RuntimeException('Altra operazione in corso.');
        try {
            $plan=$this->read('plan-'.$id);if(!$plan||$plan['phase']==='prepared')throw new \RuntimeException('Nessuna modifica da ripristinare.');
            if($this->read('ownership')!==$plan['ownershipAfter']&&$this->read('ownership')!==$plan['ownershipBefore'])throw new \RuntimeException('Un piano successivo ha modificato gli affidamenti: ripristinare in ordine inverso.');
            $this->rollback($plan);$plan['phase']='restored';$this->save('plan-'.$id,$plan);$this->save('active',[]);return ['id'=>$id,'phase'=>'restored'];
        } finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function id(string $id): void {if(!preg_match('/\A[a-f0-9]{32}\z/D',$id))throw new \RuntimeException('Identificativo piano non valido.');}

    /** Estensioni strutturate interne: il client non fornisce mai contenuto arbitrario dei sorgenti. */
    public function ownership(?Authenticatable $actor): array {$this->authorize($actor);return $this->read('ownership');}
    public function validateSourceChanges(?Authenticatable $actor,array $changes): array
    {
        $this->authorize($actor);$overrides=array_filter($changes,fn($code,$path)=>str_starts_with($path,'routes/'),ARRAY_FILTER_USE_BOTH);
        if(!$overrides)return ['diagnostics'=>[]];
        $oldFiles=$this->catalog->sourceFiles();$next=$this->catalog->sourceFiles($overrides);$enums=$this->enumMap($actor);
        $old=$this->catalog->project($oldFiles,$enums['values']);$new=$this->catalog->project($next,$enums['values']);
        $controllers=$this->catalog->controllers($changes);
        $native=$this->nativePreview($old,$new);
        return ['native'=>$native['rows'],'diagnostics'=>array_merge($old['issues'],$new['issues'],$this->validateRows($new['rows'],$controllers),$native['issues'])];
    }
    private function navigationPlan(?Authenticatable $actor,array $request): array
    {
        if(strlen(json_encode($request,JSON_THROW_ON_ERROR))>1048576)throw new \RuntimeException('Richiesta oltre 1 MiB.');
        $application=($request['action']??null)==='application';
        $extension=$application?app(\MyVueFramework\ApplicationDesign\ApplicationWorkspace::class)->previewSources($actor,$request):app(\MyVueFramework\Navigation\NavigationWorkspace::class)->previewSources($actor,$request);
        $snapshot=$this->snapshot($this->catalog->sourceFiles(),$this->catalog->controllers());
        foreach($extension['watch'] as $path=>$hash){if((is_file($this->files->path($path))?hash_file('sha256',$this->files->path($path)):null)!==$hash)abort(409,'Sorgente frontend cambiato durante l’analisi.');$snapshot[$path]=$hash;}
        $operations=[];
        foreach($extension['changes'] as $path=>$code) {
            if(!preg_match('~\A(?:resources/js/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.(?:vue|js|ts)|app/Http/Controllers/(?:[A-Za-z0-9_]+/)*[A-Za-z0-9_]+\.php|routes/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.php)\z~D',$path))throw new \RuntimeException('Destinazione estensione non consentita.');
            if(str_starts_with($path,'resources/js/')) {
                $allowed=array_values(config('myvue-framework.pages.sources'));$allowed[]='resources/js/Navigation/Bootstrap.js';
                $componentRoot=config('myvue-framework.pages.components');
                if(!in_array($path,$allowed,true)&&!(str_starts_with($path,$componentRoot.'/')&&str_ends_with($path,'.vue')))throw new \RuntimeException('Sorgente frontend fuori dal perimetro configurato.');
            }
            $absolute=$this->files->path($path);$before=is_file($absolute)?file_get_contents($absolute):null;$hash=$before===null?null:hash('sha256',$before);
            if(array_key_exists($path,$snapshot)&&$snapshot[$path]!==$hash)abort(409,'Sorgente cambiato durante la preparazione.');
            $snapshot[$path]=$hash;
            if(str_ends_with($path,'.php'))$this->source->ast($code);else app(\MyVueFramework\Navigation\NativeSources::class)->parse($code,str_ends_with($path,'.vue')?'vue':(str_ends_with($path,'/Bootstrap.js')?'script':'definitions'));
            if($before!==$code)$operations[]=['path'=>$path,'before'=>$hash,'old'=>$before,'after'=>$code,'diff'=>$this->diff($before,$code)];
        }
        if($application)usort($operations,static function($a,$b){$rank=static fn($p)=>str_ends_with($p,'.vue')||str_starts_with($p,'app/Http/Controllers/')?0:(in_array($p,config('myvue-framework.routes.roots'),true)?2:(str_starts_with($p,'routes/')?1:3));return $rank($a['path'])<=>$rank($b['path']);});
        $owned=$this->read('ownership');$afterOwnership=$extension['ownership'];
        foreach($extension['changes'] as $path=>$code)if(!in_array($path,config('myvue-framework.routes.roots'),true))$afterOwnership[$path]=hash('sha256',$code);
        $plan=['version'=>1,'action'=>$application?'application':'navigation','navigationModule'=>$extension['module'],'navigationConfiguration'=>$extension['configuration'],'navigationWatch'=>$extension['watch'],'created'=>time(),'actor'=>(string)$actor->getAuthIdentifier(),'snapshot'=>$snapshot,'operations'=>$operations,
            'runtimeDigest'=>hash('sha256',json_encode($this->catalog->runtime(),JSON_THROW_ON_ERROR)),'middlewareDigest'=>hash('sha256',json_encode($this->catalog->middleware(),JSON_THROW_ON_ERROR)),
            'contexts'=>config('myvue-framework.routes.contexts'),'roots'=>config('myvue-framework.routes.roots'),'groupsRevision'=>$this->groups->revision(),
            'ownershipBefore'=>$owned,'ownershipAfter'=>$afterOwnership,'previous'=>$extension['previous'],'proposed'=>$extension['proposed'],'native'=>$extension['native'],
            'diagnostics'=>$extension['diagnostics'],'securityChanged'=>true,'valid'=>!array_filter($extension['diagnostics'],fn($i)=>$i['level']==='error')];
        if($application)$plan['applicationStamp']=$extension['applicationStamp'];
        $plan['digest']=hash('sha256',json_encode(array_diff_key($plan,['created'=>true]),JSON_THROW_ON_ERROR));return $plan;
    }

    public function export(?Authenticatable $actor): array
    {
        $scan=$this->scan($actor);
        return ['format'=>'myvue.routes.exchange.v1','files'=>array_values(array_map(fn($f)=>['path'=>$f['path'],'nodes'=>$f['nodes']],array_filter($scan['files'],fn($f)=>$f['classification']==='MANAGED'))), 'note'=>'Solo file gestiti statici già affidati; nessuna acquisizione implicita durante importazione.'];
    }

    public function inspect(?Authenticatable $actor,array $input): array {
        $this->authorize($actor); $result=$this->catalog->inspect($input);
        if(isset($result['route']))try {
            $scan=$this->scan($actor);$fingerprint=$this->catalog->fingerprint($result['route']);
            $hits=array_values(array_filter($scan['routes'],fn($r)=>$this->catalog->fingerprint($r)===$fingerprint));
            $result['source']=count($hits)===1?$hits[0]['source']:null;
        }catch(\Throwable){$result['source']=null;$result['sourceNote']='Origine statica non dimostrata; match nativo valido indipendentemente.';}
        return $result;
    }
}
