<?php
/** File: src/Routes/RouteCatalog.php — Versione 0.3.0 — 2026-12-08.
 * Censimento nativo senza istanziare controller; AST HOST limitato a radici autorizzate.
 * Inspector senza dispatch, middleware, binding o richieste HTTP. API: ROUTES_API.md.
 */
namespace MyVueFramework\Routes;

use Illuminate\Routing\RouteCollection;
use Illuminate\Http\Request;
use MyVueFramework\Services\Installer\SafeFileWriter;
use PhpParser\Node;

final class RouteCatalog
{
    private array $overrides=[];
    /** Overlay prospettico limitato al ciclo corrente: mai sorgenti temporanei HOST. */
    public function withSources(array $sources,callable $work): mixed
    {
        $previous=$this->overrides;$this->overrides=array_replace($previous,$sources);
        try{return $work();}finally{$this->overrides=$previous;}
    }
    public function __construct(private RouteSource $source, private SafeFileWriter $files) {}

    public function row(\Illuminate\Routing\Route $r, int $order): array
    {
        return ['order'=>$order,'methods'=>$r->methods(),'uri'=>$r->uri(),'name'=>$r->getName(),'domain'=>$r->getDomain(),
            'action'=>$r->getActionName(),'middleware'=>$r->getAction('middleware')??[], 'excludedMiddleware'=>$r->excludedMiddleware(),
            'where'=>$r->wheres,'defaults'=>$r->defaults,'parameters'=>$r->parameterNames(),
            'controllerMiddleware'=>'Non eseguito: middleware dinamici del controller non valutati.'];
    }

    public function runtime(): array
    {
        $rows=[]; foreach(app('router')->getRoutes() as $r) $rows[]=$this->row($r,count($rows)); return $rows;
    }

    public function fingerprint(array $r): string
    {
        return hash('sha256',json_encode(array_intersect_key($r,array_flip(['methods','uri','name','domain','action','middleware','where','defaults','excludedMiddleware'])),JSON_THROW_ON_ERROR));
    }

    public function inspect(array $input): array
    {
        $method=strtoupper($input['method']??'GET');
        if(!in_array($method,['GET','HEAD','POST','PUT','PATCH','DELETE','OPTIONS'],true)) throw new \RuntimeException('Metodo HTTP non valido.');
        $uri=$input['uri']??'/'; $host=$input['host']??'localhost';
        if(!is_string($uri)||strlen($uri)>4096||!str_starts_with($uri,'/')||preg_match('/[\r\n]/',$uri)||!is_string($host)||!preg_match('/\A[a-z0-9.-]+(?::[0-9]+)?\z/iD',$host)) throw new \RuntimeException('Percorso o hostname non validi.');
        $collection=new RouteCollection; foreach(app('router')->getRoutes() as $r) $collection->add(clone $r);
        $scheme=$input['scheme']??(parse_url(config('app.url','http://localhost'),PHP_URL_SCHEME)?:'http');
        if(!in_array($scheme,['http','https'],true))throw new \RuntimeException('Schema URL non valido.');
        $request=Request::create($scheme.'://'.$host.$uri,$method);
        $competing=[]; foreach($collection as $r) if($r->matches($request)) $competing[]=$this->row($r,count($competing));
        try { $matched=$collection->match($request); return ['status'=>200,'route'=>$this->row($matched,0),'parameters'=>$matched->parameters(),'competing'=>$competing,'authorization'=>'Non verificata: nessun controller, middleware o model binding eseguito.']; }
        catch(\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) { return ['status'=>$e->getStatusCode(),'allow'=>$e->getHeaders()['Allow']??null,'competing'=>$competing]; }
    }

