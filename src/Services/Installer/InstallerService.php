<?php
/**
 * File: src/Services/Installer/InstallerService.php
 * Versione componente: 0.10.0
 * Aggiornamento: 2026-12-11
 * Scopo: Costruzione del piano install/update: merge dei manifest, flag moduli, frontend e migration solo predisposte.
 * Area HOST dedicata opt-in e chiusura transitiva dopo i prerequisiti; API in INSTALLATION.md.
 * Pianifica senza scritture; attiva soltanto moduli con prerequisiti verificati. Esecuzione demandata al comando e ai servizi dedicati.
 * Consenso lifecycle: sola modifica letterale della configurazione generata con hash corrispondente; ownership Fortify verificata dal catalogo.
 * LEGACY: analisi e preparazione frontend riusabile dal lotto B; API LEGACY_INSTALLER_API.md.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Services\Installer;

class InstallerService
{
    public function __construct(
        private DependencyCatalog $catalog, private ConfigurationService $configuration,
        private EnvironmentInspector $environment, private FrontendIntegrator $frontend,
        private SafeFileWriter $files, private DependencyManager $dependencies,
        private ?HostIntegrator $host = null
    ) {}

    /** LEGACY lotto A: solo rilevamento/rapporto/piano, mai il piano applicabile NEW/EXISTING. */
    public function legacyPlan(array $roots = [], array $aliases = [], array $modules = []): array
    {
        return app(LegacyAnalyzer::class)->analyze($roots, $aliases, $modules);
    }

    /** Preparazione frontend condivisa per LEGACY: nessun flag, bootstrap HOST o schema backend. */
    public function legacyFrontendPlan(array $modules, array $paths): array
    {
        $operations = []; $messages = []; $manual = [];
        $this->planFrontend($modules, $paths, $this->environment->json(EnvironmentInspector::STATE), $operations, $messages, $manual, false);
        return compact('operations', 'messages', 'manual');
    }

    /** Rivalutazione in un Laravel nuovo, senza scritture nel figlio.
     * Default post-migration: soli flag. Con operazioni approvate: piano post-dipendenze.
     * Il figlio non trasmette contenuti HOST: i file riusano i contenuti approvati dal padre,
     * salvo i flag booleani generati dal pianificatore, come nel protocollo post-migration.
     * Il processo padre mantiene lock, consenso, backup, CAS e checkpoint. API: INSTALLATION.md.
     */
    public function freshActivation(array $selection, bool $frontend, bool $publishing, bool $updating, array $paths, array $host, ?array $approvedOperations = null): array
    {
        $phase = $approvedOperations === null ? 'post-migration' : 'post-dependencies';
        $autoload = dirname((new \ReflectionClass(\Composer\Autoload\ClassLoader::class))->getFileName(), 2).'/autoload.php';
        if (!is_file($autoload)) throw new \RuntimeException('Autoload HOST non disponibile per la rivalutazione.');
        $process = new \Symfony\Component\Process\Process([PHP_BINARY, __DIR__.'/activation-worker.php', $autoload, app()->bootstrapPath('app.php')], base_path());
        $process->setInput(json_encode(compact('selection', 'frontend', 'publishing', 'updating', 'paths', 'host', 'phase'), JSON_THROW_ON_ERROR));
        $process->setTimeout(120);
        try {
            $process->run();
            if (!$process->isSuccessful() || strlen($process->getOutput()) > 1048576) throw new \RuntimeException();
            $result = json_decode($process->getOutput(), true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($result) || ($result['selected'] ?? null) !== $selection
                || ($result['operation']['relative'] ?? null) !== 'config/myvue-modules.php'
                || !in_array($result['operation']['status'] ?? null, $approvedOperations === null ? ['CREATE', 'MODIFY', 'UNCHANGED'] : ['CREATE', 'MODIFY', 'UNCHANGED', 'BLOCKED'], true)
                || ($approvedOperations === null && !is_string($result['operation']['content'] ?? null))
                || !is_array($result['requirements'] ?? null) || !is_array($result['blocked'] ?? null)
                || !is_array($result['modules'] ?? null) || !is_array($result['manual'] ?? null)
                || array_filter($result['blocked'], fn ($name) => !is_string($name))
                || array_filter($result['modules'], fn ($name) => !is_string($name))
                || array_diff($result['blocked'], $selection) || array_diff($result['modules'], $selection)
                || array_filter($result['manual'], fn ($instruction) => !is_string($instruction))) throw new \RuntimeException();
        } catch (\Throwable) {
            // Non inoltrare stdout/stderr HOST, eccezioni o configurazioni nei log/checkpoint.
            throw new \RuntimeException('Rivalutazione '.($approvedOperations === null ? 'post-migration' : 'post-dipendenze').' non disponibile: checkpoint conservati, ripetere il piano in un nuovo processo.');
        } finally { $process->clearOutput(); $process->clearErrorOutput(); }
        if ($approvedOperations !== null) {
            $freshPlan = $result['plan'] ?? null;
            if (!is_array($freshPlan) || ($freshPlan['selected'] ?? null) !== $selection
                || ($freshPlan['mode'] ?? null) !== ($updating ? 'update' : 'install')
                || ($freshPlan['blocked'] ?? null) !== $result['blocked']
                || ($freshPlan['modules'] ?? null) !== $result['modules']
                || ($freshPlan['manual'] ?? null) !== $result['manual']
                || !is_array($freshPlan['operations'] ?? null) || !is_array($freshPlan['messages'] ?? null)
                || array_filter($freshPlan['messages'], fn ($message) => !is_string($message))) {
                throw new \RuntimeException('Piano post-dipendenze non verificabile: applicazione del piano sospesa.');
            }
            $result['plan'] = $this->approvedDependencyPlan($freshPlan, $approvedOperations, $selection);
        }
        return $result;
    }

    /** Ricostruisce solo interventi compresi nel consenso iniziale, senza nuovi contenuti HOST dal figlio. */
    private function approvedDependencyPlan(array $plan, array $approvedOperations, array $selection): array
    {
        $approved = [];
        foreach ($approvedOperations as $operation) $approved[$operation['relative']][] = $operation;
        foreach ($plan['operations'] as &$operation) {
            if (!is_array($operation)) throw new \RuntimeException('Operazione post-dipendenze non verificabile: ripetere il piano.');
            $relative = $operation['relative'] ?? null; $status = $operation['status'] ?? null;
            if (!is_string($relative) || !is_string($operation['reason'] ?? null)
                || !in_array($status, ['CREATE', 'MODIFY', 'UNCHANGED', 'BLOCKED'], true)) {
                throw new \RuntimeException('Operazione post-dipendenze non verificabile: ripetere il piano.');
            }
            if (str_starts_with($relative, 'modulo:') && $status === 'BLOCKED'
                && in_array(substr($relative, 7), $selection, true)) {
                // Nuove osservazioni bloccanti sui moduli scelti non autorizzano scritture.
                continue;
            }
            if (!isset($approved[$relative])) throw new \RuntimeException('Il piano rivalutato introduce file non autorizzati: ripetere --dry-run prima di confermare.');
            if ($status === 'BLOCKED') { unset($operation['content'], $operation['content_hash']); continue; }
            if (!array_key_exists('before', $operation) || ($operation['before'] !== null && (!is_string($operation['before']) || !preg_match('/\A[a-f0-9]{64}\z/D', $operation['before'])))) {
                throw new \RuntimeException('Hash del piano rivalutato non verificabile: applicazione del piano sospesa.');
            }
            $matched = false;
            foreach ($approved[$relative] as $initial) {
                if (!array_key_exists('before', $initial) || ($relative !== 'package.json' && $operation['before'] !== $initial['before'])) continue;
                if ($status === 'UNCHANGED') {
                    unset($operation['content']);
                    if (isset($initial['content']) && ($operation['content_hash'] ?? null) === hash('sha256', $initial['content'])) $operation['content'] = $initial['content'];
                    $matched = true; break;
                }
                if ($relative === 'config/myvue-modules.php') {
                    // L'attivazione dei moduli scelti, prima sospesa, è già parte del consenso.
                    if ($initial['status'] === 'BLOCKED' || !is_string($operation['content'] ?? null)
                        || ($operation['content_hash'] ?? null) !== hash('sha256', $operation['content'])) continue;
                } else {
                    $deferred = $initial['status'] === 'BLOCKED' && ($initial['reason'] ?? '') === 'In attesa dei prerequisiti inertia: area HOST non ancora collegata; file previsto nel piano.';
                    if ((!in_array($initial['status'], ['CREATE', 'MODIFY'], true) && !$deferred)
                        || !is_string($initial['content'] ?? null)
                        || ($operation['content_hash'] ?? null) !== hash('sha256', $initial['content'])) continue;
                    $operation['content'] = $initial['content'];
                }
                $matched = true; break;
            }
            if (!$matched) throw new \RuntimeException('Il piano rivalutato cambia contenuti, hash o interventi autorizzati: ripetere --dry-run.');
            unset($operation['content_hash']);
        }
        unset($operation);
        return $plan;
    }

    /** Piano completo senza scritture, installazioni, migration, bootstrap di processi frontend. */
    public function plan(array $selection, bool $frontend, bool $migrations, bool $update, array $paths, array $host = []): array
    {
        $selected = $this->catalog->expand(array_unique(array_merge($selection, $this->environment->json(EnvironmentInspector::STATE)['modules'] ?? [], $this->catalog->active()))); $data = $this->catalog->all();
        $state = $this->environment->json(EnvironmentInspector::STATE);
        $operations = []; $messages = []; $manual = []; $allowed = [];
        $scenario = $host['scenario'] ?? 'existing';
        $migrationMap = $this->catalog->migrationsFor($scenario);
        $bootstrap = $frontend && ($host['bootstrap'] ?? false);
        if ($bootstrap) $this->host ??= new HostIntegrator($this->files, $this->frontend);
        $operation = function ($path, $content, $reason, $managed = false) use (&$operations, $state) {
            $operations[] = $this->files->operation($path, $content, $reason, $managed, $state);
        };
        $lifecycle = $this->managedLifecycleOperation($selected, $state);
        if ($lifecycle !== null) $operations[] = $lifecycle;
        $authContext = ['selection'=>$selected, 'state'=>$state, 'scenario'=>$scenario,
            'projected_isolated'=>$lifecycle !== null && $lifecycle['status'] === 'MODIFY'];
        if ($lifecycle !== null && $lifecycle['status'] === 'BLOCKED') $authContext['lifecycle_issue'] = $lifecycle['reason'];
        $blockedModules = [];
        $requirements = $this->dependencies->inspect($selected, $frontend);
        foreach ($selected as $name) {
            $module = $data['modules'][$name]; $problems = [];
            foreach ($requirements as $requirement) {
                if ($requirement['manager'] !== 'composer' || !in_array($name, $requirement['modules'], true) || $requirement['status'] === 'INSTALLED') continue;
                $problems[] = 'Composer '.$requirement['name'].' '.$requirement['constraint'];
                $manual[] = 'Risolvere tramite il piano dipendenze: '.$requirement['name'].' '.$requirement['constraint'];
            }
            foreach ($data['extensions'] as $extension => $entry) {
                if (in_array($name, $entry['modules'], true) && !extension_loaded($extension)) $problems[] = 'estensione PHP '.$extension;
            }
            foreach ($data['platform_extensions'] as $extension) if (!extension_loaded($extension)) $problems[] = 'piattaforma Laravel ext-'.$extension;
            if ($module['config'] === null) {
                if (!$frontend) $problems[] = 'Integrazione frontend non selezionata';
                foreach ($requirements as $requirement) {
                    if (in_array($name, $requirement['modules'], true) && $requirement['status'] !== 'INSTALLED') $problems[] = $requirement['manager'].' '.$requirement['name'];
                }
            }
            $runtimeProblems = $this->catalog->prerequisites($name, $authContext);
            $problems = array_merge($problems, $runtimeProblems);
            if ($module['config'] && !config('myvue-framework.'.$module['config'], false)) {
                foreach ($this->catalog->routes($name) as $expected) {
                    $named = $expected['name'] ? app('router')->getRoutes()->getByName($expected['name']) : null;
                    if ($named && !($name === 'auth' && $this->catalog->canAcquireFortifyRoute($named, $authContext))) $problems[] = 'Nome rotta HOST esistente: '.$expected['name'];
                    foreach (app('router')->getRoutes() as $existing) {
                        if (in_array($expected['method'], $existing->methods(), true) && trim($existing->uri(), '/') === trim($expected['uri'], '/')) {
                            if (!($name === 'auth' && $this->catalog->canAcquireFortifyRoute($existing, $authContext))) $problems[] = 'Endpoint HOST esistente: '.$expected['method'].' '.$expected['uri'];
                        }
                    }
                }
            }
            if ($name === 'config' && $runtimeProblems) {
                $manual[] = 'MyConfig: pubblicare/eseguire separatamente la migration, poi ripetere l’integrazione; nessun flag HOST preesistente disabilitato.';
            }
            if ($problems) {
                $blockedModules[$name] = implode('; ', $problems);
                $operations[] = $this->files->blocked('modulo:'.$name, implode('; ', $problems).'. Attivazione sospesa; riprendere dopo la risoluzione dei prerequisiti.');
            }
        }
        $directBlocks = $blockedModules;
        $blockedModules = $this->catalog->blocked($selected, $directBlocks);
        foreach ($operations as &$op) {
            if (str_starts_with($op['relative'], 'modulo:')) $op['reason'] = $blockedModules[substr($op['relative'], 7)].'. Attivazione sospesa.';
        }
        unset($op);
        foreach (array_diff_key($blockedModules, $directBlocks) as $name => $reason) $operations[] = $this->files->blocked('modulo:'.$name, $reason);
        $allowed = array_values(array_diff($selected, array_keys($blockedModules)));

        if(in_array('pdf_render',$selected,true)) {
            $pdfPath=$this->files->path('config/myvue-pdf.php');
            if(!is_file($pdfPath)||($state['hashes']['config/myvue-pdf.php']??null)===hash_file('sha256',$pdfPath))$operation('config/myvue-pdf.php',file_get_contents(dirname(__DIR__,3).'/config/myvue-pdf.php'),'Configurazione PDF opzionale generata: aggiornamento con hash e backup.',true);
            else $messages[]='Configurazione PDF HOST preservata integralmente; verificare manualmente i nuovi default pubblicati nel Package, senza sovrascrivere runtime, font o adapter.';
            $manual[]='Predisporre runtime WeasyPrint 70.0/Bubblewrap/font senza installazioni implicite. Profili SQL solo se richiesti: tag myvue-pdf-profile-migrations e migration con consenso separato. Self-check: myvue:pdf check --render.';
        }
        $configPath = 'config/myvue-framework.php';
        if (!is_file($this->files->path($configPath))) {
            $defaults = $this->configuration->defaults();
            if ($bootstrap) $defaults = $this->host->defaults($defaults, $scenario);
            if (in_array('users', $selected, true) && in_array('2026_12_07_000005_add_myvue_username_to_users', $migrationMap['users'] ?? [], true)) {
                // Vale per il nuovo HOST nativo; pubblicazione ed esecuzione restano autorizzate separatamente.
                $defaults['users']['username_migration'] = true;
            }
            $content = "<?php\n/** Configurazione HOST generata — 0.2.1 — 2026-12-11. */\nreturn ".var_export($defaults, true).";\n";
            $operation($configPath, $content, 'Pubblicazione iniziale configurazione; nessuna policy amministrativa permissiva.');
        } else {
            $messages[] = $lifecycle !== null && $lifecycle['status'] === 'MODIFY'
                ? 'Adeguamento del solo consenso auth.managed.request_isolated nella configurazione gestita, con hash e backup; altre impostazioni preservate. Attivazione subordinata alla scrittura riuscita.'
                : 'Configurazione PHP HOST preservata; default mancanti in memoria. Il piano può proporre la sola correzione del vecchio prefisso API generato, esclusivamente con hash corrispondente.';
            $host = app()->bound('myvue-framework.host-config') ? app('myvue-framework.host-config') : config('myvue-framework', []);
            $missing = $this->configuration->missing(is_array($host) ? $host : []);
            if ($missing) {
                $review = "<?php\n// Default mancanti della versione installata; solo revisione, non include valori HOST.\nreturn ".var_export($missing, true).";\n";
                $operation('storage/app/myvue-framework/installer/config-additions.php', $review, 'Riepilogo dei soli default nuovi; non sovrascrive configurazioni HOST.', true);
            }
        }
        $flags = config('myvue-modules', []);
        if (!is_array($flags)) throw new \RuntimeException('config/myvue-modules.php deve restituire un array.');
        $knownKeys = array_column(array_filter($data['modules'], fn ($m) => $m['config'] !== null), 'config');
        foreach ($flags as $key => $value) {
            if (!in_array($key, $knownKeys, true) || !is_bool($value)) throw new \RuntimeException('Flag moduli HOST non riconosciuti: non vengono riscritti.');
        }
        ksort($flags);
        $oldFlags = $this->frontend->stub('myvue-modules.php.stub', ['{{FLAGS}}' => var_export($flags, true)]);
        $flagState = $state;
        $flagPath = $this->files->path('config/myvue-modules.php');
        // Consente il recupero di una prima installazione parziale senza fidarsi di PHP personalizzato.
        if (is_file($flagPath) && file_get_contents($flagPath) === $oldFlags) {
            $flagState['hashes']['config/myvue-modules.php'] = hash('sha256', $oldFlags);
        }
        foreach ($allowed as $name) if ($data['modules'][$name]['config']) $flags[$data['modules'][$name]['config']] = true;
        ksort($flags);
        $operations[] = $this->files->operation('config/myvue-modules.php', $this->frontend->stub('myvue-modules.php.stub', ['{{FLAGS}}' => var_export($flags, true)]), 'Flag dei soli moduli selezionati; le attivazioni precedenti non vengono disabilitate.', true, $flagState);

        if ($frontend) {
            try { $this->planFrontend($selected, $paths, $state, $operations, $messages, $manual, $bootstrap); }
            catch (\Throwable) { $operations[] = $this->files->blocked('package.json', 'Integrazione frontend sospesa: controllare JSON, percorsi e leggibilità dei file. Nessuna configurazione HOST sostituita.'); }
        }
        if ($bootstrap) {
            $frontendBlocked = array_filter($operations, fn ($op) => $op['status'] === 'BLOCKED' && !str_starts_with($op['relative'], 'modulo:'));
            $hostOperations = $frontendBlocked ? [$this->files->blocked('host:bootstrap', 'Frontend sospeso: area HOST non collegata.')] : $this->host->plan($selected, $paths, $state, $allowed, $scenario);
            $operations = array_merge($operations, $hostOperations);
            if (array_filter($hostOperations, fn ($op) => $op['status'] === 'BLOCKED')) {
                $beforeHostBlocks = $blockedModules;
                foreach (['auth', 'inertia'] as $name) if (in_array($name, $allowed, true) && !config('myvue-framework.'.$data['modules'][$name]['config'], false)) $directBlocks[$name] = 'Bootstrap HOST non pronto';
                $blockedModules = $this->catalog->blocked($selected, $directBlocks);
                $allowed = array_values(array_diff($selected, array_keys($blockedModules)));
                foreach ($operations as &$op) if (str_starts_with($op['relative'], 'modulo:')) $op['reason'] = $blockedModules[substr($op['relative'], 7)].'. Attivazione sospesa.';
                unset($op);
                foreach (array_diff_key($blockedModules, $beforeHostBlocks) as $name => $reason) $operations[] = $this->files->blocked('modulo:'.$name, $reason);
                // Ricalcolo flag dopo ogni prerequisito tardivo, preservando i flag HOST originali.
                $flags = config('myvue-modules', []);
                foreach ($allowed as $name) if ($data['modules'][$name]['config']) $flags[$data['modules'][$name]['config']] = true;
                ksort($flags);
                foreach ($operations as &$op) if ($op['relative'] === 'config/myvue-modules.php') $op = $this->files->operation($op['relative'], $this->frontend->stub('myvue-modules.php.stub', ['{{FLAGS}}' => var_export($flags, true)]), 'Flag ricalcolati dopo verifica bootstrap HOST.', true, $flagState);
                unset($op);
            }
            $manual[] = 'Area HOST dedicata: /myvue. Configurazioni preesistenti preservate: verificare login_page=MyVue/Login e middleware App\\Http\\Middleware\\MyVueHandleInertiaRequests sul GET login se si desidera il wrapper generato.';
            $manual[] = 'Utenti e Gate amministrativi restano HOST: nessun account/password creato. MyConfig console_writes e policy.request_isolated restano false finché autorizzati/verificati dall’HOST.';
        }
        foreach ($migrationMap as $module => $names) {
            if (!in_array($module, $selected, true)) continue;
            if (!$migrations) {
                $manual[] = 'Predisporre le migration del modulo '.$module.' con --migrations; esecuzione solo con consenso distinto.';
                continue;
            }
            foreach ($names as $name) {
                $relative = 'database/migrations/'.$name.'.php'; $source = dirname(__DIR__, 3).'/'.$relative;
                if (is_file($this->files->path($relative))) {
                    $same = hash_file('sha256', $this->files->path($relative)) === hash_file('sha256', $source);
                    $operations[] = $same ? $this->files->operation($relative, file_get_contents($source), 'Migration già predisposta.')
                        : $this->files->blocked($relative, 'Migration HOST differente: mantenuta, nessuna sostituzione.');
                } else $operation($relative, file_get_contents($source), 'Predisposizione esplicita, senza esecuzione della migration.');
            }
            $manual[] = 'Verificare backup e schema '.$module.'; --run-migrations richiede autorizzazione distinta.';
        }
        foreach ($allowed as $name) {
            if ($name === 'config') $manual[] = 'MyConfig: definire Gate view/manage/export/import e consenso console HOST; TTL richiede lifecycle isolato verificato.';
            if ($name === 'auth') $manual[] = 'Configurare pagina/risposta login e guard/adapter HOST; le credenziali non vengono modificate.';
            if ($name === 'documentazione') $manual[] = 'Definire Gate documenti view/manage e controllare il disco/preview locale.';
            if ($name === 'ldap') $manual[] = 'Configurare LDAP/TLS tramite impostazioni riservate HOST, senza scriverle nei log dell’installer.';
        }
        if (app()->configurationIsCached()) $manual[] = 'php artisan config:clear';
        if (app()->routesAreCached()) $manual[] = 'php artisan route:clear';

        // I flag vengono scritti dopo i file di configurazione; lo stato usa solo risultati verificati.
        $flagOperations = array_values(array_filter($operations, fn ($op) => $op['relative'] === 'config/myvue-modules.php'));
        $operations = array_values(array_filter($operations, fn ($op) => $op['relative'] !== 'config/myvue-modules.php'));
        $operations = array_merge($operations, $flagOperations);
        return ['operations' => $operations, 'messages' => $messages, 'manual' => array_values(array_unique($manual)), 'modules' => $allowed, 'selected' => $selected, 'blocked' => array_keys($blockedModules), 'mode' => $update ? 'update' : 'install'];
    }

    /** Allinea soltanto il consenso esplicito, mai una configurazione HOST personalizzata. */
    private function managedLifecycleOperation(array $selected, array $state): ?array
    {
        if (!in_array('auth_managed', $selected, true)
            || config('myvue-administration.framework.auth.managed.request_isolated') !== true
            || config('myvue-framework.auth.managed.request_isolated') === true) return null;
        $relative = 'config/myvue-framework.php';
        try {
            $path = $this->files->path($relative);
            if (!is_file($path)) return null; // La pubblicazione iniziale usa già il profilo.
            $source = file_get_contents($path);
            $hash = $state['hashes'][$relative] ?? null;
            if (!is_string($hash) || !hash_equals($hash, hash('sha256', $source))
                || !str_contains($source, '/** Configurazione HOST generata')) {
                return $this->files->blocked($relative, 'Consenso lifecycle nel profilo amministrativo, ma configurazione principale non gestita o personalizzata (hash non corrispondente): attivazione MyAuth gestito sospesa.');
            }
            $span = $this->requestIsolationSpan($source);
            if ($span === null) return $this->files->blocked($relative, 'Consenso lifecycle non applicabile in sicurezza: auth.managed.request_isolated non è un unico valore letterale false nella configurazione gestita. Attivazione MyAuth gestito sospesa.');
            $content = substr_replace($source, 'true', $span[0], $span[1]);
            return $this->files->operation($relative, $content, 'Allineamento del solo consenso auth.managed.request_isolated dal profilo amministrativo; hash e backup obbligatori.', true, $state);
        } catch (\Throwable) {
            return $this->files->blocked($relative, 'Configurazione lifecycle non verificabile: attivazione MyAuth gestito sospesa; verificare file gestito, hash e consenso del profilo amministrativo.');
        }
    }

    /** Token PHP, senza esecuzione: rifiuta espressioni, chiavi duplicate e array non letterali. */
    private function requestIsolationSpan(string $source): ?array
    {
        $tokens = []; $offset = 0;
        foreach (token_get_all($source, TOKEN_PARSE) as $token) {
            $id = is_array($token) ? $token[0] : null;
            $text = is_array($token) ? $token[1] : $token;
            if (!in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) $tokens[] = [$id, $text, $offset];
            $offset += strlen($text);
        }
        $returns = array_keys(array_filter($tokens, fn ($t) => $t[0] === T_RETURN));
        if (count($returns) !== 1) return null;
        $i = $returns[0] + 1; $keys = ['auth', 'managed', 'request_isolated'];
        $read = function (int $depth) use (&$read, &$i, $tokens, $keys): ?array {
            $open = $tokens[$i][1] ?? '';
            if (($tokens[$i][0] ?? null) === T_ARRAY) {
                $i++; if (($tokens[$i][1] ?? '') !== '(') return null;
                $close = ')';
            } elseif ($open === '[') $close = ']';
            else return null;
            $i++; $matches = 0; $found = null;
            while (isset($tokens[$i]) && $tokens[$i][1] !== $close) {
                $key = $tokens[$i]; $matchesKey = $key[0] === T_CONSTANT_ENCAPSED_STRING
                    && in_array($key[1], ["'".$keys[$depth]."'", '"'.$keys[$depth].'"'], true);
                if ($matchesKey) {
                    $matches++; $i++;
                    if (($tokens[$i][0] ?? null) !== T_DOUBLE_ARROW) return null;
                    $i++;
                    if ($depth < 2) $found = $read($depth + 1);
                    else {
                        $value = $tokens[$i] ?? null;
                        if ($value === null || $value[0] !== T_STRING || strtolower($value[1]) !== 'false') return null;
                        $found = [$value[2], strlen($value[1])]; $i++;
                    }
                    if ($found === null || !in_array($tokens[$i][1] ?? '', [',', $close], true)) return null;
                } else {
                    // Salta integralmente i valori estranei, comprese le strutture annidate.
                    $stack = [];
                    while (isset($tokens[$i])) {
                        $t = $tokens[$i]; $text = $t[1];
                        if (!$stack && in_array($text, [',', $close], true)) break;
                        if ($t[0] === null && isset(['('=>')', '['=>']', '{'=>'}'][$text])) $stack[] = ['('=>')', '['=>']', '{'=>'}'][$text];
                        elseif ($t[0] === null && in_array($text, [')',']','}'], true)) {
                            if (array_pop($stack) !== $text) return null;
                        }
                        $i++;
                    }
                }
                if (($tokens[$i][1] ?? '') === ',') $i++;
                elseif (($tokens[$i][1] ?? '') !== $close) return null;
            }
            if (($tokens[$i][1] ?? '') !== $close) return null;
            $i++;
            return $matches === 1 ? $found : null;
        };
        $span = $read(0);
        return ($tokens[$i][1] ?? '') === ';' && $i === count($tokens) - 1 ? $span : null;
    }

    private function planFrontend(array $selected, array $paths, array $state, array &$operations, array &$messages, array &$manual, bool $bootstrap = false): void
    {
        $package = $this->environment->json('package.json'); $new = $package; $incompatible = false; $required = $this->catalog->npm(true, array_unique(array_merge($selected, $this->catalog->active(), array_values(array_filter($state['modules'] ?? [], fn ($name) => isset($this->catalog->modules()[$name]) && $this->catalog->modules()[$name]['config'] === null)))));
        foreach ($required as $name => $entry) {
            $declared = $this->environment->declaredNpm($package, $name);
            if ($declared === null) $new[$entry['section']][$name] = $entry['version'];
            else {
                if (!$this->catalog->declaredCompatible($declared,$entry['version'])) { $incompatible = true; $messages[] = 'Range HOST da valutare: '.$name.' '.$declared.'; linea richiesta '.$entry['version'].'. Nessun aggiornamento automatico.'; }
            }
        }
        if ($incompatible) {
            $operations[] = $this->files->blocked('package.json', 'Linee frontend incompatibili: manifest e configurazioni Vite/Tailwind preservati.'); return;
        }
        if ($new !== $package) {
            $additions = [];
            foreach ($required as $name => $entry) if ($this->environment->declaredNpm($package, $name) === null) $additions[] = $name.' '.$entry['version'];
            $messages[] = 'Dipendenze NPM da aggiungere: '.implode(', ', $additions);
            if (!$package) $new += ['private' => true, 'type' => 'module', 'scripts' => ['dev' => 'vite', 'build' => 'vite build']];
            $content = json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
            $old = is_file(base_path('package.json')) ? file_get_contents(base_path('package.json')) : '';
            if (preg_match('/\n([ \t]+)"/', $old, $m)) {
                $indent = $m[1]; $content = preg_replace_callback('/^( +)/m', fn ($match) => str_repeat($indent, intdiv(strlen($match[1]), 4)), $content);
            }
            if (str_contains($old, "\r\n")) $content = str_replace("\n", "\r\n", $content);
            $operations[] = $this->files->operation('package.json', $content, 'Merge JSON: soltanto dipendenze assenti; scripts e personalizzazioni conservati.');
            $manual[] = 'npm install';
        } elseif ($required) {
            foreach ($required as $name => $_) if (!$this->environment->npmVersion($name)) { $manual[] = 'npm install'; break; }
        }
        $packageInfo = $this->environment->packageInfo();
        $packageJs = $packageInfo['path'].'/resources/js';
        $installedJs = rtrim($packageInfo['install_path'], '/\\').'/resources/js';
        $vite = $paths['vite']; $vitePath = $this->files->path($vite); $alias = $this->frontend->aliasState($vitePath);
        $helper = (dirname($vite) === '.' ? '' : dirname($vite).'/').'myvue.vite.mjs';
        if ($alias === 'ambiguous') $operations[] = $this->files->blocked($vite, 'Alias/helper esistente non determinabile con certezza: integrazione manuale.');
        elseif ($alias === 'managed' || $alias === 'missing') {
            $relativeJs = $this->frontend->relative(dirname($vitePath), $installedJs);
            $helperContent = $this->frontend->stub('myvue.vite.mjs.stub', ['{{PACKAGE_JS}}' => json_encode($relativeJs, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)]);
            $operations[] = $this->files->operation($helper, $helperContent, 'Helper additivo alias/plugin Vue/Tailwind, senza sostituire i plugin HOST.', true, $state);
            if (!is_file($vitePath)) {
                $operations[] = $this->files->operation($vite, $this->frontend->stub('vite.config.js.stub', ['{{CSS_ENTRY}}' => json_encode($paths['css'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), '{{JS_ENTRY}}' => json_encode($bootstrap ? HostIntegrator::ENTRY : 'resources/js/app.js', JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)]), 'Nuovo file Vite, creato solo se assente.');
                if (!$bootstrap && (!is_file(resource_path('js/app.js')) || !is_file(resource_path('css/app.css')))) $manual[] = 'Verificare entry resources/js/app.js e resources/css/app.css: il bootstrap Vue/Inertia resta dell’host.';
            } elseif ($alias !== 'managed') {
                $viteSource = file_get_contents($vitePath);
                if ($bootstrap) $viteSource = $this->frontend->addEntry($viteSource, HostIntegrator::ENTRY);
                $wrapped = $viteSource === null ? null : $this->frontend->wrapVite($viteSource);
                $operations[] = $wrapped === null ? $this->files->blocked($vite, 'Export/configurazione JS non riconosciuta in sicurezza: importare manualmente helper e applicare withMyVueFramework.')
                    : $this->files->operation($vite, $wrapped, 'Aggiunta import helper e wrapper al solo export defineConfig; resto preservato.');
            }
        } else $messages[] = 'Alias Vite già predisposto; configurazione HOST preservata. Verificare che il plugin Vue sia presente.';
        if ($bootstrap && is_file($vitePath) && in_array($alias, ['managed', 'existing'], true)) {
            $source = file_get_contents($vitePath);
            $updated = $this->frontend->addEntry($source, HostIntegrator::ENTRY);
            $operations[] = $updated === null ? $this->files->blocked($vite, 'Input Vite non letterale: collegare manualmente resources/js/myvue.js; nessuna configurazione sostituita.')
                : $this->files->operation($vite, $updated, 'Aggiunta della sola entry HOST dedicata, conservando input e plugin esistenti.');
        }
        $css = $paths['css']; $cssPath = $this->files->path($css); $tailwind = $this->frontend->tailwindState($cssPath, $packageJs);
        if ($tailwind === 'ambiguous') $operations[] = $this->files->blocked($css, 'Tailwind 4 non riconosciuto; nessuna conversione automatica di Tailwind 3/CSS personalizzato.');
        else {
            $source = is_file($cssPath) ? file_get_contents($cssPath) : "@import 'tailwindcss';\n";
            $previous = $source;
            if ($tailwind === 'missing') $source .= "\n@source ".json_encode($this->frontend->relative(dirname($cssPath), $installedJs), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).";\n";
            if ($this->frontend->themeState($cssPath, dirname($packageJs).'/css/mytheme.css') !== 'existing') {
                $import = "\n@import ".json_encode($this->frontend->relative(dirname($cssPath), dirname($installedJs).'/css/mytheme.css'), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).";";
                preg_match_all('/@import\s+[\'"]tailwindcss[\'"]\s*;/', $source, $matches);
                $safeImport = count($matches[0]) === 1;
                $source = preg_replace_callback('/@import\s+[\'"]tailwindcss[\'"]\s*;/', fn ($match) => $match[0].$import, $source, 1, $count);
                if (!$count || !$safeImport) { $operations[] = $this->files->blocked($css, 'Import Tailwind non standard: aggiungere manualmente mytheme.css prima delle regole CSS.'); $source = $previous; }
            }
            if ($source !== $previous) $operations[] = $this->files->operation($css, $source, 'Integrazione additiva scansione Tailwind e token MyTheme; palette HOST preservate.');
            else $messages[] = 'Scansione/CSS esistenti preservati; verificare la diagnostica MyTheme.';
        }
        $manual[] = 'MyTheme: inserire @myvueTheme nel head Blade prima di @vite (nonce CSP facoltativo). MyLayout/MyLogin inizializzano il singleton; altri bootstrap possono importare @MyVueFramework/Theme/bootstrap.js. Nessun polling tema aggiuntivo.';
        if (!$bootstrap) $manual[] = 'Verificare bootstrap Vue/Pinia/Inertia, import CSS Font Awesome e @routes/Ziggy secondo i componenti usati: app.js e Blade non vengono riscritti.';
        $manual[] = 'Avviare Vite manualmente con il comando dev dell’host (normalmente npm run dev); Apache/PHP-FPM restano indipendenti.';
    }

}
