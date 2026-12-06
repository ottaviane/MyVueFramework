<?php
/**
 * File: src/Services/Installer/LegacyMigrationService.php
 * Versione componente: 0.1.0 — Aggiornamento: 2026-12-06
 * Scopo: lotto B subordinato al pianificatore installer: import per gruppi, frontend condiviso,
 * dipendenze autorizzate, backup/hash/CAS, journal recuperabile e ripristino sorgenti.
 * Nessuna conversione backend, migration, eliminazione delle copie storiche o wrapper universale.
 * API e limiti: LEGACY_INSTALLER_API.md. Piano in lettura; applicazione solo su consenso esplicito.
 */
namespace MyVueFramework\Services\Installer;

class LegacyMigrationService
{
    private const SHARED = ['Auth', 'Session', 'Data', 'Events', 'Config', 'Theme', 'Alert', 'Modal', 'DocumentViewer'];
    public function __construct(private InstallerService $installer, private LegacyAnalyzer $analyzer,
        private LegacySourceInspector $reader, private SafeFileWriter $files, private IntegrationState $states,
        private EnvironmentInspector $environment, private DependencyManager $dependencies, private ProcessRunner $runner, private DependencyCatalog $catalog) {}

    public function plan(array $context): array
    {
        $report = $this->installer->legacyPlan($context['roots'], $context['aliases'], $context['modules']);
        $components = array_column($report['components'], null, 'file');
        $groups = []; $requested = $context['groups']; $blocked = [];
        $knownGroups = array_column($report['groups'], 'id');
        $completed = [];
        foreach ($this->states->read()['legacy']['runs'] ?? [] as $run) if ($run['status'] === 'completed') {
            $unchanged = true;
            foreach ($run['files'] as $relative => $file) if ($this->hash($relative) !== $file['after']) $unchanged = false;
            if ($unchanged) array_push($completed, ...$run['groups']);
        }
        if (array_diff($requested, $knownGroups, $completed)) throw new \InvalidArgumentException('Gruppo LEGACY inesistente nel piano attuale.');
        foreach ($report['groups'] as $group) {
            $reasons = [];
            foreach ($group['members'] as $file) if (($components[$file]['classification'] ?? '') !== 'COMPATIBLE') $reasons[] = $file.': '.($components[$file]['classification'] ?? 'UNKNOWN');
            $diffs = array_values(array_filter($report['diffs'], fn ($diff) => in_array($diff['before_target'] ?? ($this->importTarget($report, $diff)), $group['members'], true)));
            if (!$diffs) $reasons[] = 'Nessun import HOST letterale convertibile; loader/glob da adattare manualmente.';
            $group['eligible'] = !$reasons; $group['reasons'] = $reasons;
            $group['selected'] = $requested ? in_array($group['id'], $requested, true) : !$reasons;
            $group['diffs'] = $diffs;
            if ($group['selected'] && $reasons) $blocked[$group['id']] = $reasons;
            $groups[] = $group;
        }
        $edits = []; $selected = [];
        foreach ($groups as $group) if ($group['selected'] && $group['eligible']) {
            $selected[] = $group['id'];
            foreach ($group['diffs'] as $diff) $edits[$diff['file']][$diff['range_bytes']['start']] = $diff;
        }
        $sourceOperations = []; $overrides = [];
        foreach ($edits as $file => $changes) {
            $original = file_get_contents($this->files->path($file)); $updated = $original;
            krsort($changes); $lastStart = strlen($original);
            foreach ($changes as $diff) {
                $start = $diff['range_bytes']['start']; $end = $diff['range_bytes']['end'];
                if (hash('sha256', $original) !== $diff['before_sha256'] || $end > $lastStart || substr($original, $start, $end - $start) !== $diff['before']) throw new \RuntimeException('Diff LEGACY obsoleto o sovrapposto.');
                $updated = substr_replace($updated, $diff['after'], $start, $end - $start); $lastStart = $start;
            }
            $overrides[$file] = $updated;
            $sourceOperations[] = $this->files->operation($file, $updated, 'Conversione dei soli token import approvati; resto HOST preservato.');
        }
        $introduced = []; $targetModules = $report['module_plan']['selection']; $targetExternals = [];
        foreach ($edits as $changes) foreach ($changes as $diff) {
            $logical = substr(trim($diff['after'], "\"'"), strlen('@MyVueFramework/'));
            $graph = $this->packageGraph($logical);
            foreach ($graph['families'] as $family) $introduced[$family] = true;
            foreach ($graph['externals'] as $package) $targetExternals[$package] = true;
        }
        $catalog = $this->catalog->all();
        foreach (array_keys($targetExternals) as $package) {
            if (isset($catalog['npm']['required'][$package])) continue;
            if (!isset($catalog['npm']['optional'][$package])) { $blocked['dependencies'][] = 'Dipendenza target non censita: '.$package; continue; }
            $options = $catalog['npm']['optional'][$package]['modules'];
            if (array_intersect($targetModules, $options)) continue;
            $candidates = array_values(array_filter($options, fn ($name) => isset($catalog['modules'][$name]) && $catalog['modules'][$name]['available'] && $catalog['modules'][$name]['config'] === null));
            if (!$candidates) { $blocked['dependencies'][] = 'Dipendenza target da configurare manualmente: '.$package; continue; }
            $targetModules[] = $candidates[0];
        }
        $targetModules = $this->catalog->expand(array_values(array_unique($targetModules)));
        $frontend = ['operations' => [], 'messages' => [], 'manual' => []];
        if ($sourceOperations) $frontend = $this->installer->legacyFrontendPlan($targetModules, $context['paths']);
        $simulation = $sourceOperations ? $this->analyzer->analyze($context['roots'], $context['aliases'], $context['modules'], $overrides, true) : $report;
        foreach ($simulation['components'] as $component) {
            $family = explode('/', $component['logical_path'])[0];
            if ($component['usage'] === 'STATIC_REFERENCE_OBSERVED' && $component['classification'] !== 'MIGRATED' && isset($introduced[$family])) $blocked['singletons'][] = 'Resta un riferimento storico '.$component['file'].' mentre il target introduce '.$family.'. Migrare/revisionare il gruppo Core completo.';
        }
        if ($introduced) foreach ($simulation['issues'] as $issue) {
            $source = explode(': ', $issue, 2)[0];
            $legacySource = null;
            foreach ($simulation['components'] as $component) if ($component['file'] === $source) $legacySource = $component;
            if ($legacySource && $legacySource['usage'] !== 'STATIC_REFERENCE_OBSERVED') continue;
            if (preg_match('/non risolt|non risolvibil|glob|require.context|eval:|script (?:src|esterno)|Limite|esclus|non leggibile|non terminat/i', $issue)) $blocked['coverage'][] = 'Riferimenti non completamente risolti: non è dimostrabile l’assenza di singleton storici residui.';
        }
        foreach ($frontend['operations'] as $operation) if ($operation['status'] === 'BLOCKED') $blocked['frontend'][] = $operation['reason'];
        foreach ($report['conflicts'] as $conflict) if (!in_array($conflict['type'], ['PACKAGE_ALIAS_NOT_VERIFIED', 'CORE_DUPLICATION_RISK', 'DEPENDENCY_INCOMPATIBLE'], true) || ($conflict['type'] === 'DEPENDENCY_INCOMPATIBLE' && in_array($conflict['dependency'], ['PHP', 'Laravel'], true))) $blocked['analysis'][] = $conflict['type'];
        // Il rischio Core iniziale può essere risolto dal gruppo intero, mai ignorato dopo la simulazione.
        $operations = array_values(array_filter([...$frontend['operations'], ...$sourceOperations], fn ($op) => $op['status'] !== 'UNCHANGED'));
        $requirements = $sourceOperations ? $this->dependencies->inspect($targetModules, true) : [];
        $plan = ['context' => $context, 'report' => $report, 'groups' => $groups, 'selected' => $selected,
            'target_dependencies' => array_keys($targetExternals), 'target_modules' => $targetModules,
            'operations' => $operations, 'requirements' => $requirements, 'blocked' => array_map(fn ($items) => array_values(array_unique($items)), $blocked),
            'messages' => $frontend['messages'], 'manual' => $frontend['manual'], 'remaining_after_plan' => $this->remaining($simulation),
            'framework' => $this->environment->frameworkFingerprint(), 'identity' => $this->environment->frameworkIdentity()];
        $plan['hash'] = hash('sha256', json_encode([$context, $selected, array_map(fn ($op) => [$op['relative'], $op['before'] ?? null, isset($op['content']) ? hash('sha256', $op['content']) : null], $operations), $plan['framework']], JSON_THROW_ON_ERROR));
        return $plan;
    }

