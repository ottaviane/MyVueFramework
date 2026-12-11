<?php
/** File: src/Inertia/Inspector.php — 0.1.0 — 2026-12-07.
 * Solo DEVELOPER, metadata e misure naturali; nessuna valutazione artificiale dei provider. */
namespace MyVueFramework\Inertia;
use Illuminate\Http\Request;
final class Inspector
{
    public function inspect(Request $request): array {app(\MyVueFramework\Groups\GroupsService::class)->authorize($request->user(),'developer');return app(ContextRegistry::class)->inspect($request);}
    public function measure(Request $request,bool $enabled): array
    {
        $this->inspect($request);abort_if(app()->environment('production'),403,'Misurazioni invasive disabilitate in produzione.');
        abort_unless($request->hasSession(),409,'Sessione necessaria.');
        $config=app(\MyVueFramework\Config\MyConfigService::class);abort_unless(!$enabled||$config->get('inertia.diagnostics.enabled')===true,403,'Abilitare esplicitamente la diagnostica MyConfig.');
        $until=$enabled?time()+$config->get('inertia.diagnostics.max_duration'):0;$request->session()->put('myvue.inertia.measure_until',$until);return ['expiresAt'=>$until,'note'=>'Solo valutazioni naturali delle richieste successive; nessun payload conservato.'];
    }
}
