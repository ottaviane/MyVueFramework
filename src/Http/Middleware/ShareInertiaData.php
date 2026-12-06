<?php
/**
 * File: src/Http/Middleware/ShareInertiaData.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-05
 * Ambito: CORE middleware; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Http/Middleware/HandleInertiaRequests.php, sole props auth/app
 * Scopo: Condivisione auth.user e app per MyAuth/MyLayout, senza profili o abilitazioni applicative o model applicativi.
 * Disattivabile; non sovrascrive i gruppi auth/app già condivisi salvo override_shared esplicito; serializzazione con allowlist.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use MyVueFramework\Contracts\Authenticator;

class ShareInertiaData
{
    public function handle(Request $request, Closure $next)
    {
        if (!config('myvue-framework.inertia.enabled', false)) {
            return $next($request);
        }
        if (!class_exists(Inertia::class)) {
            throw new \LogicException('La condivisione props richiede inertiajs/inertia-laravel.');
        }
        $shared = Inertia::getShared();
        $override = config('myvue-framework.inertia.override_shared', false);
        if ($override || !array_key_exists('auth', $shared)) {
            Inertia::share('auth', fn () => ['user' => $this->user($request)]);
        }
        if ($override || !array_key_exists('app', $shared)) {
            Inertia::share('app', [
                'name' => config('app.name'),
                'sub_name' => config('app.sub_name'),
                'env' => config('app.env'),
                'version' => config('app.version'),
            ]);
        }
        if (config('myvue-framework.config.enabled', false) && !array_key_exists('myvueConfig', $shared)) {
            Inertia::share('myvueConfig', function () {
                $router = app('router'); $prefix = config('myvue-framework.config.routes.name');
                return [
                    'bootstrap' => app(\MyVueFramework\Config\MyConfigService::class)->publicSnapshot(),
                    'publicUrl' => $router->has($prefix.'public') ? route($prefix.'public', [], false) : null,
                    'adminUrl' => $router->has($prefix.'view') ? route($prefix.'view', [], false) : null,
                ];
            });
        }
        return $next($request);
    }

    private function user(Request $request): ?array
    {
        $resolver = config('myvue-framework.inertia.user_resolver');
        if ($resolver) {
            return app()->call($resolver, ['request' => $request]);
        }
        $user = config('myvue-framework.auth.enabled', false)
            ? app(Authenticator::class)->user($request)
            : $request->user();
        if (!$user) {
            return null;
        }
        $data = ['id' => $user->getAuthIdentifier()];
        foreach (config('myvue-framework.inertia.user_fields', ['name', 'email']) as $field) {
            $data[$field] = $user->{$field} ?? null;
        }
        return $data;
    }
}