    private function importTarget(array $report, array $diff): ?string
    {
        foreach ($report['imports'] as $import) if ($import['file'] === $diff['file'] && ($import['offset']['start'] ?? null) === $diff['range_bytes']['start']) return $import['target'];
        return null;
    }
    private function remaining(array $report): array
    {
        return array_values(array_column(array_filter($report['components'], fn ($c) => $c['usage'] === 'STATIC_REFERENCE_OBSERVED' && $c['classification'] !== 'MIGRATED'), 'file'));
    }
    /** Chiusura dei soli import Package, senza avviare alcun singleton. */
    private function packageGraph(string $logical): array
    {
        $base = realpath(dirname(__DIR__, 3).'/resources/js'); $queue = [$base.'/'.$logical]; $seen = []; $families = []; $externals = [];
        while ($queue) {
            $file = realpath(array_pop($queue));
            if (!$file || !str_starts_with($file, $base.'/') || isset($seen[$file])) continue;
            if (count($seen) >= 1000) throw new \RuntimeException('Grafo Package troppo ampio per una conversione sicura.');
            $seen[$file] = true; $family = explode('/', substr($file, strlen($base) + 1))[0];
            if (in_array($family, self::SHARED, true)) $families[$family] = true;
            if (!in_array(pathinfo($file, PATHINFO_EXTENSION), ['js', 'vue', 'ts'], true)) continue;
            $data = $this->reader->inspect(file_get_contents($file), pathinfo($file, PATHINFO_EXTENSION));
            foreach ($data['imports'] as $import) {
                if (!str_starts_with($import['specifier'], '.')) {
                    if (!str_starts_with($import['specifier'], 'node:')) { $parts = explode('/', $import['specifier']); $externals[str_starts_with($import['specifier'], '@') ? implode('/', array_slice($parts, 0, 2)) : $parts[0]] = true; }
                    continue;
                }
                $target = dirname($file).'/'.$import['specifier'];
                foreach ([$target, $target.'.js', $target.'.vue', $target.'/index.js'] as $candidate) if (is_file($candidate)) { $queue[] = $candidate; break; }
            }
        }
        return ['families' => array_keys($families), 'externals' => array_keys($externals)];
    }

