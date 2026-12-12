<?php
/** File: src/Auth/Managed/ManagedAuthServiceProvider.php — 0.2.2 — 2026-12-12.
 * Fortify opzionale, ownership HOST esplicita, rotte/cache native e action sostituibili.
 * Nessun callback/binding/rotta Fortify modificato quando il flusso gestito è spento.
 * MyConfig è letto solo nelle richieste, non durante register/boot/route cache.
 */
namespace MyVueFramework\Auth\Managed;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Fortify;

final class ManagedAuthServiceProvider extends ServiceProvider
{
    /** Evidenza volatile della base Eloquent prima dei decoratori Managed.
     * Consente al planner di predisporre MyGroups in un nuovo processo, non di
     * dichiarare protetto il provider corrente o autorizzare scritture account.
     */
    private ?array $groupBootstrapBase = null;

    public function groupBootstrapBase(): ?array
    {
        return $this->groupBootstrapBase;
    }

    public function register(): void
    {
        if (!class_exists(Fortify::class)) throw new \LogicException('MyAuth gestito richiede Laravel Fortify opzionale. Installarlo con consenso HOST prima di attivare auth.managed.enabled.');
        if (!config('myvue-framework.auth.managed.request_isolated', false)) throw new \LogicException('MyAuth gestito richiede un lifecycle request-isolated esplicitamente verificato dall’HOST.');
        $this->app->register(\Laravel\Fortify\FortifyServiceProvider::class);
        $this->app->afterResolving(\Illuminate\Contracts\Debug\ExceptionHandler::class, function ($handler) {
            if (method_exists($handler, 'dontFlash')) $handler->dontFlash([config('myvue-framework.auth.password_input', 'p'), 'password', 'password_confirmation', 'current_password', 'code', 'recovery_code']);
        });
        if (config('myvue-framework.auth.routes.login_name') !== 'login' || config('myvue-framework.auth.routes.logout_name') !== 'logout') throw new \LogicException('Le rotte native gestite richiedono i nomi login/logout; conservare l’adapter legacy per contratti HOST differenti.');
        if (!config('myvue-framework.auth.routes.enabled', true) || !config('myvue-framework.config.enabled') || !config('myvue-framework.auth.managed.page')) throw new \LogicException('MyAuth gestito richiede MyConfig attivo, rotte abilitate e una pagina HOST esplicita.');
        Fortify::ignoreRoutes();
        $guard = config('myvue-framework.auth.guard') ?: config('auth.defaults.guard');
        config(['fortify.redirects.logout' => config('myvue-framework.auth.logout_redirect', '/')]);
        $baseProvider = config('auth.guards.'.$guard.'.provider');
        $providers = config('auth.providers', []);
        $definition = is_string($baseProvider) && is_array($providers) ? ($providers[$baseProvider] ?? null) : null;
        if (!config('myvue-framework.groups.enabled', false) && !$this->app->configurationIsCached()
            && is_string($guard) && $guard !== '' && is_string($baseProvider) && $baseProvider !== ''
            && is_array($definition) && ($definition['driver'] ?? null) === 'eloquent'
            && is_string($definition['model'] ?? null) && $definition['model'] !== ''
            && !array_intersect(['myvue-managed', 'myvue-local', 'myvue-groups-base'], array_keys($providers))) {
            $this->groupBootstrapBase = ['guard' => $guard, 'provider' => $baseProvider, 'definition' => $definition];
        }
        $broker = config('fortify.passwords') ?: config('auth.defaults.passwords');
        $passwords = config('auth.passwords.'.$broker, []);
        config(['fortify.guard' => $guard, 'fortify.username' => config('myvue-framework.auth.username_column', 'email'),
            'fortify.home' => config('myvue-framework.auth.success_redirect', '/'),
            'auth.providers.myvue-local' => ['driver' => 'myvue-local', 'base_provider' => $baseProvider],
            'auth.passwords.myvue-local' => array_replace($passwords, ['provider' => 'myvue-local']), 'fortify.passwords' => 'myvue-local']);
        config(['auth.providers.myvue-managed'=>array_replace(config('auth.providers.'.$baseProvider,[]),['driver'=>'myvue-managed','base_provider'=>$baseProvider]), 'auth.guards.'.$guard.'.provider'=>'myvue-managed']);
        Auth::provider('myvue-managed', fn($app,array $config)=>new ManagedUserProvider($app['auth']->createUserProvider($config['base_provider'])));
        $this->app->scoped(IdentityOrigins::class);
        $this->app->bind(\Laravel\Fortify\Actions\CompletePasswordReset::class, CompleteLocalPasswordReset::class);
        Auth::provider('myvue-local', fn($app, array $config) => new LocalUserProvider($app['auth']->createUserProvider($config['base_provider'])));
        $this->app->scoped(AuthPolicy::class); $this->app->scoped(ResolveIdentity::class);
        foreach ([\Laravel\Fortify\Contracts\LoginResponse::class, \Laravel\Fortify\Contracts\TwoFactorLoginResponse::class, \Laravel\Fortify\Contracts\RegisterResponse::class] as $contract) $this->app->bind($contract, LoginResponse::class);
        foreach ([\Laravel\Fortify\Contracts\CreatesNewUsers::class => ['create_user', CreateLocalUser::class],
            \Laravel\Fortify\Contracts\ResetsUserPasswords::class => ['reset_password', ResetPassword::class],
            \Laravel\Fortify\Contracts\UpdatesUserPasswords::class => ['update_password', ResetPassword::class]] as $contract => [$key,$default]) {
            $this->app->bind($contract, config('myvue-framework.auth.managed.actions.'.$key) ?: $default);
        }
        $this->app->bind(\Illuminate\Auth\Listeners\SendEmailVerificationNotification::class, VerificationListener::class);
    }