    /** Collegamento PHP additivo: conserva anche statement HOST non modificabili. */
    public function link(string $parent,string $target,array $overrides=[]): array
    {
        $this->routePath($parent);$this->routePath($target);
        if(!str_starts_with($target,dirname($parent).'/'))throw new \RuntimeException('Include fuori dalla directory del genitore.');
        if(isset($this->sourceFiles($overrides)[$target]))return [];
        $sources=array_replace($this->overrides,$overrides);$code=$sources[$parent]??(is_file($this->files->path($parent))?file_get_contents($this->files->path($parent)):null);
        if(!is_string($code))throw new \RuntimeException('File rotte genitore non disponibile.');$stack=$this->source->ast($code);
        while($stack){$node=array_pop($stack);if(!$node instanceof Node)continue;
            if($node instanceof Node\Expr\Closure||$node instanceof Node\Expr\ArrowFunction||$node instanceof Node\Stmt\Function_||$node instanceof Node\Stmt\ClassLike)continue;
            if($node instanceof Node\Stmt\Return_||$node instanceof Node\Expr\Exit_||$node instanceof Node\Stmt\Goto_||$node instanceof Node\Stmt\HaltCompiler||$node instanceof Node\Expr\Yield_||$node instanceof Node\Expr\YieldFrom)throw new \RuntimeException('Flusso PHP del genitore non dimostrabile: collegamento automatico bloccato.');
            foreach($node->getSubNodeNames() as $name){$value=$node->$name;if(is_array($value))foreach($value as $child)$stack[]=$child;else $stack[]=$value;}
        }
        foreach(token_get_all($code) as $token)if(is_array($token)&&$token[0]===T_CLOSE_TAG)throw new \RuntimeException('File con chiusura PHP: collegamento automatico non sicuro.');
        return [$parent=>$code.(str_ends_with($code,"\n")?'':"\n")."require __DIR__ . ".var_export('/'.substr($target,strlen(dirname($parent))+1),true).";\n"];
    }

    public function sourceFiles(array $overrides=[]): array
    {
        $overrides=array_replace($this->overrides,$overrides);
        $result=[]; $visiting=[]; $seen=[]; $bytes=0;
        $visit=function(string $path,string $context) use(&$visit,&$result,&$visiting,&$seen,&$bytes,$overrides) {
            $this->routePath($path);
            if(isset($visiting[$path])) throw new \RuntimeException('Include circolare: '.$path);
            if(isset($seen[$path])) throw new \RuntimeException('Include duplicato o contesti sovrapposti: '.$path);
            $seen[$path]=true; $visiting[$path]=true;
            if(count($seen)>250)throw new \RuntimeException('Oltre 250 file di rotte: restringere le radici.');
            $absolute=$this->files->path($path); $code=array_key_exists($path,$overrides)?$overrides[$path]:(is_file($absolute)?file_get_contents($absolute):null);
            if($code===null) {unset($visiting[$path]); return;}
            if(is_string($code))$bytes+=strlen($code); if($bytes>8388608)throw new \RuntimeException('Sorgenti oltre 8 MiB complessivi: restringere le radici.');
            if(!is_string($code)) throw new \RuntimeException('Sorgente non leggibile.');
            try { $parsed=$this->source->analyze($code); }
            catch(\Throwable $e) { $parsed=['nodes'=>[],'editable'=>false,'preamble'=>'','hash'=>hash('sha256',$code),'error'=>$e->getMessage()]; }
            $result[$path]=$parsed+['path'=>$path,'context'=>$context];
            foreach($parsed['nodes'] as $node) if($node['kind']==='include') $visit($this->included($path,$node['target']),$context);
            unset($visiting[$path]);
        };
        foreach(config('myvue-framework.routes.roots', ['web'=>'routes/web.php','api'=>'routes/api.php']) as $context=>$path) $visit($path,$context);
        return $result;
    }

    public function included(string $parent,string $target): string
    {
        if(!str_starts_with($target,'/')||str_contains($target,'..')) throw new \RuntimeException('Include fuori radice consentita.');
        $path=dirname($parent).$target; $this->routePath($path); return $path;
    }

