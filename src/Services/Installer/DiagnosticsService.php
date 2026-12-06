<?php
/**
 * File: src/Services/Installer/DiagnosticsService.php
 * Versione componente: 0.6.0
 * Aggiornamento: 2026-12-06
 * Scopo: Diagnostica non distruttiva di ambiente, dipendenze, frontend, moduli, rotte e migration.
 * Query migration esclusivamente SELECT/metadata; nessuna migrazione, creazione DB, rete LDAP o esecuzione HTTP.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Services\Installer;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use MyVueFramework\MyVueFrameworkServiceProvider;

class DiagnosticsService
{
    public function __construct(private DependencyCatalog $catalog, private EnvironmentInspector $environment, private FrontendIntegrator $frontend, private IntegrationState $states, private DependencyManager $dependencies) {}

    public function inspect(?bool $frontend = null, array $modules = [], ?array $paths = null): array
    {
        $data = $this->catalog->all(); $rows = [];
        $add = function ($status, $item, $detail) use (&$rows): void { $rows[] = compact('status', 'item', 'detail'); };
        try {
            $mode = app(\MyVueFramework\Development\ModeManager::class)->inspect();
            $add($mode['observed'] === 'INCOERENTE' ? 'ERROR' : ($mode['declared'] === 'NON DETERMINABILE' ? 'WARNING' : 'OK'), 'Modalità operativa', $mode['declared'].' / osservata '.$mode['observed'].'; commit '.$mode['reference']);
            foreach ($mode['issues'] as [$level, $detail]) $add($level, 'Development Mode / distribuzione', $detail);
        } catch (\Throwable) { $add('ERROR', 'Modalità operativa', 'Impossibile verificare manifest, vendor o registro personale. Nessuna riparazione automatica.'); }
        try { $state = $this->states->read(); }
        catch (\Throwable) { $state = []; $add('WARNING', 'Stato installer', 'JSON non leggibile; nessuna modifica effettuata.'); }
        $frontend ??= $state['frontend'] ?? $this->environment->frontendDetected();
        $modules = array_values(array_unique(array_merge($this->catalog->active(), $modules, $state['modules'] ?? [])));
        $this->catalog->expand($modules); // Riferimenti e cicli non possono risultare OK.
        if ($state['host']['bootstrap'] ?? false) {
            foreach ([HostIntegrator::ENTRY, HostIntegrator::MIDDLEWARE, HostIntegrator::ROUTES, 'resources/views/myvue.blade.php', 'resources/js/Pages/MyVue/Home.vue'] as $path) {
                $add(is_file(base_path($path)) ? 'OK' : 'ERROR', 'Bootstrap HOST '.$path, 'File dedicato; presenza non equivale a collaudo funzionale.');
            }
            $add(app('router')->has('myvue.host.home') ? 'OK' : 'ERROR', 'Area HOST /myvue', 'Collegamento delle rotte dedicate.');
        }
        foreach (['myvue.host.home', 'myvue.host.config'] as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            if ($route) $add(HostIntegrator::protectedRoute($route) ? 'OK' : 'ERROR', 'Protezione '.$name,
                'Richiesto middleware auth Laravel anche con auth Package disattivato. Policy HOST personalizzate non riconoscibili richiedono verifica manuale.');
        }
        if (($state['host']['bootstrap'] ?? false) && config('myvue-framework.config.enabled', false)) {
            $page = app('router')->getRoutes()->getByName('myvue.host.config');
            $collision = $page && config('myvue-framework.config.routes.enabled', true)
                && trim($page->uri(), '/') === trim((string) config('myvue-framework.config.routes.prefix'), '/');
            $add($collision ? 'ERROR' : 'OK', 'Separazione pagina/API MyConfig', $collision
                ? 'GET della pagina HOST coincide con GET API view: adminUrl può risultare nullo. Rivalutare il piano installer per il prefisso API della configurazione generata.'
                : 'Pagina HOST e prefisso API distinti; presenza delle API verificata separatamente, nessun accesso amministrativo eseguito.');
            $add(is_file(resource_path('js/Pages/MyVue/Config.vue')) ? 'OK' : 'ERROR', 'Wrapper HOST MyConfig', 'Presenza del file; props, trasporto e Gate restano da collaudare nel browser.');
        }
        if (($state['phase'] ?? '') && $state['phase'] !== 'configured') $add('WARNING', 'Integrazione parziale', 'Checkpoint conservati; riprendere myvue:install o myvue:update.');
        if (!$state && $frontend) $add('WARNING', 'Selezione frontend storica', 'Stato assente: dipendenze installate non provano selezione/attivazione; confermare --modules per ricostruire il profilo.');
        try {
            $dependencyRows = $this->dependencies->inspect($modules, $frontend);
            $observed = $this->states->features($dependencyRows);
        } catch (\Throwable) { $dependencyRows = []; $observed = []; $add('ERROR', 'Manifest/stato', 'Dati non leggibili; nessuna modifica.'); }
        foreach (['PHP' => [PHP_VERSION, $data['compatibility']['php']], 'Laravel' => [app()->version(), $data['compatibility']['laravel']]] as $item => [$version, $constraint]) {
            $ok = $this->catalog->satisfies($version, $constraint);
            $add($ok === true ? 'OK' : ($ok === false ? 'ERROR' : 'WARNING'), $item, $version.'; richiesto '.$constraint);
        }
        foreach (['node', 'npm'] as $tool) {
            if (!$frontend) { $add('NOT APPLICABLE', $tool, 'Integrazione frontend non selezionata.'); continue; }
            $version = $this->environment->version($tool);
            $ok = $tool === 'node' && $version ? $this->catalog->satisfies($version, $data['compatibility']['node']) : ($version ? true : false);
            $add($ok === true ? 'OK' : ($ok === false ? 'ERROR' : 'WARNING'), $tool, $version ?? 'Non disponibile nel PATH di questo processo.');
        }
        if (in_array('config', $modules, true)) {
            $myConfig = app(\MyVueFramework\Config\MyConfigService::class);
            $ready = $myConfig->storageReady();
            $add($ready ? 'OK' : ($myConfig->active() ? 'ERROR' : 'WARNING'), 'MyConfig storage', $ready ? 'Schema e revisione disponibili.' : 'Schema non pronto: nessuna migration implicita.');
            if ($myConfig->active()) {
                $snapshot = $myConfig->snapshot(false);
                if ($snapshot['catalogMismatch']) $add('WARNING', 'MyConfig catalogo', 'Schema nuovo: valutare myvue:config --activate-catalog --dry-run dopo il drain dei vecchi writer.');
                $add($snapshot['status'] === 'ready' && !$snapshot['invalid'] ? 'OK' : 'ERROR', 'MyConfig valori', 'Stato '.$snapshot['status'].'; valori riservati non mostrati.');
                foreach (['view', 'manage', 'export', 'import'] as $ability) {
                    $configured = config('myvue-framework.config.abilities.'.$ability);
                    $add(is_string($configured) && Gate::has($configured) ? 'OK' : 'WARNING', 'MyConfig Gate '.$ability, 'Senza configurazione esplicita l’azione HTTP è negata.');
                }
            }
        }
        $loaded = app()->getLoadedProviders();
        $add(!empty($loaded[MyVueFrameworkServiceProvider::class]) ? 'OK' : 'ERROR', 'Service Provider', 'Registrazione runtime del provider del pacchetto.');
        $add(is_file(config_path('myvue-framework.php')) ? 'OK' : 'WARNING', 'Configurazione HOST', is_file(config_path('myvue-framework.php')) ? 'File pubblicato; default mancanti integrati in memoria.' : 'Default del pacchetto; configurazione non ancora pubblicata.');
        if (app()->configurationIsCached()) $add('WARNING', 'Cache configurazione', 'Dopo modifiche ai file eseguire manualmente php artisan config:clear.');
        if (app()->routesAreCached()) $add('WARNING', 'Cache rotte', 'Dopo modifiche ai moduli rivalutare manualmente la cache rotte.');

        foreach ($data['modules'] as $name => $module) {
            $selected = in_array($name, $modules, true);
            if (!$module['available']) { $add($selected ? 'ERROR' : 'NOT APPLICABLE', 'Modulo '.$name, $module['note']); continue; }
            if (!$selected) { $add('NOT APPLICABLE', 'Modulo '.$name, 'Disattivato/non selezionato.'); continue; }
            $missing = array_diff($module['requires'], $modules);
            $feature = $observed[$name] ?? null;
            $status = $missing || ($feature && (!$feature['deps'] || $feature['blocked'])) ? 'ERROR' : ($feature && !$feature['active'] ? 'WARNING' : 'OK');
            if ($feature && !empty($feature['reason'])) $add($status, 'Prerequisiti '.$name, $feature['reason']);
            $add($status, 'Modulo '.$name, ($feature ? $feature['status'].'. ' : '').($missing ? 'Dipendenze: '.implode(', ', $missing) : $module['note'].' Collaudo funzionale non attestato.'));
        }
        foreach ($data['platform_extensions'] as $extension) $add(extension_loaded($extension) ? 'OK' : 'ERROR', 'Laravel ext-'.$extension, 'Requisito di piattaforma Laravel 13.');
        foreach ($data['extensions'] as $name => $entry) {
            $used = (bool) array_intersect($modules, $entry['modules']);
            $add(!$used ? 'NOT APPLICABLE' : (extension_loaded($name) ? 'OK' : 'ERROR'), 'PHP ext-'.$name, $used ? 'Richiesta dai moduli selezionati.' : 'Nessun modulo attivo la richiede.');
        }
        foreach ($data['composer'] as $name => $entry) {
            if (!array_intersect($modules, $entry['modules'])) { $add('NOT APPLICABLE', 'Composer '.$name, 'Modulo disattivato.'); continue; }
            $version = $this->environment->backendVersion($name);
            $ok = $version ? $this->catalog->satisfies($version, $entry['version']) : false;
            if (array_filter($dependencyRows, fn ($r) => $r['manager'] === 'composer' && $r['name'] === $name && $r['status'] !== 'INSTALLED')) $ok = false;
            $add($ok === true ? 'OK' : ($ok === false ? 'ERROR' : 'WARNING'), 'Composer '.$name, ($version ?? 'Assente').'; richiesto '.$entry['version']);
        }
        try { $package = $this->environment->json('package.json'); }
        catch (\Throwable) { $package = []; $add($frontend ? 'ERROR' : 'WARNING', 'package.json', 'JSON non valido.'); }
        $npm = $this->catalog->npm($frontend, $modules);
        foreach ($npm as $name => $entry) {
            $version = $this->environment->npmVersion($name); $declared = $this->environment->declaredNpm($package, $name);
            $ok = $version ? $this->catalog->satisfies($version, $entry['version']) : false;
            if (array_filter($dependencyRows, fn ($r) => $r['manager'] === 'npm' && $r['name'] === $name && $r['status'] !== 'INSTALLED')) $ok = false;
            $display = $declared === null ? 'no' : (preg_match('/^[v~^0-9.*xX<>=| \-]+$/D', $declared) ? $declared : 'specifier HOST non mostrato');
            $add($ok === true ? 'OK' : ($ok === false ? 'ERROR' : 'WARNING'), 'NPM '.$name, ($version ?? 'Non installato').'; dichiarato '.$display.'; richiesto '.$entry['version']);
            if (array_filter($dependencyRows, fn ($r) => $r['manager'] === 'npm' && $r['name'] === $name && ($r['needs_lock_sync'] ?? false))) $add('WARNING', 'Lock NPM '.$name, 'package-lock.json assente/non allineato al manifest o alla versione installata; riesaminare il piano dipendenze.');
            if (!$declared && $version) $add('WARNING', 'Manifest '.$name, 'Installato ma non dichiarato direttamente; predisporre package.json.');
        }
        foreach ($data['npm']['optional'] as $name => $entry) {
            if (!isset($npm[$name])) $add('NOT APPLICABLE', 'NPM '.$name, 'Capacità frontend non selezionata.');
        }
        if ($frontend) {
            try {
                $paths ??= $this->environment->paths($state['paths']['vite'] ?? null, $state['paths']['css'] ?? null);
                $alias = $this->frontend->aliasState(base_path($paths['vite']));
                $add(in_array($alias, ['existing', 'managed'], true) ? 'OK' : 'WARNING', 'Alias Vite', $alias.'; riconoscimento statico, JavaScript non eseguito.');
                $themeCss = $this->environment->packageInfo()['path'].'/resources/css/mytheme.css';
                $themeState = $this->frontend->themeState(base_path($paths['css']), $themeCss);
                $add($themeState === 'existing' ? 'OK' : 'WARNING', 'MyTheme CSS', $themeState.'; importare resources/css/mytheme.css del Package.');
                $dedicated = (bool) ($state['host']['bootstrap'] ?? false);
                $view = $dedicated ? 'views/myvue.blade.php' : 'views/app.blade.php';
                $viewState = $this->frontend->themeViewState(resource_path($view));
                $add($viewState['early'] ? 'OK' : 'WARNING', 'MyTheme inizializzazione anticipata',
                    $view.'; '.($viewState['early'] ? '@myvueTheme nel head prima di @vite: evidenza statica, non collaudo funzionale.' : 'Direttiva mancante/ordine non riconosciuto; verificare la vista HOST, anche se composta.'));
                $entries = $viewState['entries'];
                // Fallback limitato al profilo noto; non cercare indiscriminatamente nel progetto.
                if (!$entries) $entries = $dedicated ? [HostIntegrator::ENTRY] : ['resources/js/app.js', 'resources/js/app.ts'];
                $jsTheme = false; $checked = [];
                foreach ($entries as $entry) {
                    if (!is_file(base_path($entry))) continue;
                    $presence = $this->frontend->themeJavaScriptState(base_path($entry));
                    $checked[] = $entry.' ('.$presence.')';
                    $jsTheme = $jsTheme || $presence === 'existing';
                }
                $add($jsTheme ? 'OK' : 'WARNING', 'MyTheme JavaScript',
                    ($checked ? implode(', ', $checked).'; ' : 'Entry non trovata; ')
                    .($jsTheme ? 'Import/bootstrap o import MyTheme con init presenti staticamente; nessuna esecuzione JavaScript o verifica funzionale.' : 'Bootstrap non riconosciuto staticamente; verificare entry, import e init HOST.'));
                $scan = $this->frontend->tailwindState(base_path($paths['css']), $this->environment->packageInfo()['path'].'/resources/js');
                $add($scan === 'existing' ? 'OK' : 'WARNING', 'Tailwind', $scan.'; richiesta scansione dei sorgenti del pacchetto.');
                $vite = is_file(base_path($paths['vite'])) ? file_get_contents(base_path($paths['vite'])) : '';
                $add(str_contains($vite, 'withMyVueFramework') || str_contains($vite, '@vitejs/plugin-vue') ? 'OK' : 'WARNING', 'Plugin Vue', 'Controllo statico del riferimento al plugin/helper; nessuna compilazione.');
            } catch (\Throwable $e) { $add('WARNING', 'Frontend', $e->getMessage()); }
        } else { $add('NOT APPLICABLE', 'Vite/Tailwind', 'Frontend non selezionato.'); }

        foreach (['auth' => ['authenticator', \MyVueFramework\Contracts\Authenticator::class], 'session' => ['status', \MyVueFramework\Contracts\SessionStatus::class]] as $module => [$key, $contract]) {
            if (!in_array($module, $modules, true)) continue;
            $adapter = config('myvue-framework.'.$module.'.'.$key);
            $add(is_string($adapter) && class_exists($adapter) && is_a($adapter, $contract, true) ? 'OK' : 'WARNING', 'Adapter '.$module, 'Classe configurata e contratto; eventuali binding container HOST richiedono verifica manuale.');
        }
        $this->routes($modules, $add);
        if (in_array('session', $modules, true)) {
            $reader = config('myvue-framework.session.status');
            $default = $reader === \MyVueFramework\Session\UserActivity::class;
            $add($default && config('session.driver') !== 'database' ? 'ERROR' : 'OK', 'Driver sessione', $default ? 'Reader predefinito: '.config('session.driver') : 'SessionStatus HOST; comportamento da verificare manualmente.');
        }
        if (in_array('auth', $modules, true)) {
            $page = config('myvue-framework.auth.login_page'); $callback = config('myvue-framework.auth.login_response');
            $add($page || $callback || !config('myvue-framework.auth.routes.enabled') ? 'OK' : 'WARNING', 'Login HOST', 'Configurare login_page/login_response oppure mantenere le rotte dell’host.');
        }
        if (in_array('ldap', $modules, true)) {
            foreach (['gc_host', 'base_dn', 'filter', 'bind_dn'] as $key) $add(config('myvue-framework.ldap.'.$key) ? 'OK' : 'WARNING', 'LDAP '.$key, 'Presenza della configurazione; valore riservato non mostrato.');
        }
        if (in_array('documentazione', $modules, true)) {
            foreach (['view', 'manage'] as $action) {
                $ability = config('myvue-framework.documentazione.abilities.'.$action);
                $add($ability && Gate::has($ability) ? 'OK' : 'WARNING', 'Gate documenti '.$action, 'Gate HOST da definire; policy/dinamiche possono richiedere verifica manuale.');
            }
            $disk = config('myvue-framework.documentazione.disk');
            $add(config('filesystems.disks.'.$disk) ? 'OK' : 'ERROR', 'Disco documenti', 'Presenza configurazione; accesso e preview locale non eseguiti.');
        }
        $this->migrations($modules, $add);
        foreach (['config', 'storage/app/myvue-framework/installer', 'bootstrap/cache'] as $path) $add($this->environment->writable($path) ? 'OK' : 'WARNING', 'Permessi '.$path, 'Scrivibilità del file/directory o del primo genitore esistente.');
        if (in_array('documentazione', $modules, true) || in_array('files', $modules, true)) $add($this->environment->writable('storage/app') ? 'OK' : 'WARNING', 'Permessi storage/app', 'Per dischi remoti permessi e raggiungibilità non determinabili staticamente.');
        return $rows;
    }

    private function routes(array $modules, callable $add): void
    {
        $router = app('router');
        foreach (['auth', 'session', 'documentazione', 'config'] as $name) {
            if (!in_array($name, $modules, true)) { $add('NOT APPLICABLE', 'Rotte '.$name, 'Modulo disattivato.'); continue; }
            if ($name === 'config' && !config('myvue-framework.config.enabled', false)) { $add('NOT APPLICABLE', 'Rotte config', 'MyConfig non attivo; prerequisiti del modulo verificati separatamente.'); continue; }
            if (!config('myvue-framework.'.$name.'.routes.enabled', true)) { $add('NOT APPLICABLE', 'Rotte '.$name, 'Integrazione delle rotte demandata all’host.'); continue; }
            foreach ($this->catalog->routes($name) as $expected) {
                $found = null;
                if ($expected['name']) $found = $router->getRoutes()->getByName($expected['name']);
                else foreach ($router->getRoutes() as $route) {
                    if (in_array($expected['method'], $route->methods(), true) && trim($route->uri(), '/') === trim($expected['uri'], '/')) { $found = $route; break; }
                }
                $matches = $found && in_array($expected['method'], $found->methods(), true) && trim($found->uri(), '/') === trim($expected['uri'], '/');
                if ($matches && $name === 'config') {
                    $effective = false;
                    foreach ($router->getRoutes()->getRoutesByMethod()[$expected['method']] ?? [] as $active) {
                        if ($active->uri() === $found->uri() && $active->getDomain() === $found->getDomain()) {
                            $effective = $active->getName() === $found->getName() && $active->getActionName() === $found->getActionName();
                            break;
                        }
                    }
                    $matches = $effective;
                }
                $add($matches ? 'OK' : 'ERROR', 'Rotta '.($expected['name'] ?? $expected['uri']), $expected['method'].' '.$expected['uri'].'; nome, metodo e URI'.($name === 'config' ? ', handler effettivo non oscurato' : '').', nessuna richiesta HTTP.');
                if ($matches && !str_starts_with(ltrim($found->getActionName(), '\\'), 'MyVueFramework\\')) $add('WARNING', 'Handler HOST', 'La rotta attesa è gestita dall’host: verificare conflitti o disabilitare le rotte del modulo.');
            }
        }
    }

    private function migrations(array $modules, callable $add): void
    {
        foreach ($this->catalog->all()['migrations'] as $module => $names) {
            if (!in_array($module, $modules, true)) { $add('NOT APPLICABLE', 'Migration '.$module, 'Modulo disattivato.'); continue; }
            foreach ($names as $name) $add(is_file(database_path('migrations/'.$name.'.php')) ? 'OK' : 'WARNING', 'File migration '.$name, 'Presenza nell’host; mai pubblicato/eseguito da doctor.');
            try {
                $connection = DB::connection();
                if ($connection->getDriverName() === 'sqlite') {
                    $database = $connection->getConfig('database');
                    if ($database === ':memory:' || !is_string($database) || !is_file($database)) throw new \RuntimeException('Database SQLite persistente non disponibile: nessuna creazione/connessione eseguita.');
                }
                $table = config('database.migrations.table', 'migrations');
                if (!$connection->getSchemaBuilder()->hasTable($table)) { $add('WARNING', 'Stato migration', 'Repository migration non presente.'); continue; }
                $ran = $connection->table($table)->whereIn('migration', $names)->pluck('migration')->all();
                foreach ($names as $name) $add(in_array($name, $ran, true) ? 'OK' : 'WARNING', 'DB migration '.$name, in_array($name, $ran, true) ? 'Registrata nel repository (non verifica lo schema completo).' : 'Non registrata: valutare manualmente adozione/migration.');
            } catch (\Throwable) { $add('WARNING', 'Stato migration', 'Non determinabile con letture DB; nessuna modifica effettuata, dettagli connessione non mostrati.'); }
        }
    }
}
