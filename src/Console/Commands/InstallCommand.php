<?php
/**
 * File: src/Console/Commands/InstallCommand.php
 * Versione componente: 0.8.3
 * Aggiornamento: 2026-12-12
 * Scopo: Comando Artisan myvue:install interattivo, conservativo e idempotente.
 * Presentazione guidata entro 80 colonne; dettagli tecnici con -v/-vv/-vvv.
 * Guida NEW coordinata in processi PHP distinti; configurazione LDAP rinviabile in HYBRID.
 * Motore ordinario e ramo LEGACY preservati.
 * API e limiti documentati in INSTALLATION.md.
 * LEGACY: lettura per default, lotto B esplicito; API LEGACY_INSTALLER_API.md.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Console\Commands;

use MyVueFramework\Services\Installer\{DependencyCatalog, EnvironmentInspector, InstallerService, SafeFileWriter, DependencyManager, IntegrationState, ProcessRunner, MigrationManager};

class InstallCommand extends IntegrationCommand
{
    protected $signature = 'myvue:install
        {--scenario=auto : auto, new, existing o legacy; legacy in lettura salvo --legacy-apply esplicito}
        {--legacy-root=* : Radice storica relativa nelle directory sorgenti HOST; ripetibile}
        {--legacy-alias=* : Mapping esplicito ALIAS=directory-relativa; ripetibile}
        {--legacy-format=text : Rapporto legacy text o json, solo stdout}
        {--legacy-apply : Autorizzazione distinta alla conversione degli import compatibili}
        {--legacy-group=* : Gruppi da migrare; senza selezione propone tutti gli idonei}
        {--legacy-resume= : Riprende un run LEGACY preparato}
        {--legacy-restore= : Ripristina i sorgenti di un run LEGACY senza annullare i gestori}
        {--bootstrap=auto : auto, yes o no; area HOST separata, automatica soltanto per NEW}
        {--yes : Autorizza le operazioni ordinarie del piano}
        {--no-deps : Non esegue Composer o NPM}
        {--update-deps : Autorizza separatamente gli aggiornamenti mirati dei requisiti HOST incompatibili}
        {--no-build : Non esegue build, prevale su --build}
        {--build : Autorizza separatamente npm run build}
        {--run-migrations : Autorizza separatamente le sole migration framework elencate}
        {--dry-run : Mostra il piano senza modifiche}
        {--modules=* : Moduli/capacità da aggiungere, ripetibili o separati da virgola}
        {--frontend=auto : auto, yes o no}
        {--vite= : Percorso relativo della configurazione Vite}
        {--css= : Entry CSS relativa per Tailwind}
        {--migrations : Predispone le migration dei moduli selezionati senza eseguirle}
        {--installer-stage : Passo interno della guida NEW con selezione esplicita}';
    protected $description = 'Predispone l’integrazione MyVueFramework preservando configurazioni e personalizzazioni HOST';

    private bool $guidedOutput = false;
    private array $view = [];

    protected function guidedStage(): bool { return (bool) $this->option('installer-stage'); }

    public function handle(DependencyCatalog $catalog, EnvironmentInspector $environment, InstallerService $installer, SafeFileWriter $files,
        DependencyManager $dependencies, IntegrationState $states, ProcessRunner $runner, MigrationManager $migrationManager): int
    {
        // Le opzioni di piano esplicite, dry-run, LEGACY e l'automazione usano il motore storico.
        $explicitPlan = $this->input->hasParameterOption(['--modules', '--bootstrap', '--frontend', '--vite', '--css',
            '--yes', '--no-deps', '--update-deps', '--build', '--no-build', '--migrations', '--run-migrations', '--dry-run',
            '--legacy-root', '--legacy-alias', '--legacy-format', '--legacy-apply', '--legacy-group', '--legacy-resume', '--legacy-restore',
            '--env', '--quiet', '-q', '--silent']);
        $scenario = $this->option('scenario');
        if ($this->guidedStage()) {
            if (!$this->input->isInteractive() || $scenario !== 'new' || !$this->option('modules') || $this->option('dry-run')) {
                $this->error('Passo interno NEW: richiede selezione esplicita e terminale interattivo.'); return self::INVALID;
            }
        } elseif ($this->input->isInteractive() && !$explicitPlan && in_array($scenario, ['auto','new'], true)) {
            try {
                $state = $states->read();
                $knownScenario = $state['host']['scenario'] ?? null;
                $hasProfile = is_file($files->path('config/myvue-administration.php'));
                // Un HOST già integrato senza profilo NEW non viene trasformato implicitamente.
                if ($scenario === 'auto' && !$state) {
                    $this->cliHeading('MyVueFramework - Installazione');
                    $scenario = $this->cliMenu([1 => 'Applicazione Laravel esistente', 2 => 'Nuovo applicativo Laravel (guida completa)', 0 => 'Esci'], '1');
                    if ($scenario === '0') return self::SUCCESS;
                    $scenario = $scenario === '2' ? 'new' : 'existing';
                    $this->input->setOption('scenario', $scenario);
                } elseif ($scenario === 'auto' && $knownScenario === 'new' && $hasProfile) {
                    $scenario = 'new';
                }
                if ($scenario === 'new' && (!$state || ($knownScenario === 'new' && $hasProfile))) {
                    if ($state) {
                        $this->cliHeading('INSTALLAZIONE NEW GIÀ AVVIATA');
                        $this->cliText('Stato del piano: '.($state['phase'] ?? 'non attestato').'. Le operazioni già riuscite restano conservate.');
                        $choice = $this->cliMenu([1 => 'Riprendi la guida completa', 2 => 'Installer ordinario / aggiungi moduli', 0 => 'Esci'], '0');
                        if ($choice === '0') return self::SUCCESS;
                        if ($choice === '2') $this->input->setOption('scenario', 'new');
                        else return $this->unifiedNew($catalog, $environment, $files, $states, $runner);
                    } else return $this->unifiedNew($catalog, $environment, $files, $states, $runner);
                }
            } catch (\Throwable $error) {
                if ($this->isWizardCancellation($error)) throw $error;
                $this->error('Guida interrotta: verificare terminale, profilo, checkpoint e permessi HOST. Le operazioni già confermate restano conservate.');
                return self::FAILURE;
            }
        }
        return parent::handle($catalog, $environment, $installer, $files, $dependencies, $states, $runner, $migrationManager);
    }

    private function unifiedNew(DependencyCatalog $catalog, EnvironmentInspector $environment, SafeFileWriter $files,
        IntegrationState $states, ProcessRunner $runner): int
    {
        $this->cliHeading('1. VERIFICA PRELIMINARE');
        foreach (['PHP' => [PHP_VERSION, $catalog->all()['compatibility']['php']], 'Laravel' => [app()->version(), $catalog->all()['compatibility']['laravel']]] as $name => [$version, $constraint]) {
            if ($catalog->satisfies($version, $constraint) !== true) { $this->error($name.' incompatibile: richiesto '.$constraint); return self::FAILURE; }
            $this->cliText('[OK] '.$name.' '.$version);
        }
        foreach (['composer','node','npm'] as $binary) {
            $version = $environment->version($binary);
            if ($version === null) { $this->error($binary.' non disponibile. Nessun profilo modificato.'); return self::FAILURE; }
            $this->cliText('[OK] '.$binary.' '.$version);
        }
        if (!$runner->interactiveAvailable()) {
            $this->error('La guida completa richiede un terminale TTY. Usare i comandi espliciti prepare/install/configure/accounts.'); return self::FAILURE;
        }
        $profilePath = $files->path('config/myvue-administration.php');
        $this->cliHeading('2. CONFIGURAZIONE INIZIALE');
        if (!is_file($profilePath)) {
            $code = $this->artisanStage($runner, ['myvue:setup','prepare','--scenario=new','--installer-stage']);
            if ($code !== 0 || !is_file($profilePath)) return $this->stageStopped('Profilo iniziale', $code ?: 130);
        } else $this->cliText('Profilo esistente conservato. Nessuna personalizzazione sovrascritta.');
        // Il processo padre è stato avviato prima del profilo: non usare config() obsoleto.
        clearstatcache(true, $profilePath);
        $profile = require $profilePath;
        $modules = is_array($profile) ? ($profile['installation_modules'] ?? []) : [];
        if (!is_array($profile) || ($profile['scenario'] ?? null) !== 'new' || !is_array($modules) || !array_is_list($modules) || !$modules
            || array_filter($modules, fn ($m) => !is_string($m) || !isset($catalog->modules()[$m]) || !$catalog->modules()[$m]['available'])
            || array_diff(['administration','users','groups','config','inertia','layout','theme','auth'], $modules)) {
            $this->error('Profilo NEW o selezione salvata non valida/completa. Usare l’installer esplicito; nessun modulo dedotto.'); return self::FAILURE;
        }
        if (app()->configurationIsCached() && config('myvue-administration') !== $profile) {
            $this->error('Il profilo su disco non coincide con la configurazione in cache. Verificare la cache HOST prima di riprendere.'); return self::FAILURE;
        }
        $state = $states->read();
        if ($state && (($state['host']['scenario'] ?? null) !== 'new' || !($state['host']['bootstrap'] ?? false) || !($state['frontend'] ?? false))) {
            $this->error('Il checkpoint non appartiene alla guida NEW con frontend. Usare l’installer esplicito, senza cambiare implicitamente le scelte HOST.'); return self::FAILURE;
        }
        if (($state['phase'] ?? null) === 'configured') {
            if (array_diff($modules, $state['modules'] ?? [])) {
                $this->error('Il checkpoint non corrisponde al profilo NEW. Verificare myvue:status e usare l’installer esplicito.'); return self::FAILURE;
            }
            $this->cliText('Piano già configurato: non ripeto dipendenze, pubblicazione o migration.');
            // Una ripresa non presume che il precedente stato sia ancora valido.
            $doctor = $this->guidedDoctor($runner, $state);
            if (!in_array($doctor, [self::SUCCESS, DoctorCommand::CONFIGURATION_PENDING], true)) return $this->stageStopped('Verifica del checkpoint', self::FAILURE);
            if ($doctor === DoctorCommand::CONFIGURATION_PENDING) $this->cliText('Piano verificato. Configurazione LDAP ancora da completare.');
        } else {
            $this->cliHeading('3. DIPENDENZE, MIGRATION E ATTIVAZIONE');
            $code = $this->artisanStage($runner, ['myvue:install','--scenario=new','--modules='.implode(',', $modules),
                '--bootstrap=yes','--frontend=yes','--no-build','--installer-stage']);
            $state = $states->read();
            if ($code !== 0 || ($state['phase'] ?? null) !== 'configured') return $this->stageStopped('Installazione dei moduli', $code ?: self::FAILURE);
        }
        $this->cliHeading('4. PREFERENZE APPLICATIVE');
        $code = $this->artisanStage($runner, ['myvue:setup','configure','--scenario=new','--installer-stage']);
        if ($code !== 0) return $this->stageStopped('Preferenze', $code);
        $this->cliHeading('5. ACCOUNT INIZIALI');
        $code = $this->artisanStage($runner, ['myvue:setup','accounts','--scenario=new','--installer-stage']);
        if ($code !== 0) return $this->stageStopped('Account iniziali', $code);
        $this->cliHeading('6. COMPILAZIONE FRONTEND');
        $this->cliText('Sì: esegue npm run build con lo script HOST, senza pre/post-script automatici. No: la build resta da eseguire (oppure avvia npm run dev).');
        $build = 'rinviata'; $buildFailed = false;
        if ($this->confirm('Compilare adesso il frontend?', false)) {
            if (!isset($environment->json('package.json')['scripts']['build']) || !$environment->version('npm')) {
                $this->error('Script build HOST o NPM non disponibile.'); $buildFailed = true;
            } else $buildFailed = $runner->run(['npm','--ignore-scripts','run','build'], fn ($message) => $this->cliText($message)) !== 0;
            $build = $buildFailed ? 'non riuscita' : 'completata';
        }
        $this->cliHeading('7. DIAGNOSTICA E RIEPILOGO');
        $doctor = $this->guidedDoctor($runner, $states->read());
        $this->cliText('Piano moduli: '.($states->read()['phase'] ?? 'non attestato'));
        $this->cliText('Preferenze: applicate o già coincidenti');
        $this->cliText('Account iniziali: procedura completata o già eseguita');
        $this->cliText('Build frontend: '.$build);
        $pending = $doctor === DoctorCommand::CONFIGURATION_PENDING;
        $this->cliText('Diagnostica: '.($doctor === self::SUCCESS ? 'nessun errore rilevato' : ($pending
            ? 'nessun errore bloccante per la guida NEW; configurazione LDAP da completare' : 'problemi residui; eseguire myvue:doctor')));
        if ($buildFailed || (!in_array($doctor, [self::SUCCESS, DoctorCommand::CONFIGURATION_PENDING], true)) || ($states->read()['phase'] ?? null) !== 'configured') return $this->stageStopped('Verifiche finali', self::FAILURE);
        $this->info($build === 'rinviata' ? 'Configurazione completata. Build rinviata.' : 'Installazione guidata completata.');
        if ($pending) $this->warn('HYBRID: accesso LDAP non pronto. Completare directory, resolver, credenziali e TLS; eseguire myvue:doctor.');
        $this->cliText('Collaudare login e applicativo nel browser. Configurazioni LDAP/SMTP private e verifica funzionale restano a carico dell’operatore.');
        return self::SUCCESS;
    }

    private function artisanStage(ProcessRunner $runner, array $arguments): int
    {
        if ($this->output->isDebug()) $arguments[] = '-vvv';
        elseif ($this->output->isVeryVerbose()) $arguments[] = '-vv';
        elseif ($this->output->isVerbose()) $arguments[] = '-v';
        return $runner->runInteractive(array_merge([PHP_BINARY, base_path('artisan')], $arguments));
    }

    private function guidedDoctor(ProcessRunner $runner, array $state): int
    {
        return $runner->run([PHP_BINARY, base_path('artisan'),'myvue:doctor','--no-interaction','--installation-check',
            '--frontend='.(!empty($state['frontend']) ? 'yes' : 'no'), '--vite='.($state['paths']['vite'] ?? 'vite.config.js'),
            '--css='.($state['paths']['css'] ?? 'resources/css/app.css')], fn ($message) => $this->cliText($message), 120, true);
    }

    private function stageStopped(string $stage, int $code): int
    {
        $this->warn($stage.': guida non completata. Le operazioni già confermate sono conservate. Riprendere myvue:install.');
        return $code;
    }

    /** Dati già risolti dal flusso comune: nessuna scelta o attivazione in questo metodo. */
    protected function installationPresentation(string $stage, array $context = []): bool
    {
        if ($stage === 'reset') { $this->guidedOutput = false; $this->view = []; return false; }
        if ($stage === 'begin') {
            $this->guidedOutput = true;
            $this->view = [];
            return true;
        }
        if (!$this->guidedOutput) return false;
        $this->view = array_replace($this->view, $context);
        switch ($stage) {
            case 'requirements':
                $this->heading('MyVueFramework - Installazione guidata', true, true);
                $this->pair('Versione framework', $context['catalog']->all()['target'].' in sviluppo', 18, ' : ');
                $this->pair('Applicazione', (string) config('app.name'), 18, ' : ');
                $this->pair('Laravel', app()->version(), 18, ' : ');
                $this->pair('Scenario', $context['scenario'] === 'new' ? 'Nuova installazione' : 'Applicazione esistente', 18, ' : ');
                $this->pair('Modalità', $this->option('dry-run') ? 'SIMULAZIONE' : 'INSTALLAZIONE', 18, ' : ');
                if ($this->option('dry-run')) { $this->blank(); $this->text('Nessun file o database verrà modificato.'); }
                $this->heading('1. VERIFICA DEI REQUISITI');
                $this->text('[OK] PHP '.PHP_VERSION, 'green');
                $this->text('[OK] Laravel '.app()->version(), 'green');
                $system = array_filter($context['rows'], fn ($r) => $r['manager'] === 'system');
                foreach (['node' => 'Node.js', 'npm' => 'NPM'] as $binary => $label) {
                    $matches = array_values(array_filter($system, fn ($r) => $r['name'] === $binary));
                    if (!$matches) { $this->text($label.': non richiesto per questo piano'); continue; }
                    $ok = $matches[0]['status'] === 'INSTALLED';
                    $this->text(($ok ? '[OK] ' : '[ATTENZIONE] ').$label.' '.($context['environment']->version($binary) ?? 'non disponibile'), $ok ? 'green' : 'yellow');
                }
                $extensions = array_filter($system, fn ($r) => str_starts_with($r['name'], 'ext-'));
                $badExtensions = array_filter($extensions, fn ($r) => $r['status'] !== 'INSTALLED');
                if ($extensions && !$badExtensions) $this->text('[OK] Estensioni PHP richieste', 'green');
                foreach ($badExtensions as $row) $this->text('[ATTENZIONE] '.$row['name'].': da abilitare', 'yellow');
                foreach ($system as $row) if (!str_starts_with($row['name'], 'ext-') && !in_array($row['name'], ['node', 'npm'], true) && $row['status'] !== 'INSTALLED') $this->text('[ERRORE] '.$row['name'].': '.$row['constraint'], 'red');
                $composerRequired = (bool) array_filter($context['rows'], fn ($r) => $r['manager'] === 'composer' && $r['status'] !== 'INSTALLED');
                $composerAvailable = !$composerRequired || $context['environment']->version('composer') !== null;
                if (!$composerAvailable) $this->text('[ATTENZIONE] Composer non disponibile per le dipendenze richieste.', 'yellow');
                if ($composerAvailable && !array_filter($system, fn ($r) => $r['status'] !== 'INSTALLED')) {
                    $this->blank(); $this->text('Tutti i requisiti di sistema sono soddisfatti.');
                }
                $this->heading('2. MODULI SELEZIONATI');
                $roots = array_values(array_unique(array_merge($this->view['requested'], $this->view['retained'])));
                $roots = array_values(array_intersect($roots, $context['selection']));
                $added = array_values(array_diff($context['selection'], $roots));
                $this->view['roots'] = $roots; $this->view['added'] = $added;
                if (!$context['selection']) $this->text('Nessun modulo selezionato.');
                foreach ($roots as $name) $this->moduleLine($name, $context['catalog']);
                if ($added) {
                    $this->blank(); $this->text('Dipendenze aggiunte automaticamente:'); $this->blank();
                    foreach ($added as $name) $this->moduleLine($name, $context['catalog']);
                }
                $this->heading('3. DIPENDENZE SOFTWARE');
                // Le incompatibilità devono essere visibili PRIMA del consenso distinto.
                foreach ($context['rows'] as $row) if ($row['manager'] !== 'system' && $row['status'] === 'INCOMPATIBLE') {
                    $this->text('Incompatibilità: '.$row['name'].' — richiesto '.$row['constraint'].'; installato '.($row['version'] ?? 'assente').'; dichiarato '.($row['declared'] ?? 'no').'. Richiede autorizzazione distinta agli aggiornamenti.', 'red');
                }
                break;
            case 'dependencies':
                $counts = ['composer' => ['new' => 0, 'declared' => 0, 'updates' => 0], 'npm' => ['new' => 0, 'declared' => 0, 'updates' => 0]];
                foreach ($context['rows'] as $row) {
                    if ($row['manager'] === 'system') continue;
                    $planned = $this->dependencyPlanned($row, $context['actions'], $context['updates']);
                    if ($planned) {
                        $kind = $row['status'] === 'INCOMPATIBLE' ? 'updates' : ($row['declared'] === null ? 'new' : 'declared');
                        // INSTALLED + lock da allineare non è una nuova installazione.
                        if ($row['status'] !== 'INSTALLED' || $kind === 'new') $counts[$row['manager']][$kind]++;
                    }
                    if ($row['status'] === 'INCOMPATIBLE' && !$planned) $this->text($row['name'].': aggiornamento '.($context['updates'] ? 'autorizzato ma non eseguibile nel piano.' : 'non autorizzato.'), 'yellow');
                    elseif (!$planned && ($row['status'] !== 'INSTALLED' || ($row['needs_declaration'] ?? false))) $this->text($row['name'].': intervento non incluso nel piano.', 'yellow');
                    if ($this->output->isVerbose()) $this->text($row['name'].' — richiesto '.$row['constraint'].'; installato '.($row['version'] ?? 'assente').'; dichiarato '.($row['declared'] ?? 'no').'; '.($planned ? 'intervento previsto' : 'nessun intervento previsto').(($row['needs_lock_sync'] ?? false) ? '; lock da allineare' : ''));
                }
                $this->view['counts'] = $counts;
                $this->text('Saranno installati:'); $this->blank();
                $this->text('  Composer : '.$counts['composer']['new'].' nuovi pacchetti');
                $this->text('  NPM      : '.$counts['npm']['new'].' nuovi pacchetti');
                foreach (['composer' => 'Composer', 'npm' => 'NPM'] as $manager => $label) {
                    if ($counts[$manager]['declared']) { $this->blank(); $this->text('Saranno inoltre installate le dipendenze '.$label.' già'."\n".'dichiarate nel progetto.'); }
                    if ($counts[$manager]['updates']) $this->text($label.': '.$counts[$manager]['updates'].' aggiornamenti con consenso separato.', 'yellow');
                }
                if ($context['actions'] && $this->view['frontend']) {
                    $this->blank(); $this->text("Queste operazioni sono necessarie per utilizzare\nVue, Inertia e i componenti grafici del framework.");
                } elseif (!$context['actions']) $this->text('Nessuna operazione dei gestori prevista.');
                if ($this->output->isVeryVerbose()) foreach ($context['actions'] as $action) $this->text(implode(' ', $action['argv']));
                break;
            case 'database-unavailable':
                $this->heading('4. DATABASE');
                $this->text('Anteprima delle migration non verificabile: controllare i dettagli con -vvv. La scelta di pubblicazione precedente resta invariata.', 'yellow');
                break;
            case 'plan':
                if ($context['plan']['blocked']) {
                    $this->text('Prerequisiti ancora da completare:', 'yellow');
                    $this->blank();
                    foreach ($context['plan']['blocked'] as $name) $this->text('  - '.$this->moduleName($name), 'yellow');
                }
                $blocked = array_filter($context['plan']['operations'], fn ($op) => $op['status'] === 'BLOCKED' && !str_starts_with($op['relative'], 'modulo:'));
                // Motivo emesso da HostIntegrator solo dopo le verifiche di protezione dei file.
                $waiting = array_filter($blocked, fn ($op) => $op['reason'] === 'In attesa dei prerequisiti inertia: area HOST non ancora collegata; file previsto nel piano.');
                $protected = array_diff_key($blocked, $waiting);
                if ($waiting) {
                    $this->blank();
                    $this->text('Operazioni in attesa del completamento dei prerequisiti: '.count($waiting).'.', 'yellow');
                    $this->blank();
                    if ($context['actions']) $this->text("Verranno rivalutate dopo l'installazione delle dipendenze.");
                    $this->text('Per maggiori dettagli utilizzare -vv.');
                }
                if ($protected) {
                    $this->blank();
                    $this->text('Interventi protetti: '.count($protected).'.', 'yellow');
                    $this->text('Richiedono verifica manuale; nessuna sovrascrittura forzata. Per maggiori dettagli utilizzare -vv.');
                }
                if ($this->output->isVerbose()) foreach ($context['plan']['operations'] as $operation) {
                    $this->text($this->output->isVeryVerbose() ? $operation['status'].' | '.$operation['relative'].' | '.$operation['reason'] : $operation['status'].' — '.$operation['reason']);
                }
                break;
            case 'pending':
                if ($context['pending']) {
                    $modules = [];
                    foreach ($context['migrationMap'] as $name => $migrations) {
                        foreach ($migrations as $migration) if (in_array('database/migrations/'.$migration.'.php', $context['pending'], true)) $modules[$name] = $context['catalog']->modules()[$name];
                    }
                    $this->heading('ESECUZIONE DELLE MIGRATION');
                    foreach ($modules as $name => $module) {
                        $description = $module['sections'][0]['description'] ?? $module['note'];
                        $this->text('Il modulo '.$this->moduleName($name).' necessita di alcune tabelle nel database'."\n".'per supportare: '.rtrim($description, '.').'.');
                    }
                    $this->blank();
                    $this->text('Migration da eseguire: '.count($context['pending']));
                    if ($this->output->isVeryVerbose()) foreach ($context['pending'] as $path) $this->text($path);
                    $simulated = (bool) $this->option('dry-run');
                    if ($simulated) {
                        $this->blank();
                        $this->text("Entrambe le risposte definiscono esclusivamente il piano simulato.\nNessuna migration verrà eseguita e nessun database modificato.", 'yellow');
                    }
                    $names = implode(', ', array_map(fn ($name) => $this->moduleName($name), array_keys($modules)));
                    $dependents = array_diff(array_keys($context['catalog']->blocked($context['selection'], array_fill_keys(array_keys($modules), 'Migration in attesa'))), array_keys($modules));
                    $this->blank();
                    $this->text('Se scegli SI:');
                    $this->text($simulated ? '  - Il piano includerà l’esecuzione delle migration elencate.' : '  - Verranno eseguite le migration elencate.');
                    $this->text($simulated ? '  - Sarà prevista la creazione delle relative strutture nel database.' : '  - Verranno create le relative strutture nel database.');
                    $this->text('  - '.$names.(count($modules) === 1 ? ' potrà essere attivato' : ' potranno essere attivati').", se tutti gli altri\n    requisiti saranno soddisfatti.");
                    $this->blank();
                    $this->text('Se scegli NO:');
                    $this->text($simulated ? '  - L’esecuzione delle migration non sarà inclusa nel piano simulato.' : '  - Le migration non verranno eseguite.');
                    $this->text('  - Il database rimarrà invariato.');
                    $this->text('  - '.$names.($dependents ? ' e i moduli che ne dipendono' : '').(count($modules) > 1 || $dependents ? ' potrebbero' : ' potrebbe')."\n    non essere pienamente utilizzabili.");
                    $this->text('  - Potrai eseguire le migration successivamente.');
                    $this->blank();
                    $this->text("Prima di procedere, verifica il database di destinazione\ned effettua un backup se contiene dati.");
                    $this->blank();
                }
                break;
            case 'summary':
                $this->heading("RIEPILOGO DELL'INSTALLAZIONE", true);
                $this->pair('Moduli selezionati', (string) count($this->view['roots']));
                $this->pair('Moduli aggiunti', (string) count($this->view['added']));
                foreach (['composer' => 'Composer', 'npm' => 'NPM'] as $manager => $label) {
                    $count = $this->view['counts'][$manager];
                    $value = $count['new'].' nuove';
                    if ($count['declared']) $value .= ', '.$count['declared'].' già dichiarate';
                    if ($count['updates']) $value .= ', '.$count['updates'].' aggiornamenti';
                    $this->pair('Dipendenze '.$label, $value);
                }
                $this->pair('Migration da pubblicare', isset($this->view['migrationMissing']) ? (string) ($context['publishing'] ? $this->view['migrationMissing'] : 0) : 'Anteprima non verificabile');
                $this->blank();
                $this->pair('Configurazione Vite', $this->plannedStatus([$this->view['paths']['vite'], (dirname($this->view['paths']['vite']) === '.' ? '' : dirname($this->view['paths']['vite']).'/').'myvue.vite.mjs']));
                $this->pair('Configurazione Tailwind', $this->plannedStatus([$this->view['paths']['css']]));
                $this->pair('Area dimostrativa MyVue', !$this->view['host']['bootstrap'] ? 'Non richiesta' : $this->plannedStatus(\MyVueFramework\Services\Installer\HostIntegrator::paths(), true));
                foreach ($context['plan']['operations'] as $operation) {
                    if ($operation['relative'] === 'routes/web.php' && ($operation['homepage_welcome'] ?? false)) {
                        $this->pair('Homepage /', $operation['homepage_welcome'] === 'inertia' ? 'Hello/Hello (GuestLayout); /myvue protetta' : 'Benvenuto pubblico Blade; /myvue protetta');
                    }
                }
                $this->blank();
                $this->pair('File .env', 'Non modificato');
                $this->pair('Credenziali', 'Non modificate');
                $this->pair('Database', $context['runMigrations'] ? ($this->option('dry-run') ? 'Esecuzione inclusa nel piano simulato' : 'Esecuzione autorizzata separatamente') : 'Nessuna operazione autorizzata');
                if ($context['build']) $this->pair('Build frontend', $this->option('dry-run') ? 'Inclusa nel piano simulato' : 'Autorizzata');
                if ($this->option('dry-run')) $this->footer('SIMULAZIONE COMPLETATA', 'Nessuna modifica effettuata.', null);
                break;
            case 'executing':
                $this->blank(); $this->text('Installazione in corso; backup e checkpoint conservati.', 'yellow');
                break;
            case 'manager':
                $this->text(($context['action']['manager'] === 'npm' ? 'NPM' : 'Composer').': operazione autorizzata in corso.', 'yellow');
                break;
            case 'finished':
                $this->blank();
                $statuses = array_count_values(array_column($context['results'], 'status'));
                $this->pair('File predisposti o aggiornati', (string) (($statuses['CREATE'] ?? 0) + ($statuses['MODIFY'] ?? 0)));
                $this->pair('Interventi invariati', (string) ($statuses['UNCHANGED'] ?? 0));
                $this->pair('Interventi bloccati', (string) ($statuses['BLOCKED'] ?? 0));
                foreach ($context['state']['processes'] ?? [] as $process) {
                    $label = $process['manager'] ?? $process['command'] ?? 'Processo';
                    $ok = isset($process['status']) ? $process['status'] === 'FINISHED' : ($process['code'] ?? null) === 0;
                    $this->text($label.': '.($ok ? 'completato' : 'fallito o interrotto'), $ok ? 'green' : 'red');
                }
                if ($this->view['runMigrations'] && !array_filter($context['state']['processes'] ?? [], fn ($p) => ($p['command'] ?? '') === 'framework_migrations')) $this->text('Migration: nessuna esecuzione registrata; verificare lo stato effettivo con Doctor.', 'yellow');
                if ($this->view['build'] && !array_filter($context['state']['processes'] ?? [], fn ($p) => ($p['command'] ?? '') === 'build')) $this->text('Build: non eseguita.', 'yellow');
                foreach ($context['state']['features'] ?? [] as $name => $feature) if ($feature['blocked'] ?? false) $this->text($this->moduleName($name).': attivazione bloccata; consultare myvue:doctor.', 'yellow');
                $this->text('Diagnostica conclusiva: '.($context['doctor'] === 0 ? 'nessun errore rilevato' : 'problemi residui; utilizzare myvue:doctor'), $context['doctor'] === 0 ? 'green' : 'red');
                if ($context['plan']['manual']) $this->text('Restano indicazioni HOST: consultarne i dettagli con -vvv. L’attivazione non certifica il collaudo funzionale.', 'yellow');
                $configured = $context['state']['phase'] === 'configured';
                $this->footer($configured ? ($this->guidedStage() ? 'MODULI CONFIGURATI' : 'INSTALLAZIONE COMPLETATA') : 'INSTALLAZIONE PARZIALE', 'Stato: '.$context['state']['phase'].'. Se necessario ripetere lo stesso comando: gli interventi riusciti sono conservati.', $configured ? 'green' : 'yellow');
                break;
        }
        return true;
    }

    /** Stesse condizioni e stesso default del flusso condiviso; cambia solo la domanda. */
    protected function migrationPublication(array $plan, \MyVueFramework\Services\Installer\DependencyCatalog $catalog, bool $publishing, string $scenario): bool
    {
        $this->heading('4. DATABASE');
        $operations = array_column($plan['operations'], null, 'relative');
        $missing = 0; $existing = 0; $blocked = 0;
        foreach ($catalog->migrationsFor($scenario) as $name => $migrations) {
            if (!in_array($name, $plan['selected'], true)) continue;
            $count = 0;
            foreach ($migrations as $migration) {
                $relative = 'database/migrations/'.$migration.'.php';
                if (!isset($operations[$relative])) continue;
                $operation = $operations[$relative]; $count++;
                if (in_array($operation['status'], ['CREATE', 'MODIFY'], true)) $missing++;
                elseif ($operation['status'] === 'UNCHANGED') $existing++;
                else $blocked++;
                if ($this->output->isVeryVerbose()) $this->text($relative.' — '.$operation['status'].' — '.$operation['reason']);
            }
            if ($count) $this->text($this->moduleName($name).' richiede una struttura nel database per'."\n".($name === 'config' ? 'memorizzare le configurazioni applicative.' : ($catalog->modules()[$name]['sections'][0]['description'] ?? 'conservare i dati del modulo').'.'));
        }
        $usernamePath = 'database/migrations/2026_12_07_000005_add_myvue_username_to_users.php';
        if (isset($operations[$usernamePath])) $this->text('Username: il nuovo HOST nativo prevede una colonna univoca, distinta da nome ed email. Nessun identificativo viene assegnato automaticamente.');
        $this->view['migrationMissing'] = $missing;
        $this->blank(); $this->text('Migration da pubblicare: '.$missing);
        if ($existing) $this->text('Migration già presenti e identiche: '.$existing.'. Lo schema effettivo sarà verificato separatamente.');
        if ($blocked) $this->text('Migration protette o differenti: '.$blocked.'. Nessuna sovrascrittura; consultare -vv per i file.', 'yellow');
        if (!$missing) {
            $this->text($existing || $blocked ? 'Nessuna nuova migration pubblicabile nel piano corrente.' : 'I moduli selezionati non richiedono migration MyVueFramework.');
            $this->text('Pubblicazione ed esecuzione restano separate dalle migration native HOST.');
            return $publishing;
        }
        $this->blank();
        $this->text('Se scegli SI:');
        $this->text('  Verranno predisposti i file delle migration.');
        $this->text('  Nessuna tabella verrà ancora creata.');
        $this->blank();
        $this->text('Se scegli NO:');
        $this->text('  Le migration non verranno predisposte.');
        $this->text("  I moduli interessati potrebbero non funzionare\n  fino alla creazione delle relative tabelle.");
        $this->blank(); $this->text('Potrai effettuare questa operazione successivamente.');
        $this->blank(); $this->text('Scelta consigliata: SI');
        $this->text($scenario === 'existing' ? 'Sono necessari i file mancanti per i moduli selezionati: revisionarli prima di eseguirli sul database HOST.' : 'Sono necessari i file mancanti per i moduli selezionati; l’esecuzione resta separata.');
        if ($this->option('dry-run')) $this->text('La risposta definisce soltanto il piano simulato; nessuna tabella o file verrà modificato.', 'yellow');
        if ($publishing) {
            $this->text('Pubblicazione inclusa dalle opzioni o dalla scelta già conservata. Nessuna nuova domanda.');
            return true;
        }
        if (!$this->input->isInteractive()) {
            $this->text('Pubblicazione non richiesta: usare --migrations per includerla nel piano.');
            return false;
        }
        return $this->confirm($this->option('dry-run') ? 'Includere la pubblicazione delle migration nel piano simulato?' : 'Pubblicare le migration?', false);
    }

    /** Solo conteggi di interventi già presenti negli argv prodotti da DependencyManager. */
    private function dependencyPlanned(array $row, array $actions, bool $updates): bool
    {
        if ($row['status'] === 'INCOMPATIBLE' && !$updates) return false;
        if ($row['status'] === 'INSTALLED' && !($row['needs_declaration'] ?? false) && !($row['needs_lock_sync'] ?? false)) return false;
        foreach ($actions as $action) {
            if ($action['manager'] !== $row['manager']) continue;
            if ($row['manager'] === 'npm') return true;
            if (($action['argv'][1] ?? '') === 'install' && $row['status'] === 'DECLARED_NOT_INSTALLED') return true;
            foreach ($action['argv'] as $arg) if (str_starts_with($arg, $row['name'].':')) return true;
        }
        return false;
    }

    private function plannedStatus(array $paths, bool $area = false): string
    {
        $operations = array_filter($this->view['plan']['operations'], fn ($op) => in_array($op['relative'], $paths, true));
        $statuses = array_column($operations, 'status');
        if (in_array('BLOCKED', $statuses, true)) return 'Da verificare';
        if (array_intersect(['CREATE', 'MODIFY'], $statuses)) return $area ? 'Da predisporre' : 'Da adeguare';
        if ($operations) return 'Invariata';
        return $this->view['frontend'] ? 'Nessun intervento previsto' : 'Non richiesta';
    }

    private function moduleName(string $name): string
    {
        return match ($name) {
            'heroicons' => 'HeroIcons', 'inertia' => 'MyInertia', 'auth_managed' => 'MyAuth LOCAL/LDAP',
            'administration' => 'MyAdministration', 'menus' => 'MyMenu', 'pdf_render' => 'PDF Render',
            'pdf' => 'PDF', 'ldap', 'ldap_users' => 'LDAP', 'digital_sign' => 'DigitalSign',
            'wiki_frontend' => 'MyWiki frontend', 'documentazione' => 'Documentazione',
            default => 'My'.str_replace(' ', '', ucwords(str_replace('_', ' ', $name))),
        };
    }

    private function moduleLine(string $name, \MyVueFramework\Services\Installer\DependencyCatalog $catalog): void
    {
        $description = match ($name) {
            'inertia' => 'Integrazione Laravel e Vue', 'theme' => 'Gestione del tema grafico',
            'layout' => "Struttura grafica dell'applicazione", 'heroicons' => 'Libreria delle icone',
            'config' => 'Gestione delle configurazioni applicative',
            default => $catalog->modules()[$name]['sections'][0]['description'] ?? $catalog->modules()[$name]['note'] ?? 'Modulo opzionale',
        };
        $this->pair($this->moduleName($name), $description, 12, ' ');
    }

    private function heading(string $title, bool $major = false, bool $initial = false): void
    {
        if (!$initial) $this->blank();
        $this->rule($major ? '=' : '-');
        $this->text($title, 'cyan'); $this->rule($major ? '=' : '-'); $this->blank();
    }

    private function footer(string $title, string $message, ?string $color): void
    {
        $this->blank(); $this->rule('-'); $this->blank();
        $this->text($title, $color); $this->blank(); $this->text($message);
        $this->blank(); $this->text("Per visualizzare i dettagli tecnici, utilizzare -v,\n-vv oppure -vvv.");
        $this->rule('=');
    }

    private function width(): int
    {
        return max(1, min(80, (new \Symfony\Component\Console\Terminal())->getWidth()));
    }

    private function blank(): void { $this->output->writeln(''); }
    private function rule(string $character): void { $this->output->writeln(str_repeat($character, min(64, $this->width()))); }

    private function pair(string $label, string $value, int $padding = 28, string $separator = ' '): void
    {
        $this->text(str_pad($label, $padding).$separator.$value);
    }

    /** Escape prima del formatter; wrapping Unicode anche per parole più larghe del terminale. */
    private function text(string $text, ?string $color = null): void
    {
        $indent = str_repeat(' ', min(2, max(0, $this->width() - 1)));
        foreach ($this->wrapped($text, max(1, $this->width() - strlen($indent))) as $line) {
            $line = \Symfony\Component\Console\Formatter\OutputFormatter::escape($line);
            $this->output->writeln($indent.($color ? '<fg='.$color.'>'.$line.'</>' : $line));
        }
    }

    private function wrapped(string $text, int $width): array
    {
        $lines = [];
        foreach (explode("\n", str_replace(["\r", "\t"], ['', '    '], $text)) as $paragraph) {
            while (mb_strwidth($paragraph, 'UTF-8') > $width) {
                $part = mb_strimwidth($paragraph, 0, $width, '', 'UTF-8');
                if ($part === '') { $lines[] = '?'; $paragraph = mb_substr($paragraph, 1, null, 'UTF-8'); continue; }
                $space = mb_strrpos($part, ' ', 0, 'UTF-8');
                if ($space !== false && $space > 0) $part = mb_substr($part, 0, $space, 'UTF-8');
                $lines[] = $part;
                $paragraph = ltrim(mb_substr($paragraph, mb_strlen($part, 'UTF-8'), null, 'UTF-8'));
            }
            $lines[] = $paragraph;
        }
        return $lines;
    }

    // L’output tecnico condiviso resta integrale a -vvv; LEGACY usa l’output precedente.
    public function line($string, $style = null, $verbosity = null)
    {
        if (!$this->guidedOutput) { parent::line($string, $style, $verbosity); return; }
        if (in_array($style, ['error', 'warning'], true)) {
            $message = (string) $string;
            if (!$this->output->isVeryVerbose()) $message = preg_replace_callback('~(?:/?[A-Za-z0-9_.@-]+/){2,}[A-Za-z0-9_.@-]+~', fn ($match) => '…/'.basename($match[0]), $message);
            $this->text($message, $style === 'error' ? 'red' : 'yellow');
        } elseif ($this->output->isDebug()) parent::line($string, $style, $verbosity);
    }

    public function table($headers, $rows, $tableStyle = 'default', array $columnStyles = [])
    {
        if (!$this->guidedOutput || $this->output->isDebug()) parent::table($headers, $rows, $tableStyle, $columnStyles);
    }

    public function newLine($count = 1)
    {
        if (!$this->guidedOutput || $this->output->isDebug()) parent::newLine($count);
        return $this;
    }

    public function confirm($question, $default = false)
    {
        if (!$this->input->isInteractive()) return parent::confirm($question, $default);
        if ($this->guidedOutput && $question === 'Autorizzare separatamente l’esecuzione delle sole migration elencate? Verificare prima il backup DB.') {
            $question = $this->option('dry-run') ? "Includere l'esecuzione delle migration nel piano\nsimulato?" : 'Eseguire le migration di MyVueFramework?';
        }
        if (!$this->output->isVeryVerbose() && $question === 'Autorizzare la build con lo script build HOST (npm run build)?') $question = 'Autorizzare la build con lo script build HOST?';
        $prompt = (string) $question.($default ? ' [S/n]: ' : ' [s/N]: ');
        $indent = str_repeat(' ', min(2, max(0, $this->width() - 1)));
        $prompt = implode("\n".$indent, $this->wrapped($prompt, max(1, $this->width() - strlen($indent))));
        $prompt = $indent.'<fg=cyan>'.\Symfony\Component\Console\Formatter\OutputFormatter::escape($prompt).'</>';
        return $this->askItalianConfirmation($prompt, $default);
    }

    public function choice($question, array $choices, $default = null, $attempts = null, $multiple = false)
    {
        if (!$this->guidedOutput) return parent::choice($question, $choices, $default, $attempts, $multiple);
        // Riusa domanda, scelte, default, tentativi e multiselezione esistenti.
        $question = implode("\n  ", $this->wrapped((string) $question, max(1, $this->width() - 16)));
        $formatter = $this->output->getFormatter();
        $info = $formatter->getStyle('info'); $comment = $formatter->getStyle('comment');
        $cyan = new \Symfony\Component\Console\Formatter\OutputFormatterStyle('cyan');
        $formatter->setStyle('info', $cyan); $formatter->setStyle('comment', $cyan);
        try { return parent::choice($question, $choices, $default, $attempts, $multiple); }
        finally { $formatter->setStyle('info', $info); $formatter->setStyle('comment', $comment); }
    }
}
