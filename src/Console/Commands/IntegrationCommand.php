<?php
/**
 * File: src/Console/Commands/IntegrationCommand.php
 * Versione componente: 0.7.1
 * Aggiornamento: 2026-12-11
 * Scopo: Flusso condiviso install/update con piano, autorizzazioni distinte e checkpoint parziali.
 * Dry-run senza scritture; nessuna selezione dedotta dalla sola presenza di dipendenze.
 * Checkpoint ownership Fortify prima/dopo Composer, recuperabili senza adottare personalizzazioni HOST come file gestiti.
 * LEGACY: lettura per default, lotto B su consenso esplicito; API LEGACY_INSTALLER_API.md.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */
namespace MyVueFramework\Console\Commands;

use Illuminate\Console\Command;
use MyVueFramework\Services\Installer\{DependencyCatalog, EnvironmentInspector, InstallerService, SafeFileWriter, DependencyManager, IntegrationState, ProcessRunner, MigrationManager, HostIntegrator};

abstract class IntegrationCommand extends Command
{
    use \MyVueFramework\Console\Concerns\ConfirmsInItalian;

    protected bool $updating = false;

    /** Punti di presentazione opt-in; update conserva interamente l’output precedente. */
    protected function installationPresentation(string $stage, array $context = []): bool
    {
        return false;
    }

    /** Il coordinatore NEW distingue rinuncia e successo; i comandi diretti restano invariati. */
    protected function guidedStage(): bool { return false; }

