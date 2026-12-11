<?php
/**
 * File: src/Http/Middleware/LoginCsrfProtection.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-06
 * Scopo: Mantiene la protezione Laravel e identifica solo il rifiuto CSRF pre-controller del login Package.
 * Nessuna esclusione CSRF, policy di origine indebolita o modifica alla durata della sessione.
 * Un 419 applicativo/downstream non riceve il marcatore e non autorizza replay.
 */
namespace MyVueFramework\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\TokenMismatchException;
use MyVueFramework\Auth\AuthenticatedSessionController;

class LoginCsrfProtection extends PreventRequestForgery
{
    public function handle($request, \Closure $next)
    {
        $passed = false;
        try {
            return parent::handle($request, function ($request) use ($next, &$passed) {
                $passed = true;
                return $next($request);
            });
        } catch (TokenMismatchException $exception) {
            $action = ltrim($request->route()?->getActionName() ?? '', '\\');
            $loginAction = in_array($action, [AuthenticatedSessionController::class.'@store', AuthenticatedSessionController::class.'@local_store'], true);
            $loginAction = $loginAction || (config('myvue-framework.auth.managed.enabled', false)
                && $action === 'Laravel\\Fortify\\Http\\Controllers\\AuthenticatedSessionController@store' && $request->routeIs('login.store'));
            if ($passed || !$loginAction || !$request->isMethod('POST') || !$request->expectsJson()
                || !config('myvue-framework.auth.enabled') || !config('myvue-framework.auth.csrf.enabled', true)) {
                throw $exception;
            }
            return response()->json(['code' => 'MYVUE_LOGIN_CSRF_REJECTED'], 419)
                ->header('X-MyVue-CSRF-Rejected', 'login-v1')
                ->header('Cache-Control', 'no-store, private');
        }
    }
}
