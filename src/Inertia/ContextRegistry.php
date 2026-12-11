<?php
/** File: src/Inertia/ContextRegistry.php — Versione 0.1.0 — 2026-12-07.
 * Catalogo modulare MyInertia: metadata singleton, valori esclusivamente per Request.
 * Chiavi piatte native per optional/deferred/once e compatibilità HOST. API INERTIA_API.md.
 */
namespace MyVueFramework\Inertia;
use Illuminate\Http\Request;
use Inertia\Inertia;
use MyVueFramework\Services\Installer\DependencyCatalog;

final class ContextRegistry
{
    private array $host=[];
    private ?array $metadata=null;
    public function register(string $id,callable|string $resolve,array $options=[]): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]*\z/D',$id)||isset($this->definitions()[$id]))throw new \LogicException('Provider MyInertia duplicato/non valido: '.$id);
        $entry=$options+['prop'=>'myvueHost_'.$id,'module'=>null,'description'=>'Contesto HOST','depends'=>[],'available'=>null,'authorize'=>null,'mode'=>'LAZY','identity'=>true,'refresh'=>'partial reload esplicito','invalidate'=>'nuova richiesta/identità','cache'=>'request'];
        if(!preg_match('/\AmyvueHost_[a-z][a-z0-9_]*\z/D',$entry['prop']))throw new \LogicException('Un provider HOST deve usare una chiave myvueHost_<id> dedicata.');
        if(!in_array($entry['mode'],['ALWAYS','LAZY','OPTIONAL','DEFERRED','ONCE'],true)||($entry['mode']==='ONCE'&&($entry['identity']||$entry['authorize']!==null))||$entry['cache']!=='request')throw new \LogicException('Modalità/cache non sicura: ONCE solo per dati non personali, cache richiesta.');
        foreach(['description','refresh','invalidate','cache'] as $field)if(!is_string($entry[$field])||strlen($entry[$field])>1000)throw new \LogicException('Metadati provider non validi: '.$field);
        if(!is_array($entry['depends'])||array_filter($entry['depends'],fn($value)=>!is_string($value)||!preg_match('/\A[a-z][a-z0-9_]*\z/D',$value)))throw new \LogicException('Dipendenze provider non valide.');
        if(!is_bool($entry['identity'])||($entry['module']!==null&&!is_string($entry['module']))||$entry['authorize']==='')throw new \LogicException('Scope/autorizzazione provider non validi.');
        $entry['resolve']=$resolve;$this->host[$id]=$entry;$this->metadata=null;
        try{$this->definitions();}catch(\Throwable $e){unset($this->host[$id]);$this->metadata=null;throw $e;}
    }
    public function definitions(): array
    {
        if($this->metadata!==null)return $this->metadata;
        $all=[];$props=['myvueContext'=>true];
        foreach(app(DependencyCatalog::class)->modules() as $module=>$definition)foreach($definition['contexts']??[] as $id=>$provider){
            if(isset($all[$id]))throw new \LogicException('Provider duplicato nel catalogo moduli.');
            $all[$id]=$provider+['module'=>$module,'mode'=>'LAZY','depends'=>[],'description'=>$id,'identity'=>true,'cache'=>'request','refresh'=>'nuova risposta/partial reload','invalidate'=>'nuova richiesta','authorize'=>null,'available'=>null];
        }
        foreach($this->host as $id=>$entry){if(isset($all[$id]))throw new \LogicException('Provider duplicato.');$all[$id]=$entry;}
        $visiting=[];$visited=[];
        $visit=function($id)use(&$visit,&$visiting,&$visited,$all){if(isset($visited[$id]))return;if(!isset($all[$id])||isset($visiting[$id]))throw new \LogicException('Dipendenza provider mancante/circolare: '.$id);$visiting[$id]=true;foreach($all[$id]['depends'] as $dependency)$visit($dependency);unset($visiting[$id]);$visited[$id]=true;};
        foreach($all as $id=>$entry){if(isset($props[$entry['prop']])||str_contains($entry['prop'],'.'))throw new \LogicException('Collisione chiave provider: '.$entry['prop']);$props[$entry['prop']]=true;$visit($id);}
        return $this->metadata=$all;
    }
    private function invoke(mixed $callback,Request $request): mixed
    {
        if(is_array($callback)&&is_string($callback[0]))$callback=[app($callback[0]),$callback[1]];
        return app()->call($callback,['request'=>$request]);
    }
    private function allowed(array $entry,Request $request): bool
    {
        if($entry['module']!==null){$modules=app(DependencyCatalog::class)->modules();$flag=$modules[$entry['module']]['config']??null;if(!$flag||config('myvue-framework.'.$flag)!==true)return false;}
        if($entry['available']===false)return false;
        if($entry['available']!==null&&$entry['available']!==true&&!$this->invoke($entry['available'],$request))return false;
        if(is_bool($entry['authorize']))return $entry['authorize'];
        if(is_string($entry['authorize'])&&!str_contains($entry['authorize'],'@'))return $request->user()&&\Illuminate\Support\Facades\Gate::forUser($request->user())->allows($entry['authorize']);
        return $entry['authorize']===null||(bool)$this->invoke($entry['authorize'],$request);
    }
    public function share(Request $request): void
    {
        $state=['manifest'=>[],'results'=>[],'metrics'=>[],'collisions'=>[],'identity'=>$this->identity($request)];
        $request->attributes->set(self::class,$state);$existing=Inertia::getShared();
        if(array_key_exists('myvueContext',$existing))throw new \LogicException('myvueContext è riservato a MyInertia; spostare la prop HOST o disattivare il modulo.');
        $publish=function($prop,$value)use($request){$s=$request->attributes->get(self::class);$s['owned'][$prop]=$value;$request->attributes->set(self::class,$s);Inertia::share($prop,$value);};
        $definitions=$this->definitions();$availability=[];
        $available=function($id)use(&$available,&$availability,$definitions,$request){if(array_key_exists($id,$availability))return $availability[$id];$entry=$definitions[$id];foreach($entry['depends'] as $dependency)if(!$available($dependency))return $availability[$id]=false;return $availability[$id]=$this->allowed($entry,$request);};
        foreach($definitions as $id=>$entry){
            $prop=$entry['prop'];$host=array_key_exists($prop,$existing);$ok=$host||$available($id);
            $state=$request->attributes->get(self::class);$state['manifest'][$id]=['prop'=>$prop,'mode'=>$entry['mode'],'state'=>$ok?'available':'unavailable','identity'=>$entry['identity'],'source'=>$host?'HOST':'Package'];
            if($host)$state['collisions'][]=$prop;
            $request->attributes->set(self::class,$state);
            if($request->attributes->get('myvue.inertia.identity_changed',false)&&$request->headers->has('X-Inertia-Partial-Component')&&$entry['identity']&&$entry['mode']!=='ALWAYS'&&!in_array($prop,explode(',',$request->header('X-Inertia-Partial-Data','')),true)) {
                $s=$request->attributes->get(self::class);$s['manifest'][$id]['state']='invalidated';$request->attributes->set(self::class,$s);
                if(!$host)$publish($prop,Inertia::always(null));continue;
            }
            if($host&&!config('myvue-framework.inertia.override_shared',false))continue; // Compatibilità: mai sovrascrivere una prop HOST già condivisa.
            if(!$ok){if($request->headers->has('X-Inertia-Partial-Component'))$publish($prop,Inertia::always(null));continue;} // Evita dati mantenuti da partial precedenti.
            $callback=fn()=>$this->resolve($id,$request);
            $value=match($entry['mode']){'ALWAYS'=>Inertia::always($callback),'OPTIONAL'=>Inertia::optional($callback),'DEFERRED'=>Inertia::defer($callback,'myvue-'.$id),'ONCE'=>Inertia::once($callback)->as('myvue:'.$id),default=>$callback};
            $publish($prop,$value);
        }
        Inertia::share('myvueContext',Inertia::always(function()use($request){$s=$request->attributes->get(self::class);$current=Inertia::getShared();
            foreach($s['manifest'] as $id=>&$entry)if(array_key_exists($entry['prop'],$current)&&(!isset($s['owned'][$entry['prop']])||$current[$entry['prop']]!==$s['owned'][$entry['prop']])){$entry['source']='HOST';if($entry['state']!=='invalidated')$entry['state']='available';$s['collisions'][]=$entry['prop'];}unset($entry);$s['collisions']=array_values(array_unique($s['collisions']));$request->attributes->set(self::class,$s);
            return ['version'=>1,'identity'=>$this->identity($request),'providers'=>$s['manifest']];}));
    }
    public function resolve(string $id,Request $request): mixed
    {
        $state=$request->attributes->get(self::class);if(array_key_exists($id,$state['results']))return $state['results'][$id];$entry=$this->definitions()[$id];
        if(!$this->allowed($entry,$request))return null;
        try{$measure=$this->diagnosticSettings($request);}catch(\Throwable){$measure=false;}$start=$measure?hrtime(true):0;
        try{$value=$this->invoke($entry['resolve'],$request);$estimate=$this->safe($value);$error=false;}
        catch(\Throwable $e){$this->record($request,$id,['evaluations'=>1,'error'=>true]);throw new \RuntimeException('Provider MyInertia non disponibile: '.$id);}
        $state=$request->attributes->get(self::class);$state['results'][$id]=$value;$request->attributes->set(self::class,$state);
        if($measure&&count($state['metrics'])<64)$this->record($request,$id,['evaluations'=>1,'error'=>false,'type'=>get_debug_type($value),'milliseconds'=>round((hrtime(true)-$start)/1e6,3),'bytes'=>$estimate<=65536?strlen(json_encode($value,JSON_THROW_ON_ERROR)):null,'estimatedBytes'=>$estimate,'warning'=>$estimate>app(\MyVueFramework\Config\MyConfigService::class)->get('inertia.diagnostics.payload_warning_threshold'),'queries'=>null,'cache'=>'request memo; hit condivisi non misurati']);
        return $value;
    }
    private function safe(mixed $value,int $depth=0): int
    {
        if($depth>24||is_object($value)||is_resource($value))throw new \LogicException('Usare proiezioni scalari/array esplicite, non model o oggetti.');
        $estimate=is_string($value)?strlen($value):8;
        if(is_array($value))foreach($value as $key=>$v){if(is_string($key)&&preg_match('/\A(?:password|password_hash|passwd|secret|credentials?|smtp_password|ldap_password|remember_token|access_token|refresh_token|two_factor_secret|two_factor_recovery_codes|private_key|api_key)\z/i',$key))throw new \LogicException('Campo riservato in un provider.');$estimate+=strlen((string)$key)+$this->safe($v,$depth+1)+4;}return $estimate;
    }
    private function record(Request $request,string $id,array $metric): void {$s=$request->attributes->get(self::class);$s['metrics'][$id]=$metric;$request->attributes->set(self::class,$s);}
    public function identity(Request $request): string
    {
        $id=$request->user()?->getAuthIdentifier();$guard=config('myvue-framework.auth.guard')?:config('auth.defaults.guard');
        $stamp=hash_hmac('sha256',$guard.'|'.($id===null?'guest':get_class($request->user()).':'.$id),config('app.key')?:'myvue-guest');
        if($request->hasSession()){
            $old=$request->session()->get('myvue.inertia.identity');if($old!==$stamp){$request->attributes->set('myvue.inertia.identity_changed',true);$request->session()->forget(['myvue.inertia.measure_until','myvue.inertia.last_metrics']);$request->session()->put('myvue.inertia.identity',$stamp);Inertia::clearHistory();}
        }
        $secure=$request->isSecure()||in_array($request->getHost(),['localhost','127.0.0.1','[::1]'],true);
        Inertia::encryptHistory(config('myvue-framework.inertia.encrypt_history',true)&&$secure);return $stamp;
    }
    private function diagnosticSettings(Request $request): bool
    {
        if(app()->environment('production')||!$request->user()||!config('myvue-framework.groups.enabled'))return false;
        $requested=$request->hasSession()?$request->session()->get('myvue.inertia.measure_until',0):0;
        if($requested<time())return false;
        if(!app(\MyVueFramework\Groups\GroupsService::class)->isDeveloper($request->user()))return false;
        $config=app(\MyVueFramework\Config\MyConfigService::class);if($config->get('inertia.diagnostics.enabled')!==true)return false;
        $s=$request->attributes->get(self::class);if(!isset($s['sampled'])){$s['sampled']=random_int(1,100)<=$config->get('inertia.diagnostics.sampling');$request->attributes->set(self::class,$s);}return $s['sampled'];
    }
    public function complete(Request $request): void
    {
        $state=$request->attributes->get(self::class,[]);
        if(!$request->hasSession()||empty($state['sampled'])||empty($state['metrics']))return;
        $until=$request->session()->get('myvue.inertia.measure_until',0);if($until<time())return;
        $request->session()->put('myvue.inertia.last_metrics',['identity'=>$state['identity'],'expires'=>$until,'at'=>time(),'metrics'=>array_slice($state['metrics'],0,64,true)]);
    }
    public function inspect(Request $request): array
    {
        $definitions=$this->definitions();$state=$request->attributes->get(self::class,[]);$rows=[];
        $last=$request->hasSession()?$request->session()->get('myvue.inertia.last_metrics',[]):[];
        if(($last['expires']??0)<time()||($last['identity']??null)!==($state['identity']??null))$last=[];
        foreach($definitions as $id=>$entry){$row=array_intersect_key($entry,array_flip(['prop','module','description','depends','mode','identity','refresh','invalidate','cache']));$row['id']=$id;$row['available']=$this->allowed($entry,$request);$row['authorization']=is_string($entry['authorize'])?$entry['authorize']:($entry['authorize']?'callback HOST':'nessuna ulteriore');$row['metrics']=$state['metrics'][$id]??$last['metrics'][$id]??null;$rows[]=$row;}
        return ['providers'=>$rows,'collisions'=>$state['collisions']??[],'note'=>'Solo metadata. Nessun provider eseguito dall’inspector; misure della richiesta corrente o dell’ultima richiesta campionata della stessa identità/sessione (entro scadenza). Query non attribuite.'];
    }
}