    public function handle(DependencyCatalog $catalog, EnvironmentInspector $environment, InstallerService $installer, SafeFileWriter $files,
        DependencyManager $dependencies, IntegrationState $states, ProcessRunner $runner, MigrationManager $migrationManager): int
    {
        $lock = null; $state = null;
        $this->installationPresentation('reset');
        try {
            // Flusso LEGACY separato per ambito, con servizi/persistenza condivisi e consenso specifico.
            if ($this->option('scenario') === 'legacy') return $this->legacyReport($installer);
            if ($this->option('legacy-root') || $this->option('legacy-alias') || $this->option('legacy-format') !== 'text' || $this->option('legacy-apply') || $this->option('legacy-group') || $this->option('legacy-resume') || $this->option('legacy-restore')) {
                $this->error('Le opzioni --legacy-* richiedono --scenario=legacy. Nessuna modifica.'); return self::INVALID;
            }
            $guided = $this->installationPresentation('begin');
            if ((!$guided || $this->output->isDebug()) && $this->option('dry-run')) {
                $this->warn(($this->updating ? 'SIMULAZIONE DELL’AGGIORNAMENTO' : 'SIMULAZIONE DELL’INSTALLAZIONE').' (--dry-run)');
                $this->line('Le risposte definiscono soltanto il piano: nessun file verrà modificato e nessuna dipendenza verrà installata.');
                $this->line('Nessuna migration verrà eseguita, nessun database verrà modificato e nessuna build verrà avviata.');
                $this->newLine();
            }
            foreach (['PHP' => [PHP_VERSION, $catalog->all()['compatibility']['php']], 'Laravel' => [app()->version(), $catalog->all()['compatibility']['laravel']]] as $name => [$version, $constraint]) {
                if ($catalog->satisfies($version, $constraint) !== true) { $this->error($name.' incompatibile: richiesto '.$constraint.'. Nessuna modifica.'); return self::FAILURE; }
            }
            $old = $states->read(); $selection = [];
            $scenario = $this->option('scenario');
            if (!in_array($scenario, ['auto', 'new', 'existing'], true)) { $this->error('--scenario: scegliere auto, new o existing.'); return self::INVALID; }
            if ($scenario === 'auto') {
                $scenario = $old['host']['scenario'] ?? 'existing';
                if (!$old && !$this->updating && $this->input->isInteractive()) $scenario = $this->choice('Tipo di applicazione (NEW solo per un Laravel appena creato)', ['existing', 'new'], 0);
            }
            $bootstrapMode = $this->option('bootstrap');
            if (!in_array($bootstrapMode, ['auto', 'yes', 'no'], true)) { $this->error('--bootstrap: scegliere auto, yes o no.'); return self::INVALID; }
            $bootstrap = $bootstrapMode === 'yes' || ($bootstrapMode === 'auto' && ($old['host']['bootstrap'] ?? $scenario === 'new'));
            if ($scenario === 'existing' && !$old && $bootstrapMode === 'auto' && $this->input->isInteractive()) $bootstrap = $this->confirm('Aggiungere un’area Vue/Inertia separata /myvue, conservando l’interfaccia attuale?', false);
            $host = compact('scenario', 'bootstrap');
            foreach ($this->option('modules') as $value) $selection = array_merge($selection, array_filter(array_map('trim', explode(',', $value))));
            if (!$selection && !$states->selection() && $this->input->isInteractive()) {
                $available = array_keys(array_filter($catalog->modules(), fn ($m) => $m['available']));
                $selection = $this->choice('Moduli da aggiungere (none conserva le attivazioni esistenti)', array_merge(['none'], $available), 0, null, true);
            }
            $retained = $states->selection();
            $this->installationPresentation('selection', ['requested' => array_values(array_filter($selection, fn ($name) => $name !== 'none')), 'retained' => $retained]);
            $selection = $catalog->expand(array_values(array_unique(array_merge($retained, array_filter($selection, fn ($name) => $name !== 'none')))));
            $mode = $this->option('frontend');
            if (!in_array($mode, ['auto', 'yes', 'no'], true)) { $this->error('--frontend deve essere auto, yes o no.'); return self::INVALID; }
            $frontend = $mode === 'yes' || ($mode === 'auto' && ($old['frontend'] ?? ($bootstrap || $environment->frontendDetected())));
            if ($mode === 'auto' && !$old && $this->input->isInteractive()) $frontend = $this->confirm('Predisporre anche l’integrazione frontend?', $frontend);
            if (!$frontend) $host['bootstrap'] = $bootstrap = false;
            if ($bootstrap) $selection = $catalog->expand(array_merge($selection, ['inertia']));
            $paths = $frontend ? $environment->paths($this->option('vite') ?: ($old['paths']['vite'] ?? null), $this->option('css') ?: ($old['paths']['css'] ?? null)) : ($old['paths'] ?? ['vite' => 'vite.config.js', 'css' => 'resources/css/app.css']);
            $publishing = (bool) ($this->option('migrations') || $this->option('run-migrations') || ($old['publish_migrations'] ?? false));
            $migrationMap = $catalog->migrationsFor($scenario);
            $migrationPreview = null;
            try { $migrationPreview = $installer->plan($selection, $frontend, true, $this->updating, $paths, $host); }
            catch (\Throwable $wizardError) { $this->warn('Anteprima dei file migration non verificabile: la scelta di pubblicazione non viene modificata. Controllare i percorsi; il piano ordinario mantiene tutte le sue verifiche.'); }
            if (!$guided && $migrationPreview !== null) $publishing = $this->migrationPublication($migrationPreview, $catalog, $publishing, $scenario);
            $rows = $dependencies->inspect($selection, $frontend);
            $this->installationPresentation('requirements', compact('catalog', 'environment', 'selection', 'scenario', 'frontend', 'host', 'paths', 'rows'));
            $this->table(['Gestore', 'Dipendenza', 'Requisito', 'Stato effettivo'], array_map(fn ($r) => [$r['manager'], $r['name'], $r['constraint'], $r['status'].(($r['needs_lock_sync'] ?? false) ? ' / LOCK DA ALLINEARE' : '')], $rows));
            foreach ($rows as $row) if ($row['manager'] === 'system' && $row['status'] !== 'INSTALLED') $this->warn('Prerequisito '.$row['name'].': installare/abilitare manualmente nel PHP CLI o nel PATH dello stesso utente. Verifica: '.(str_starts_with($row['name'], 'ext-') ? 'php --ini e php -m' : (in_array($row['name'], ['package.json', 'package-lock.json'], true) ? 'correggere il JSON HOST' : $row['name'].' --version')).'; nessuna configurazione di sistema modificata.');
            if (array_filter($rows, fn ($r) => $r['manager'] === 'composer' && $r['status'] !== 'INSTALLED') && !$environment->version('composer')) $this->warn('Composer non disponibile: installarlo manualmente e renderlo accessibile nel PATH del PHP CLI.');
            $updates = (bool) $this->option('update-deps');
            if (!$updates && !$this->option('no-deps') && $this->input->isInteractive() && array_filter($rows, fn ($r) => $r['manager'] !== 'system' && $r['status'] === 'INCOMPATIBLE')) {
                $updates = $this->confirm('Autorizzare specificamente gli aggiornamenti mirati dei soli requisiti incompatibili mostrati? (--yes non li autorizza)', false);
            }
            if (!is_file(base_path('composer.lock')) && array_filter($rows, fn ($r) => $r['manager'] === 'composer' && $r['status'] !== 'INSTALLED')) $this->warn('composer.lock assente: predisporre manualmente una baseline Composer; nessuna risoluzione globale HOST avviata dall’installer.');
            $actions = $this->option('no-deps') ? [] : $dependencies->actions($rows, $updates);
            $this->installationPresentation('dependencies', compact('rows', 'actions', 'updates'));
            // Solo install guidato: la domanda di pubblicazione appartiene alla sezione DATABASE.
            if ($guided && $migrationPreview !== null) $publishing = $this->migrationPublication($migrationPreview, $catalog, $publishing, $scenario);
            if ($guided && $migrationPreview === null) $this->installationPresentation('database-unavailable');
            $plan = $installer->plan($selection, $frontend, $publishing, $this->updating, $paths, $host);
            $this->installationPresentation('plan', compact('plan', 'actions'));
            $protectedBefore = [];
            if ($bootstrap) foreach (HostIntegrator::paths() as $relative) {
                $path = $files->path($relative);
                $protectedBefore[$relative] = is_file($path) ? hash_file('sha256', $path) : null;
            }
            $this->info(($this->updating ? 'Aggiornamento integrazione' : 'Installazione integrazione').' — target '.$catalog->all()['target'].' in sviluppo');
            $this->line('Scenario: '.$scenario.'; area HOST dedicata: '.($bootstrap ? 'sì' : 'no').'. Nessuna autenticazione o layout HOST sostituiti.');
            $this->line('Selezione conservata: '.(implode(', ', $selection) ?: 'nessuna'));
            foreach ($actions as $action) $this->line('Dipendenze: '.implode(' ', $action['argv']));
            $this->table(['Stato attuale', 'File/ambito', 'Intervento dopo verifica dipendenze'], array_map(fn ($e) => [$e['status'], $e['relative'], $e['reason']], $plan['operations']));
            if (array_filter($actions, fn ($a) => $a['manager'] === 'composer')) $this->line('Dopo Composer: php artisan package:discover --no-interaction (scripts e plugin Composer disabilitati).');
            $this->line('Dopo i gestori: nuova verifica delle versioni e piano file ricalcolato con gli stessi moduli/percorsi; nessuna attivazione senza prerequisiti.');
            foreach ($plan['messages'] as $message) $this->line($message);
            $pending = [];
            try { $pending = $migrationManager->pending($selection, $publishing, $migrationMap); }
            catch (\Throwable $wizardError) { $this->warn('Analisi DB/migration non disponibile; esecuzione sospesa finché database e schema non saranno verificabili.'); }
            $this->installationPresentation('pending', compact('pending', 'catalog', 'selection', 'migrationMap'));
            foreach ($pending as $path) $this->line('Migration framework in attesa: '.$path);
            $runMigrations = (bool) $this->option('run-migrations');
            if (!$runMigrations && $pending && $this->input->isInteractive()) $runMigrations = $this->confirm('Autorizzare separatamente l’esecuzione delle sole migration elencate? Verificare prima il backup DB.', false);
            $build = $frontend && !$this->option('no-build') && (bool) $this->option('build');
            if ($frontend && !$this->option('no-build') && !$build && $this->input->isInteractive()) $build = $this->confirm('Autorizzare la build con lo script build HOST (npm run build)?', false);
            if (app()->configurationIsCached()) $this->line('Cache: php artisan config:clear dopo la configurazione (incluso nel piano ordinario).');
            if (app()->routesAreCached()) $this->line('Cache: php artisan route:clear dopo la configurazione (incluso nel piano ordinario).');
            $this->line('Backup privati dei file modificati e manifest/lock prima dei gestori; niente rollback atomico dei gestori. Diagnostica finale automatica in nuovo processo.');
            $this->line('Migration: '.($runMigrations ? 'autorizzazione separata presente' : 'nessuna esecuzione').'; build: '.($build ? 'autorizzata' : 'nessuna esecuzione').'.');
            $this->installationPresentation('summary', compact('plan', 'actions', 'rows', 'publishing', 'runMigrations', 'build', 'pending'));
            if ($this->option('dry-run')) { $this->info('DRY-RUN: nessuna scrittura, backup, dipendenza, migration, build o diagnostica esterna eseguita.'); return self::SUCCESS; }
            $authorized = (bool) $this->option('yes');
            if (!$authorized && $this->input->isInteractive()) $authorized = $this->confirm('Applicare il piano ordinario, comprese le dipendenze indicate e gli interventi parziali sicuri?', false);
            if (!$authorized) { $this->warn('Nessuna modifica: occorre conferma interattiva oppure --yes.'); return $this->guidedStage() ? 130 : self::SUCCESS; }
            $this->installationPresentation('executing');
            // Una sola esecuzione modificante per HOST; acquisizione prima del primo checkpoint.
            $lockPath = $files->path('storage/app/myvue-framework/installer/run.lock');
            if (!is_dir(dirname($lockPath)) && !mkdir(dirname($lockPath), 0700, true) && !is_dir(dirname($lockPath))) throw new \RuntimeException('Directory installer non scrivibile.');
            $lock = fopen($lockPath, 'c');
            if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) throw new \RuntimeException('Altra integrazione in corso.');
            if ($states->read() !== $old) throw new \RuntimeException('Stato cambiato dopo l’anteprima: ripetere il comando.');
            $approvedOperations = $plan['operations'];
            $authEvidence = $catalog->managedAuthEvidence($old, $selection, true);
            $state = $states->begin($selection, $frontend, $paths, $publishing, $host);
            if ($authEvidence !== null) $state['managed_auth_ownership'] = $authEvidence;
            else unset($state['managed_auth_ownership']);
            $states->save($state);
            $processFailed = false;
            $progress = fn ($message) => $this->line($message);
            foreach ($actions as $action) {
                $this->installationPresentation('manager', compact('action'));
                $this->info('Esecuzione autorizzata: '.implode(' ', $action['argv']));
                $beforeSource = $environment->frameworkFingerprint(); $beforeIdentity = $environment->frameworkIdentity();
                try { $result = $dependencies->execute($action, $rows, $updates, $progress); }
                catch (\Throwable $wizardError) { $result = ['status' => 'FAILED', 'code' => null]; $this->warn('Operazione dipendenze sospesa: controllare backup, permessi e manifest. Si prosegue con gli altri moduli.'); }
                try {
                    if ($beforeSource !== $environment->frameworkFingerprint() || $beforeIdentity !== $environment->frameworkIdentity()) $result['status'] = 'RESTART_REQUIRED';
                } catch (\Throwable $wizardError) { $result['status'] = 'RESTART_REQUIRED'; }
                if ($action['manager'] === 'composer' && $result['status'] === 'FINISHED' && ($result['code'] ?? null) === 0
                    && is_array($authEvidence['host_sources'] ?? null)
                    && array_filter($action['argv'], fn ($arg) => str_starts_with($arg, 'laravel/fortify:'))
                    && $environment->composerRecord('laravel/fortify')) {
                    $result['fortify_introduced'] = true; $result['auth_consent'] = $authEvidence['consent'];
                }
                $state['processes'][] = ['manager' => $action['manager']] + $result;
                $updatedEvidence = $catalog->managedAuthEvidence($state, $selection);
                if ($updatedEvidence !== null) $state['managed_auth_ownership'] = $updatedEvidence;
                $states->save($state);
                if ($result['status'] === 'RESTART_REQUIRED') {
                    $state['phase'] = 'restart_required'; $states->save($state);
                    if ($runMigrations && array_intersect(array_keys($migrationMap), $selection)) $this->warn('Migration autorizzate non avviate: identità o sorgenti del framework cambiati; è necessario riprendere in un nuovo processo PHP.');
                    $this->error('Metadati/versione o sorgenti framework cambiati: nessuna ulteriore configurazione. Ripetere il comando in un nuovo processo PHP.'); return self::FAILURE;
                }
                if ($action['manager'] === 'composer' && $result['status'] === 'FINISHED') {
                    $code = $runner->run([PHP_BINARY, base_path('artisan'), 'package:discover', '--no-interaction'], $progress);
                    $state['processes'][] = ['command' => 'package:discover', 'code' => $code]; $states->save($state);
                    if ($code !== 0) { $processFailed = true; $this->warn('Discovery non completata: la diagnostica finale segnalerà gli eventuali provider mancanti.'); }
                }
                if ($result['status'] !== 'FINISHED') { $processFailed = true; $this->warn('Gestore non completato: si prosegue con i moduli verificabili; backup indicato nello stato.'); }
            }
            if ($actions) {
                try {
                    $fresh = $installer->freshActivation($selection, $frontend, $publishing, $this->updating, $paths, $host, $approvedOperations);
                    $rows = $fresh['requirements']; $plan = $fresh['plan'];
                } catch (\Throwable $failure) {
                    $state['phase'] = 'partial'; $states->save($state);
                    $this->error('Rivalutazione post-dipendenze non completata: configurazione e attivazioni sospese. Le operazioni dei gestori già eseguite, i backup e i checkpoint sono conservati.');
                    if ($failure instanceof \RuntimeException) $this->warn($failure->getMessage());
                    if ($runMigrations && array_intersect(array_keys($migrationMap), $selection)) $this->warn('Migration autorizzate non avviate: il piano aggiornato e il suo perimetro di autorizzazione non sono verificabili.');
                    return self::FAILURE;
                }
            } else {
                $rows = $dependencies->inspect($selection, $frontend);
                $plan = $installer->plan($selection, $frontend, $publishing, $this->updating, $paths, $host);
            }
            $this->table(['Stato verificato', 'File/ambito', 'Intervento'], array_map(fn ($e) => [$e['status'], $e['relative'], $e['reason']], $plan['operations']));
            // I gestori possono cambiare manifest/lock; nessun altro file HOST può cambiare dopo l’anteprima.
            $approvedBefore = array_column($approvedOperations, 'before', 'relative') + $protectedBefore;
            foreach ($plan['operations'] as &$operation) {
                $relative = $operation['relative'];
                if ($relative !== 'package.json' && array_key_exists($relative, $approvedBefore)
                    && array_key_exists('before', $operation) && $operation['before'] !== $approvedBefore[$relative]) {
                    $operation = $files->blocked($relative, 'File HOST cambiato dopo l’anteprima: ripetere il piano prima di autorizzare.');
                }
            }
            unset($operation);
            $results = []; $configFailed = false; $hostFailed = false;
            foreach ($plan['operations'] as $operation) {
                if ($bootstrap && $hostFailed && in_array($operation['relative'], ['routes/web.php', HostIntegrator::ROUTES], true)) $operation = $files->blocked($operation['relative'], 'Area HOST incompleta: collegamento alle rotte sospeso.');
                if ($operation['relative'] === 'config/myvue-modules.php' && $configFailed) $operation = $files->blocked($operation['relative'], 'Configurazione principale non pubblicata: attivazioni sospese.');
                $result = $files->apply([$operation])[0]; $results[] = $result;
                if ($bootstrap && $result['status'] === 'BLOCKED' && !str_starts_with($result['relative'], 'modulo:')) { $hostFailed = true; $configFailed = true; }
                if ($result['relative'] === 'config/myvue-framework.php' && $result['status'] === 'BLOCKED') $configFailed = true;
                if (($result['applied'] ?? false) && is_array($state['managed_auth_ownership']['host_sources'] ?? null)
                    && in_array($result['relative'], HostIntegrator::paths(), true) && str_starts_with($result['relative'], 'routes/')
                    && array_key_exists('before', $result) && $result['before'] === ($state['managed_auth_ownership']['host_sources'][$result['relative']] ?? null)) {
                    // Avanza la prova solo per scritture riuscite: UNCHANGED non adotta modifiche HOST.
                    $state['managed_auth_ownership']['host_sources'][$result['relative']] = hash('sha256', $result['content']);
                }
                $states->checkpoint($state, $result);
                if ($result['status'] === 'BLOCKED') $this->warn($result['relative'].': '.$result['reason']);
            }
            $flagOK = !array_filter($results, fn ($r) => $r['relative'] === 'config/myvue-modules.php' && $r['status'] === 'BLOCKED');
            $frontOK = $frontend && !$hostFailed && !array_filter($results, fn ($r) => $r['status'] === 'BLOCKED' && in_array($r['relative'], ['package.json', $paths['vite'], $paths['css'], (dirname($paths['vite']) === '.' ? '' : dirname($paths['vite']).'/').'myvue.vite.mjs'], true));
            $this->recordFeatures($state, $selection, $catalog, $rows, $plan['blocked'], $flagOK, $frontOK);
            $blocked = $processFailed || (bool) $plan['blocked'] || (bool) array_filter($results, fn ($r) => $r['status'] === 'BLOCKED');
            $state['phase'] = $blocked ? 'partial' : 'configured'; $states->save($state);
            $cacheFailed = false;
            foreach (['config:clear' => app()->configurationIsCached(), 'route:clear' => app()->routesAreCached()] as $command => $needed) {
                if (!$needed) continue;
                $code = $runner->run([PHP_BINARY, base_path('artisan'), $command, '--no-interaction'], $progress);
                $state['processes'][] = ['command' => $command, 'code' => $code]; $states->save($state);
                if ($code !== 0) { $blocked = true; $processFailed = true; $cacheFailed = true; }
            }
            $reevaluated = false;
            if ($runMigrations && array_intersect(array_keys($migrationMap), $selection) && !$flagOK) {
                $reasons = array_map(fn ($r) => $r['relative'].': '.$r['reason'], array_filter($results, fn ($r) => $r['status'] === 'BLOCKED' && !str_starts_with($r['relative'], 'modulo:')));
                $this->warn('Migration autorizzate non avviate: pubblicazione dei flag moduli non riuscita'.($reasons ? '. Prerequisiti impedenti: '.implode('; ', $reasons) : '. Verificare configurazione HOST, hash e permessi.'));
            }
            if ($runMigrations && array_intersect(array_keys($migrationMap), $selection) && $flagOK) {
                $migrationOK = false;
                $activationBefore = is_file($files->path('config/myvue-modules.php')) ? hash_file('sha256', $files->path('config/myvue-modules.php')) : null;
                $migrationPrerequisite = 'verifica aggiornata del database e dei file migration non riuscita';
                try {
                    $argv = $migrationManager->arguments($selection, $migrationMap);
                    $unpublished = array_filter($pending, fn ($path) => !is_file($files->path($path)));
                    if ($unpublished) $this->warn('Migration autorizzate non avviabili: '.count($unpublished).' file del piano non risultano pubblicati. Verificare la pubblicazione; nessun percorso aggiuntivo sarà eseguito.');
                    $actual = array_map(fn ($arg) => substr($arg, 7), array_filter($argv, fn ($arg) => str_starts_with($arg, '--path=')));
                    $migrationPrerequisite = 'i percorsi delle migration non corrispondono al piano autorizzato; è necessario un nuovo consenso';
                    if (array_diff($actual, $pending)) throw new \RuntimeException('Piano migration cambiato: nuova autorizzazione necessaria.');
                    if ($argv) {
                        $migrationPrerequisite = 'avvio del processo migration non riuscito; verificare disponibilità di PHP, percorsi e permessi';
                        $code = $runner->run($argv, $progress); $state['processes'][] = ['command' => 'framework_migrations', 'code' => $code]; $states->save($state); $blocked = $blocked || $code !== 0;
                    }
                    $migrationOK = !$argv || $code === 0;
                } catch (\Throwable $wizardError) { $blocked = true; $this->warn('Migration autorizzate sospese: '.$migrationPrerequisite.'. Ripetere --dry-run --migrations; checkpoint conservati.'); }
            }
            if (isset($migrationOK) && $migrationOK && !$configFailed && !$hostFailed && !$cacheFailed
                && !array_filter($results, fn ($r) => $r['status'] === 'BLOCKED' && !str_starts_with($r['relative'], 'modulo:'))) {
                try {
                    $this->line('Migration autorizzate completate: nuova verifica schema, dipendenze e flag in un processo Laravel pulito.');
                    $fresh = $installer->freshActivation($selection, $frontend, $publishing, $this->updating, $paths, $host);
                    $operation = $fresh['operation'];
                    if (!array_key_exists('before', $operation) || $operation['before'] !== $activationBefore) throw new \RuntimeException('Flag cambiati durante le migration.');
                    $result = $files->apply([$operation])[0];
                    $states->checkpoint($state, $result);
                    if ($result['status'] === 'BLOCKED') throw new \RuntimeException('Attivazione sospesa dal controllo file.');
                    // Sostituisce solo le osservazioni provvisorie, non i fallimenti reali dei file/processi.
                    $results = array_values(array_filter($results, fn ($r) => !str_starts_with($r['relative'], 'modulo:') && $r['relative'] !== 'config/myvue-modules.php'));
                    $results[] = $result;
                    $rows = $fresh['requirements'];
                    $plan['blocked'] = $fresh['blocked']; $plan['modules'] = $fresh['modules'];
                    $plan['manual'] = $fresh['manual']; // Istruzioni dallo schema corrente, non dall’anteprima iniziale.
                    $this->recordFeatures($state, $selection, $catalog, $rows, $plan['blocked'], true, $frontOK);
                    $blocked = $processFailed || (bool) $plan['blocked'] || (bool) array_filter($results, fn ($r) => $r['status'] === 'BLOCKED');
                    $reevaluated = true;
                    $state['phase'] = $blocked ? 'partial' : 'configured'; $states->save($state);
                    $this->line('Flag rivalutati; eventuali prerequisiti residui restano bloccanti.');
                } catch (\Throwable $wizardError) {
                    $blocked = true; $state['phase'] = 'partial'; $states->save($state);
                    $this->warn('Rivalutazione post-migration sospesa: nessuna ulteriore attivazione; checkpoint conservati. Ripetere prima il dry-run in un nuovo processo.');
                }
            }
            if ($build) {
                $frontMissing = array_filter($rows, fn ($r) => ($r['manager'] === 'npm' || ($r['manager'] === 'system' && in_array($r['name'], ['node', 'npm'], true))) && $r['status'] !== 'INSTALLED');
                if ($frontOK && !$frontMissing && isset($environment->json('package.json')['scripts']['build'])) {
                    $code = $runner->run(['npm', '--ignore-scripts', 'run', 'build'], $progress);
                    $state['processes'][] = ['command' => 'build', 'code' => $code]; $states->save($state); $blocked = $blocked || $code !== 0;
                } else { $blocked = true; $this->warn('Build sospesa: prerequisiti, configurazione o script build HOST mancanti.'); }
            }
            $doctor = $runner->run([PHP_BINARY, base_path('artisan'), 'myvue:doctor', '--no-interaction', '--frontend='.($frontend ? 'yes' : 'no'), '--vite='.$paths['vite'], '--css='.$paths['css']], $progress, 120, true);
            $state['diagnostic_exit'] = $doctor; $state['phase'] = $blocked || $doctor !== 0 ? 'partial' : 'configured'; $states->save($state);
            $this->line('Diagnostica conclusiva in nuovo processo: '.($doctor === 0 ? 'nessun ERROR rilevato' : 'problemi residui; eseguire myvue:doctor per i dettagli').'. Output dei processi non conservato per proteggere i segreti HOST.');
            foreach ($plan['manual'] as $instruction) if (!in_array($instruction, ['npm install', 'php artisan config:clear', 'php artisan route:clear'], true)) $this->line('HOST: '.$instruction);
            $this->line('Stato: '.$state['phase'].'. Ripresa: stesso comando; selezioni e interventi riusciti sono conservati. ATTIVO non significa collaudato.');
            if ($reevaluated && !$this->guidedStage() && $this->input->isInteractive()) $this->line('Per personalizzare con configurazione appena ricaricata eseguire in un nuovo processo: php artisan myvue:config --customize');
            if (!$reevaluated && !$this->updating && !$this->guidedStage() && $this->input->isInteractive()) {
                $customizable = false;
                try {
                    if (!($state['features']['config']['blocked'] ?? true)) {
                        $configurator = app(\MyVueFramework\Config\MyConfigService::class);
                        if (!$configurator->active() || !$configurator->storageReady()) throw new \RuntimeException('MyConfig non pronto.');
                        \MyVueFramework\Config\ConfigContext::console('installer')->authorize('manage');
                        $snapshot = $configurator->snapshot(false);
                        $customizable = $snapshot['status'] === 'ready' && !$snapshot['catalogMismatch'] && !$snapshot['invalid'];
                    }
                } catch (\Throwable $wizardError) { /* Nessuna domanda o scrittura quando prerequisiti/consenso non verificati. */ }
                if ($customizable) {
                    $this->line('Potrai personalizzare i comportamenti successivamente tramite: php artisan myvue:config --customize');
                    if ($this->confirm('Vuoi personalizzare i comportamenti predefiniti di MyVueFramework?', false)) {
                        if (\MyVueFramework\Config\ConfigContext::duringInstaller(fn () => $this->call('myvue:config', ['--customize' => true])) !== self::SUCCESS) $this->warn('Personalizzazione rinviata; i successi dell’integrazione sono conservati.');
                    }
                }
            }
            $this->installationPresentation('finished', compact('state', 'results', 'doctor', 'plan'));
            return $state['phase'] === 'partial' ? self::FAILURE : self::SUCCESS;
        } catch (\Throwable $failure) {
            if ($this->isWizardCancellation($failure)) throw $failure;
            if ($failure instanceof \InvalidArgumentException) $this->error($failure->getMessage());
            if (is_array($state)) {
                try { $state['phase'] = 'interrupted'; $states->save($state); } catch (\Throwable $wizardError) {}
            }
            $this->error('Integrazione interrotta. Verificare permessi, JSON, percorsi e disponibilità del lock. I checkpoint e i backup già scritti restano disponibili; ripetere prima con --dry-run. Nessun rollback atomico dei gestori.');
            return self::FAILURE;
        } finally { if (is_resource($lock)) { flock($lock, LOCK_UN); fclose($lock); } }
    }
    /** Solo presentazione: legge le operazioni già pianificate, senza pubblicare file o interrogare lo schema DB. */
    protected function migrationPublication(array $plan, DependencyCatalog $catalog, bool $publishing, string $scenario): bool
    {
        $operations = array_column($plan['operations'], null, 'relative');
        $groups = []; $missing = 0; $blocked = 0;
        foreach ($catalog->migrationsFor($scenario) as $name => $migrations) {
            if (!in_array($name, $plan['selected'], true)) continue;
            $entries = [];
            foreach ($migrations as $migration) {
                $relative = 'database/migrations/'.$migration.'.php';
                if (!isset($operations[$relative])) continue;
                $operation = $operations[$relative];
                $status = match ($operation['status']) {
                    'CREATE', 'MODIFY' => 'da pubblicare',
                    'UNCHANGED' => 'già presente, identica al framework',
                    default => 'da verificare manualmente; file protetto',
                };
                if (in_array($operation['status'], ['CREATE', 'MODIFY'], true)) $missing++;
                elseif ($operation['status'] !== 'UNCHANGED') $blocked++;
                $entries[] = [$relative, $status];
            }
            if ($entries) $groups[$name] = $entries;
        }
        if (!$groups) {
            $this->info('I moduli selezionati non richiedono migration MyVueFramework da pubblicare.');
            $this->line('Eventuali migration native Laravel o specifiche dell’applicazione restano separate.');
            return $publishing;
        }
        $escape = fn ($value) => \Symfony\Component\Console\Formatter\OutputFormatter::escape((string) $value);
        $this->newLine();
        $this->info('MIGRATION DI MYVUEFRAMEWORK'.($this->option('dry-run') ? ' — PIANO SIMULATO' : ''));
        $this->line('Questi moduli usano strutture nel database. Le migration sono file PHP che ne definiscono la creazione o l’adeguamento.');
        $this->line('Pubblicare significa copiarli in database/migrations dell’applicazione HOST: non significa eseguirli.');
        foreach ($groups as $name => $entries) {
            $module = $catalog->modules()[$name];
            $section = $module['sections'][0] ?? [];
            $label = $section['title'] ?? ucfirst(str_replace('_', ' ', $name));
            $description = $section['description'] ?? $module['note'] ?? '';
            $this->line('  • '.$escape($label.' ('.$name.')').($description !== '' ? ': '.$escape($description) : ''));
            foreach ($entries as [$relative, $status]) $this->line('      '.$escape(basename($relative)).' — '.$status);
        }
        $this->line('Lo stato sopra riguarda i file: non certifica che le migration siano già state eseguite nel database.');
        if ($blocked) $this->warn('Sono presenti file differenti, protetti o non verificabili. Non saranno sovrascritti: seguire i dettagli del piano e verificarli manualmente.');
        if (!$missing) {
            $this->info($blocked ? 'Nessuna nuova migration pubblicabile nel piano corrente; i file segnalati richiedono verifica manuale.' : 'Tutte le migration richieste sono già pubblicate e identiche: non occorre copiarle di nuovo.');
            $this->line('L’eventuale esecuzione resta un’operazione distinta, con verifica del database e consenso separato.');
            return $publishing;
        }
        $this->newLine();
        $this->line('Se scegli SÌ:');
        $this->line('  - La pubblicazione delle migration mancanti entrerà nel piano; i file esistenti protetti resteranno invariati.');
        $this->line('  - Questa scelta non crea né modifica tabelle. L’esecuzione richiede un consenso separato, dopo verifica e backup del database.');
        $this->line('Se scegli NO:');
        $this->line('  - Non verranno pubblicate nuove migration con questa scelta; i moduli senza lo schema necessario potranno restare parziali o bloccati.');
        $this->line('  - Potrai pubblicarle più avanti ripetendo install/update con --migrations, poi revisionare il nuovo piano.');
        $this->line('Scelta consigliata: SÌ per predisporre i moduli selezionati'.($scenario === 'existing' ? ', dopo aver revisionato i file e lo schema dell’applicazione esistente.' : '; l’esecuzione sul database rimane separata.'));
        if ($this->option('dry-run')) $this->warn('Qui SÌ include soltanto la proposta nel piano simulato. Anche eventuali consensi successivi non eseguono operazioni durante --dry-run.');
        if ($publishing) {
            $this->line('Pubblicazione già inclusa dalle opzioni esplicite o dallo stato precedente: nessuna nuova domanda. L’anteprima e i consensi successivi restano necessari.');
            return true;
        }
        if (!$this->input->isInteractive()) {
            $this->line('Pubblicazione non richiesta: in modalità non interattiva usare --migrations per includerla nel piano.');
            return false;
        }
        $this->line('Risposta predefinita: NO.');
        return $this->confirm($this->option('dry-run') ? 'Vuoi includere la pubblicazione delle migration nel piano simulato?' : 'Vuoi pubblicare le migration mancanti?', false);
    }

    /** LEGACY riusa pianificatore, writer, gestori e stato; nessuna conversione backend implicita. */
    private function legacyReport(InstallerService $installer): int
    {
        $format = $this->option('legacy-format');
        if (!in_array($format, ['text', 'json'], true)) { $this->error('--legacy-format: scegliere text o json.'); return self::INVALID; }
        $modes = array_filter(['apply' => $this->option('legacy-apply'), 'resume' => $this->option('legacy-resume'), 'restore' => $this->option('legacy-restore')]);
        if (count($modes) > 1) { $this->error('Scegliere una sola operazione LEGACY: apply, resume oppure restore.'); return self::INVALID; }
        $mode = array_key_first($modes); $modules = [];
        foreach ($this->option('modules') as $value) $modules = array_merge($modules, array_filter(array_map('trim', explode(',', $value))));
        $migration = app(\MyVueFramework\Services\Installer\LegacyMigrationService::class);
        try {
            if (in_array($mode, ['resume', 'restore'], true)) {
                $report = ['scenario' => 'legacy', 'scope' => ['directories' => [], 'files_analyzed' => 0], 'roots' => [], 'aliases' => [], 'components' => [], 'imports' => [], 'dependencies' => [], 'backend' => [], 'groups' => [], 'conflicts' => [], 'diffs' => [], 'issues' => [], 'manual' => []];
                $report['recovery'] = $migration->recoveryPlan($this->option('legacy-'.$mode));
            } else {
                $context = ['roots' => $this->option('legacy-root'), 'aliases' => $this->option('legacy-alias'), 'modules' => $modules, 'groups' => $this->option('legacy-group'),
                    'paths' => app(EnvironmentInspector::class)->paths($this->option('vite') ?: null, $this->option('css') ?: null), 'build' => (bool) ($this->option('build') && !$this->option('no-build'))];
                $plan = $migration->plan($context); $report = $plan['report'];
                $report['migration_plan'] = ['hash' => $plan['hash'], 'selected' => $plan['selected'], 'groups' => array_map(fn ($group) => array_diff_key($group, ['diffs' => true]), $plan['groups']),
                    'target_dependencies' => $plan['target_dependencies'], 'target_modules' => $plan['target_modules'], 'messages' => $plan['messages'],
                    'requirements' => array_map(fn ($row) => array_intersect_key($row, array_flip(['manager', 'name', 'constraint', 'status', 'needs_lock_sync'])), $plan['requirements']),
                    'blocked' => $plan['blocked'], 'remaining_after_plan' => $plan['remaining_after_plan'],
                    'operations' => array_map(fn ($op) => ['relative' => $op['relative'], 'status' => $op['status'], 'before' => $op['before'] ?? null, 'after' => isset($op['content']) ? hash('sha256', $op['content']) : null], $plan['operations'])];
            }
        } catch (\InvalidArgumentException $error) { $this->error($error->getMessage()); return self::INVALID; }
        catch (\Throwable $wizardError) { $this->error('Piano LEGACY non disponibile: verificare sorgenti/manifest e ripetere l’analisi. Nessuna modifica applicata.'); return self::FAILURE; }
        $report['lot'] = 'A+B-plan'; $report['read_only'] = true; $report['execution'] = 'PLAN_NOT_APPLIED';
        $report['ignored_mutation_options'] = array_values(array_filter($mode ? ['migrations', 'run-migrations'] : ['yes', 'build', 'migrations', 'run-migrations', 'update-deps'], fn ($name) => (bool) $this->option($name)));
        if (!$mode || $this->option('dry-run')) {
            $this->renderLegacyReport($report, $format);
            return !empty($report['migration_plan']['blocked']) ? self::FAILURE : self::SUCCESS;
        }
        if ($format === 'json' && !$this->option('yes')) { $this->error('Per applicazione JSON: revisionare prima --dry-run, poi specificare --yes.'); return self::INVALID; }
        if ($format === 'text') $this->renderLegacyReport($report, $format);
        if (!empty($report['migration_plan']['blocked'])) { $this->error('Piano bloccato; nessuna applicazione.'); return self::FAILURE; }
        $authorized = (bool) $this->option('yes');
        if (!$authorized && $this->input->isInteractive()) $authorized = $this->confirm('Confermare le operazioni LEGACY mostrate, con backup e hash? Nessuna conversione backend o database.', false);
        if (!$authorized) { $this->warn('Nessuna modifica: occorre consenso al piano.'); return self::FAILURE; }
        $progress = function ($message) use ($format) { if ($format === 'text') $this->line($message); };
        try {
            $result = match ($mode) {
                'apply' => $migration->apply($plan, (bool) $this->option('no-deps'), (bool) $this->option('update-deps'), $progress),
                'resume' => $migration->resume($this->option('legacy-resume'), $progress),
                'restore' => $migration->restore($this->option('legacy-restore'), $progress),
            };
        } catch (\Throwable $error) { if ($this->isWizardCancellation($error)) throw $error; $this->error('Operazione LEGACY sospesa: '.$error->getMessage()); return self::FAILURE; }
        $report['migration_result'] = $result; $report['lot'] = 'B'; $report['read_only'] = false; $report['execution'] = 'EXPLICIT_LEGACY_'.$mode;
        if ($format === 'json') $this->renderLegacyReport($report, $format);
        else $this->line('LEGACY: '.json_encode($result, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        return in_array($result['status'], ['completed', 'unchanged', 'restored'], true) ? self::SUCCESS : self::FAILURE;
    }

    private function renderLegacyReport(array $report, string $format): void
    {
        if ($format === 'json') {
            $this->output->writeln(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), \Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);
        } else {
            $escape = fn ($value) => \Symfony\Component\Console\Formatter\OutputFormatter::escape(preg_replace('/[\x00-\x1f\x7f]/', ' ', (string) $value));
            $this->info('LEGACY — analisi per default; applicazione solo con --legacy-apply e consenso. Backend e copie storiche preservati.');
            $this->line('Ambito: '.implode(', ', $report['scope']['directories']).'; sorgenti: '.$report['scope']['files_analyzed'].'. Utilizzo statico osservato, non prova runtime.');
            if ($report['ignored_mutation_options']) $this->warn('Opzioni non applicate in questo ambito: '.implode(', ', $report['ignored_mutation_options']));
            $this->table(['Radice', 'Rilevamento', 'Versione percorso'], array_map(fn ($r) => [$escape($r['path']), $r['discovery'], $r['directory_version'] ?? 'non determinata'], $report['roots']));
            $this->table(['Alias analizzato', 'Destinazione relativa'], array_map(fn ($name, $path) => [$escape($name), $escape($path)], array_keys($report['aliases']), array_values($report['aliases'])));
            $this->table(['Componente', 'Versioni header / firme', 'Uso', 'Classificazione'], array_map(fn ($r) => [$escape($r['file']), $escape(($r['versions']['header'] ?? '—').' / '.implode(',', $r['versions']['signature_candidates'] ?? [])), $r['usage'], $r['classification']], $report['components']));
            foreach ($report['components'] as $component) {
                foreach ($component['evidence'] ?? [] as $fact) $this->line($escape($component['file'].': '.$fact));
                foreach ($component['customizations'] ?? [] as $fact) $this->line($escape('Variante: '.$fact));
                if ($component['contract'] ?? null) $this->line($escape('Contratto statico: '.json_encode($component['contract'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)));
            }
            $this->table(['File/riga', 'Import', 'Tipo', 'Destinazione'], array_map(fn ($r) => [$escape($r['file'].':'.$r['line']), $escape($r['specifier']), $r['kind'], $escape($r['target'] ?? implode(', ', $r['targets'] ?? []))], $report['imports']));
            $this->table(['Gestore', 'Requisito', 'Versione richiesta', 'Stato'], array_map(fn ($r) => [$r['manager'], $escape($r['name']), $r['required'] ?? '—', $r['status']], $report['dependencies']));
            $this->table(['Backend', 'Namespace', 'Integrazioni (solo simboli)', 'Classificazione'], array_map(fn ($r) => [$escape($r['file']), $escape($r['namespace'] ?? ''), $escape(implode(', ', $r['topics'])), $r['classification']], $report['backend']));
            foreach ($report['backend'] as $item) $this->line($escape($item['file'].' header '.($item['header_version'] ?? 'non rilevato').'; funzioni '.implode(', ', $item['declared_functions']).'; simboli '.implode(', ', $item['referenced_symbols'])));
            foreach ($report['groups'] as $group) $this->line($escape($group['id'].' '.implode(', ', $group['members']).' — revisione manuale: '.implode(', ', $group['manual_review'])));
            foreach ($report['conflicts'] as $conflict) $this->warn($escape('Conflitto: '.json_encode($conflict, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)));
            foreach ($report['diffs'] as $diff) {
                $this->line($escape('Diff token '.$diff['file'].':'.$diff['line'].' ['.$diff['status'].'] hash '.$diff['before_sha256']));
                foreach (explode("\n", $diff['diff']) as $line) $this->line($escape($line));
            }
            foreach ($report['issues'] as $issue) $this->warn($escape($issue));
            foreach ($report['manual'] as $instruction) $this->line($escape('MANUALE: '.$instruction));
            if (isset($report['migration_plan'])) {
                $this->table(['Operazione proposta', 'File', 'Hash precedente', 'Hash proposto'], array_map(fn ($op) => [$op['status'], $escape($op['relative']), $op['before'] ?? 'assente', $op['after']], $report['migration_plan']['operations']));
                foreach ($report['migration_plan']['blocked'] as $group => $reasons) foreach ($reasons as $reason) $this->warn($escape($group.': '.$reason));
                $this->table(['Gruppo', 'Idoneo', 'Selezionato', 'Revisione richiesta'], array_map(fn ($g) => [$g['id'], $g['eligible'] ? 'sì' : 'no', $g['selected'] ? 'sì' : 'no', $escape(implode('; ', $g['reasons']))], $report['migration_plan']['groups']));
                $this->table(['Prerequisito target', 'Requisito', 'Stato'], array_map(fn ($row) => [$escape($row['manager'].' '.$row['name']), $escape($row['constraint']), $row['status']], $report['migration_plan']['requirements']));
                foreach ($report['migration_plan']['messages'] as $message) $this->line($escape($message));
                $this->line('Gruppi idonei selezionati: '.implode(', ', $report['migration_plan']['selected']));
            }
            if (isset($report['recovery'])) $this->line($escape(json_encode($report['recovery'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)));
            $this->line('Questa anteprima non ha applicato modifiche. Backend/migration non vengono convertiti da LEGACY.');
        }
    }

    /** Checkpoint delle osservazioni del piano corrente; non abilita servizi nel processo già avviato. */
    private function recordFeatures(array &$state, array $selection, DependencyCatalog $catalog, array $rows, array $blockedModules, bool $flagOK, bool $frontOK): void
    {
        foreach ($selection as $name) {
            $module = $catalog->modules()[$name];
            $satisfied = !array_filter($rows, fn ($r) => in_array($name, $r['modules'], true) && $r['status'] !== 'INSTALLED' && (!$module['config'] || $r['manager'] === 'composer' || ($r['manager'] === 'system' && str_starts_with($r['name'], 'ext-'))));
            $configured = !in_array($name, $blockedModules, true) && ($module['config'] ? $flagOK : $frontOK);
            $state['features'][$name] = ['selected' => true, 'dependencies' => $satisfied, 'configured' => $configured, 'activation_requested' => $configured && $satisfied, 'blocked' => !$satisfied || !$configured];
        }
    }
}