    public function boot(): void
    {
        // Una cache rotte HOST precedente non deve bypassare le policy dinamiche.
        $this->app['events']->listen(\Illuminate\Routing\Events\RouteMatched::class, function ($event) {
            if (str_starts_with(ltrim($event->route->getActionName(), '\\'), 'Laravel\\Fortify\\Http\\Controllers\\')) {
                abort_unless(in_array(ConfigureAuthRequest::class, $event->route->middleware(), true), 503, 'Rotte Fortify HOST o cache precedente incompatibili: verificare ownership e rigenerare la cache rotte.');
            }
        });
        $this->app['router']->aliasMiddleware('myvue.auth.feature', RequireFeature::class);
        $this->app['router']->aliasMiddleware('myvue.verified', EnsureConfiguredEmailVerified::class);
        $this->app->booted(function () {
            if (Fortify::$authenticateUsingCallback || Fortify::$authenticateThroughCallback) throw new \LogicException('Callback auth Fortify HOST già presenti: concordare esplicitamente l’ownership prima di attivare MyAuth gestito.');
            $authenticate = fn($request) => app(ResolveIdentity::class)($request);
            $pipeline = fn($request) => array_filter([
                \Laravel\Fortify\Actions\EnsureLoginIsNotThrottled::class,
                // loginOrigin normalizza lo username prima della selezione, anche per LDAP.
                // Il fattore già attivato resta obbligatorio anche quando nuove attivazioni 2FA sono disabilitate.
                app(AuthPolicy::class)->loginOrigin($request) === 'LOCAL' ? \Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable::class : null,
                \Laravel\Fortify\Actions\AttemptToAuthenticate::class,
                \Laravel\Fortify\Actions\PrepareAuthenticatedSession::class,
            ]);
            Fortify::authenticateUsing($authenticate);
            Fortify::authenticateThrough($pipeline);
            $this->app->instance('myvue.auth.callbacks', [$authenticate, $pipeline]);
            $view = function (string $screen, array $extra = []) {
                $page = config('myvue-framework.auth.managed.page');
                if (!$page) abort(503, 'Configurare la pagina HOST per MyAuthPage.');
                return \Inertia\Inertia::render($page, array_replace([
                    'authScreen' => $screen, 'myvueAuth' => array_replace(app(AuthPolicy::class)->capabilities(),
                        app(\MyVueFramework\Auth\AuthenticatedSessionController::class)->clientConfiguration(request())),
                ], $extra));
            };
            Fortify::loginView(fn() => $view('login'));
            Fortify::registerView(fn() => $view('register'));
            Fortify::requestPasswordResetLinkView(fn() => $view('forgot-password'));
            Fortify::resetPasswordView(fn($request) => $view('reset-password', ['passwordResetToken' => $request->route('token'), 'email' => $request->query('email', '')]));
            Fortify::verifyEmailView(fn() => $view('verify-email'));
            Fortify::confirmPasswordView(fn() => $view('confirm-password'));
            Fortify::twoFactorChallengeView(fn() => $view('two-factor'));
            // La callback della vista security usa soltanto dati pubblici; QR/recovery codes sono richiesti separatamente.
            $this->app->instance('myvue.auth.security-view', fn() => $view('security'));
        });
        $this->app['router']->pushMiddlewareToGroup('web',EnsureIdentityAccess::class);
        $this->loadRoutesFrom(__DIR__.'/../../../routes/auth-managed.php');
        $expected = [];
        foreach ($this->app['router']->getRoutes() as $route) {
            if (in_array(ConfigureAuthRequest::class, $route->middleware(), true)) $expected[] = [$route->getName(), $route->uri(), $route->methods(), $route->getActionName()];
        }
        $this->app->booted(function () use ($expected) {
            $routes = $this->app['router']->getRoutes(); $routes->refreshNameLookups();
            foreach ($expected as [$name,$uri,$methods,$action]) {
                $named = $routes->getByName($name);
                if (!$named || $named->uri() !== $uri || $named->getActionName() !== $action) throw new \LogicException('Conflitto fra rotte MyAuth gestito e HOST: '.$name);
                foreach ($methods as $method) {
                    $effective = $routes->getRoutesByMethod()[$method][$uri] ?? null;
                    if (!$effective || $effective->getActionName() !== $action) throw new \LogicException('Rotta MyAuth oscurata dall’HOST: '.$name);
                }
            }
        });
    }
}
