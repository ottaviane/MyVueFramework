<?php
/**
 * File: src/Services/Installer/HostIntegrator.php
 * Versione componente: 0.8.0 — Aggiornamento: 2026-12-12
 * Scopo: Piano opt-in di un'area HOST Vue/Inertia autonoma per NEW/EXISTING.
 * Nessuna copia di componenti Package, account, model, DB o policy amministrativa imposti.
 * Riusa SafeFileWriter e stub; preserva entry/layout/rotte esistenti. API: INSTALLATION.md.
 * Bootstrap soltanto con inertia disponibile; nessuna scrittura o esecuzione nel piano.
 */
namespace MyVueFramework\Services\Installer;

class HostIntegrator
{
    public const ENTRY = 'resources/js/myvue.js';
    public const ROUTES = 'routes/myvue.php';
    public const CONFIG_API_PREFIX = 'myvue/api/config';
    public const MIDDLEWARE = 'app/Http/Middleware/MyVueHandleInertiaRequests.php';

    private const TEMPLATES = [
            'resources/js/Pages/MyVue/Wiki.vue' => 'Wiki.vue.stub',
            'resources/js/Pages/MyVue/Administration.vue' => 'Administration.vue.stub',
            'resources/js/Pages/MyVue/Auth.vue' => 'Auth.vue.stub',
            self::ENTRY => 'app.js.stub',
            'resources/views/myvue.blade.php' => 'app.blade.php.stub',
            self::MIDDLEWARE => 'Middleware.php.stub',
            'resources/js/Pages/MyVue/Home.vue' => 'Home.vue.stub',
            'resources/js/Pages/MyVue/Login.vue' => 'Login.vue.stub',
            'resources/js/Pages/MyVue/Config.vue' => 'Config.vue.stub',
            self::ROUTES => 'routes.php.stub',
        ];
    private const LAYOUT_TEMPLATES = [
        'resources/js/Layout/AppLayout.vue' => 'AppLayout.vue.stub',
        'resources/js/Layout/appLayout.config.js' => 'appLayout.config.js.stub',
        'resources/js/Layout/GuestLayout.vue' => 'GuestLayout.vue.stub',
        'resources/js/Layout/guestLayout.config.js' => 'guestLayout.config.js.stub',
        'resources/js/Pages/Hello/Hello.vue' => 'Hello.vue.stub',
    ];
    private const LAYOUT_WRAPPERS = ['Wiki.vue.stub', 'Administration.vue.stub', 'Auth.vue.stub', 'Home.vue.stub', 'Login.vue.stub', 'Config.vue.stub'];
    public static function layoutPaths(): array { return array_keys(self::LAYOUT_TEMPLATES); }

    /** Destinazioni note prima dei gestori, anche quando il bootstrap è sospeso. */
    public static function paths(): array { return [...array_keys(self::LAYOUT_TEMPLATES), ...array_keys(self::TEMPLATES), 'routes/web.php', 'config/myvue-framework.php']; }

    public function __construct(private SafeFileWriter $files, private FrontendIntegrator $frontend) {}

    public function defaults(array $defaults, string $scenario = 'new'): array
    {
        $defaults['wiki']['page']='MyVue/Wiki';
        $defaults['wiki']['routes']['middleware'][]='App\\Http\\Middleware\\MyVueHandleInertiaRequests';
        $defaults['theme']['target'] = $scenario === 'new' ? 'document' : 'scoped';
        $defaults['administration']['middleware'][] = 'App\\Http\\Middleware\\MyVueHandleInertiaRequests';
        $defaults['auth']['managed']['page'] = 'MyVue/Auth';
        $defaults['config']['routes']['prefix'] = self::CONFIG_API_PREFIX;
        $defaults['auth']['login_page'] = 'MyVue/Login';
        $defaults['auth']['success_redirect'] = '/myvue';
        $defaults['auth']['logout_redirect'] = '/login';
        $defaults['auth']['routes']['login_middleware'][] = 'App\\Http\\Middleware\\MyVueHandleInertiaRequests';
        foreach (['view', 'manage', 'export', 'import'] as $ability) $defaults['config']['abilities'][$ability] = 'myvue.config.'.$ability;
        return $defaults;
    }

