<?php
/** File: src/Inertia/ModuleContext.php — 0.2.0 — 2026-12-07.
 * Adapter dei servizi esistenti: proiezioni esplicite, nessun cache/stato personale proprio. */
namespace MyVueFramework\Inertia;
use Illuminate\Http\Request;
final class ModuleContext
{
    public function wiki(): array {return ['contract'=>'library-json-v1','endpoint'=>url(config('myvue-framework.wiki.routes.prefix','myvue/wiki')),'ready'=>app(\MyVueFramework\Wiki\WikiStore::class)->ready()];}
    public function app(): array {return array_intersect_key(config('app'),array_flip(['name','sub_name','env','version']));}
    public function user(Request $request): array
    {
        $resolver=config('myvue-framework.inertia.user_resolver');
        if($resolver)return ['user'=>app()->call($resolver,['request'=>$request])];
        $user=config('myvue-framework.auth.enabled')?app(\MyVueFramework\Contracts\Authenticator::class)->user($request):$request->user();
        if(!$user)return ['user'=>null];$data=['id'=>$user->getAuthIdentifier()];foreach(config('myvue-framework.inertia.user_fields',['name','email']) as $field)$data[$field]=$user->{$field}??null;return ['user'=>$data];
    }
    public function auth(Request $request): array {return array_replace(app(\MyVueFramework\Auth\Managed\AuthPolicy::class)->capabilities(),app(\MyVueFramework\Auth\AuthenticatedSessionController::class)->clientConfiguration($request));}
    public function groups(Request $request): array {return app(\MyVueFramework\Groups\GroupsService::class)->context($request->user());}
    public function config(): array
    {
        $prefix=config('myvue-framework.config.routes.name');return ['bootstrap'=>app(\MyVueFramework\Config\MyConfigService::class)->publicSnapshot(),'publicUrl'=>app('router')->has($prefix.'public')?route($prefix.'public',[],false):null,'adminUrl'=>app('router')->has($prefix.'view')?route($prefix.'view',[],false):null];
    }
    public function navigation(Request $request): array {return ['route'=>$request->route()?->getName(),'parameters'=>array_filter($request->route()?->parameters()??[],fn($v)=>is_scalar($v)||$v===null)];}
    public function administration(Request $request): array {$s=app(\MyVueFramework\Groups\GroupsService::class);$links=[];foreach(['admin','developer'] as $ability)if(app('router')->has('myvue.'.$ability)&&($ability==='admin'?$s->isAdmin($request->user()):$s->isDeveloper($request->user())))$links[$ability]=route('myvue.'.$ability,[],false);return $links;}
    public function mailAllowed(Request $request): bool {$ability=config('myvue-framework.mail.ability');return $request->user()&&$ability&&\Illuminate\Support\Facades\Gate::forUser($request->user())->allows($ability);}
    public function mail(): array {return ['checkUrl'=>app('router')->has('myvue.mail.check')?route('myvue.mail.check',[],false):null,'testUrl'=>app('router')->has('myvue.mail.test')?route('myvue.mail.test',[],false):null];}
    public function session(): array {return ['enabled'=>true,'statusRoute'=>config('myvue-framework.session.routes.name'),'lifetimeSeconds'=>(int)config('session.lifetime')*60,'note'=>'Snapshot di configurazione; stato operativo esclusivamente MySession.'];}
    public function managed(): bool {return config('myvue-framework.auth.enabled')===true&&config('myvue-framework.auth.managed.enabled')===true;}
    public function navigationAvailable(): bool {return config('myvue-framework.pages.enabled')||config('myvue-framework.menus.enabled');}
    public function administrationAllowed(Request $request): bool {if(!$request->user())return false;$groups=app(\MyVueFramework\Groups\GroupsService::class);return $groups->isAdmin($request->user())||$groups->isDeveloper($request->user());}
}
