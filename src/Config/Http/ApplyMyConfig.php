<?php
/**
 * File: src/Config/Http/ApplyMyConfig.php
 * Versione componente: 0.1.0 — Aggiornamento: 2026-12-04
 * Binding request-scoped prima di StartSession/driver; anche SessionStatus senza avviare sessioni.
 * Nessun purge, invalidazione utenti o .env; TTL DB richiede capability HOST esplicita.
 */
namespace MyVueFramework\Config\Http;

use Closure;
use MyVueFramework\Config\{MyConfigService, ConfigException};

final class ApplyMyConfig
{
    public function handle($request, Closure $next)
    {
        if (!config('myvue-framework.config.enabled', false)) return $next($request);
        $baseline = config('session.lifetime'); $applied = false;
        try {
            $service = app(MyConfigService::class);
            if (in_array($request->route('action'), ['preview', 'import-preview'], true)) $service->snapshot(false);
            $ttl = $service->get('session.lifetime_minutes');
            if ($service->snapshot()['sources']['session.lifetime_minutes'] === 'database') {
                if (!$service->ttlSupported() || app()->resolved('session.store')
                    || (app()->resolved('session') && app('session')->getDrivers())) throw new ConfigException('unsupported-ttl', 503);
                config(['session.lifetime' => $ttl]); $applied = true;
            }
            return $next($request);
        } catch (ConfigException $error) {
            if ($request->expectsJson()) return response()->json(['code' => $error->reason], $error->httpStatus)->header('Cache-Control', 'no-store');
            abort($error->httpStatus, 'Configurazione della sessione temporaneamente non disponibile.');
        } finally {
            if ($applied) config(['session.lifetime' => $baseline]);
        }
    }
}