    public function plan(array $selection, array $paths, array $state, array $allowed, string $scenario = 'existing'): array
    {
        $ready = in_array('inertia', $allowed, true);
        $manifest = json_decode(file_get_contents($this->files->path('composer.json')), true, 512, JSON_THROW_ON_ERROR);
        if (rtrim($manifest['autoload']['psr-4']['App\\'] ?? '', '/') !== 'app') return [$this->files->blocked('host:bootstrap', 'Namespace App non standard: predisporre manualmente il middleware HOST.')];
        $layout = in_array('layout', $selection, true);
        // Un HOST già migrato mantiene i propri layout anche durante update ordinari.
        $standardLayout = $layout && (($scenario === 'new' && in_array('auth', $selection, true))
            || isset($state['hashes']['resources/js/Layout/AppLayout.vue'], $state['hashes']['resources/js/Layout/GuestLayout.vue']));
        $templates = $standardLayout ? self::LAYOUT_TEMPLATES + self::TEMPLATES : self::TEMPLATES;
        $busy=in_array('busy',$selection,true)&&in_array('busy',$allowed,true);
        $tokens = [
            '{{BUSY_PROGRESS}}'=>$busy?"{ delay:150, color:'var(--my-primary)', showSpinner:false }":'{}',
            '{{BUSY_EARLY_INIT}}'=>$busy?'MyBusy.init({ axios, router })':'// Registro MyBusy non attivo.',
            '{{BUSY_INIT}}'=>$busy?'MyBusy.init({ axios, router, progress, ownsInertiaProgress:true })':'// MyBusy non attivo: progress Inertia HOST preservato.',
            '{{CSS_ENTRY}}' => var_export($paths['css'], true),
            '{{LAYOUT_IMPORT}}' => $layout ? "import MyLayout from '@MyVueFramework/Layout/MyLayout.vue'" : '',
            '{{LAYOUT_COMPONENT}}' => $layout ? 'MyLayout' : "'main'",
        ];
        $operations = [];
        $prefixOperation = in_array('config', $selection, true) ? $this->configPrefixOperation($state) : null;
        if ($prefixOperation) $operations[] = $prefixOperation;
        $movingConfigApi = $prefixOperation && $prefixOperation['status'] === 'MODIFY';
        foreach ($templates as $path => $stub) {
            if($stub==='Wiki.vue.stub'&&!in_array('wiki',$selection,true))continue;
            $op = $this->files->operation($path, $this->frontend->stub('host/'.($standardLayout && in_array($stub, self::LAYOUT_WRAPPERS, true) ? 'layout/' : '').$stub, $tokens), 'Area HOST dedicata: solo file assenti o generati non personalizzati.', true, $state);
            if ($op['status'] === 'BLOCKED' && isset($state['hashes'][$path]) && is_file($this->files->path($path))) {
                $current = file_get_contents($this->files->path($path));
                $op = ['relative' => $path, 'status' => 'UNCHANGED', 'reason' => 'Personalizzazione HOST conservata; nessun adeguamento automatico del template.', 'content' => $current, 'before' => hash('sha256', $current), 'preserved' => true];
            }
            if ($path === self::ROUTES && ($op['preserved'] ?? false)) {
                $home = app('router')->getRoutes()->getByName('myvue.host.home');
                if (!$home || !self::protectedRoute($home)) $op = $this->files->blocked($path, 'Rotte HOST personalizzate: protezione auth non verificata. File conservato; verificare il middleware senza rendere pubblica /myvue.');
            }
            $operations[] = $op;
        }
        $web = $this->files->path('routes/web.php');
        $source = is_file($web) ? file_get_contents($web) : "<?php\n";
        $homepage = $scenario === 'new' && in_array('auth', $selection, true)
            ? $this->newHomepage($source, $web, $state, $standardLayout) : null;
        $webPlan = $this->webRoutes($homepage ?? $source);
        if ($homepage !== null && $webPlan['content'] !== null) {
            $webPlan['reason'] = $standardLayout ? 'NEW: Hello/Hello Inertia con GuestLayout; area /myvue ancora protetta.' : 'NEW: homepage pubblica compatibile Blade; area /myvue ancora protetta.';
        }
        $webOperation = $webPlan['content'] === null
            ? $this->files->blocked('routes/web.php', $webPlan['reason'])
            : $this->files->operation('routes/web.php', $webPlan['content'], $webPlan['reason']);
        if ($homepage !== null && $webPlan['content'] !== null) $webOperation['homepage_welcome'] = $standardLayout ? 'inertia' : 'blade';
        $operations[] = $webOperation;
        foreach (app('router')->getRoutes() as $route) {
            $uses = $route->getAction('uses');
            $owned = $uses instanceof \Closure && realpath((new \ReflectionFunction($uses))->getFileName()) === realpath($this->files->path(self::ROUTES));
            $relocatedApi = $movingConfigApi && in_array($route->getName(), [config('myvue-framework.config.routes.name').'view', config('myvue-framework.config.routes.name').'apply'], true)
                && $route->getActionName() === \MyVueFramework\Config\Http\ConfigController::class.'@handle';
            if (!$relocatedApi && (in_array($route->getName(), ['myvue.host.home', 'myvue.host.config'], true) || in_array(trim($route->uri(), '/'), ['myvue', 'myvue/config'], true)) && !$owned) {
                $operations[] = $this->files->blocked(self::ROUTES, 'Nome/percorso /myvue già utilizzato dall’HOST. Nessuna rotta sostituita.');
            }
        }
        // Non collegare un insieme noto in anticipo come incompleto.
        if (array_filter($operations, fn ($op) => $op['status'] === 'BLOCKED')) {
            // Mantiene visibili le cause specifiche, senza applicare frammenti di bootstrap.
            return array_values(array_filter($operations, fn ($op) => $op['status'] === 'BLOCKED'));
        }
        if (!$ready) {
            foreach ($operations as &$operation) {
                $operation['status'] = 'BLOCKED';
                $operation['reason'] = 'In attesa dei prerequisiti inertia: area HOST non ancora collegata; file previsto nel piano.';
            }
            unset($operation);
        }
        return $operations;
    }
    /** Corregge solo il vecchio prefisso generato che collide con la pagina HOST.
     * Nessuna serializzazione/valutazione del PHP HOST; hash e forma letterale obbligatori.
     */
    private function configPrefixOperation(array $state): ?array
    {
        if (trim((string) config('myvue-framework.config.routes.prefix'), '/') !== 'myvue/config') return null;
        $relative = 'config/myvue-framework.php';
        $path = $this->files->path($relative);
        if (!is_file($path)) return null; // La pubblicazione iniziale usa già defaults().
        $source = file_get_contents($path);
        if (($state['hashes'][$relative] ?? null) !== hash('sha256', $source)) return $this->files->blocked($relative,
            'Collisione GET /myvue/config fra pagina e API: configurazione HOST non gestita o personalizzata. Conservata; scegliere esplicitamente un prefisso API distinto.');
        $pattern = '~([\'"])prefix\1(\s*=>\s*)([\'"])myvue/config\3~';
        if (preg_match_all($pattern, $source) !== 1) return $this->files->blocked($relative,
            'Collisione pagina/API MyConfig: prefisso letterale non riconosciuto univocamente; file HOST conservato.');
        foreach (app(DependencyCatalog::class)->routes('config') as $expected) {
            $target = self::CONFIG_API_PREFIX.substr(ltrim($expected['uri'], '/'), strlen('myvue/config'));
            foreach (app('router')->getRoutes() as $route) {
                if (trim($route->uri(), '/') === $target && in_array($expected['method'], $route->methods(), true)) return $this->files->blocked($relative,
                    'Prefisso API proposto già occupato da rotte HOST: configurazione preservata, scegliere un prefisso libero.');
            }
        }
        $updated = preg_replace_callback($pattern, fn ($match) => $match[1].'prefix'.$match[1].$match[2].var_export(self::CONFIG_API_PREFIX, true), $source, 1);
        $marker = 'Configurazione HOST generata — 0.1.0';
        if (str_contains($updated, $marker)) $updated = str_replace($marker, 'Configurazione HOST generata — 0.1.1', $updated);
        else $updated = preg_replace('/\A<\?php/', "<?php\n/** Adeguamento configurazione HOST 0.1.1 — 2026-12-05: separazione pagina/API MyConfig. */", $updated, 1);
        return $this->files->operation($relative, $updated,
            'Correzione configurazione generata: API MyConfig su /'.self::CONFIG_API_PREFIX.', pagina HOST /myvue/config invariata; tutti gli altri valori preservati. Nuovo processo/reload dopo applicazione.', true, $state);
    }

