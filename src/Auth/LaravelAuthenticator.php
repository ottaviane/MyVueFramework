<?php
/**
 * File: src/Auth/LaravelAuthenticator.php
 * Versione componente: 0.3.0
 * Aggiornamento: 2026-12-07
 * Ambito: CORE Auth; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Http/Controllers/Auth/AuthenticatedSessionController.php, sola logica local_store/logout
 * Scopo: Recupero del login locale tramite il guard configurato dall’host; senza query dirette a User.
 * API: authenticate/user/logout. Esclusi LDAP aziendale, account tester/developer e credenziali fisse.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Auth;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use MyVueFramework\Contracts\Authenticator;

class LaravelAuthenticator implements Authenticator
{
    public function authenticate(Request $request): ?Authenticatable
    {
        if (config('myvue-framework.auth.managed.enabled', false)) throw new \LogicException('Con MyAuth gestito il login deve attraversare la pipeline Fortify, incluso l’eventuale secondo fattore.');
        $guard = $this->guard();
        $mapper = config('myvue-framework.auth.credentials');
        return (new \Illuminate\Support\Timebox)->call(function () use ($request,$guard,$mapper) {
        if (!$mapper) {
            try {
                $identity=app(LoginIdentifiers::class)->resolve((string)$request->input(config('myvue-framework.auth.username_input')));
            } catch (AmbiguousLogin) { return null; }
            catch (\RuntimeException) { abort(503,'Accesso temporaneamente non disponibile. Riprova più tardi.'); }
            if(!$identity || app(\MyVueFramework\Auth\Managed\IdentityOrigins::class)->origin($identity)!=='LOCAL')return null;
            if(config('myvue-framework.auth.mode')==='LDAP')return null; // LDAP richiede il flusso gestito con protezioni native.
            if(config('myvue-framework.config.enabled')&&app(\MyVueFramework\Auth\Managed\AuthPolicy::class)->mode()==='LDAP')return null;
            $credentials=[$identity->getAuthIdentifierName()=>$identity->getAuthIdentifier(), 'password'=>$request->input(config('myvue-framework.auth.password_input'))];
        } else $credentials=app()->call($mapper,['request'=>$request]);

        if (!is_array($credentials)) {
            throw new \LogicException('Il resolver delle credenziali deve restituire un array.');
        }
        if (!$guard->attempt($credentials, $request->boolean('remember'))) {
            return null;
        }
        return $guard->user();
        },200000);
    }

    public function user(Request $request): ?Authenticatable
    {
        return $this->guard()->user();
    }

    public function logout(Request $request): void
    {
        $this->guard()->logout();
    }

    private function guard(): StatefulGuard
    {
        if (!config('myvue-framework.auth.enabled', false)) {
            throw new \LogicException('L’integrazione auth del framework è disattivata.');
        }
        $guard = Auth::guard(config('myvue-framework.auth.guard'));
        if (!$guard instanceof StatefulGuard) {
            throw new \LogicException('Configurare un guard stateful oppure sostituire il contratto Authenticator.');
        }
        return $guard;
    }
}