    public function routePath(string $path): void
    {
        if(!preg_match('~\Aroutes/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.php\z~D',$path)) throw new \RuntimeException('Percorso rotte non consentito.');
        $this->files->path($path);
    }

    public function controllers(array $overrides=[]): array
    {
        $manifest=json_decode(file_get_contents($this->files->path('composer.json')),true,64,JSON_THROW_ON_ERROR);$sources=[];$count=0;
        foreach($manifest['autoload']['psr-4']??[] as $prefix=>$paths)foreach((array)$paths as $root){
            if(!is_string($root)||!str_starts_with(trim($root,'/'),'app'))continue;$root=rtrim($root,'/');$dir=$this->files->path($root.'/Http/Controllers');if(!is_dir($dir))continue;
            foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir,\FilesystemIterator::SKIP_DOTS)) as $file){
                if(++$count>1500)throw new \RuntimeException('Catalogo controller oltre 1500 file.');if($file->isLink()||$file->getExtension()!=='php')continue;
                $path=$root.'/Http/Controllers/'.str_replace(DIRECTORY_SEPARATOR,'/',substr($file->getPathname(),strlen($dir)+1));$this->files->path($path);$sources[$path]=$overrides[$path]??file_get_contents($file->getPathname());
            }
        }
        foreach($overrides as $path=>$code)if(preg_match('~\Aapp/Http/Controllers/(?:[A-Za-z0-9_]+/)*[A-Za-z0-9_]+\.php\z~D',$path)){$this->files->path($path);$sources[$path]=$code;}
        $catalog=[];
        foreach($sources as $path=>$code)try{
            $finder=new \PhpParser\NodeFinder;
            foreach($finder->findInstanceOf($this->source->ast($code),Node\Stmt\Class_::class) as $class){
                if(!$class->name)continue;$name=isset($class->namespacedName)?$class->namespacedName->toString():$class->name->toString();$actions=[];
                foreach($class->getMethods() as $m){$method=$m->name->toString();if(!$m->isPublic()||$m->isStatic()||$m->isAbstract()||(str_starts_with($method,'__')&&$method!=='__invoke')||in_array($method,['middleware','getMiddleware','callAction','authorizeResource'],true))continue;$actions[]=$method;}
                $catalog[]=['class'=>$name,'path'=>$path,'actions'=>$actions,'extends'=>$class->extends?->toString(),'hasTraits'=>(bool)$class->getTraitUses(),'inherited'=>'Non presunti: catalogo statico, nessuna istanziazione.','hash'=>hash('sha256',$code)];
            }
        }catch(\Throwable $e){$catalog[]=['path'=>$path,'error'=>$e->getMessage(),'actions'=>[]];}
        return $catalog;
    }

    public function middleware(): array
    {
        $router=app('router'); $reflection=new \ReflectionObject($router); $priority=[];
        if($reflection->hasProperty('middlewarePriority')) $priority=$reflection->getProperty('middlewarePriority')->getValue($router);
        return ['aliases'=>$router->getMiddleware(),'groups'=>$router->getMiddlewareGroups(),'priority'=>$priority,'guards'=>array_keys(config('auth.guards',[])),'abilities'=>array_keys(app(\Illuminate\Contracts\Auth\Access\Gate::class)->abilities()),'note'=>'Ordine dichiarato distinto dalla priorità Laravel. Middleware controller dinamici non eseguiti.'];
    }

    public function project(array $files, array $enums=[]): array
    {
        $router=new class(new \Illuminate\Events\Dispatcher(app()),app()) extends \Illuminate\Routing\Router {
            public array $declared=[];
            public function addRoute($methods,$uri,$action) { $route=parent::addRoute($methods,$uri,$action);$this->declared[]=$route;return $route; }
        }; $issues=[]; $origins=[];
        $value=function($v) use(&$value,$enums) {
            if(!is_array($v)) return $v;
            if(($v['closure']??false)===true&&count($v)===1)return static function(){};
            if(isset($v['class'])&&count($v)===1) return $this->source->className($v['class']);
            if(isset($v['enum'],$v['case'])&&count($v)===2) {
                $key=$v['enum'].'::'.$v['case']; if(!isset($enums[$key])) throw new \RuntimeException('Enum assente/non sincronizzato: '.$key); return $enums[$key];
            }
            if(isset($v['concat'])&&count($v)===1) return $value($v['concat'][0]).$value($v['concat'][1]);
            return array_map($value,$v);
        };
        $walk=function(array $nodes,string $path,bool $protected=false) use(&$walk,$files,$router,$value,&$issues,&$origins) {
            foreach($nodes as $n) {
                try {
                if($n['kind']==='unknown') {$issues[]=['level'=>'unknown','path'=>$path,'message'=>$n['reason']];continue;}
                if($n['kind']==='include') { $p=$this->included($path,$n['target']); if(!isset($files[$p]))throw new \RuntimeException('Include mancante: '.$p); $walk($files[$p]['nodes'],$p,$protected); continue; }
                if(!empty($n['readOnly'])&&$n['kind']==='route')$issues[]=['level'=>'unknown','path'=>$path,'message'=>'Closure HOST conservata in sola lettura; serializzazione cache e corpo non eseguiti.'];
                $target=$router; $attributes=null;
                $before=count($router->declared);
                foreach($n['ops'] as $op) {
                    $args=array_map($value,$op['args']);
                    if($op['method']==='attributes') { $attributes=$args[0]; continue; }
                    if(in_array($op['method'],['get','post','put','patch','delete','options','match','any'],true)) {
                        $i=$op['method']==='match'?2:1;
                        $stack=$router->getGroupStack(); $groupController=$stack?($stack[array_key_last($stack)]['controller']??null):null;
                        if(!$groupController&&is_string($args[$i]??null)&&!str_contains($args[$i],'@')&&!str_contains($args[$i],'\\')) throw new \RuntimeException('Azione stringa non qualificata: usare controller esplicito.');
                        if(!$groupController&&is_string($args[$i]??null)&&!str_contains($args[$i],'@')) $args[$i]=[$args[$i],'__invoke'];
                    }
                    $target=$target->{$op['method']}(...$args);
                }
                if($n['kind']==='group') {
                    $callback=function()use(&$walk,$n,$path,$protected){$walk($n['children'],$path,$protected||!empty($n['readOnly']));};
                    if($attributes!==null) {if($target!==$router)throw new \RuntimeException('Attributi group ambigui.'); $router->group($attributes,$callback);} else $target->group($callback);
                }
                if($n['kind']==='route') {
                    unset($target);
                    foreach(array_slice($router->declared,$before) as $r) $origins[spl_object_id($r)]=['path'=>$path,'node'=>$n['id']??null,'readOnly'=>$protected||!empty($n['readOnly']),'nativeInertia'=>in_array('inertia',array_column($n['ops'],'method'),true)];
                }
                } catch(\Throwable $e) {$issues[]=['level'=>'error','path'=>$path,'node'=>$n['id']??null,'message'=>'Proiezione statica non dimostrata: '.$e->getMessage()];}
            }
        };
        foreach(config('myvue-framework.routes.roots',[]) as $context=>$path) {
            if(!isset($files[$path]))continue;
            $attrs=config('myvue-framework.routes.contexts.'.$context,[]);
            $router->group($attrs,function()use(&$walk,$files,$path){$walk($files[$path]['nodes'],$path);});
        }
        $rows=[]; foreach($router->declared as $r) $rows[]=$this->row($r,count($rows))+($origins[spl_object_id($r)]??[]);
        return ['rows'=>$rows,'issues'=>$issues,'collection'=>$router->getRoutes()];
    }
}
