<?php
/**
 * File: src/Auth/AuthenticatedSessionController.php
 * Versione componente: 0.4.0
 * Aggiornamento: 2026-12-07
 * Ambito: CORE Auth; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Http/Controllers/Auth/AuthenticatedSessionController.php, create/local_store/destroy
 * Scopo: Login/logout generici con contratto u/p, esito/redirect e rigenerazione sessione preservati.
 * La pagina MyLogin è fornita dall’host. Validazione, input, redirect e adapter configurabili; nessuna ldap_store applicativa recuperata.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Auth;

use Illuminate\Http\Request;
use MyVueFramework\Contracts\Authenticator;

class AuthenticatedSessionController
{
    public function create(Request $request)
    {
        $responder = config('myvue-framework.auth.login_response');
        if ($responder) {
            return app()->call($responder, ['request' => $request]);
        }
        $page = config('myvue-framework.auth.login_page');
        if (!$page) {
            abort(503, 'Configurare login_page o login_response nell’applicazione ospitante.');
        }
        if (!class_exists(\Inertia\Inertia::class)) {
            throw new \LogicException('La pagina login Inertia richiede inertiajs/inertia-laravel.');
        }
        return \Inertia\Inertia::render($page, [
            'myvueAuth' => $this->clientConfiguration($request),
            'canResetPassword' => app('router')->has('password.request'),
            'status' => $request->hasSession() ? $request->session()->get('status') : null,
            'app_name' => config('app.name'),
            'app_sub_name' => config('app.sub_name'),
        ]);
    }

    /** Configurazione pubblica per wrapper HOST; nessun token o valore di credenziali. */
    public function clientConfiguration(Request $request): array
    {
        $routes = config('myvue-framework.auth.routes');
        $parameters = $request->route()?->parameters() ?? [];
        $router = app('router');
        return app(LoginIdentifiers::class)->publicConfiguration() + [
            'loginUrl' => $router->has($routes['login_name']) ? route($routes['login_name'], $parameters, false) : null,
            'csrfRefreshUrl' => config('myvue-framework.auth.csrf.enabled', true) && $router->has($routes['csrf_name'])
                ? route($routes['csrf_name'], $parameters, false) : null,
            'timeoutMs' => config('myvue-framework.auth.csrf.timeout_ms', 15000),
            'appName' => (string) config('app.name', ''),
            'usernameInput' => config('myvue-framework.auth.username_input', 'u'),
            'passwordInput' => config('myvue-framework.auth.password_input', 'p'),
        ];
    }

    /** GET con normale stack web: rinnova soltanto un contesto anonimo, mai un account autenticato. */
    public function refreshCsrf(Request $request, Authenticator $authenticator)
    {
        abort_unless(config('myvue-framework.auth.csrf.enabled', true) && $request->hasSession(), 404);
        abort_unless($request->expectsJson(), 406);
        $origin = $request->header('Origin');
        abort_if($request->header('Sec-Fetch-Site') === 'cross-site'
            || ($origin !== null && $origin !== $request->getSchemeAndHttpHost()), 403);
        if ($authenticator->user($request)) {
            return response()->json(['code' => 'MYVUE_ALREADY_AUTHENTICATED'], 409)->header('Cache-Control', 'no-store, private');
        }
        $request->session()->regenerate(true);
        return response()->json([
            'code' => 'MYVUE_LOGIN_CSRF_RENEWED',
            'csrfToken' => $request->session()->token(),
        ])->header('Cache-Control', 'no-store, private')->header('X-Content-Type-Options', 'nosniff');
    }

    public function store(Request $request, Authenticator $authenticator)
    {
        $validation=config('myvue-framework.auth.validation') ?? [
            config('myvue-framework.auth.username_input') => ['required', 'string'],
            config('myvue-framework.auth.password_input') => ['required', 'string'],
        ];
        // La modalità pubblica governa solo la regola del campo identificativo; altre regole HOST restano.
        if ($authenticator instanceof LaravelAuthenticator && !config('myvue-framework.auth.credentials')) {
            $validation[config('myvue-framework.auth.username_input')]=['required','string','max:512'];
            if(app(LoginIdentifiers::class)->mode()==='email')$validation[config('myvue-framework.auth.username_input')][]='email';
        }
        $request->validate($validation);
        if (!$authenticator->authenticate($request)) {
            return response()->json(['esito' => 'KO', 'message' => 'Credenziali non valide'], 401);
        }
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }
        return response()->json([
            'esito' => 'OK',
            'redirect' => config('myvue-framework.auth.success_redirect'),
        ]);
    }

    /** Alias pubblico della precedente implementazione locale. */
    public function local_store(Request $request, Authenticator $authenticator)
    {
        return $this->store($request, $authenticator);
    }

    public function destroy(Request $request, Authenticator $authenticator)
    {
        $authenticator->logout($request);
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        return redirect(config('myvue-framework.auth.logout_redirect'));
    }
}
