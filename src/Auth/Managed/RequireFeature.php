<?php
/** File: src/Auth/Managed/RequireFeature.php — 0.3.0 — 2026-12-06.
 * Policy backend prima dei controller nativi. LDAP escluso da ogni funzione LOCAL.
 */
namespace MyVueFramework\Auth\Managed;
use Closure;
use Illuminate\Http\Request;
use MyVueFramework\Mail\MyMailService;
final class RequireFeature
{
    public function handle(Request $request, Closure $next, string $feature)
    {
        $policy = app(AuthPolicy::class);
        abort_unless(in_array($feature,['local','challenge'],true)||$policy->feature($feature),404);
        if ($feature === 'challenge' && $request->hasSession() && $id = $request->session()->get('login.id')) {
            $candidate = \Illuminate\Support\Facades\Auth::guard(config('fortify.guard'))->getProvider()->retrieveById($id);
            if(!$candidate || !$policy->isLocal($candidate)||!$policy->canAuthenticate($candidate)){$request->session()->forget(['login.id','login.remember']);abort(403);}
        }
        if ($feature === 'email_verification' && $request->user()) abort_unless($request->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail, 503, 'Il modello HOST deve implementare MustVerifyEmail.');
        if ($request->user()) abort_unless($policy->isLocal($request->user()), 403);
        if (in_array($feature, ['password_reset','email_verification'], true) || ($feature === 'registration' && $policy->feature('email_verification'))) {
            try { app(MyMailService::class)->assertReady(true); } catch (\RuntimeException) { abort(503, 'Configurazione email non pronta.'); }
        }
        if ($feature === 'two_factor' && $request->user()) abort_unless(in_array(\Laravel\Fortify\TwoFactorAuthenticatable::class, class_uses_recursive($request->user()), true), 503, 'Predisporre trait e schema Fortify 2FA nel modello HOST.');
        if ($feature === 'two_factor' && $request->user()) {
            $user = $request->user();
            try {
                $schema = $user->getConnection()->getSchemaBuilder();
                foreach (['two_factor_secret','two_factor_recovery_codes','two_factor_confirmed_at'] as $column) abort_unless($schema->hasColumn($user->getTable(), $column), 503, 'Schema HOST Fortify 2FA incompleto.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) { throw $error; }
            catch (\Throwable) { abort(503, 'Schema HOST Fortify 2FA non verificabile.'); }
        }
        if($feature==='challenge'&&isset($candidate)&&config('myvue-framework.groups.enabled'))return app(\MyVueFramework\Groups\GroupsService::class)->factorMutation($candidate,fn()=>$next($request));
        if($feature==='two_factor'&&$request->user()&&config('myvue-framework.groups.enabled')) return app(\MyVueFramework\Groups\GroupsService::class)->factorMutation($request->user(),fn()=>$next($request));
        return $next($request);
    }
}
