<?php
/**
 * File: src/Services/Installer/EnvironmentInspector.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-03
 * Scopo: Lettura dell’ambiente HOST, versioni, percorsi e disponibilità; nessuna modifica o package manager.
 * Node/NPM interrogati solo con --version e timeout. Nessuna ipotesi su Apache, PHP-FPM, Vite o artisan serve.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Services\Installer;

use Composer\InstalledVersions;
use Composer\Autoload\ClassLoader;
use Symfony\Component\Process\Process;

class EnvironmentInspector
{
    public const STATE = 'storage/app/myvue-framework/installer/integration.json';

    public function __construct(private SafeFileWriter $files, private DependencyCatalog $catalog) {}

    public function json(string $relative): array
    {
        $path = $this->files->path($relative);
        if (!is_file($path)) return [];
        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) throw new \RuntimeException('Oggetto JSON atteso in '.$relative);
        return $data;
    }

    public function paths(?string $vite = null, ?string $css = null): array
    {
        if (!$vite) {
            $matches = array_values(array_filter(['vite.config.js', 'vite.config.mjs', 'vite.config.ts', 'vite.config.mts', 'vite.config.cjs', 'vite.config.cts'], fn ($name) => is_file(base_path($name))));
            if (count($matches) > 1) throw new \RuntimeException('Più configurazioni Vite: specificare --vite.');
            $vite = $matches[0] ?? 'vite.config.js';
        }
        $css ??= 'resources/css/app.css';
        $this->files->path($vite); $this->files->path($css);
        return compact('vite', 'css');
    }

    public function frontendDetected(): bool
    {
        return is_file(base_path('package.json')) && (is_dir(resource_path('js')) || is_dir(resource_path('css')));
    }

    public function version(string $binary): ?string
    {
        try {
            $process = new Process([$binary, '--version'], base_path(), ['npm_config_logs_max' => '0', 'npm_config_update_notifier' => 'false', 'npm_config_audit' => 'false', 'npm_config_fund' => 'false']); $process->setTimeout(8); $process->run();
            return $process->isSuccessful() && preg_match('/(?<!\d)(\d+\.\d+\.\d+)/', $process->getOutput(), $m) ? $m[1] : null;
        } catch (\Throwable) { return null; }
    }

    public function composerVersion(string $package): ?string
    {
        $record = $this->composerRecord($package);
        if ($record !== null) return $record['version'] ?? null;
        // Se installed.json è presente, l'assenza del record è reale (non usare cache PHP).
        foreach ($this->packageCandidates() as $candidate) if (is_file(dirname($candidate, 2).'/composer/installed.json')) return null;
        try {
            return InstalledVersions::isInstalled($package) ? (InstalledVersions::getPrettyVersion($package) ?? InstalledVersions::getVersion($package)) : null;
        } catch (\Throwable) { return null; }
    }

    public function composerRecord(string $package): ?array
    {
        foreach ($this->packageCandidates() as $candidate) {
            $file = dirname($candidate, 2).'/composer/installed.json';
            if (!is_file($file)) continue;
            $data = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            foreach ($data['packages'] ?? $data as $entry) {
                if (($entry['name'] ?? null) !== $package) continue;
                $path = $entry['install-path'] ?? '../'.$package;
                $absolute = str_starts_with($path, '/') || preg_match('~^[A-Za-z]:[\\\\/]~', $path);
                if (($entry['type'] ?? '') !== 'metapackage' && !is_dir($absolute ? $path : dirname($file).'/'.$path)) return null;
                return $entry;
            }
            return null;
        }
        return null;
    }

    public function frameworkIdentity(): string
    {
        $record = $this->composerRecord('myvue/framework');
        return hash('sha256', json_encode([$record['version'] ?? null, $record['source']['reference'] ?? null, $record['dist']['reference'] ?? null, $record['install-path'] ?? null], JSON_THROW_ON_ERROR));
    }

    /** Impronta dei sorgenti e del lock per rilevare sostituzioni del framework durante Composer. */
    public function frameworkFingerprint(): string
    {
        $root = dirname(__DIR__, 3); $hashes = [];
        foreach (['src', 'config', 'routes', 'resources', 'database'] as $directory) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/'.$directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->isFile()) $hashes[$file->getPathname()] = hash_file('sha256', $file->getPathname());
            }
        }
        foreach (['composer.json', 'config/myvue-dependencies.php'] as $name) $hashes[$name] = hash_file('sha256', $root.'/'.$name);
        ksort($hashes);
        return hash('sha256', json_encode($hashes, JSON_THROW_ON_ERROR));
    }

    public function npmVersion(string $name): ?string
    {
        $path = base_path('node_modules/'.$name.'/package.json');
        if (!is_file($path)) return null;
        $data = json_decode(file_get_contents($path), true);
        return is_string($data['version'] ?? null) ? $data['version'] : null;
    }

    public function declaredNpm(array $package, string $name): ?string
    {
        foreach (['dependencies', 'devDependencies', 'optionalDependencies', 'peerDependencies'] as $section) {
            if (isset($package[$section][$name])) return (string) $package[$section][$name];
        }
        return null;
    }

    public function packageInfo(): array
    {
        $source = dirname(__DIR__, 3);
        $install = null;
        try { $install = InstalledVersions::getInstallPath('myvue/framework'); } catch (\Throwable) {}
        $candidates = $this->packageCandidates();
        if (!is_string($install) || $install === '') {
            $install = null;
            foreach ($candidates as $candidate) {
                if (is_dir($candidate) && realpath($candidate) === realpath($source)) {
                    $install = $candidate;
                    break;
                }
            }
            // Il codice caricato è un riferimento certo anche senza metadata Composer.
            $install ??= $source;
        }
        $linked = is_link($install);
        foreach ($candidates as $candidate) {
            if (is_link($candidate) && realpath($candidate) === realpath($install)) {
                $linked = true;
                break;
            }
        }
        return [
            'installed' => $this->composerVersion('myvue/framework') ?? 'non determinabile',
            'target' => $this->catalog->all()['target'],
            'path' => realpath($source) ?: $source,
            'install_path' => $install,
            'mode' => $linked ? 'symlink Composer/path' : (is_dir($install) ? 'directory del pacchetto (symlink non rilevato)' : 'percorso Composer non rilevato'),
        ];
    }

    /** Fallback senza helper vendor: loader effettivi, override Composer e vendor-dir HOST. */
    private function packageCandidates(): array
    {
        $directories = [];
        if (class_exists(ClassLoader::class)) {
            $directories = array_keys(ClassLoader::getRegisteredLoaders());
        }
        $composerFile = base_path('composer.json');
        $composer = is_file($composerFile) ? json_decode(file_get_contents($composerFile), true) : [];
        $override = getenv('COMPOSER_VENDOR_DIR');
        $configured = is_string($override) && $override !== '' ? $override : ($composer['config']['vendor-dir'] ?? 'vendor');
        if (is_string($configured) && $configured !== '') {
            $absolute = str_starts_with($configured, '/') || preg_match('~^(?:[A-Za-z]:[\\\\/]|\\\\\\\\)~', $configured);
            array_unshift($directories, $absolute ? $configured : base_path($configured));
        }
        return array_values(array_unique(array_map(
            fn ($directory) => rtrim($directory, '/\\').'/myvue/framework',
            $directories
        )));
    }

    /** Laravel può fornire illuminate/* mediante replace anziché come pacchetti separati. */
    public function backendVersion(string $name): ?string
    {
        $version = $this->composerVersion($name);
        return $version ?? (str_starts_with($name, 'illuminate/') ? $this->composerVersion('laravel/framework') : null);
    }

    public function writable(string $relative): bool
    {
        try { $path = $this->files->path($relative); } catch (\Throwable) { return false; }
        while (!file_exists($path) && dirname($path) !== $path) $path = dirname($path);
        return is_writable($path);
    }
}
