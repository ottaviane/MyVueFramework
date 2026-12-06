<?php
/**
 * File: src/Services/Installer/DependencyManager.php
 * Versione componente: 0.1.1
 * Aggiornamento: 2026-12-05
 * Scopo: Piano centralizzato, backup e installazione mirata delle dipendenze autorizzate.
 * Nessun aggiornamento del framework o update globale; versioni effettive rilette dai metadati su disco.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */
namespace MyVueFramework\Services\Installer;

class DependencyManager
{
    public function __construct(private DependencyCatalog $catalog, private EnvironmentInspector $environment, private SafeFileWriter $files, private ProcessRunner $runner) {}

    public function inspect(array $modules, bool $frontend): array
    {
        $data = $this->catalog->all(); $composer = $this->environment->json('composer.json');
        $rows = []; $npm = []; $npmLock = []; $manifestValid = true; $invalidManifest = 'package.json';
        if ($frontend) {
            try { $npm = $this->environment->json('package.json'); $invalidManifest = 'package-lock.json'; $npmLock = $this->environment->json('package-lock.json'); }
            catch (\Throwable) { $manifestValid = false; }
        }
        foreach ($data['composer'] as $name => $entry) {
            if (!array_intersect($modules, $entry['modules'])) continue;
            $declared = $composer['require'][$name] ?? $composer['require-dev'][$name] ?? null;
            $version = $this->environment->backendVersion($name);
            $entry['section'] = isset($composer['require'][$name]) ? 'require' : (isset($composer['require-dev'][$name]) ? 'require-dev' : 'require');
            $rows[] = $this->entry('composer', $name, $entry, $version, $declared);
        }
        if (!$manifestValid) $rows[] = ['manager' => 'system', 'name' => $invalidManifest, 'constraint' => 'JSON valido', 'modules' => $modules, 'status' => 'INCOMPATIBLE', 'declared' => null];
        foreach ($this->catalog->npm($frontend && $manifestValid, $modules) as $name => $entry) {
            $entry['modules'] ??= $modules;
            $version = $this->environment->npmVersion($name);
            $row = $this->entry('npm', $name, $entry, $version, $this->environment->declaredNpm($npm, $name));
            $lockedVersion = $npmLock['packages']['node_modules/'.$name]['version'] ?? $npmLock['dependencies'][$name]['version'] ?? null;
            $root = $npmLock['packages'][''] ?? null;
            $rootDeclared = is_array($root) ? $this->environment->declaredNpm($root, $name) : $row['declared'];
            $row['needs_lock_sync'] = !$lockedVersion || $lockedVersion !== $version || $rootDeclared !== $row['declared'];
            $rows[] = $row;
        }
        foreach ($data['extensions'] as $name => $entry) {
            if (in_array($name, $data['platform_extensions'], true)) $entry['modules'] = array_values(array_unique(array_merge($entry['modules'], $modules)));
            if (!array_intersect($modules, $entry['modules'])) continue;
            $rows[] = ['manager' => 'system', 'name' => 'ext-'.$name, 'constraint' => '', 'modules' => $entry['modules'], 'status' => extension_loaded($name) ? 'INSTALLED' : 'ABSENT', 'declared' => null];
        }
        foreach ($data['platform_extensions'] as $name) {
            if (isset($data['extensions'][$name])) continue;
            $rows[] = ['manager' => 'system', 'name' => 'ext-'.$name, 'constraint' => '', 'modules' => $modules, 'status' => extension_loaded($name) ? 'INSTALLED' : 'ABSENT', 'declared' => null];
        }
        if ($frontend) {
            foreach (['node', 'npm'] as $name) {
                $version = $this->environment->version($name);
                $ok = $version && ($name !== 'node' || $this->catalog->satisfies($version, $data['compatibility']['node']) === true);
                $rows[] = ['manager' => 'system', 'name' => $name, 'constraint' => $name === 'node' ? $data['compatibility']['node'] : '', 'modules' => $modules, 'status' => $ok ? 'INSTALLED' : ($version ? 'INCOMPATIBLE' : 'ABSENT'), 'declared' => null];
            }
        }
        return $rows;
    }

    private function entry(string $manager, string $name, array $entry, ?string $version, ?string $declared): array
    {
        $ok = $version ? $this->catalog->satisfies($version, $entry['version']) : false;
        // Manifest non standard o linea major diversa: richiedono consenso specifico, anche se node_modules è vecchio ma compatibile.
        $hostConflict = false;
        if ($declared !== null) {
            preg_match('/^[\^~]?(\d+)\./', $declared, $host);
            preg_match('/^[\^~]?(\d+)\./', $entry['version'], $wanted);
            $hostConflict = !$host || !$wanted || $this->catalog->satisfies($host[1].'.999.999', $entry['version']) !== true;
        }
        $status = $hostConflict ? 'INCOMPATIBLE' : ($version ? ($ok === true ? 'INSTALLED' : 'INCOMPATIBLE') : ($declared ? 'DECLARED_NOT_INSTALLED' : 'ABSENT'));
        return ['manager' => $manager, 'name' => $name, 'constraint' => $entry['version'], 'modules' => $entry['modules'], 'status' => $status, 'declared' => $declared, 'version' => $version, 'section' => $entry['section'] ?? 'require', 'needs_declaration' => $manager === 'npm' && $declared === null];
    }

