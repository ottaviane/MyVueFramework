<?php
/** File: src/Auth/Managed/ResolveIdentity.php — 0.3.1 — 2026-12-11.
 * Callback Fortify: restituisce solo identità verificate; il login/sessione resta nativo.
 * Provisioning soltanto adapter HOST opt-in, nessuna creazione/modifica User nel pacchetto.
 */
namespace MyVueFramework\Auth\Managed;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use MyVueFramework\Contracts\LdapAccountProvisioner;

final class ResolveIdentity
{
    private ?Authenticatable $resolved = null;
    private bool $attempted = false;

    public function __invoke(Request $request): ?Authenticatable
    {
        if ($this->attempted) return $this->resolved;
        $this->attempted = true;
        $policy = app(AuthPolicy::class); $guard = Auth::guard(config('fortify.guard'));
        if ($policy->loginOrigin($request) === 'LOCAL') {
            // Stesso Timebox nativo della validazione Fortify, anche senza utente trovato.
            return $this->resolved = (new \Illuminate\Support\Timebox)->call(function () use ($guard, $policy, $request) {
                $provider = $guard->getProvider();
                $id=$request->attributes->get('myvue.login.local_id');
                $user = $id!==null ? $provider->retrieveById($id) : null;
                if(in_array($policy->mode(),['LDAP','hybrid'],true)&&(!$user||(string)$user->getAuthIdentifier()!==$request->attributes->get('myvue.login.local_id')))return null;
                if (!$user || !$policy->isLocal($user) || !$policy->canAuthenticate($user) || !$provider->validateCredentials($user, ['password' => $request->input('password')])) return null;
                if(($user->two_factor_secret??null)&&!in_array(\Laravel\Fortify\TwoFactorAuthenticatable::class,class_uses_recursive($user),true))abort(503,'Fattore LOCAL configurato senza il supporto nativo HOST; accesso sospeso.');
                if (config('hashing.rehash_on_login', true) && method_exists($provider, 'rehashPasswordIfRequired')) $provider->rehashPasswordIfRequired($user, ['password' => $request->input('password')]);
                return $user;
            }, 200000);
        }
        $resolver = $policy->resolver();
        if (!$resolver) abort(503, 'Accesso temporaneamente non disponibile. Riprova più tardi.');
        try { $identity = app(LdapCredentialVerifier::class)->verify((string) $request->input(config('fortify.username')), (string) $request->input('password')); }
        catch (\RuntimeException) { abort(503, 'Accesso temporaneamente non disponibile. Riprova più tardi.'); }
        if (!$identity) return null;
        try {
            $user = $resolver->resolve($identity);
            if (!$user && config('myvue-framework.auth.managed.ldap.provisioning', false)) {
                $class = config('myvue-framework.auth.managed.ldap.provisioner');
                $provisioner = $class ? app($class) : null;
                if (!$provisioner instanceof LdapAccountProvisioner) abort(503, 'Accesso temporaneamente non disponibile. Riprova più tardi.');
                $user = $provisioner->provision($identity);
                // Il mapping persistente deve essere riletto e confermato prima del login.
                $mapped = $resolver->resolve($identity);
                if (!$mapped || (string) $mapped->getAuthIdentifier() !== (string) $user->getAuthIdentifier()) abort(503, 'Accesso temporaneamente non disponibile. Riprova più tardi.');
            }
            if (!$user || !$resolver->isLinked($user) || $policy->origin($user)==='LOCAL') return null;
            app(IdentityOrigins::class)->claim($user,'LDAP');
            $stored = $guard->getProvider()->retrieveById($user->getAuthIdentifier());
            if (!$stored || (string) $stored->getAuthIdentifier() !== (string) $user->getAuthIdentifier() || !$resolver->isLinked($stored)) return null;
            return $this->resolved = $stored;
        } catch (\Throwable) { abort(503, 'Accesso temporaneamente non disponibile. Riprova più tardi.'); }
    }
}
