<?php
/** File: src/Auth/Managed/ConfigureAuthRequest.php — 0.2.0 — 2026-12-06.
 * Configurazione Fortify request-scoped da MyConfig, credenziali legacy u/p preservate.
 * Richiede lifecycle isolato; niente query nel provider o rotte registrate leggendo il DB.
 */
namespace MyVueFramework\Auth\Managed;
use Closure;
use Illuminate\Http\Request;
use Laravel\Fortify\Features;

final class ConfigureAuthRequest
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(config('myvue-framework.auth.managed.request_isolated', false), 503, 'Dichiarare un lifecycle HOST isolato prima di abilitare MyAuth gestito.');
        $callbacks = app('myvue.auth.callbacks');
        abort_unless(\Laravel\Fortify\Fortify::$authenticateUsingCallback === $callbacks[0] && \Laravel\Fortify\Fortify::$authenticateThroughCallback === $callbacks[1], 503, 'Callback Fortify modificati dall’HOST dopo l’attivazione MyAuth.');
        abort_unless(app(\Illuminate\Contracts\Auth\StatefulGuard::class) === \Illuminate\Support\Facades\Auth::guard(config('fortify.guard')), 503, 'Guard Fortify HOST incompatibile con MyAuth gestito.');
        abort_unless(\Illuminate\Support\Facades\Auth::guard(config('fortify.guard'))->getProvider() instanceof ManagedUserProvider,503,'Provider gestito non aggiornato: riavviare il processo e verificare l’ownership HOST.');
        $request->attributes->set('myvue.managed-auth', true);
        $previous = config('fortify'); $previousOptions = config('fortify-options');
        try {
            $policy = app(AuthPolicy::class); $features = [];
            foreach (['registration' => Features::registration(), 'password_reset' => Features::resetPasswords(),
                'email_verification' => Features::emailVerification(), 'password_change' => Features::updatePasswords()] as $key => $feature) if ($policy->feature($key)) $features[] = $feature;
            { // Le feature LOCAL seguono l’origine dell’account, non il provider generale.
                $twoFactor = Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]);
                $features[] = $twoFactor; // Policy di enrollment separata dai fattori già registrati.
            }
            config(['fortify.features' => $features]);
            if ($request->routeIs('login.store')) {
                foreach ([config('myvue-framework.auth.username_input') => config('fortify.username'), config('myvue-framework.auth.password_input') => 'password'] as $old => $native) {
                    if ($request->exists($old)) $request->merge([$native => $request->input($old)]);
                }
            }
            $origin=$request->routeIs('login.store')?$policy->loginOrigin($request):null;
            if (!$policy->feature('remember') || $origin==='LDAP') {
                $request->merge(['remember' => false]);
                if ($request->hasSession()) $request->session()->put('login.remember', false);
            }
            $response = $next($request);
            return $response->header('Cache-Control', 'no-store, private');
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface) {
            return response()->json(['message' => 'Invio email non completato. Un account appena registrato potrebbe essere già presente: verificare la configurazione sul server e usare login/reinvio verifica.'], 503)->header('Cache-Control', 'no-store, private');
        } finally { config(['fortify' => $previous, 'fortify-options' => $previousOptions]); }
    }
}
