<?php
/** File: src/Auth/Managed/LoginResponse.php — 0.1.0 — 2026-12-06.
 * Risposta finale Fortify compatibile con MyAuth; mai successo al solo challenge 2FA.
 */
namespace MyVueFramework\Auth\Managed;
final class LoginResponse implements \Laravel\Fortify\Contracts\LoginResponse, \Laravel\Fortify\Contracts\TwoFactorLoginResponse, \Laravel\Fortify\Contracts\RegisterResponse
{
    public function toResponse($request)
    {
        $target = config('myvue-framework.auth.success_redirect', '/');
        return $request->wantsJson() ? response()->json(['esito' => 'OK', 'redirect' => $target]) : redirect()->intended($target);
    }
}
