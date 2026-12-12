<?php
/**
 * File: src/Services/Installer/DependencyCatalog.php
 * Versione componente: 0.17.1
 * Aggiornamento: 2026-12-12
 * Scopo: Accesso al catalogo condiviso, espansione dipendenze e valutazione conservativa dei vincoli.
 * Non esegue package manager. I range complessi non supportati producono esito indeterminato.
 * Acquisizione Fortify solo con consenso, provenienza verificata e firme native; checkpoint incompleti non autorizzano l'ownership.
 * Il middleware Inertia aggiunto dal bootstrap non cambia il consenso storico solo con hash gestiti verificati.
 * MyGroups riconosce le catene dei decoratori nativi solo con riferimenti validi e protezione effettiva.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Services\Installer;

class DependencyCatalog
{
    private ?array $data = null;
    private ?array $fortifySignatures = null;

    /** Snapshot per processo: Composer non può cambiare il piano attraverso un catalogo appena sostituito. */
    public function all(): array {
        if($this->data===null){$this->data=require dirname(__DIR__,3).'/config/myvue-dependencies.php';if(config('myvue-framework.groups.storage',\MyVueFramework\Groups\DatabaseGroupsStorage::class)!==\MyVueFramework\Groups\DatabaseGroupsStorage::class)$this->data['migrations']['groups']=[];}
        return $this->data;
    }
    public function modules(): array { return $this->all()['modules']; }

    /** NEW nativo: il consenso alla pubblicazione/esecuzione include lo username.
     * Il catalogo ordinario resta immutato per EXISTING/LEGACY e profili personalizzati.
     */
    public function migrationsFor(string $scenario): array
    {
        $migrations = $this->all()['migrations'];
        if ($scenario === 'new' && $this->nativeUsernameBootstrap()) {
            $migrations['users'][] = '2026_12_07_000005_add_myvue_username_to_users';
        }
        return $migrations;
    }

    private function nativeUsernameBootstrap(): bool
    {
        // Il valore esplicito già pubblicato prevale sempre. Non adottare configurazioni HOST.
        if (config('myvue-framework.users.username_migration') === true) return true;
        if (is_file(config_path('myvue-framework.php'))) return false;
        if (config('myvue-administration.framework.users.username_migration') === false) return false;
        try {
            if (config('myvue-framework.users.adapter') !== \MyVueFramework\Users\EloquentUserAdministration::class
                || config('myvue-framework.groups.users.adapter') !== \MyVueFramework\Groups\EloquentGroupUsers::class
                || \MyVueFramework\Groups\EloquentGroupUsers::modelClass() !== \App\Models\User::class) return false;
            $model = new \App\Models\User();
            $ids = app(\MyVueFramework\Auth\LoginIdentifiers::class);
            return $model->getTable() === 'users'
                && $model->getConnection()->getName() === config('database.default')
                && $ids->column('username') === 'username' && $ids->column('email') === 'email';
        } catch (\Throwable) { return false; }
    }

    public function expand(array $selection): array
    {
        $modules = $this->modules(); $result = []; $visiting = [];
        $add = function (string $name) use (&$add, &$result, &$visiting, $modules): void {
            if (!isset($modules[$name])) throw new \InvalidArgumentException('Modulo sconosciuto: '.$name);
            if (!$modules[$name]['available']) throw new \InvalidArgumentException('Modulo non disponibile: '.$name);
            if (isset($visiting[$name])) throw new \InvalidArgumentException('Dipendenza circolare: '.implode(' → ', array_keys($visiting)).' → '.$name);
            if (isset($result[$name])) return;
            $visiting[$name] = true;
            foreach ($modules[$name]['requires'] as $dependency) $add($dependency);
            unset($visiting[$name]);
            $result[$name] = true;
        };
        foreach ($selection as $name) $add($name);
        return array_keys($result);
    }

    /** Chiusura transitiva dei blocchi, riutilizzata da piano e osservazione runtime.
     * $blocked contiene esclusivamente motivazioni pubbliche, mai valori HOST.
     * expand verifica riferimenti sconosciuti, indisponibili e cicli prima del calcolo.
     */
    public function blocked(array $selection, array $blocked): array
    {
        $selection = $this->expand($selection);
        $propagate = function () use ($selection, &$blocked): void {
            foreach ($selection as $name) {
                $missing = array_values(array_intersect($this->modules()[$name]['requires'], array_keys($blocked)));
                foreach ($missing as $dependency) {
                    $reason = 'Dipendenza sospesa: '.$dependency.' ('.$blocked[$dependency].')';
                    if (!isset($blocked[$name])) $blocked[$name] = $reason;
                    elseif (!str_contains($blocked[$name], $reason)) $blocked[$name] .= '; '.$reason;
                }
            }
        };
        $propagate();
        // Se entrambi selezionati, non attivare Managed prima di Groups. Nessuna
        // dipendenza obbligatoria per un HOST che usa Managed senza Groups; non
        // revocare un'attivazione Managed preesistente durante il recupero.
        if (in_array('groups', $selection, true) && in_array('auth_managed', $selection, true)
            && isset($blocked['groups']) && !config('myvue-framework.auth.managed.enabled', false)) {
            $reason = 'MyAuth gestito in attesa di MyGroups selezionato ('.$blocked['groups'].')';
            $blocked['auth_managed'] = isset($blocked['auth_managed']) ? $blocked['auth_managed'].'; '.$reason : $reason;
            $propagate();
        }
        return $blocked;
    }

    /** Prerequisiti runtime condivisi: sola lettura metadata, nessuna migration implicita. */
    public function prerequisites(string $name, array $authContext = []): array
    {
        if ($name === 'auth_managed' && $authContext === []) {
            try {
                $state = app(EnvironmentInspector::class)->json(EnvironmentInspector::STATE);
                $authContext = ['state'=>$state, 'selection'=>$this->expand(array_unique(array_merge($state['modules'] ?? [], $this->active())))];
            } catch (\Throwable) {
                return ['Checkpoint autenticazione non verificabile: ownership Fortify non dimostrata; nessuna attivazione presunta'];
            }
        }
        if($name==='pdf_render'){try{return app(\MyVueFramework\Pdf\PdfService::class)->inspect()['issues'];}catch(\Throwable){return ['Predisporre runtime WeasyPrint 70.0, Bubblewrap Linux, font e storage privato; nessuna installazione di sistema automatica'];}}

        if($name==='wiki'){try{return app(\MyVueFramework\Wiki\WikiStore::class)->schemaReady()?[]:['Predisporre le dieci tabelle Wiki con migration autorizzata; nessuna esecuzione implicita'];}catch(\Throwable){return ['Schema Wiki non verificabile'];}}
        if($name==='auth') {
            if(config('myvue-framework.auth.credentials')||config('myvue-framework.auth.authenticator')!==\MyVueFramework\Auth\LaravelAuthenticator::class)return [];
            try{$ids=app(\MyVueFramework\Auth\LoginIdentifiers::class);$columns=$ids->columns();return $ids->mode()==='username'&&!isset($columns['username'])||$ids->mode()==='email'&&!isset($columns['email'])||!$columns?['Configurare le colonne identificativo HOST o LoginIdentityLookup; nessuna migration utenti automatica']:[];}catch(\Throwable){return ['Mapping identificativi o indice username HOST non verificabili'];}
        }
        if($name==='inertia') {
            $issues=[];if(!is_file(dirname(__DIR__,3).'/resources/js/Inertia/useMyInertia.js'))$issues[]='API frontend MyInertia assente dal pacchetto';
            foreach(['always','optional','defer','once','clearHistory','encryptHistory'] as $method)if(!method_exists(\Inertia\ResponseFactory::class,$method))$issues[]='Inertia API richiesta non disponibile: '.$method;
            try{app(\MyVueFramework\Inertia\ContextRegistry::class)->definitions();}catch(\Throwable){$issues[]='Catalogo provider MyInertia non valido (duplicati/dipendenze/namespace)';}return $issues;
        }
        if(in_array($name,['pages','menus'],true))return is_file(base_path('node_modules/@babel/parser/package.json'))?[]:['Editor pagine/menu: @babel/parser nel tooling Node HOST necessario; runtime dei cataloghi nativi indipendente.'];
        if($name==='routes') return class_exists(\PhpParser\ParserFactory::class)&&method_exists(\PhpParser\ParserFactory::class,'createForHostVersion')?[]:['MyRoutes richiede nikic/php-parser ^5 (opzionale per gli altri moduli)'];
        if (in_array($name,['users','administration'],true)) {
            $issues=[];
            try {
                $groups=\MyVueFramework\Groups\GroupsService::configured();
                if(!$groups->ready())$issues[]='Predisporre schema e adapter MyGroups';
                if (config('myvue-framework.users.username_migration') === true
                    && ($authContext['scenario'] ?? $authContext['state']['host']['scenario']
                        ?? app(EnvironmentInspector::class)->json(EnvironmentInspector::STATE)['host']['scenario'] ?? 'existing') === 'new') {
                    $columns = app(\MyVueFramework\Auth\LoginIdentifiers::class)->columns();
                    if (!isset($columns['username'])) $issues[] = 'Predisporre la migration username autorizzata; campo univoco non disponibile';
                }
                if($groups->store->db()->getSchemaBuilder()->hasTable(config('myvue-framework.administration.accounts_table','myvue_account_lifecycle'))&&!$groups->store->db()->getSchemaBuilder()->hasColumn(config('myvue-framework.administration.accounts_table','myvue_account_lifecycle'),'auth_origin'))$issues[]='Pubblicare/eseguire separatamente la migration delle origini LOCAL/LDAP';
                if(!$groups->store->db()->getSchemaBuilder()->hasTable(config('myvue-framework.administration.accounts_table','myvue_account_lifecycle')))$issues[]='Pubblicare ed eseguire separatamente la migration del ciclo account';
                if($name==='administration'&&!is_file(resource_path('js/Pages/'.config('myvue-framework.administration.page','MyVue/Administration').'.vue')))$issues[]='Pubblicare o predisporre il wrapper MyVue/Administration HOST';
            }catch(\Throwable){$issues[]='Schema/adapter amministrativi non verificabili';}
            return $issues;
        }
        if ($name === 'groups') {
            $issues=[];
            try {
                if(!\MyVueFramework\Groups\GroupsService::configured()->ready())$issues[]='Schema MyGroups, UUID di sistema o adapter HOST non pronti; stessa connessione di utenti/MyConfig obbligatoria';
                $guard=config('myvue-framework.auth.guard')?:config('auth.defaults.guard');$provider=config('auth.guards.'.$guard.'.provider');
                if((config('myvue-framework.groups.users.adapter')!==\MyVueFramework\Groups\EloquentGroupUsers::class || (!$this->protectedGroupProvider($provider) && !$this->canPrepareGroupsUnderManaged($provider, $authContext))) && !config('myvue-framework.groups.users.protected_writes_integrated'))$issues[]='Integrare le guardie delle scritture account nel provider/adapter HOST';
            }catch(\Throwable){$issues[]='Adapter MyGroups HOST non verificabile';}
            return $issues;
        }
        if ($name === 'auth_managed') {
            $issues = [];
            if (!class_exists(\Laravel\Fortify\Fortify::class)) $issues[] = 'Installare Fortify opzionale con consenso HOST';
            elseif (!config('myvue-framework.auth.managed.enabled') && (\Laravel\Fortify\Fortify::$authenticateUsingCallback || \Laravel\Fortify\Fortify::$authenticateThroughCallback)) $issues[] = 'Callback Fortify HOST presenti: concordare esplicitamente ownership prima di attivare MyAuth gestito';
            if (!config('myvue-framework.auth.managed.request_isolated') && !($authContext['projected_isolated'] ?? false)) $issues[] = $authContext['lifecycle_issue'] ?? 'Dichiarare lifecycle HOST request-isolated';
            if (!config('myvue-framework.auth.managed.page')) $issues[] = 'Pubblicare e configurare la pagina HOST MyAuthPage';
            if (!config('myvue-framework.auth.routes.enabled', true)) $issues[] = 'MyAuth gestito richiede ownership esplicita delle rotte native';
            foreach (['login','logout','register','password.request','two-factor.login'] as $route) {
                $current = app('router')->getRoutes()->getByName($route);
                if ($current && !str_starts_with(ltrim($current->getActionName(), '\\'), 'MyVueFramework\\Auth\\AuthenticatedSessionController@')
                    && !(config('myvue-framework.auth.managed.enabled') && in_array(\MyVueFramework\Auth\Managed\ConfigureAuthRequest::class, $current->middleware(), true))
                    && !$this->canAcquireFortifyRoute($current, $authContext)) $issues[] = 'Rotte autenticazione HOST presenti o provenienza Fortify non dimostrata: verificare checkpoint, ownership e personalizzazioni prima dell’opt-in';
            }
            return array_values(array_unique($issues));
        }
        if ($name === 'config' && !app(\MyVueFramework\Config\MyConfigService::class)->storageReady()) return ['Schema MyConfig non pronto'];
        if ($name === 'session' && config('myvue-framework.session.status') === \MyVueFramework\Session\UserActivity::class) {
            if (config('session.driver') !== 'database') return ['Configurare SessionStatus HOST o scegliere consapevolmente il driver database'];
            try {
                if (!\Illuminate\Support\Facades\DB::connection(config('session.connection'))->getSchemaBuilder()->hasTable(config('session.table', 'sessions'))) return ['Tabella sessioni HOST non disponibile: predisporre lo schema HOST con consenso distinto'];
            } catch (\Throwable) { return ['Database/sessioni HOST non verificabili; nessuna attivazione automatica']; }
        }
        return [];
    }

    /** Legge le definizioni native senza istanziare provider o accedere agli account.
     * Eloquent diretto resta predisponibile prima dell'opt-in: GroupsServiceProvider lo protegge al register.
     * Nei percorsi decorati è invece obbligatorio attraversare il provider myvue-groups.
     */
    private function protectedGroupProvider(mixed $provider): bool
    {
        $providers = config('auth.providers', []);
        if (!is_array($providers)) return false;
        $seen = []; $protected = false;
        while (is_string($provider) && $provider !== '') {
            if (isset($seen[$provider]) || !isset($providers[$provider]) || !is_array($providers[$provider])) return false;
            $seen[$provider] = true;
            $definition = $providers[$provider]; $driver = $definition['driver'] ?? null;
            if ($driver === 'eloquent') {
                if (!is_string($definition['model'] ?? null) || $definition['model'] === '') return false;
                return $protected || (count($seen) === 1 && !config('myvue-framework.groups.enabled', false));
            }
            if (!in_array($driver, ['myvue-managed', 'myvue-local', 'myvue-groups'], true)) return false;
            if ($driver === 'myvue-groups') $protected = true;
            $provider = $definition['base_provider'] ?? null;
        }
        return false;
    }

    /** Solo per il piano: il prossimo bootstrap PHP registra Groups prima di Managed.
     * Il provider corrente NON è protetto. L'evidenza volatile del ServiceProvider
     * nativo e le definizioni intatte consentono di pianificarne la protezione.
     * Doctor/status senza contesto non presumono che il nuovo flag sia già attivo.
     */
    private function canPrepareGroupsUnderManaged(mixed $provider, array $context): bool
    {
        if ($provider !== 'myvue-managed' || !in_array('groups', $context['selection'] ?? [], true)
            || config('myvue-framework.groups.enabled', false)
            || !config('myvue-framework.auth.enabled', false)
            || !config('myvue-framework.auth.managed.enabled', false)
            || !config('myvue-framework.auth.managed.request_isolated', false)) return false;
        if (app()->configurationIsCached() || !app()->bound('myvue.auth.callbacks')) return false;
        $native = app()->getProvider(\MyVueFramework\Auth\Managed\ManagedAuthServiceProvider::class);
        $base = $native?->groupBootstrapBase();
        if (!$base) return false;
        $guard = config('myvue-framework.auth.guard') ?: config('auth.defaults.guard');
        $providers = config('auth.providers', []);
        if (!is_array($providers) || $base['guard'] !== $guard
            || config('auth.guards.'.$guard.'.provider') !== $provider
            || array_key_exists('myvue-groups-base', $providers)
            || ($providers[$base['provider']] ?? null) !== $base['definition']
            || ($providers['myvue-local'] ?? null) !== ['driver' => 'myvue-local', 'base_provider' => $base['provider']]
            || ($providers[$provider] ?? null) !== array_replace($base['definition'], ['driver' => 'myvue-managed', 'base_provider' => $base['provider']])) return false;
        return \MyVueFramework\Groups\EloquentGroupUsers::modelClass() === $base['definition']['model'];
    }

    /** Evidenze locali, non privilegi: mai dedurre l'assenza storica di auth dalla situazione attuale. */
    public function managedAuthEvidence(array $state, array $selection, bool $capture = false): ?array
    {
        if (!in_array('auth_managed', $selection, true) || !($consent = $this->managedAuthConsent())) return null;
        try {
            // Conserva sia i consensi registrati prima del bootstrap sia quelli successivi.
            $consents = array_values(array_unique(array_filter([$consent, $this->managedAuthConsent($state, true)])));
            $sources = $this->authHostSources(); $partial = null; $baselines = []; $introduced = [];
            foreach ($this->authCheckpoints($state) as $checkpoint) {
                $proof = $checkpoint['managed_auth_ownership'] ?? null;
                foreach ($consents as $accepted) {
                    $backup = $this->introducedFortifyBackup($checkpoint, true, $accepted);
                    $introduced[$accepted] ??= $backup;
                    if (is_array($proof) && ($proof['schema'] ?? null) === 1 && ($proof['consent'] ?? null) === $accepted
                        && ($proof['fortify_absent'] ?? null) === true && is_array($proof['host_sources'] ?? null)) {
                        $expected = $proof['host_sources']; ksort($expected);
                        if ($expected === $sources) {
                            $baselines[$accepted] ??= $proof;
                            if ($introduced[$accepted] !== null) {
                                $proof['composer_backup'] = $introduced[$accepted]; $proof['installer_introduced'] = true;
                                return $proof;
                            }
                        }
                    }
                    $fact = $backup ?? $this->introducedFortifyBackup($checkpoint, false, $accepted);
                    if ($fact !== null && $partial === null) $partial = ['schema'=>1, 'consent'=>$consent, 'fortify_absent'=>true, 'host_sources'=>null, 'composer_backup'=>$fact, 'installer_introduced'=>false];
                }
            }
            foreach ($baselines as $accepted => $baseline) {
                if ($introduced[$accepted] !== null) { $baseline['composer_backup'] = $introduced[$accepted]; $baseline['installer_introduced'] = true; return $baseline; }
            }
            if ($baselines) { $baseline = reset($baselines); $baseline['composer_backup'] = null; $baseline['installer_introduced'] = false; return $baseline; }
            if ($capture && !app(EnvironmentInspector::class)->composerRecord('laravel/fortify') && !class_exists(\Laravel\Fortify\Fortify::class)) {
                $names = ['login','login.store','logout','register','register.store','password.request','password.email','password.reset','password.update','two-factor.login','two-factor.login.store'];
                $uris = array_column($this->routes('auth'), 'uri');
                foreach (app('router')->getRoutes() as $route) {
                    $guest = array_filter($route->middleware(), fn ($middleware) => is_string($middleware) && ($middleware === 'guest' || str_starts_with($middleware, 'guest:')));
                    $authController = preg_match('~(?:^|\\\\)(?:Auth\\\\|(?:AuthenticatedSession|Login|Logout|Register|RegisteredUser|PasswordResetLink|NewPassword|TwoFactorAuthenticatedSession)Controller@)~', ltrim($route->getActionName(), '\\')) === 1;
                    if (!in_array($route->getName(), $names, true) && !in_array('/'.trim($route->uri(), '/'), $uris, true) && !$guest && !$authController) continue;
                    if (config('myvue-framework.auth.enabled') && str_starts_with(ltrim($route->getActionName(), '\\'), 'MyVueFramework\\Auth\\AuthenticatedSessionController@')) continue;
                    return $partial;
                }
                return ['schema'=>1, 'consent'=>$consent, 'fortify_absent'=>true, 'host_sources'=>$sources, 'composer_backup'=>null, 'installer_introduced'=>false];
            }
            // Il solo backup Composer non prova l'assenza di auth HOST prima dell'introduzione di Fortify.
            return $partial;
        } catch (\Throwable) { return null; }
    }

    private function managedAuthConsent(array $state = [], bool $beforeBootstrap = false): ?string
    {
        $profile = config('myvue-administration.framework.auth.managed', []);
        $declared = ($profile['request_isolated'] ?? null) === true || config('myvue-framework.auth.managed.request_isolated') === true;
        $page = config('myvue-framework.auth.managed.page');
        if (!$declared || !is_string($page) || $page === '' || !config('myvue-framework.auth.routes.enabled', true)
            || config('myvue-framework.auth.routes.login_name') !== 'login' || config('myvue-framework.auth.routes.logout_name') !== 'logout'
            || config('myvue-framework.auth.credentials') || config('myvue-framework.auth.authenticator') !== \MyVueFramework\Auth\LaravelAuthenticator::class) return null;
        $files = app(SafeFileWriter::class);
        $path = $files->path(($profile['request_isolated'] ?? null) === true ? 'config/myvue-administration.php' : 'config/myvue-framework.php');
        if (!is_file($path)) return null;
        $routes = config('myvue-framework.auth.routes');
        if ($beforeBootstrap) {
            if (($state['host']['bootstrap'] ?? null) !== true || !is_array($routes)) return null;
            foreach (['config/myvue-framework.php', HostIntegrator::MIDDLEWARE] as $relative) {
                $managedPath = $files->path($relative); $expected = $state['hashes'][$relative] ?? null;
                if (!is_string($expected) || !is_file($managedPath) || !hash_equals($expected, hash_file('sha256', $managedPath))) return null;
            }
            $middleware = 'App\\Http\\Middleware\\MyVueHandleInertiaRequests';
            $login = $routes['login_middleware'] ?? null;
            // Una sola append, nella posizione prodotta da HostIntegrator::defaults().
            if (!is_array($login) || !array_is_list($login) || !$login || end($login) !== $middleware
                || count(array_keys($login, $middleware, true)) !== 1) return null;
            array_pop($login); $routes['login_middleware'] = $login;
        }
        return hash('sha256', json_encode([hash_file('sha256', $path), $page, $routes], JSON_THROW_ON_ERROR));
    }

    private function authHostSources(): array
    {
        $files = app(SafeFileWriter::class); $sources = [];
        foreach (['bootstrap/app.php','bootstrap/providers.php','config/auth.php','config/fortify.php'] as $relative) {
            $path = $files->path($relative); $sources[$relative] = is_file($path) ? hash_file('sha256', $path) : null;
        }
        foreach (['routes','app/Providers'] as $directory) {
            $root = $files->path($directory); if (!is_dir($root)) continue;
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') continue;
                $relative = $directory.'/'.str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root) + 1));
                $sources[$relative] = hash_file('sha256', $files->path($relative));
            }
        }
        ksort($sources); return $sources;
    }

    private function authCheckpoints(array $state): iterable
    {
        yield $state;
        $files = app(SafeFileWriter::class); $root = $files->path('storage/app/myvue-framework/installer/backups');
        $paths = glob($root.'/*/storage/app/myvue-framework/installer/integration.json.bak') ?: [];
        rsort($paths, SORT_STRING);
        foreach ($paths as $path) {
            try {
                $relative = 'storage/app/myvue-framework/installer/backups/'.substr($path, strlen($root) + 1);
                $safe = $files->path($relative);
                if (!is_file($safe) || filesize($safe) > 1048576) continue;
                $checkpoint = json_decode(file_get_contents($safe), true, 64, JSON_THROW_ON_ERROR);
                if (is_array($checkpoint)) yield $checkpoint;
            } catch (\Throwable) { /* Backup non verificabile: non costituisce una prova. */ }
        }
    }

    private function introducedFortifyBackup(array $checkpoint, bool $strict, string $consent): ?string
    {
        $proof = $checkpoint['managed_auth_ownership'] ?? [];
        $candidates = !$strict || (($proof['installer_introduced'] ?? false) === true && ($proof['consent'] ?? null) === $consent) ? [$proof['composer_backup'] ?? null] : [];
        foreach ($checkpoint['processes'] ?? [] as $process) if (($process['manager'] ?? null) === 'composer' && ($process['status'] ?? null) === 'FINISHED' && ($process['code'] ?? null) === 0
            && (!$strict || (($process['fortify_introduced'] ?? false) === true && ($process['auth_consent'] ?? null) === $consent))) $candidates[] = $process['backup'] ?? null;
        $files = app(SafeFileWriter::class);
        foreach (array_unique(array_filter($candidates, 'is_string')) as $relative) {
            if (!preg_match('~\Astorage/app/myvue-framework/installer/backups/[0-9]{8}-[0-9]{6}-[a-f0-9]{8}\z~D', $relative)) continue;
            try {
                $manifestPath = $files->path($relative.'/manifest.json');
                if (!is_file($manifestPath)) continue;
                $manifest = json_decode(file_get_contents($manifestPath), true, 64, JSON_THROW_ON_ERROR);
                $data = [];
                foreach (['composer.json','composer.lock'] as $name) {
                    $path = $files->path($relative.'/'.$name.'.bak');
                    if (!is_string($manifest[$name] ?? null) || !is_file($path) || !hash_equals($manifest[$name], hash_file('sha256', $path))) continue 2;
                    $data[$name] = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
                }
                $package = $data['composer.json'];
                if (isset($package['require']['laravel/fortify']) || isset($package['require-dev']['laravel/fortify']) || isset($package['replace']['laravel/fortify'])) continue;
                foreach (array_merge($data['composer.lock']['packages'] ?? [], $data['composer.lock']['packages-dev'] ?? []) as $entry) if (($entry['name'] ?? null) === 'laravel/fortify') continue 2;
                return $relative;
            } catch (\Throwable) { /* Fail closed, senza esporre manifest o configurazioni HOST. */ }
        }
        return null;
    }

    /** Confronto con le rotte dello stesso Fortify installato, senza una whitelist di namespace. */
    public function canAcquireFortifyRoute(\Illuminate\Routing\Route $route, array $context): bool
    {
        if (!app()->runningInConsole() || !in_array('auth_managed', $context['selection'] ?? [], true)
            || (!config('myvue-framework.auth.managed.request_isolated') && !($context['projected_isolated'] ?? false))) return false;
        try {
            $proof = $this->managedAuthEvidence($context['state'] ?? [], $context['selection']);
            if (!is_array($proof['host_sources'] ?? null) || !($proof['installer_introduced'] ?? false) || !$proof['composer_backup'] || !class_exists(\Laravel\Fortify\Fortify::class)
                || !app(EnvironmentInspector::class)->composerRecord('laravel/fortify')
                || \Laravel\Fortify\Fortify::$authenticateUsingCallback || \Laravel\Fortify\Fortify::$authenticateThroughCallback || !\Laravel\Fortify\Fortify::$registersRoutes) return false;
            if (!str_starts_with(ltrim($route->getActionName(), '\\'), 'Laravel\\Fortify\\Http\\Controllers\\')) return false;
            if ($this->fortifySignatures === null) {
                $file = dirname((new \ReflectionClass(\Laravel\Fortify\FortifyServiceProvider::class))->getFileName(), 2).'/routes/routes.php';
                $original = \Illuminate\Support\Facades\Route::getFacadeRoot();
                $router = new \Illuminate\Routing\Router(new \Illuminate\Events\Dispatcher(app()), app());
                try {
                    \Illuminate\Support\Facades\Route::swap($router);
                    $router->group(['namespace'=>'Laravel\\Fortify\\Http\\Controllers','domain'=>config('fortify.domain'), 'prefix'=>config('fortify.prefix')], static function () use ($file) { require $file; });
                    $signatures = [];
                    foreach ($router->getRoutes() as $native) $signatures[$this->authRouteSignature($native)] = true;
                } finally { \Illuminate\Support\Facades\Route::swap($original); }
                $this->fortifySignatures = $signatures;
            }
            foreach (app('router')->getRoutes() as $existing) if (str_starts_with(ltrim($existing->getActionName(), '\\'), 'Laravel\\Fortify\\') && !isset($this->fortifySignatures[$this->authRouteSignature($existing)])) return false;
            return isset($this->fortifySignatures[$this->authRouteSignature($route)]);
        } catch (\Throwable) { return false; }
    }

    private function authRouteSignature(\Illuminate\Routing\Route $route): string
    {
        $methods = $route->methods(); sort($methods);
        return hash('sha256', json_encode([$methods, $route->uri(), $route->getDomain(), $route->getName(), ltrim($route->getActionName(), '\\'), $route->middleware()], JSON_THROW_ON_ERROR));
    }

    public function active(): array
    {
        return array_keys(array_filter($this->modules(), fn ($m) => $m['config'] && config('myvue-framework.'.$m['config'], false)));
    }

    public function npm(bool $frontend, array $modules): array
    {
        if (!$frontend) return [];
        $data = $this->all(); $result = $data['npm']['required'];
        foreach ($data['npm']['optional'] as $name => $entry) {
            if (array_intersect($modules, $entry['modules'])) $result[$name] = $entry;
        }
        return $result;
    }

    /** Contratti HTTP attesi: condivisi da installer e diagnostica; nessuna rotta creata qui. */
    public function routes(string $module): array
    {
        if (!config('myvue-framework.'.$module.'.routes.enabled', true)) return [];
        if($module==='wiki'){
            $router=new \Illuminate\Routing\Router(new \Illuminate\Events\Dispatcher(app()),app());
            \MyVueFramework\Wiki\WikiRoutes::register($router);$rows=[];
            foreach($router->getRoutes() as $route)foreach(array_diff($route->methods(),['HEAD']) as $method)$rows[]=['method'=>$method,'uri'=>'/'.ltrim($route->uri(),'/'),'name'=>$route->getName()];
            return $rows;
        }
        if ($module==='administration') {
            $p='/'.trim(config('myvue-framework.administration.prefix','myvue'),'/');
            return [['method'=>'GET','uri'=>$p.'/admin/{section?}','name'=>'myvue.admin'],['method'=>'GET','uri'=>$p.'/developer/{section?}','name'=>'myvue.developer'],['method'=>'GET','uri'=>$p.'/api/admin-privileges','name'=>'myvue.administration.privileges'],['method'=>'PATCH','uri'=>$p.'/api/admin-privileges','name'=>'myvue.administration.privileges']];
        }
        if($module==='users'){
            $p='/'.trim(config('myvue-framework.administration.prefix','myvue'),'/').'/api/users';
            return array_map(fn($e)=>['method'=>$e[0],'uri'=>$p.$e[1],'name'=>'myvue.users.'.$e[2]],[['GET','','index'],['POST','','create'],['GET','/explorer','explorer'],['GET','/explorer/users','browse-users'],['GET','/explorer/users/{id}','user-details'],['POST','/explorer/associate','associate'],['POST','/explorer/transfer','transfer'],['POST','/explorer/users','create-user'],['PATCH','/explorer/users/{id}','update-user'],['POST','/explorer/users/{id}/status','status-user'],['DELETE','/explorer/users/{id}','delete-user'],['POST','/{uuid}/duplicate','duplicate'],['PATCH','/{id}','update'],['POST','/{id}/status','status'],['POST','/{id}/notification','notification']]);
        }
        if ($module === 'groups') {
            $p='/'.trim(config('myvue-framework.groups.routes.prefix','myvue/groups'),'/');
            return array_map(fn($e)=>['method'=>$e[0],'uri'=>$p.$e[1],'name'=>'myvue.groups.'.$e[2]],[
                ['GET','','index'],['POST','','create'],['GET','/explorer','explorer'],['GET','/explorer/users','browse-users'],['GET','/explorer/users/{id}','user-details'],['POST','/explorer/associate','associate'],['POST','/explorer/transfer','transfer'],['POST','/explorer/users','create-user'],['PATCH','/explorer/users/{id}','update-user'],['POST','/explorer/users/{id}/status','status-user'],['DELETE','/explorer/users/{id}','delete-user'],['POST','/{uuid}/duplicate','duplicate'],['GET','/export','export'],['POST','/import','import'],['GET','/enums','enums'],['GET','/manage','page'],['GET','/{uuid}/users','users'],['PATCH','/{uuid}','update'],['DELETE','/{uuid}','delete'],['POST','/{uuid}/move','move'],['POST','/{uuid}/grant','grant'],['POST','/{uuid}/revoke','revoke']]);
        }
        if ($module === 'mail') {
            $prefix = '/'.trim(config('myvue-framework.mail.routes.prefix', 'myvue/mail'), '/');
            return [['method' => 'GET', 'uri' => $prefix, 'name' => 'myvue.mail.check'], ['method' => 'POST', 'uri' => $prefix.'/test', 'name' => 'myvue.mail.test']];
        }
        if ($module === 'config') {
            $prefix = '/'.trim(config('myvue-framework.config.routes.prefix', 'myvue/config'), '/');
            $name = config('myvue-framework.config.routes.name', 'myvue.config.');
            return array_map(fn ($entry) => ['method' => $entry[0], 'uri' => $prefix.$entry[1], 'name' => $name.$entry[2]], [
                ['GET', '/public', 'public'], ['GET', '', 'view'], ['POST', '/preview', 'preview'], ['PATCH', '', 'apply'],
                ['POST', '/reset', 'reset'], ['GET', '/export', 'export'], ['POST', '/import/preview', 'import-preview'], ['POST', '/import', 'import'],
            ]);
        }
        $result = [];
        foreach ($this->all()['routes'][$module] ?? [] as $entry) {
            $uri = isset($entry['uri_config']) ? config('myvue-framework.'.$entry['uri_config']) : trim(config('myvue-framework.documentazione.routes.prefix', 'documentazione'), '/').$entry['uri'];
            $name = isset($entry['name_config']) ? config('myvue-framework.'.$entry['name_config']) : (isset($entry['suffix']) ? config('myvue-framework.documentazione.routes.name').$entry['suffix'] : null);
            $result[] = ['method' => $entry['method'], 'uri' => '/'.ltrim($uri, '/'), 'name' => $name];
        }
        if ($module === 'auth' && config('myvue-framework.auth.csrf.enabled', true)) $result[] = ['method' => 'GET', 'uri' => config('myvue-framework.auth.routes.csrf_uri'), 'name' => config('myvue-framework.auth.routes.csrf_name')];
        if ($module === 'session') foreach (config('myvue-framework.session.routes.aliases', []) as $alias) $result[] = ['method' => 'GET', 'uri' => '/'.ltrim($alias, '/'), 'name' => null];
        if ($module === 'documentazione' && config('myvue-framework.documentazione.page')) $result[] = ['method' => 'GET', 'uri' => '/'.trim(config('myvue-framework.documentazione.routes.prefix'), '/'), 'name' => config('myvue-framework.documentazione.routes.name').'page'];
        return $result;
    }

    /** Stessa regola prudente per piano e gestore: i pin identici sono compatibili.
     * Non è un risolutore generale di intersezione SemVer; range indimostrati bloccano.
     */
    public function declaredCompatible(string $declared,string $constraint): bool
    {
        if($declared===$constraint&&preg_match('/^\d+\.\d+\.\d+$/D',$constraint))return true;
        preg_match('/^[\^~]?(\d+)\./',$declared,$host);preg_match('/^[\^~]?(\d+)\./',$constraint,$wanted);
        return $host&&$wanted&&$this->satisfies($host[1].'.999.999',$constraint)===true;
    }

    /** null: sintassi/range non valutabili con certezza, mai trattati come compatibili. */
    public function satisfies(string $version, string $constraint): ?bool
    {
        $version = ltrim($version, 'v');
        if (!preg_match('/^\d+\.\d+\.\d+$/D', $version)) return null;
        $unknown = false;
        foreach (explode('||', $constraint) as $alternative) {
            $part = trim($alternative);
            if (!preg_match('/^(\^|~|>=|>|<=|<|=)?\s*(\d+)(?:\.(\d+))?(?:\.(\d+))?$/D', $part, $m)) { $unknown = true; continue; }
            $operator = $m[1] ?: '='; $major = (int) $m[2]; $minor = (int) ($m[3] ?? 0); $patch = (int) ($m[4] ?? 0);
            $base = "$major.$minor.$patch";
            if ($operator === '^' || $operator === '~') {
                $upper = $operator === '~' ? $major.'.'.($minor + 1).'.0'
                    : ($major > 0 ? ($major + 1).'.0.0' : ($minor > 0 ? '0.'.($minor + 1).'.0' : '0.0.'.($patch + 1)));
                $ok = version_compare($version, $base, '>=') && version_compare($version, $upper, '<');
            } else $ok = version_compare($version, $base, $operator);
            if ($ok) return true;
        }
        return $unknown ? null : false;
    }
}