    public function apply(array $plan, bool $noDeps, bool $updateDeps, callable $progress): array
    {
        $this->developmentOnly();
        if ($plan['blocked']) throw new \RuntimeException('Piano bloccato: nessuna riscrittura autorizzabile.');
        if (!$plan['operations']) return ['status' => 'unchanged', 'migration_state' => $plan['remaining_after_plan'] ? 'partial' : 'configured', 'remaining' => $plan['remaining_after_plan']];
        return $this->locked(function () use ($plan, $noDeps, $updateDeps, $progress) {
            if ($plan['framework'] !== $this->environment->frameworkFingerprint() || $plan['identity'] !== $this->environment->frameworkIdentity()) throw new \RuntimeException('Package cambiato dopo l’anteprima: nuovo processo/piano necessario.');
            $this->checkOperations($plan['operations']);
            $id = gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));
            $state = $this->states->read();
            $run = ['id' => $id, 'status' => 'preparing', 'direction' => 'apply', 'context' => $plan['context'], 'plan_hash' => $plan['hash'],
                'framework' => $plan['framework'], 'identity' => $plan['identity'], 'groups' => $plan['selected'], 'files' => [], 'processes' => []];
            $this->saveRun($state, $run);
            $stage = 'dependencies';
            try {
                $rows = $plan['requirements'];
                if (!$noDeps) foreach ($this->dependencies->actions($rows, $updateDeps) as $action) {
                    $result = $this->dependencies->execute($action, $rows, $updateDeps, $progress);
                    $run['processes'][] = ['manager' => $action['manager']] + $result; $this->saveRun($state, $run);
                    if ($this->environment->frameworkFingerprint() !== $run['framework'] || $this->environment->frameworkIdentity() !== $run['identity']) throw new \RuntimeException('Framework cambiato: ripetere in un nuovo processo PHP.');
                    if ($result['status'] !== 'FINISHED') throw new \RuntimeException('Dipendenze incomplete: nessun import convertito.');
                    if ($action['manager'] === 'composer' && $this->runner->run([PHP_BINARY, base_path('artisan'), 'package:discover', '--no-interaction'], $progress) !== 0) throw new \RuntimeException('Discovery non completata.');
                }
                $stage = 'revalidation';
                $fresh = $this->plan($plan['context']);
                if ($fresh['blocked']) throw new \RuntimeException('Prerequisiti cambiati: revisionare il nuovo piano.');
                if (array_filter($fresh['requirements'], fn ($r) => $r['status'] !== 'INSTALLED' || ($r['needs_lock_sync'] ?? false))) throw new \RuntimeException('Prerequisiti/dipendenze non pronti: riprendere dopo la loro risoluzione.');
                $approved = array_column($plan['operations'], 'before', 'relative');
                $approvedAfter = []; foreach ($plan['operations'] as $operation) $approvedAfter[$operation['relative']] = isset($operation['content']) ? hash('sha256', $operation['content']) : null;
                foreach ($fresh['operations'] as $operation) if ($operation['relative'] !== 'package.json' && (!array_key_exists($operation['relative'], $approved) || $operation['before'] !== $approved[$operation['relative']] || hash('sha256', $operation['content']) !== $approvedAfter[$operation['relative']])) throw new \RuntimeException('File HOST cambiato dopo l’anteprima.');
                $stage = 'preparation';
                $this->prepare($state, $run, $fresh['operations']);
                $stage = 'application';
                return $this->applyPrepared($state, $run, $progress);
            } catch (\Throwable $error) {
                $run['status'] = 'partial'; $run['error'] = 'operation-incomplete'; $this->saveRun($state, $run);
                return ['id' => $id, 'status' => 'partial', 'message' => 'Operazione sospesa; checkpoint e backup conservati. Riprendere o ripristinare il run. Nessun rollback dei gestori.', 'prepared' => (bool) $run['files'], 'stage' => $stage];
            }
        });
    }

    private function prepare(array &$state, array &$run, array $operations): void
    {
        $this->checkOperations($operations);
        $operations = array_values(array_filter($operations, fn ($op) => $op['status'] !== 'UNCHANGED'));
        $backup = $this->files->backup(array_column($operations, 'relative'));
        foreach ($operations as $operation) {
            $relative = $operation['relative']; $payload = $backup.'/prepared/'.$relative.'.after';
            $result = $this->files->apply([$this->files->operation($payload, $operation['content'], 'Payload privato recuperabile LEGACY.')])[0];
            if ($result['status'] === 'BLOCKED' || !chmod($this->files->path($payload), 0600)) throw new \RuntimeException('Preparazione privata fallita.');
            $run['files'][$relative] = ['before' => $operation['before'], 'after' => hash('sha256', $operation['content']),
                'backup' => $operation['before'] === null ? null : $backup.'/'.$relative.'.bak', 'payload' => $payload, 'status' => 'pending',
                'owned_helper' => str_ends_with($relative, 'myvue.vite.mjs')];
        }
        $run['status'] = 'in_progress'; $this->saveRun($state, $run);
    }
    private function applyPrepared(array &$state, array &$run, callable $progress): array
    {
        // Preflight di tutti i file prima della prima modifica (anche dopo un’interruzione).
        foreach ($run['files'] as $relative => $file) {
            $current = $this->hash($relative);
            if ($current !== $file['before'] && $current !== $file['after']) throw new \RuntimeException('Modifica HOST concorrente: file preservato.');
            if (hash_file('sha256', $this->files->path($file['payload'])) !== $file['after']) throw new \RuntimeException('Payload non coerente.');
        }
        foreach ($run['files'] as $relative => &$file) {
            if ($this->hash($relative) !== $file['after']) {
                $operation = $this->files->operation($relative, file_get_contents($this->files->path($file['payload'])), 'Import/frontend LEGACY approvato.');
                if ($operation['before'] !== $file['before']) throw new \RuntimeException('Hash HOST cambiato prima della scrittura.');
                $result = $this->files->apply([$operation])[0];
                if ($result['status'] === 'BLOCKED') throw new \RuntimeException('Scrittura sospesa dal controllo CAS.');
            }
            $file['status'] = 'applied';
            if ($file['owned_helper']) $state['hashes'][$relative] = $file['after'];
            $this->saveRun($state, $run); $progress('LEGACY: file approvato applicato/checkpoint salvato.');
        } unset($file);
        $report = $this->installer->legacyPlan($run['context']['roots'], $run['context']['aliases'], $run['context']['modules']);
        $run['remaining'] = $this->remaining($report);
        if ($run['context']['build'] ?? false) {
            $run['status'] = 'building'; $this->saveRun($state, $run);
            $code = $this->runner->run(['npm', '--ignore-scripts', 'run', 'build'], $progress);
            $run['processes'][] = ['command' => 'build', 'code' => $code];
            if ($code !== 0) { $run['status'] = 'partial'; $this->saveRun($state, $run); return ['id' => $run['id'], 'status' => 'partial', 'stage' => 'build', 'message' => 'Sorgenti applicati, build non completata: ripresa disponibile.']; }
        }
        $run['status'] = 'completed';
        $run['migration_state'] = $run['remaining'] ? 'partial' : 'configured'; $this->saveRun($state, $run);
        return ['id' => $run['id'], 'status' => $run['status'], 'migration_state' => $run['migration_state'], 'remaining' => $run['remaining']];
    }

    /** Recupera anche la scrittura terminata prima dell’ultimo checkpoint, senza ripeterla. */
    public function resume(string $id, callable $progress): array
    {
        $this->developmentOnly();
        $previous = $this->run($this->states->read(), $id);
        if (($previous['direction'] ?? 'apply') === 'restore') return $this->restore($id, $progress);
        return $this->locked(function () use ($id, $progress) {
            $state = $this->states->read(); $run = $this->run($state, $id);
            if ($run['status'] === 'completed') {
                foreach ($run['files'] as $relative => $file) if ($this->hash($relative) !== $file['after']) throw new \RuntimeException('Run completato ma sorgenti successivamente cambiati: nuovo piano necessario.');
                return ['id' => $id, 'status' => 'unchanged', 'migration_state' => $run['migration_state']];
            }
            if ($run['status'] === 'restored') throw new \RuntimeException('Run ripristinato: creare un nuovo piano.');
            if ($run['framework'] !== $this->environment->frameworkFingerprint() || $run['identity'] !== $this->environment->frameworkIdentity()) throw new \RuntimeException('Versione Package cambiata: nuovo piano necessario.');
            if (!$run['files']) throw new \RuntimeException('Interruzione prima della preparazione: ripetere --legacy-apply con lo stesso profilo.');
            try { return $this->applyPrepared($state, $run, $progress); }
            catch (\Throwable) { $run['status'] = 'partial'; $this->saveRun($state, $run); return ['id' => $id, 'status' => 'partial', 'message' => 'Ripresa sospesa: hash/payload da verificare. Nessuna sovrascrittura dei lavori HOST.']; }
        });
    }
    public function recoveryPlan(string $id): array
    {
        $run = $this->run($this->states->read(), $id);
        return ['id' => $id, 'status' => $run['status'], 'files' => array_map(fn ($relative, $file) => ['relative' => $relative, 'before' => $file['before'], 'after' => $file['after'], 'current' => $this->hash($relative)], array_keys($run['files']), array_values($run['files'])),
            'notice' => 'Ripristino dei sorgenti soltanto; dipendenze installate non annullate, nuovi file generati conservati inattivi.'];
    }
    public function restore(string $id, callable $progress): array
    {
        $this->developmentOnly();
        return $this->locked(function () use ($id, $progress) {
            $state = $this->states->read(); $run = $this->run($state, $id); $operations = []; $retained = [];
            if ($run['status'] === 'restored') return ['id' => $id, 'status' => 'unchanged', 'message' => 'Run già ripristinato; modifiche successive non toccate.'];
            // Nessun ripristino parziale se già nel preflight esiste un conflitto.
            foreach ($run['files'] as $relative => $file) {
                if (!in_array($this->hash($relative), [$file['before'], $file['after']], true)) throw new \RuntimeException('File HOST modificato dopo il run: ripristino bloccato.');
                if ($file['before'] === null || $relative === 'package.json') { $retained[] = $relative; continue; }
                $backup = $this->files->path($file['backup']);
                if (!is_file($backup) || hash_file('sha256', $backup) !== $file['before']) throw new \RuntimeException('Backup non disponibile o incoerente.');
                $operations[] = $this->files->operation($relative, file_get_contents($backup), 'Ripristino LEGACY esplicitamente autorizzato.');
            }
            $run['direction'] = 'restore'; $run['status'] = 'restoring'; $this->saveRun($state, $run);
            foreach (array_reverse($operations) as $operation) {
                $result = $this->files->apply([$operation])[0];
                if ($result['status'] === 'BLOCKED') { $run['status'] = 'partial'; $this->saveRun($state, $run); return ['id' => $id, 'status' => 'partial', 'message' => 'Ripristino interrotto dal CAS; checkpoint conservati.']; }
                $run['files'][$operation['relative']]['status'] = 'restored'; $this->saveRun($state, $run);
            }
            $run['status'] = 'restored'; $run['retained_generated_files'] = $retained; $this->saveRun($state, $run);
            return ['id' => $id, 'status' => 'restored', 'retained' => $retained, 'dependencies' => 'not_rolled_back'];
        });
    }
    private function checkOperations(array $operations): void
    {
        foreach ($operations as $operation) if ($operation['status'] === 'BLOCKED' || !array_key_exists('before', $operation) || $this->hash($operation['relative']) !== $operation['before']) throw new \RuntimeException('Piano/file cambiato: ripetere l’anteprima.');
    }
    private function hash(string $relative): ?string { $path = $this->files->path($relative); return is_file($path) ? hash_file('sha256', $path) : null; }
    private function saveRun(array &$state, array $run): void
    {
        $state['legacy']['schema'] = 1; $state['legacy']['last'] = $run['id']; $state['legacy']['runs'][$run['id']] = $run;
        $this->states->save($state); // Non acquisire proprietà dei sorgenti HOST tramite checkpoint template.
    }
    private function run(array $state, string $id): array
    {
        if (!preg_match('/^[0-9]{8}-[0-9]{6}-[a-f0-9]{8}$/D', $id) || !isset($state['legacy']['runs'][$id])) throw new \InvalidArgumentException('Run LEGACY non trovato.');
        return $state['legacy']['runs'][$id];
    }
    private function developmentOnly(): void
    {
        if (!in_array(config('app.env'), ['local', 'testing', 'development'], true)) throw new \RuntimeException('Beta LEGACY modificante consentita solo in local/testing/development.');
    }
    private function locked(callable $action): array
    {
        $path = $this->files->path('storage/app/myvue-framework/installer/run.lock');
        if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0700, true) && !is_dir(dirname($path))) throw new \RuntimeException('Directory installer non scrivibile.');
        $lock = fopen($path, 'c');
        try { if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) throw new \RuntimeException('Altra integrazione in corso.'); return $action(); }
        finally { if (is_resource($lock)) { flock($lock, LOCK_UN); fclose($lock); } }
    }
}
