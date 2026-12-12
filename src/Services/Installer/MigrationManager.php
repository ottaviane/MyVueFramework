<?php
/**
 * File: src/Services/Installer/MigrationManager.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-11
 * Scopo: Analisi DB in sola lettura e argv limitati alle migration originali del framework.
 * Pubblicazione distinta dall’esecuzione; autorizzazione separata obbligatoria. Nessuna migration HOST generica.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */
namespace MyVueFramework\Services\Installer;

use Illuminate\Support\Facades\DB;

class MigrationManager
{
    public function __construct(private DependencyCatalog $catalog, private SafeFileWriter $files) {}

    public function pending(array $modules, bool $publishing, ?array $migrationMap = null): array
    {
        $paths = [];
        foreach ($migrationMap ?? $this->catalog->all()['migrations'] as $module => $names) {
            if (!in_array($module, $modules, true)) continue;
            foreach ($names as $name) {
                $relative = 'database/migrations/'.$name.'.php';
                $host = $this->files->path($relative); $source = dirname(__DIR__, 3).'/'.$relative;
                if (!is_file($host) && !$publishing) continue;
                if (is_file($host) && hash_file('sha256', $host) !== hash_file('sha256', $source)) throw new \RuntimeException('Migration HOST modificata: esecuzione automatica sospesa.');
                $paths[$name] = $relative;
            }
        }
        if (!$paths) return [];
        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite') {
            $database = $connection->getConfig('database');
            if (!is_string($database) || $database === ':memory:' || !is_file($database)) throw new \RuntimeException('Database SQLite persistente non disponibile: predisporlo manualmente.');
        }
        $repository = app('migration.repository');
        $ran = $repository->repositoryExists() ? $repository->getRan() : [];
        return array_values(array_diff_key($paths, array_fill_keys($ran, true)));
    }

    public function arguments(array $modules, ?array $migrationMap = null): array
    {
        $paths = $this->pending($modules, false, $migrationMap);
        if (!$paths) return [];
        $disabledSchema = $this->files->path('storage/app/myvue-framework/installer/no-schema-dump');
        if (file_exists($disabledSchema)) throw new \RuntimeException('Percorso di esclusione schema occupato: esecuzione sospesa.');
        return array_merge([PHP_BINARY, base_path('artisan'), 'migrate', '--force', '--no-interaction', '--schema-path='.$disabledSchema], array_map(fn ($path) => '--path='.$path, $paths));
    }
}
