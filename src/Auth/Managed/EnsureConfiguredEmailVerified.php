<?php
/** File: src/Auth/Managed/EnsureConfiguredEmailVerified.php — 0.1.0 — 2026-12-06.
 * Alias opt-in myvue.verified: delega al middleware Laravel per LOCAL con verifica attiva.
 * Non sostituisce il middleware verified dell’HOST e non dichiara indirizzi verificati.
 */
namespace MyVueFramework\Auth\Managed;
final class EnsureConfiguredEmailVerified
{
    public function handle($request, $next)
    {
        if (app(AuthPolicy::class)->feature('email_verification') && (!$request->user() || app(AuthPolicy::class)->isLocal($request->user()))) {
            if ($request->user()) abort_unless($request->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail, 503, 'Modello HOST non predisposto per la verifica email.');
            return app(\Illuminate\Auth\Middleware\EnsureEmailIsVerified::class)->handle($request, $next);
        }
        return $next($request);
    }
}
