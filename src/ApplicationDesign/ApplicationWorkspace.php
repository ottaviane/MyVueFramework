<?php
/** File: src/ApplicationDesign/ApplicationWorkspace.php — Versione 0.1.0 — 2026-12-08.
 * Progettazione Menu First: inventario correlato e contributo prospettico al writer MyRoutes.
 * Nessuna scrittura sorgenti, callback Inertia o database parallelo. APPLICATION_DESIGN_API.md.
 */
namespace MyVueFramework\ApplicationDesign;

use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Navigation\{NativeSources,NavigationWorkspace};
use MyVueFramework\Routes\{RouteCatalog,RouteSource,RouteWorkspace};
use MyVueFramework\Services\Installer\SafeFileWriter;

final class ApplicationWorkspace
{
    private array $hostRules=[];
    /** Regole HOST esplicite: metadati e middleware nativi; nessuna callback eseguita dal designer. */
    public function registerRule(string $id,string $title,array $middleware,string $description=''): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_-]*\z/D',$id)||isset($this->hostRules[$id])||$title===''||!$middleware||array_filter($middleware,fn($m)=>!is_string($m)||!preg_match('/\A[A-Za-z0-9_\\\\:.,@-]+\z/D',$m)))throw new \InvalidArgumentException('Regola HOST non valida o duplicata.');
        $this->hostRules[$id]=compact('id','title','middleware','description');
    }
    private function middleware(?Authenticatable $actor,array $rule): array
    {
        if(($rule['mode']??null)==='HOST'){
            $entry=$this->hostRules[$rule['hostRule']??'']??null;if(!$entry)throw new \RuntimeException('Regola HOST non registrata.');
            return array_values(array_unique(array_merge(['auth'],$entry['middleware'])));
        }
        return $this->navigation->authorizationMiddleware($actor,$rule);
    }
    public function __construct(private NavigationWorkspace $navigation,private NativeSources $native,private RouteCatalog $routes,private RouteSource $php,private SafeFileWriter $files) {}
    public function authorize(?Authenticatable $actor): void
    {
        $this->navigation->authorize($actor,'pages');$this->navigation->authorize($actor,'menus');
    }
    public function providers(): array
    {
        $out=[];
        foreach(app(\MyVueFramework\Inertia\ContextRegistry::class)->definitions() as $id=>$p) {
            $row=array_intersect_key($p,array_flip(['prop','module','mode','description','depends','identity','cache','refresh','invalidate']));
            $row['id']=$id;$row['authorization']=is_string($p['authorize'])?$p['authorize']:(!empty($p['authorize'])?'Regola HOST (non eseguita)':'Nessuna ulteriore');
            $row['availability']=!empty($p['available'])?'Condizione HOST (non eseguita)':'Dipende dall’attivazione del modulo';$out[]=$row;
        }return $out;
    }
    public function stamp(?Authenticatable $actor): string
    {
        return $this->native->withoutPersistentCache(fn()=>hash('sha256',json_encode([
            $this->navigation->watch($actor,'pages'),config('myvue-framework.pages'),config('myvue-framework.menus'),config('myvue-framework.inertia'),$this->providers(),$this->hostRules,
        ],JSON_THROW_ON_ERROR)));
    }
    public function scan(?Authenticatable $actor): array
    {
        $this->authorize($actor);
        return $this->native->withoutPersistentCache(function()use($actor){
            $nav=$this->navigation->scan($actor);$route=app(RouteWorkspace::class)->scan($actor);$owned=app(RouteWorkspace::class)->ownership($actor);
            foreach($nav['components'] as &$c){$c['classification']=isset($owned[$c['path']])?'MANAGED':($c['classification']==='SYSTEM'?'SYSTEM':($c['classification']==='HOST_PROTECTED'?'HOST_PROTECTED':'DETECTED'));}unset($c);
            $watch=$this->navigation->watch($actor,'pages');foreach($route['files'] as $file)$watch[$file['path']]=$file['hash'];foreach($route['controllers'] as $file)if(isset($file['hash']))$watch[$file['path']]=$file['hash'];ksort($watch);
            $branchRules=[];$walk=function($nodes,$path)use(&$walk,&$branchRules){foreach($nodes as $n){foreach($n['comments']??[] as $comment)if(preg_match('/@myvue-branch ([A-Za-z0-9_-]+)/',$comment,$m))$branchRules[$m[1]]=['path'=>$path,'node'=>$n['id'],'ops'=>$n['ops'],'managed'=>true,'ambiguous'=>isset($branchRules[$m[1]])];if(isset($n['children']))$walk($n['children'],$path);}};
            foreach($route['files'] as $file)if(isset($owned[$file['path']]))$walk($file['nodes'],$file['path']);
            $providers=$this->providers();$revision=app(\MyVueFramework\Groups\GroupsService::class)->revision();
            $token=hash('sha256',json_encode([$watch,$route['routes'],$route['middleware'],$owned,$revision,$this->stamp($actor)],JSON_THROW_ON_ERROR));
            return $nav+['routeInventory'=>$route,'ownership'=>$owned,'branchBindings'=>$branchRules,'hostRules'=>array_values($this->hostRules),'providers'=>$providers,'token'=>$token,
                'coverage'=>['scope'=>'Radici HOST configurate; AST statico e registri Laravel. Nessun resolver dati eseguito.','limitations'=>['Codice dinamico e alias non risolti restano protetti.','Le policy e i middleware non sono eseguiti: accesso effettivo da collaudare.','Le rotte runtime possono aver già sostituito dichiarazioni duplicate.']]];
        });
    }
    private function source(string $path): ?string {return is_file($this->files->path($path))?file_get_contents($this->files->path($path)):null;}
    private function catalogAllowed(array $source,bool $acquire): void
    {
        if(!in_array($source['classification'],['MANAGED','ABSENT'],true)&&!($source['classification']==='ACQUIRABLE'&&$acquire))throw new \RuntimeException('Acquisire esplicitamente il catalogo statico prima di modificarlo: '.$source['path']);
    }
    /** Un unico insieme di sorgenti prospettici; nessuna applicazione di sottopiani. */
    public function previewSources(?Authenticatable $actor,array $request): array
    {
        $this->authorize($actor);
        return $this->native->withoutPersistentCache(fn()=> $this->contribute($actor,$request));
    }
    private function contribute(?Authenticatable $actor,array $request): array
    {
        $scan=$this->scan($actor);
        if(!is_string($request['token']??null)||!hash_equals($scan['token'],$request['token']))abort(409,'L’applicativo è cambiato: aggiorna l’inventario e riconcilia la bozza.');
        $sources=$scan['sources'];$catalogs=$request['catalogs']??[];$changes=[];$ownership=$scan['ownership'];$watch=$this->navigation->watch($actor,'pages');
        foreach($request['acquireRoutes']??[] as $acquisition){
            if(count($request['acquireRoutes'])>1)throw new \RuntimeException('Acquisire un blocco HOST coerente alla volta.');
            $plan=app(RouteWorkspace::class)->preview($actor,['action'=>'acquire']+array_intersect_key($acquisition,array_flip(['path','node','target'])));
            if(!$plan['valid'])throw new \RuntimeException('Acquisizione HOST non dimostrata: consultare MyRoutes.');
            foreach($plan['operations'] as $o)$changes[$o['path']]=$o['after'];$ownership=$plan['ownershipAfter'];
        }
        if(!empty($request['bootstrapNavigation'])){foreach($sources as $s)if($s['classification']==='READ_ONLY')throw new \RuntimeException('Catalogo HOST dinamico: collegamento Bootstrap non dimostrabile automaticamente.');$path='resources/js/Navigation/Bootstrap.js';if($this->source($path)!==null)throw new \RuntimeException('Bootstrap HOST già esistente: conservarlo e verificarne l’integrazione.');$changes[$path]=$this->navigation->bootstrap();}
        $creations=$request['creations']??[];
        if(count($creations)>100)throw new \RuntimeException('Oltre 100 nuove pagine: dividere la modifica.');
        $pages=$sources['pages']['items'];$ids=[];
        foreach($creations as $creation){
            $id=$creation['id']??'';if(isset($ids[$id]))throw new \RuntimeException('Pagina duplicata nella bozza.');$ids[$id]=true;
            $local=$scan;$local['sources']['pages']['items']=$pages;$local['applicationOwnership']=$ownership;
            // Riutilizzo dello stesso generatore Navigation; le rotte precedenti sono visibili in memoria.
            [$part,$pages]=$this->routes->withSources($changes,fn()=> $this->navigation->wizard($actor,$creation+['menuMode'=>'defer'],$local));
            foreach($part as $path=>$code){if(str_ends_with($path,'.vue')&&isset($changes[$path]))throw new \RuntimeException('Componente duplicato nella bozza.');$changes[$path]=$code;if(!in_array($path,config('myvue-framework.routes.roots'),true))$ownership[$path]=hash('sha256',$code);}
        }
        foreach(['pages','menus','layouts'] as $kind){
            $values=$catalogs[$kind]??($kind==='pages'?$pages:$sources[$kind]['items']);
            if(!is_array($values))throw new \RuntimeException('Catalogo non strutturato.');
            if($kind==='pages')foreach($pages as $id=>$page)if(isset($ids[$id])){
                if(isset($values[$id])&&(($values[$id]['component']??null)!==$page['component']||($values[$id]['route']??null)!==($page['route']??null)))throw new \RuntimeException('La pagina creata non corrisponde alla bozza.');
                $values[$id]=array_replace($page,$values[$id]??[]);
            }
            $acquire=in_array($kind,$request['acquire']??[],true);
            if($values!==$sources[$kind]['items']||$acquire||(!empty($request['bootstrapNavigation'])&&$sources[$kind]['classification']==='ABSENT')){$this->catalogAllowed($sources[$kind],$acquire);$path=$sources[$kind]['path'];$changes[$path]=$this->native->render($kind,$values,$sources[$kind]);$ownership[$path]=hash('sha256',$changes[$path]);}
            $sources[$kind]['items']=$values;
        }
        foreach($sources['pages']['items'] as $id=>$p)foreach($scan['associations'] as $a)if(($a['certain']??false)&&($a['determined']??false)&&in_array($p['route']??null,$a['routes'],true)&&$a['component']!==($p['component']??null))throw new \RuntimeException('Rotta già associata a un altro componente Inertia: '.$id);
        $this->branchGroups($actor,$request,$scan,$sources,$creations,$changes,$ownership);
        foreach($changes as $path=>$code)if(isset($scan['ownership'][$path])&&hash('sha256',$this->source($path)??'')!==$scan['ownership'][$path])throw new \RuntimeException('Sorgente coinvolto modificato manualmente: riconciliare prima di applicare: '.$path);
        $components=$scan['components'];foreach($changes as $path=>$code)if(str_ends_with($path,'.vue'))$components[]=['name'=>substr($path,strlen(config('myvue-framework.pages.components'))+1,-4),'explicitLayout'=>false];
        $validation=app(RouteWorkspace::class)->validateSourceChanges($actor,$changes);$runtime=$validation['native']??$scan['routes'];
        $diagnostics=array_merge($this->navigation->diagnostics($actor,$sources['pages']['items'],$sources['menus']['items'],$sources['layouts']['items'],$components,$runtime,$this->routes->controllers($changes)),$validation['diagnostics']);
        foreach($runtime as $r)if(in_array('auth',$r['middleware'],true)&&in_array('guest',$r['middleware'],true))$diagnostics[]=['level'=>in_array($r['name'],array_column(array_column($creations,'page'),'route'),true)?'error':'warning','message'=>'Vincoli Guest e Autenticati incompatibili: '.($r['name']??$r['uri'])];
        foreach($sources['menus']['items'] as $items){$stack=$items;while($stack){$node=array_pop($stack);if(count($stack)>10000)throw new \RuntimeException('Menu troppo esteso.');foreach($node['children']??[] as $child)$stack[]=$child;}}
        foreach($diagnostics as &$issue){$issue['targets']=[];foreach($sources['pages']['items'] as $id=>$p)if(str_ends_with($issue['message'],': '.$id))$issue['targets'][]=['pageId'=>$id];}unset($issue);
        return ['module'=>'pages','configuration'=>config('myvue-framework.pages'),'changes'=>$changes,'watch'=>$watch,'ownership'=>$ownership,'diagnostics'=>$diagnostics,'previous'=>$scan['sources'],'proposed'=>$sources,'native'=>$runtime,'applicationStamp'=>$this->stamp($actor)];
    }
    /** Gruppi Laravel nativi: solo nuove rotte o gruppi già esplicitamente affidati. */
    private function branchGroups(?Authenticatable $actor,array $request,array $scan,array $sources,array $creations,array &$changes,array &$ownership): void
    {
        $rules=$request['branchRules']??[];$pageRules=$request['pageRules']??[];
        if(!$rules&&!$pageRules&&!$scan['branchBindings'])return;
        $parents=[];$nodes=[];$walk=function($items,$parent=null)use(&$walk,&$parents,&$nodes){foreach($items as $n){$id=$n['id']??'';if(!is_string($id)||!preg_match('/\A[A-Za-z0-9_-]+\z/D',$id)||isset($nodes[$id]))throw new \RuntimeException('Identificativo voce assente, duplicato o non valido.');$nodes[$id]=$n;$parents[$id]=$parent;$walk($n['children']??[],$id);}};
        foreach($sources['menus']['items'] as $items)$walk($items);
        foreach($rules as $id=>$rule)if(!isset($nodes[$id]))throw new \RuntimeException('Il ramo con autorizzazioni non esiste più: conservare il ramo o rimuovere esplicitamente il vincolo prima della voce.');
        $files=$this->routes->sourceFiles($changes);$edits=[];
        foreach($rules as $id=>$rule){
            $middleware=$this->middleware($actor,$rule);
            if(isset($scan['branchBindings'][$id])){
                if($scan['branchBindings'][$id]['ambiguous'])throw new \RuntimeException('Identificativo del gruppo duplicato nei sorgenti: riconciliare in MyRoutes.');
                if(empty($request['reviewSecurity']))throw new \RuntimeException('Confermare l’impatto su tutte le rotte del gruppo e sui riferimenti condivisi.');
                $binding=$scan['branchBindings'][$id];$path=$binding['path'];$entry=$files[$path]??null;
                if(!$entry||!$entry['editable']||!isset($ownership[$path]))throw new \RuntimeException('Gruppo protetto: usare gli strumenti avanzati.');
                $edits[$path]??=$entry['nodes'];$edit=function(&$items)use(&$edit,$id,$middleware){foreach($items as &$n){if(in_array('// @myvue-branch '.$id,$n['comments']??[],true)){$old=array_values(array_filter($n['ops'],fn($op)=>$op['method']==='middleware'));if(count($old)!==1||array_filter((array)($old[0]['args'][0]??[]),fn($m)=>!is_string($m)||(!in_array($m,['auth','guest'],true)&&!str_starts_with($m,'myvue.groups:')))||array_filter($n['ops'],fn($op)=>$op['method']==='withoutMiddleware'))throw new \RuntimeException('Il gruppo contiene protezioni HOST aggiuntive: usare MyRoutes senza sostituirle.');$n['ops']=array_values(array_filter($n['ops'],fn($op)=>$op['method']!=='middleware'));$n['ops'][]=['method'=>'middleware','args'=>[$middleware]];}if(isset($n['children']))$edit($n['children']);}};$edit($edits[$path]);
            }
        }
        // Anche un ramo ancora vuoto conserva la propria protezione nel PHP nativo.
        foreach($rules as $id=>$rule)if(!isset($scan['branchBindings'][$id])){
            $chain=[$id];$parent=$parents[$id];$target='routes/custom/application.php';
            while($parent!==null){if(isset($rules[$parent])||isset($scan['branchBindings'][$parent]))array_unshift($chain,$parent);if(isset($scan['branchBindings'][$parent]))$target=$scan['branchBindings'][$parent]['path'];$parent=$parents[$parent];}
            if(!isset($files[$target])){if($this->source($target)!==null&&!isset($changes[$target]))throw new \RuntimeException('File HOST non censito: nessuna sovrascrittura del gruppo.');$changes=array_merge($changes,$this->routes->link(config('myvue-framework.routes.roots.web'),$target,$changes));$changes[$target]="<?php\n";$files=$this->routes->sourceFiles($changes);$ownership[$target]=hash('sha256',$changes[$target]);}
            if(!$files[$target]['editable']||!isset($ownership[$target]))throw new \RuntimeException('Acquisire il file di rotte prima di collegare nuovi gruppi.');
            $edits[$target]??=$files[$target]['nodes'];
            $insertGroup=function(&$items,$depth=0)use(&$insertGroup,$chain,$rules,$scan,$actor){$branch=$chain[$depth];$mark='// @myvue-branch '.$branch;
                foreach($items as &$n)if($n['kind']==='group'&&in_array($mark,$n['comments']??[],true)){if(isset($chain[$depth+1]))$insertGroup($n['children'],$depth+1);return;}unset($n);
                if(!isset($rules[$branch]))throw new \RuntimeException('Gruppo ereditato non trovato nello stesso file: riconciliare in MyRoutes.');
                $n=['id'=>'branch-'.$branch,'kind'=>'group','comments'=>[$mark],'ops'=>[['method'=>'middleware','args'=>[$this->middleware($actor,$rules[$branch])]]],'children'=>[]];if(isset($chain[$depth+1]))$insertGroup($n['children'],$depth+1);$items[]=$n;
            };$insertGroup($edits[$target]);
        }
        foreach($creations as $creation){
            if(($creation['routeMode']??'reuse')!=='create')continue;
            $page=$creation['id'];$target=$creation['newRoute']['file']??'routes/custom/pages.php';$entry=$files[$target]??null;if(!$entry)throw new \RuntimeException('File nuovo non risolto.');$edits[$target]??=$entry['nodes'];
            $occurrences=array_values(array_filter($nodes,fn($n)=>($n['page']??null)===$page||($n['page']['$page']??null)===$page));
            $chains=[];foreach($occurrences as $occurrence){$chain=[];$id=$parents[$occurrence['id']];while($id!==null){if(isset($rules[$id])||isset($scan['branchBindings'][$id]))array_unshift($chain,$id);$id=$parents[$id];}$chains[json_encode($chain,JSON_THROW_ON_ERROR)]=$chain;}
            $chain=count($chains)===1?array_values($chains)[0]:[];
            if(count($chains)>1&&!isset($pageRules[$page]))throw new \RuntimeException('Pagina condivisa nuova: definire una protezione autonoma quando i rami hanno vincoli differenti.');
            $routeName=$creation['page']['route']??'';$leaf=null;
            foreach($edits[$target] as $i=>$node)if($node['kind']==='route')foreach($node['ops'] as $op)if($op['method']==='name'&&($op['args'][0]??null)===$routeName){$leaf=$node;unset($edits[$target][$i]);break 2;}
            if(!$leaf)throw new \RuntimeException('Nuova rotta non individuata in sicurezza.');
            if(isset($pageRules[$page]))$leaf['ops'][]=['method'=>'middleware','args'=>[$this->middleware($actor,$pageRules[$page])]];
            $pathRules=array_values(array_filter($chain,fn($id)=>isset($rules[$id])||isset($scan['branchBindings'][$id])));
            $insert=function(&$items,$depth=0)use(&$insert,$pathRules,$rules,$scan,$actor,$leaf){
                if(!isset($pathRules[$depth])){$items[]=$leaf;return;}$id=$pathRules[$depth];$mark='// @myvue-branch '.$id;
                foreach($items as &$n)if($n['kind']==='group'&&in_array($mark,$n['comments']??[],true)){$insert($n['children'],$depth+1);return;}unset($n);
                if(!isset($rules[$id]))throw new \RuntimeException('Il gruppo ereditato appartiene a un altro file: usare una rotta nello stesso gruppo o una protezione autonoma esplicita.');
                $n=['id'=>'branch-'.$id,'kind'=>'group','comments'=>[$mark],'ops'=>[['method'=>'middleware','args'=>[$this->middleware($actor,$rules[$id])]]],'children'=>[]];$insert($n['children'],$depth+1);$items[]=$n;
            };$insert($edits[$target]);
        }
        foreach($pageRules as $page=>$rule)if(!in_array($page,array_column($creations,'id'),true)){
            $p=$sources['pages']['items'][$page]??null;if(!$p||empty($p['route']))throw new \RuntimeException('Pagina senza rotta.');
            if(empty($request['reviewSecurity']))throw new \RuntimeException('Confermare l’impatto sulla destinazione condivisa.');
            $projection=$this->routes->project($files,app(RouteWorkspace::class)->enumMap($actor)['values']);$hits=array_values(array_filter($projection['rows'],fn($r)=>$r['name']===$p['route']));
            if(count($hits)!==1)throw new \RuntimeException('Origine rotta non univoca.');$hit=$hits[0];$path=$hit['path'];
            if(!isset($ownership[$path])||!$files[$path]['editable'])throw new \RuntimeException('Acquisire la rotta HOST prima di modificarne l’accesso.');
            $middleware=$this->middleware($actor,$rule);$edits[$path]??=$files[$path]['nodes'];
            $edit=function(&$items)use(&$edit,$hit,$middleware){foreach($items as &$n){if($n['id']===$hit['node']){if($n['kind']!=='route'||array_intersect(['resource','apiResource'],array_column($n['ops'],'method')))throw new \RuntimeException('Gruppo/resource: intervento avanzato necessario.');if($middleware)$n['ops'][]=['method'=>'middleware','args'=>[$middleware]];}if(isset($n['children']))$edit($n['children']);}};$edit($edits[$path]);
        }
        foreach($edits as $path=>$nodes){$changes[$path]="<?php\n".$files[$path]['preamble']."\n".$this->php->render(array_values($nodes));$ownership[$path]=hash('sha256',$changes[$path]);}
    }
}
