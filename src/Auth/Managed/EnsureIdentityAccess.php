<?php

/** File: src/Auth/Managed/EnsureIdentityAccess.php — Versione componente: 0.1.0 — 2026-12-06.
 * Identità LOCAL/LDAP separate, autorizzazioni MyGroups e nessun fallback. API: AUTH_MAIL_API.md.
 */

namespace MyVueFramework\Auth\Managed;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Ogni richiesta web gestita rivalida il guard; revoche efficaci anche con sessioni/remember già attivi. */
final class EnsureIdentityAccess
{
    public function handle(Request $request, Closure $next)
    {
        $guard = Auth::guard(config('fortify.guard'));
        abort_unless(method_exists($guard, 'getName'), 503, 'Il flusso gestito richiede un guard di sessione Laravel compatibile.');
        if ($request->hasSession()) {
            $id = $request->session()->get($guard->getName());
            $user = $guard->user();
            if ($id !== null && (! $user || ! app(AuthPolicy::class)->canAuthenticate($user))) {
                $guard->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                if (! $request->routeIs('login', 'login.store', 'logout', config('myvue-framework.auth.routes.csrf_name'))) {
                    if ($request->expectsJson()) {
                        return response()->json(['code' => 'identity-access-revoked', 'message' => 'Accesso revocato: eseguire un nuovo login con un’identità autorizzata.'], 401)->header('Cache-Control', 'no-store');
                    }

                    return redirect()->guest(route('login'));
                }
            }
        }

        return $next($request);
    }
}