    /** Nessuna scrittura: argv esatti del piano, con conflitti HOST separati. */
    public function actions(array $rows, bool $updates): array
    {
        $lock = $this->environment->json('composer.lock');
        $locked = array_column(array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []), 'name');
        $composer = []; $install = false; $npm = false; $actions = [];
        foreach ($rows as $row) {
            if ($row['manager'] === 'system' || ($row['status'] === 'INSTALLED' && !($row['needs_declaration'] ?? false) && !($row['needs_lock_sync'] ?? false))) continue;
            if ($row['status'] === 'INCOMPATIBLE' && !$updates) continue;
            if ($row['manager'] === 'composer') {
                if ($row['status'] === 'DECLARED_NOT_INSTALLED' && in_array($row['name'], $locked, true)) $install = true;
                else $composer[$row['section']][] = $row['name'].':'.$row['constraint'];
            } else $npm = true;
        }
        $safe = ['--no-scripts', '--no-plugins', '--no-interaction', '--no-ansi', '--prefer-dist'];
        if ($install && is_file(base_path('composer.lock'))) $actions[] = ['manager' => 'composer', 'argv' => array_merge(['composer', 'install'], $safe)];
        foreach ($composer as $section => $targets) $actions[] = ['manager' => 'composer', 'argv' => array_merge(['composer', 'require'], $targets, $section === 'require-dev' ? ['--dev'] : [], $safe)];
        // Senza lock non è possibile garantire un aggiornamento limitato ai target.
        if (!is_file(base_path('composer.lock'))) $actions = array_values(array_filter($actions, fn ($action) => $action['manager'] !== 'composer'));
        if ($npm) $actions[] = ['manager' => 'npm', 'argv' => ['npm', 'install', '--ignore-scripts', '--no-audit', '--no-fund']];
        return $actions;
    }

    public function execute(array $action, array $rows, bool $updates, callable $progress): array
    {
        $manager = $action['manager'];
        if ($manager === 'composer' && !$this->environment->version('composer')) return ['status' => 'BLOCKED', 'code' => null];
        if ($manager === 'npm') foreach ($rows as $row) {
            if ($row['manager'] === 'system' && in_array($row['name'], ['node', 'npm', 'package.json', 'package-lock.json'], true) && $row['status'] !== 'INSTALLED') return ['status' => 'BLOCKED', 'code' => null];
        }
        // Un Composer install/require non deve allineare implicitamente un framework diverso dal codice caricato.
        if ($manager === 'composer') {
            $installed = $this->environment->composerRecord('myvue/framework');
            $lock = $this->environment->json('composer.lock'); $matched = false;
            foreach (array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []) as $package) {
                if (($package['name'] ?? '') !== 'myvue/framework') continue;
                $matched = true;
                foreach (['version', 'source', 'dist'] as $key) {
                    $locked = $key === 'version' ? ($package[$key] ?? null) : ($package[$key]['reference'] ?? null);
                    $current = $key === 'version' ? ($installed[$key] ?? null) : ($installed[$key]['reference'] ?? null);
                    if ($locked !== $current) return ['status' => 'RESTART_REQUIRED', 'code' => null];
                }
            }
            if (!$matched) return ['status' => 'BLOCKED', 'code' => null];
        }
        $backup = $this->files->backup($manager === 'composer' ? ['composer.json', 'composer.lock'] : ['package.json', 'package-lock.json']);
        $fingerprint = $this->environment->frameworkFingerprint();
        $identity = $this->environment->frameworkIdentity();
        if ($manager === 'npm') {
            $package = $this->environment->json('package.json');
            if (!$package) $package = ['private' => true, 'type' => 'module', 'scripts' => ['dev' => 'vite', 'build' => 'vite build']];
            foreach ($rows as $row) {
                if ($row['manager'] !== 'npm' || ($row['status'] === 'INCOMPATIBLE' && !$updates)) continue;
                if ($row['declared'] === null || $row['status'] === 'INCOMPATIBLE') {
                    $section = $row['section'];
                    foreach (['dependencies', 'devDependencies', 'optionalDependencies', 'peerDependencies'] as $existing) if (isset($package[$existing][$row['name']])) { $section = $existing; break; }
                    $package[$section][$row['name']] = $row['constraint'];
                }
            }
            $result = $this->files->apply([$this->files->operation('package.json', json_encode($package, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n", 'Dipendenze frontend autorizzate; preserva scripts HOST.')])[0];
            if ($result['status'] === 'BLOCKED') return ['status' => 'BLOCKED', 'code' => null, 'backup' => $backup];
        }
        $code = $this->runner->run($action['argv'], $progress);
        $changed = $fingerprint !== $this->environment->frameworkFingerprint() || $identity !== $this->environment->frameworkIdentity();
        return ['status' => $changed ? 'RESTART_REQUIRED' : ($code === 0 ? 'FINISHED' : 'FAILED'), 'code' => $code, 'backup' => $backup];
    }
}