    /** Osservazione del middleware effettivo, anche con gruppi/guard HOST. Nessuna richiesta HTTP. */
    public static function protectedRoute(\Illuminate\Routing\Route $route): bool
    {
        $router = app('router');
        // In console Laravel 13 può non aver ancora risolto il kernel HTTP:
        // l'alias auth rimane letterale. Caricare la configurazione HOST, mai
        // equiparare un alias sconosciuto a una protezione verificata.
        if (app()->runningInConsole() && !app()->resolved(\Illuminate\Contracts\Http\Kernel::class)
            && !array_key_exists('auth', $router->getMiddleware())) {
            app()->make(\Illuminate\Contracts\Http\Kernel::class);
        }
        foreach ($router->gatherRouteMiddleware($route) as $middleware) {
            if (!is_string($middleware)) continue;
            $class = explode(':', $middleware, 2)[0];
            if (is_a($class, \Illuminate\Auth\Middleware\Authenticate::class, true)) return true;
        }
        return false;
    }

    /** Solo la rotta welcome standard del NEW o il redirect del bootstrap precedente,
     * quest'ultimo soltanto con scenario NEW attestato e hash gestito corrispondente.
     * Nessuna sostituzione di rotte personalizzate o registrate da altri provider.
     */
    private function newHomepage(string $source, string $web, array $state, bool $standardLayout): ?string
    {
        $welcome = <<<'PHP'
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
PHP;
        $normalized = trim(str_replace("\r\n", "\n", $source));
        $link = "\n\n// MyVueFramework HOST: collegamento additivo alle rotte dedicate.\nrequire_once __DIR__.'/myvue.php';";
        $linked = $welcome.$link;
        $old = "Route::get('/', function () {\n    return view('welcome');\n});";
        $redirect = "Route::get('/', fn () => redirect()->route('myvue.host.home'));";
        $blade = "Route::get('/', fn () => view('myvue::welcome'));";
        $previous = str_replace($old, $redirect, $linked);
        $previousBlade = str_replace($old, $blade, $linked);
        if ($normalized === $previous || ($standardLayout && $normalized === $previousBlade)) {
            if (($state['host']['scenario'] ?? null) !== 'new'
                || ($state['hashes']['routes/web.php'] ?? null) !== hash('sha256', $source)) return null;
            $old = $normalized === $previous ? $redirect : $blade;
        } elseif ($normalized !== $welcome && $normalized !== $linked) return null;
        // La rotta effettiva deve essere la closure di routes/web.php, non quella di un altro provider.
        $root = null;
        foreach (app('router')->getRoutes() as $route) {
            if ($route->uri() !== '/' || !in_array('GET', $route->methods(), true)) continue;
            if ($root !== null) return null;
            $root = $route;
        }
        $uses = $root?->getAction('uses');
        if (!$uses instanceof \Closure || realpath((new \ReflectionFunction($uses))->getFileName()) !== realpath($web)) return null;
        $new = $blade;
        if ($standardLayout) {
            // Non acquisire un nome HOST esistente. Tutti i dati pubblici sono valutati a richiesta,
            // mai durante il piano pre/post Composer. Nessun accesso a segreti o processi esterni.
            if (app('router')->getRoutes()->getByName('myvue.host.hello')) return null;
            $new = <<<'PHP'
Route::get('/', fn () => \Inertia\Inertia::render('Hello/Hello', [
    'frameworkWelcome' => [
        'laravel' => app()->version(),
        'framework' => \Composer\InstalledVersions::isInstalled('myvue/framework')
            ? \Composer\InstalledVersions::getPrettyVersion('myvue/framework') : null,
        'target' => app(\MyVueFramework\Services\Installer\DependencyCatalog::class)->all()['target'] ?? null,
    ],
]))->middleware(\App\Http\Middleware\MyVueHandleInertiaRequests::class)->name('myvue.host.hello');
PHP;
        }
        if (str_contains($source, "\r\n")) $old = str_replace("\n", "\r\n", $old);
        $updated = str_replace($old, $new, $source, $count);
        return $count === 1 ? $updated : null;
    }

