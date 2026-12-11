<?php
/** File: src/Navigation/NavigationWorkspace.php — Versione 0.2.1 — 2026-12-08.
 * Cataloghi HOST JS/TS, censimento SFC/Inertia, wizard coordinato; scrittura delegata a MyRoutes.
 * Nessun parsing nelle richieste ordinarie. PAGES_API.md/MENU_API.md.
 */
namespace MyVueFramework\Navigation;
use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Routes\{RouteWorkspace,RouteCatalog,RouteSource,ControllerSource};
use MyVueFramework\Services\Installer\SafeFileWriter;
use PhpParser\Node;

final class NavigationWorkspace
{
    public function __construct(private NativeSources $native,private SafeFileWriter $files,private RouteCatalog $routes,private RouteSource $php) {}
    public function authorize(?Authenticatable $actor,string $module): void
    {
        if(!in_array($module,['pages','menus'],true))abort(404);
        abort_unless(config('myvue-framework.'.$module.'.enabled'),404);app(RouteWorkspace::class)->authorize($actor);
    }
    private function inventory(string $directory): array
    {
        $base=$this->files->path($directory);if(!is_dir($base))return [];$out=[];$count=0;$entries=[];$bytes=0;
        $flush=function()use(&$entries,&$bytes,&$out,$directory){
            $this->native->warmVue(array_column($entries,'code'));
            foreach($entries as $entry){$path=$entry['path'];$row=['path'=>$path,'name'=>substr($path,strlen($directory)+1,-4),'hash'=>hash('sha256',$entry['code'])];
                try{$parsed=$this->native->parse($entry['code'],'vue');$out[]=$row+['classification'=>'HOST_ACQUIRABLE']+$parsed;}
                catch(\Throwable $e){$out[]=$row+['classification'=>'HOST_PROTECTED','reason'=>$e->getMessage()];}
            }
            $entries=[];$bytes=0;
        };
        foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base,\FilesystemIterator::SKIP_DOTS)) as $file) {
            if(++$count>2000)throw new \RuntimeException('Oltre 2000 file: restringere le radici frontend HOST.');
            if($file->isLink()||$file->getExtension()!=='vue')continue;
            $path=$directory.'/'.str_replace(DIRECTORY_SEPARATOR,'/',substr($file->getPathname(),strlen($base)+1));$this->files->path($path);
            if(count($entries)>=64||$bytes+$file->getSize()>524288)$flush();
            if($file->getSize()>2097152){$out[]=['path'=>$path,'name'=>substr($path,strlen($directory)+1,-4),'hash'=>hash_file('sha256',$file->getPathname()),'classification'=>'HOST_PROTECTED','reason'=>'Sorgente oltre 2 MiB'];continue;}
            $code=file_get_contents($file->getPathname());if($code===false)throw new \RuntimeException('Sorgente Vue non leggibile.');
            $entries[]=['path'=>$path,'code'=>$code];$bytes+=strlen($code);
        }
        $flush();return $out;
    }
    public function scan(?Authenticatable $actor,string $module='pages'): array
    {
        $this->authorize($actor,$module);$ownership=app(RouteWorkspace::class)->ownership($actor);$sources=[];
        foreach(['pages','menus','layouts'] as $kind){$entry=$this->native->definitions($kind);if($entry['classification']==='ACQUIRABLE'&&isset($ownership[$entry['path']]))$entry['classification']='MANAGED';$sources[$kind]=$entry;}
        $components=$this->inventory(config('myvue-framework.pages.components','resources/js/Pages'));$layouts=$this->inventory(config('myvue-framework.pages.layout_components','resources/js/Layouts'));foreach($layouts as &$layout)$layout['import']=$this->native->relative(dirname($this->native->path('layouts')),$layout['path']);unset($layout);
        $associations=[];$controllers=$this->routes->controllers();
        foreach($controllers as $c)if(isset($c['class'])) {
            try{$ast=$this->php->ast(file_get_contents($this->files->path($c['path'])));$finder=new \PhpParser\NodeFinder;
                foreach($finder->findInstanceOf($ast,Node\Stmt\ClassMethod::class) as $method)foreach($finder->findInstanceOf($method,Node\Expr\StaticCall::class) as $call) {
                    if(!$call->class instanceof Node\Name||$call->class->toString()!=='Inertia\\Inertia'||!$call->name instanceof Node\Identifier||$call->name->toString()!=='render')continue;
                    $component=$call->args[0]->value??null;
                    $associations[]=['component'=>$component instanceof Node\Scalar\String_?$component->value:null,'action'=>$c['class'].'@'.$method->name->toString(),'determined'=>$component instanceof Node\Scalar\String_,'certain'=>count($finder->find($method,fn($n)=>$n instanceof Node\Expr\StaticCall&&$n->name instanceof Node\Identifier&&$n->name->toString()==='render'))===1&&(bool)array_filter($method->stmts??[],fn($statement)=>$statement instanceof Node\Stmt\Return_&&$statement->expr===$call)];
                }
            }catch(\Throwable){$associations[]=['component'=>null,'action'=>$c['class'],'determined'=>false];}
        }
        $runtime=$this->routes->runtime();foreach($runtime as $r)if(ltrim($r['action'],'\\')==='Inertia\\Controller@__invoke'&&is_string($r['defaults']['component']??null))$associations[]=['component'=>$r['defaults']['component'],'action'=>$r['action'],'determined'=>true,'certain'=>true,'routes'=>[$r['name']]];foreach($associations as &$a)$a['routes']??=array_values(array_map(fn($r)=>$r['name'],array_filter($runtime,fn($r)=>$r['action']===$a['action'])));unset($a);
        foreach($components as &$component){$component['associations']=array_values(array_filter($associations,fn($a)=>$a['component']===$component['name']));$component['managedBy']=array_keys(array_filter($sources['pages']['items'],fn($p)=>($p['component']??null)===$component['name']));if($component['managedBy'])$component['classification']='MANAGED';elseif(!$component['associations']&&$component['classification']==='HOST_ACQUIRABLE')$component['classification']='HOST_UNDETERMINED';if(str_starts_with($component['name'],'MyVue/'))$component['classification']='SYSTEM';}unset($component);
        $groups=app(\MyVueFramework\Groups\GroupsService::class);
        return ['sources'=>$sources,'components'=>$components,'layouts'=>$layouts,'associations'=>$associations,'routes'=>$runtime,'controllers'=>$controllers,'groups'=>$groups->exportStructure($actor),'enums'=>app(RouteWorkspace::class)->enumMap($actor),'diagnostics'=>$this->diagnostics($actor,$sources['pages']['items'],$sources['menus']['items'],$sources['layouts']['items'],$components,$runtime,$controllers),'writeEnabled'=>app()->environment(['local','development','testing'])&&config('myvue-framework.routes.write_enabled'),'note'=>'La visibilità non autorizza accessi. Package esterni non acquisiti/scansionati; associazioni dinamiche non presunte.'];
    }
    private function groupValues(mixed $value,array $map): mixed
    {
        if(!is_array($value))return $value;
        if(isset($value['$group'])&&count($value)===1){$key=array_filter(array_keys($map),fn($key)=>str_ends_with($key,'::'.$value['$group']));if(count($key)!==1)throw new \RuntimeException('Enum gruppo assente/non sincronizzato: '.$value['$group']);return $map[array_values($key)[0]];}
        return array_map(fn($v)=>$this->groupValues($v,$map),$value);
    }
    public function diagnostics(?Authenticatable $actor,array $pages,array $menus,array $layouts,array $components,array $routes,array $controllers=[]): array
    {
        $issues=[];$names=array_column($routes,null,'name');$files=array_column($components,null,'name');$enum=app(RouteWorkspace::class)->enumMap($actor);$known=array_column(app(\MyVueFramework\Groups\GroupsService::class)->rows(),'uuid');
        $visibility=function($v,$id)use(&$issues,$enum,$known){
            if(!is_array($v)||!in_array($v['mode']??'ALWAYS',['ALWAYS','NEVER','GUEST','AUTH','GROUP_ANY','GROUP_ALL','ADMIN','DEVELOPER'],true)){$issues[]=['level'=>'error','message'=>'Visibilità non valida: '.$id];return;}
            if(in_array($v['mode']??'ALWAYS',['GROUP_ANY','GROUP_ALL'],true)&&empty($v['groups']))$issues[]=['level'=>'error','message'=>'Selezionare gruppi espliciti: '.$id];
            foreach($v['groups']??[] as $g){try{$uuid=$this->groupValues($g,$enum['values']);if(!is_string($uuid)||!in_array($uuid,$known,true))throw new \RuntimeException('Gruppo mancante');}catch(\Throwable){$issues[]=['level'=>'error','message'=>'Gruppo o enum non disponibile: '.$id];}}
        };
        foreach($layouts as $id=>$layout){try{if(!is_array($layout)||!isset($layout['$import'])||!is_file($this->files->path($this->native->layoutFile($layout['$import']))))throw new \RuntimeException('Assente');}catch(\Throwable){$issues[]=['level'=>'error','message'=>'Layout mancante o import non dimostrato: '.$id];}}
        try{$global=app(\MyVueFramework\Config\MyConfigService::class)->get('pages.default_layout');if($global!==''&&!isset($layouts[$global]))$issues[]=['level'=>'error','message'=>'Layout globale MyConfig non presente nel catalogo: '.$global];}catch(\Throwable){$issues[]=['level'=>'unknown','message'=>'Configurazione layout globale non disponibile: verificare attivazione catalogo MyConfig.'];}
        foreach($pages as $id=>$p) {
            try{$this->native->identifier($id);}catch(\Throwable){$issues[]=['level'=>'error','message'=>'Identificativo pagina non valido: '.$id];}
            if(!is_array($p)){$issues[]=['level'=>'error','message'=>'Definizione pagina non valida: '.$id];continue;}
            $visibility($p['visibility']??[],$id);
            if(!isset($files[$p['component']??'']))$issues[]=['level'=>'error','message'=>'Componente mancante: '.$id];
            if(($p['layoutMode']??'GLOBAL')==='SPECIFIC'&&!isset($layouts[$p['layout']??'']))$issues[]=['level'=>'error','message'=>'Layout specifico mancante: '.$id];
            if(!in_array($p['layoutMode']??'GLOBAL',['GLOBAL','SPECIFIC','NONE'],true))$issues[]=['level'=>'error','message'=>'Modalità layout non valida: '.$id];
            if(($files[$p['component']??'']['explicitLayout']??false)&&($p['layoutManaged']??false))$issues[]=['level'=>'error','message'=>'Layout HOST esplicito: non applicare un secondo layout. '.$id];
            if(empty($p['route'])){$issues[]=['level'=>'unknown','message'=>'Pagina senza associazione di rotta determinata: '.$id];continue;}
            if(!isset($names[$p['route']])){$issues[]=['level'=>'error','message'=>'Rotta inesistente: '.$p['route']];continue;}
            $route=$names[$p['route']];
            $classes=array_column($controllers?:$this->routes->controllers(),null,'class');[$class,$action]=array_pad(explode('@',ltrim($route['action'],'\\'),2),2,'__invoke');
            if(!in_array($class,['Closure','Inertia\\Controller'],true)&&!str_starts_with($class,'Illuminate\\Routing\\')) {
                if(!isset($classes[$class]))$issues[]=['level'=>str_starts_with($class,rtrim(app()->getNamespace(),'\\').'\\Http\\Controllers\\')?'error':'unknown','message'=>'Controller non dimostrato dal catalogo HOST: '.$class];
                elseif(!in_array($action,$classes[$class]['actions'],true))$issues[]=['level'=>empty($classes[$class]['extends'])&&empty($classes[$class]['hasTraits'])?'error':'unknown','message'=>'Action non presente nei metodi pubblici diretti; eventuale ereditarietà HOST non eseguita: '.$route['action']];
            }
            foreach($route['parameters'] as $parameter)if(!array_key_exists($parameter,$p['parameters']??[])&&!str_contains($route['uri'],'{'.$parameter.'?}'))$issues[]=['level'=>'warning','message'=>'Parametro obbligatorio da fornire nel contesto HOST: '.$id.'.'.$parameter];
            $middlewares=(array)$route['middleware'];$v=$p['visibility']['mode']??'ALWAYS';
            if($v!=='ALWAYS'&&$v!=='NEVER'&&!array_filter($middlewares,fn($m)=>is_string($m)&&(str_starts_with($m,'auth')||str_starts_with($m,'myvue.groups:'))))$issues[]=['level'=>'unknown','message'=>'Autorizzazione non dimostrata dai middleware dichiarati (eventuali policy HOST non eseguite): '.$id];
        }
        $ids=[];$work=[];foreach($menus as $id=>$items){try{$this->native->identifier($id);}catch(\Throwable){$issues[]=['level'=>'error','message'=>'Identificativo menu non valido.'];}if(!is_array($items)){$issues[]=['level'=>'error','message'=>'Menu non valido: '.$id];continue;}foreach($items as $item)$work[]=$item;}
        while($work){$n=array_pop($work);if(!is_array($n)){$issues[]=['level'=>'error','message'=>'Voce menu non valida.'];continue;}$id=$n['id']??'';if(!$id||isset($ids[$id])){$issues[]=['level'=>'error','message'=>'ID voce assente/duplicato: '.$id];continue;}$ids[$id]=true;$visibility($n['visibility']??[],$id);$type=$n['type']??'';
            if(!in_array($type,['PAGE','ROUTE','URL','GROUP','DIVIDER','LABEL'],true))$issues[]=['level'=>'error','message'=>'Tipo voce non valido: '.$id];
            $page=is_array($n['page']??null)?($n['page']['$page']??''):($n['page']??'');if($type==='PAGE'&&!isset($pages[$page]))$issues[]=['level'=>'error','message'=>'Pagina orfana: '.$id];
            if($type==='ROUTE'&&!isset($names[$n['route']??'']))$issues[]=['level'=>'error','message'=>'Rotta menu mancante: '.$id];
            if($type==='URL'&&(!is_string($n['url']??null)||!preg_match('~\A(?:/(?!/)|\#|https?://|mailto:|tel:)~i',$n['url'])||preg_match('/[\\\\\x00-\x20]/',$n['url'])))$issues[]=['level'=>'error','message'=>'URL non sicuro: '.$id];
            foreach($n['children']??[] as $child)$work[]=$child;
        }return $issues;
    }
    public function previewSources(?Authenticatable $actor,array $request): array
    {
        $module=$request['module']??'pages';$this->authorize($actor,$module);$scan=$this->scan($actor,$module);$kind=$module;$operation=$request['operation']??'replace';$changes=[];$owned=app(RouteWorkspace::class)->ownership($actor);$own=$owned;$watch=[];
        foreach($scan['sources'] as $s)$watch[$s['path']]=$s['hash'];foreach(['js','ts'] as $type){$enumPath=config('myvue-framework.groups.enums.'.$type);if(is_string($enumPath))$watch[$enumPath]=is_file($this->files->path($enumPath))?hash_file('sha256',$this->files->path($enumPath)):null;}foreach(array_merge($scan['components'],$scan['layouts']) as $c)$watch[$c['path']]=$c['hash'];
        $bootstrapPath='resources/js/Navigation/Bootstrap.js';$watch[$bootstrapPath]=is_file($this->files->path($bootstrapPath))?hash_file('sha256',$this->files->path($bootstrapPath)):null;
        $items=$request['items']??null;$sources=$scan['sources'];
        if($operation==='bootstrap') {
            $path='resources/js/Navigation/Bootstrap.js';if(is_file($this->files->path($path)))throw new \RuntimeException('Bootstrap HOST esistente: nessuna sovrascrittura.');
            $changes[$path]=$this->bootstrap();
            foreach(['pages','menus','layouts'] as $k)if($sources[$k]['classification']==='ABSENT')$changes[$sources[$k]['path']]=$this->native->render($k,[]);elseif($sources[$k]['classification']==='READ_ONLY')throw new \RuntimeException('Catalogo dinamico: bootstrap non dimostrabile.');
        } elseif($operation==='acquire') {
            $kind=$request['kind']??$module;if(!in_array($kind,['pages','menus','layouts'],true))throw new \RuntimeException('Catalogo non consentito.');$s=$sources[$kind];if($s['classification']!=='ACQUIRABLE')throw new \RuntimeException('Acquisizione solo di cataloghi statici esistenti.');$own[$s['path']]=$s['hash'];
        } elseif($operation==='rename') {
            if($module!=='pages')throw new \RuntimeException('Rinomina riservata alle pagine.');
            $old=$request['old']??'';$new=$request['new']??'';$this->native->identifier($new);
            if(!isset($sources['pages']['items'][$old])||isset($sources['pages']['items'][$new]))throw new \RuntimeException('Identificativo assente o destinazione già presente.');
            foreach(['pages','menus'] as $k)if($sources[$k]['classification']!=='MANAGED'&&$sources[$k]['classification']!=='ABSENT')throw new \RuntimeException('Rinomina coordinata: acquisire prima pagine e menu.');
            $sources['pages']['items'][$new]=$sources['pages']['items'][$old];unset($sources['pages']['items'][$old]);
            $rewrite=function(&$items)use(&$rewrite,$old,$new){foreach($items as &$n){if(($n['page']??null)===$old)$n['page']=$new;if(($n['page']['$page']??null)===$old)$n['page']=['$page'=>$new];if(isset($n['children']))$rewrite($n['children']);}};
            foreach($sources['menus']['items'] as &$items)$rewrite($items);unset($items);
            foreach(['pages','menus'] as $k){$changes[$sources[$k]['path']]=$this->native->render($k,$sources[$k]['items'],$sources[$k]);$own[$sources[$k]['path']]=hash('sha256',$changes[$sources[$k]['path']]);}
        } elseif($operation==='wizard') {
            if($module!=='pages')throw new \RuntimeException('Wizard riservato a MyPages.');
            [$changes,$items,$menuItems]=$this->wizard($actor,$request,$scan);$sources['pages']['items']=$items;$sources['menus']['items']=$menuItems;
            foreach(['pages'=>$items,'menus'=>$menuItems] as $k=>$values){if($k==='menus'&&$values===$scan['sources']['menus']['items'])continue;$s=$sources[$k];if($s['classification']!=='ABSENT'&&$s['classification']!=='MANAGED')throw new \RuntimeException('Acquisire prima il catalogo '.$k);$changes[$s['path']]=$this->native->render($k,$values,$s);$own[$s['path']]=hash('sha256',$changes[$s['path']]);}
        } else {
            if(!is_array($items))throw new \RuntimeException('Definizioni strutturate richieste.');$kind=$request['kind']??$module;if(!in_array($kind,['pages','menus','layouts'],true)||($module==='menus'&&$kind!=='menus'))throw new \RuntimeException('Catalogo non consentito.');
            $s=$sources[$kind];if(!in_array($s['classification'],['MANAGED','ABSENT'],true))throw new \RuntimeException('Catalogo protetto o non affidato: acquisire esplicitamente.');
            $sources[$kind]['items']=$items;$changes[$s['path']]=$this->native->render($kind,$items,$s);$own[$s['path']]=hash('sha256',$changes[$s['path']]);
        }
        if($operation!=='wizard'&&isset($request['routeAuthorization'])) {
            $page=$sources['pages']['items'][$request['pageId']??'']??null;if(!$page||empty($page['route']))throw new \RuntimeException('Selezionare una pagina con rotta.');
            $changes=array_merge($changes,$this->protectRoute($actor,$page['route'],$request['routeAuthorization']));
        }
        foreach($sources['pages']['items'] as $id=>$page)foreach($scan['associations'] as $association)if(($association['certain']??false)&&$association['determined']&&in_array($page['route']??null,$association['routes'],true)&&$association['component']!==($page['component']??null))throw new \RuntimeException('Rotta già associata a un altro componente Inertia: '.$id);
        $components=$scan['components'];foreach($changes as $path=>$code)if(str_ends_with($path,'.vue'))$components[]=['name'=>substr($path,strlen(config('myvue-framework.pages.components'))+1,-4),'explicitLayout'=>false];
        $runtime=$scan['routes'];$routeValidation=app(RouteWorkspace::class)->validateSourceChanges($actor,$changes);
        if(isset($routeValidation['native']))$runtime=$routeValidation['native'];
        $diagnostics=array_merge($this->diagnostics($actor,$sources['pages']['items'],$sources['menus']['items'],$sources['layouts']['items'],$components,$runtime,$this->routes->controllers($changes)),$routeValidation['diagnostics']);
        return ['module'=>$module,'configuration'=>config('myvue-framework.pages'),'changes'=>$changes,'watch'=>$watch,'ownership'=>$own,'diagnostics'=>$diagnostics,'previous'=>$scan['sources'],'proposed'=>$sources,'native'=>$runtime];
    }
    public function watch(?Authenticatable $actor,string $module): array
    {
        $this->authorize($actor,$module);$watch=[];
        foreach(['pages','menus','layouts'] as $kind){$entry=$this->native->definitions($kind);$watch[$entry['path']]=$entry['hash'];}
        foreach(array_merge($this->inventory(config('myvue-framework.pages.components')),$this->inventory(config('myvue-framework.pages.layout_components','resources/js/Layouts'))) as $file)$watch[$file['path']]=$file['hash'];
        $bootstrap='resources/js/Navigation/Bootstrap.js';$watch[$bootstrap]=is_file($this->files->path($bootstrap))?hash_file('sha256',$this->files->path($bootstrap)):null;
        foreach(['js','ts'] as $type){$path=config('myvue-framework.groups.enums.'.$type);if(is_string($path))$watch[$path]=is_file($this->files->path($path))?hash_file('sha256',$this->files->path($path)):null;}ksort($watch);return $watch;
    }
    public function bootstrap(): string
    {
        $lines=["/* MyPages/MyMenu HOST bootstrap 0.1.0; importazione e resolver soltanto opt-in. */", "import { configureNavigation, applyPageLayout } from '@MyVueFramework/Navigation/Navigation.js';"];
        foreach(['pages','menus','layouts'] as $kind)$lines[]='import { '.ucfirst($kind).' } from '.json_encode($this->native->relative('resources/js/Navigation',$this->native->path($kind))).';';
        $lines[]='configureNavigation({ pages: Pages, menus: Menus, layouts: Layouts });';
        $lines[]='export async function resolveNavigationPage(name, hostResolver) { const module = await hostResolver(name); return applyPageLayout(module, name); }';
        return implode("\n",$lines)."\n";
    }
    public function authorizationMiddleware(?Authenticatable $actor,array $rule): array
    {
        $mode=$rule['mode']??'ALWAYS';if($mode==='ALWAYS')return [];if($mode==='AUTH')return ['auth'];if($mode==='GUEST')return ['guest'];
        if(in_array($mode,['ADMIN','DEVELOPER'],true))return ['auth','myvue.groups:'.strtolower($mode)];
        if(!in_array($mode,['GROUP_ANY','GROUP_ALL'],true)||empty($rule['groups']))throw new \RuntimeException('Autorizzazione di rotta non valida; NEVER non genera un middleware fittizio.');
        $map=app(RouteWorkspace::class)->enumMap($actor)['values'];$values=$this->groupValues($rule['groups'],$map);$known=array_column(app(\MyVueFramework\Groups\GroupsService::class)->rows(),'uuid');
        foreach($values as $uuid)if(!is_string($uuid)||!in_array($uuid,$known,true))throw new \RuntimeException('Gruppo autorizzativo assente.');
        return ['auth','myvue.groups:'.($mode==='GROUP_ANY'?'any':'all').','.implode(',',$values)];
    }
    private function protectRoute(?Authenticatable $actor,string $name,array $rule): array
    {
        $files=$this->routes->sourceFiles();$enum=app(RouteWorkspace::class)->enumMap($actor);$projection=$this->routes->project($files,$enum['values']);$hits=array_values(array_filter($projection['rows'],fn($r)=>$r['name']===$name));
        if(count($hits)!==1)throw new \RuntimeException('Origine della rotta non univoca: usare MyRoutes.');$hit=$hits[0];$path=$hit['path'];$entry=$files[$path];$owned=app(RouteWorkspace::class)->ownership($actor);
        if(!$entry['editable']||!isset($owned[$path]))throw new \RuntimeException('Acquisire la rotta in MyRoutes prima di modificarne l’accesso.');
        $middleware=$this->authorizationMiddleware($actor,$rule);$nodes=$entry['nodes'];$found=false;
        $edit=function(&$items)use(&$edit,&$found,$hit,$middleware){foreach($items as &$n){if($n['id']===$hit['node']){if($n['kind']!=='route'||array_intersect(['resource','apiResource'],array_column($n['ops'],'method')))throw new \RuntimeException('Autorizzazioni resource/gruppo da configurare esplicitamente in MyRoutes.');if($middleware)$n['ops'][]=['method'=>'middleware','args'=>[$middleware]];$found=true;}if(isset($n['children']))$edit($n['children']);}};$edit($nodes);
        if(!$found)throw new \RuntimeException('Dichiarazione non trovata.');return [$path=>"<?php\n".$entry['preamble']."\n".$this->php->render($nodes)];
    }
    public function wizard(?Authenticatable $actor,array $request,array $scan): array
    {
        $this->authorize($actor,'pages');
        $p=$request['page']??[];$id=$request['id']??'';$this->native->identifier($id);if(isset($scan['sources']['pages']['items'][$id]))throw new \RuntimeException('Identificativo pagina già esistente.');
        $name=$p['component']??'';if(!is_string($name)||!preg_match('~\A[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*\z~D',$name)||str_starts_with($name,'MyVue/'))throw new \RuntimeException('Componente HOST non valido o di sistema.');
        $changes=[];$componentPath=config('myvue-framework.pages.components').'/'.$name.'.vue';
        if(($request['componentMode']??'create')==='create') {
            if(is_file($this->files->path($componentPath)))throw new \RuntimeException('Componente esistente: scegliere Riutilizza.');
            $title=(string)($p['title']??$id);$text=json_encode($title,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);$lang=$request['language']??'js';if(!in_array($lang,['js','ts'],true))throw new \RuntimeException('Linguaggio non valido.');
            $changes[$componentPath]="<!-- Pagina HOST generata da MyPages 0.1.0; implementare il contenuto applicativo. -->\n<script setup".($lang==='ts'?' lang="ts"':'').">\nimport { Head } from '@inertiajs/vue3'\nconst pageTitle = $text;\n</script>\n<template>\n  <Head :title=\"pageTitle\" />\n  <main><h1 v-text=\"pageTitle\" /></main>\n</template>\n";
            $p['layoutManaged']=true;
        } else {
            $existing=array_values(array_filter($scan['components'],fn($c)=>$c['name']===$name));if(!$existing||$existing[0]['classification']==='HOST_PROTECTED')throw new \RuntimeException('Componente non disponibile.');if(($p['layoutManaged']??false)&&($existing[0]['explicitLayout']??false))throw new \RuntimeException('Layout HOST esplicito: acquisizione del layout non automatica.');
        }
        $routeMode=$request['routeMode']??'reuse';
        if($routeMode==='reuse'&&isset($request['routeAuthorization']))$changes=array_merge($changes,$this->protectRoute($actor,$p['route']??'',$request['routeAuthorization']));
        if($routeMode==='create') {
            $route=$request['newRoute']??[];$target=$route['file']??'routes/custom/pages.php';$this->routes->routePath($target);if(!str_starts_with($target,'routes/custom/'))throw new \RuntimeException('Rotte nuove solo in routes/custom/.');
            $files=$this->routes->sourceFiles();$targetEntry=$files[$target]??null;$ownership=$scan['applicationOwnership']??app(RouteWorkspace::class)->ownership($actor);
            if(!$targetEntry&&is_file($this->files->path($target)))throw new \RuntimeException('File rotte HOST esistente ma non censito: nessuna sovrascrittura. Acquisirlo esplicitamente in MyRoutes.');
            if($targetEntry&&(!$targetEntry['editable']||!isset($ownership[$target])))throw new \RuntimeException('Acquisire prima il file delle rotte.');
            $controllerMode=$request['controllerMode']??'defer';$ops=[];
            if($controllerMode==='defer')$ops[]=['method'=>'inertia','args'=>[$route['uri']??'/example',$name]];
            else {
                $class=$request['controller']??'';$method=$request['method']??'index';$this->php->className($class);$this->native->identifier($method);
                if(in_array($controllerMode,['create','action'],true)) {
                    $o=app(ControllerSource::class)->preview(['action'=>$controllerMode==='create'?'controller':'action','class'=>$class,'method'=>$method,'type'=>'simple']);
                    if($controllerMode==='create') {
                        $finder=new \PhpParser\NodeFinder;$ast=$this->php->ast($o['after']);$classNode=$finder->findFirstInstanceOf($ast,Node\Stmt\Class_::class);$insert="\n    public function $method()\n    {\n        return \\Inertia\\Inertia::render(".var_export($name,true).");\n    }\n";$o['after']=substr_replace($o['after'],$insert,$classNode->getEndFilePos(),0);
                    } else {
                        $ast=$this->php->ast($o['after']);$finder=new \PhpParser\NodeFinder;$methods=$finder->find($ast,fn($n)=>$n instanceof Node\Stmt\ClassMethod&&$n->name->toString()===$method);if(count($methods)!==1)throw new \RuntimeException('Action non univoca.');$m=array_values($methods)[0];$start=$m->getStartFilePos();$brace=strpos($o['after'],'{',$start);$o['after']=substr_replace($o['after'],"{\n        return \\Inertia\\Inertia::render(".var_export($name,true).");\n    }",$brace,$m->getEndFilePos()-$brace+1);
                    }$this->php->ast($o['after']);$changes[$o['path']]=$o['after'];
                }
                $ops[]=['method'=>strtolower($route['method']??'GET'),'args'=>[$route['uri']??'/example',[['class'=>$class],$method]]];
            }
            $ops[]=['method'=>'name','args'=>[$p['route']??'example.index']];if(isset($request['routeAuthorization']))$route['middleware']=array_values(array_unique(array_merge($route['middleware']??[],$this->authorizationMiddleware($actor,$request['routeAuthorization']))));if(!empty($route['middleware']))$ops[]=['method'=>'middleware','args'=>[$route['middleware']]];
            $nodes=$targetEntry['nodes']??[];$nodes[]=['id'=>'wizard','kind'=>'route','ops'=>$ops];
            $changes[$target]="<?php\n".($targetEntry['preamble']??'')."\n".$this->php->render($nodes);
            if(!$targetEntry)$changes=array_merge($changes,$this->routes->link($route['parent']??config('myvue-framework.routes.roots.web'),$target));
        } elseif($routeMode==='defer')unset($p['route']);elseif($routeMode!=='reuse')throw new \RuntimeException('Modalità rotta non valida.');
        $pages=$scan['sources']['pages']['items'];$pages[$id]=$p;$menus=$scan['sources']['menus']['items'];
        if(($request['menuMode']??'defer')==='attach') {
            $menu=$request['menu']??'MAIN';$this->native->identifier($menu);$node=['id'=>$request['menuItem']??strtolower($id),'type'=>'PAGE','page'=>$id];$parent=$request['menuParent']??null;
            if($parent){$found=false;$insert=function(&$items)use(&$insert,&$found,$parent,$node){foreach($items as &$n){if($n['id']===$parent){$n['children'][]=$node;$found=true;return;}if(isset($n['children']))$insert($n['children']);}};$items=$menus[$menu]??[];$insert($items);if(!$found)throw new \RuntimeException('Gruppo menu non trovato.');$menus[$menu]=$items;}else $menus[$menu][]=$node;
        }return [$changes,$pages,$menus];
    }
}
