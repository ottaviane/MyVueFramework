<?php
/** File: src/Http/Middleware/ShareInertiaData.php — Versione componente: 0.7.0 — 2026-12-07.
 * Adapter compatibile myvue.inertia: distribuzione delegata al catalogo MyInertia.
 * Preserva middleware/props HOST; ripristina gli shared dopo la risposta, anche in worker persistenti.
 * API INERTIA_API.md. Nessun provider valutato al solo scopo di condividere i descrittori.
 */
namespace MyVueFramework\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use MyVueFramework\Inertia\ContextRegistry;
class ShareInertiaData
{
    public function handle(Request $request,Closure $next)
    {
        if(!config('myvue-framework.inertia.enabled')||$request->attributes->has(ContextRegistry::class))return $next($request);
        $before=Inertia::getShared();
        try{app(ContextRegistry::class)->share($request);return $next($request);}
        finally{try{app(ContextRegistry::class)->complete($request);}catch(\Throwable){} Inertia::flushShared();Inertia::share($before);}
    }
}