    /** Piano lessicale: non include/esegue PHP HOST. Return ammessi soltanto dentro funzioni/closure. */
    private function webRoutes(string $source): array
    {
        $blocked = fn ($why) => ['content' => null, 'reason' => 'Collegamento rotte sospeso: '.$why.' Nessuna rotta HOST modificata.'];
        try { $raw = token_get_all($source, TOKEN_PARSE); }
        catch (\ParseError) { return $blocked('sintassi PHP non valida.'); }
        $tokens = [];
        foreach ($raw as $token) {
            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) continue;
            $tokens[] = is_array($token) ? $token : [null, $token];
        }
        if (($tokens[0][0] ?? null) !== T_OPEN_TAG) return $blocked('atteso un file PHP ordinario.');
        $braces = 0; $parens = 0; $squares = 0; $functions = []; $pending = []; $existing = 0; $coveredReferences = [];
        foreach ($tokens as $i => [$id, $text]) {
            if (in_array($id, [T_CLOSE_TAG, T_INLINE_HTML, T_NAMESPACE, T_HALT_COMPILER, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_START_HEREDOC], true)) return $blocked('contesto PHP non gestibile automaticamente.');
            if (!$functions && in_array($id, [T_RETURN, T_EXIT, T_THROW, T_GOTO, T_EVAL], true)) return $blocked('controllo di flusso esterno alle funzioni che può impedire il collegamento.');
            if ($id === T_FUNCTION) $pending[] = [$braces, $parens, $squares];
            if ($text === '{') {
                if ($pending && end($pending) === [$braces, $parens, $squares]) { array_pop($pending); $functions[] = $braces + 1; }
                $braces++;
            } elseif ($text === '}') {
                if ($functions && end($functions) === $braces) array_pop($functions);
                $braces--;
            } elseif ($text === '(') $parens++;
            elseif ($text === ')') $parens--;
            elseif ($text === '[' || $id === T_ATTRIBUTE) $squares++;
            elseif ($text === ']') $squares--;
            // Una dichiarazione di funzione senza corpo termina con ;.
            if ($text === ';' && $pending && end($pending) === [$braces, $parens, $squares]) array_pop($pending);
            if (!in_array($id, [T_REQUIRE, T_REQUIRE_ONCE, T_INCLUDE, T_INCLUDE_ONCE], true)) continue;
            $expression = []; $end = $i + 1;
            while (isset($tokens[$end]) && $tokens[$end][1] !== ';') $expression[] = $tokens[$end++];
            // Solo literal e __DIR__ concatenati, con parentesi: niente eval di stringhe o helper HOST.
            $literal = ''; $known = true; $hasDir = false;
            foreach ($expression as [$kind, $value]) {
                if ($kind === T_DIR) { $literal .= '@DIR@'; $hasDir = true; }
                elseif ($kind === T_CONSTANT_ENCAPSED_STRING) {
                    $body = substr($value, 1, -1);
                    if (str_contains($body, '\\') || str_contains($body, '$')) { $known = false; continue; }
                    $literal .= $body;
                } elseif (!in_array($value, ['.', '(', ')'], true)) $known = false;
            }
            $isTarget = $known && in_array($literal, ['@DIR@/myvue.php', 'myvue.php', './myvue.php', 'routes/myvue.php'], true);
            $mentionsTarget = (bool) array_filter($expression, fn ($token) => $token[0] === T_CONSTANT_ENCAPSED_STRING && str_contains($token[1], 'myvue.php'));
            if ($isTarget || $mentionsTarget) {
                $previous = $tokens[$i - 1] ?? [null, ''];
                $standalone = $braces === 0 && $parens === 0 && $squares === 0 && ($previous[0] === T_OPEN_TAG || in_array($previous[1], [';', '}'], true));
                // Solo __DIR__ garantisce un riferimento indipendente dal cwd/processo HOST.
                if (!$isTarget || !$hasDir || !$standalone || $functions) return $blocked('riferimento a myvue.php condizionale, dinamico o non univoco.');
                $existing++;
                for ($index = $i + 1; $index < $end; $index++) $coveredReferences[$index] = true;
            } elseif (!$known && !$functions) return $blocked('include dinamico da verificare prima di aggiungere il collegamento.');
        }
        foreach ($tokens as $index => [$id, $text]) {
            if ($id === T_CONSTANT_ENCAPSED_STRING && str_contains($text, 'myvue.php') && !isset($coveredReferences[$index])) return $blocked('riferimento a myvue.php esterno a un include diretto riconosciuto.');
        }
        if ($existing > 1) return $blocked('più collegamenti a myvue.php già presenti.');
        if ($existing === 1) return ['content' => $source, 'reason' => 'Collegamento PHP a myvue.php già presente, riconosciuto per token; file preservato.'];
        $eol = str_contains($source, "\r\n") ? "\r\n" : "\n";
        return ['content' => $source.$eol.'// MyVueFramework HOST: collegamento additivo alle rotte dedicate.'.$eol."require_once __DIR__.'/myvue.php';".$eol,
            'reason' => 'Aggiunta del solo require_once alle rotte dedicate; closure, commenti e formattazione HOST preservati.'];
    }

}
