<?php
/**
 * File: src/Services/Installer/IntegrationState.php
 * Versione componente: 0.2.1
 * Aggiornamento: 2026-12-05
 * Scopo: Selezione persistente e checkpoint dei soli risultati reali, anche parziali.
 * Schema 2 compatibile con schema 1; nessuna credenziale, output di processo o configurazione HOST serializzata.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */
namespace MyVueFramework\Services\Installer;

class IntegrationState
{
    public function __construct(private EnvironmentInspector $environment, private SafeFileWriter $files, private DependencyCatalog $catalog, private FrontendIntegrator $frontend) {}

    public function read(): array { return $this->environment->json(EnvironmentInspector::STATE); }

    public function selection(): array
    {
        $state = $this->read();
        return array_values(array_unique(array_merge($state['modules'] ?? [], $this->catalog->active())));
    }

    public function save(array $state): void
    {
        $state['schema'] = 2; $state['target'] = $this->catalog->all()['target'];
        $state['updated_at'] = gmdate('c');
        $operation = $this->files->operation(EnvironmentInspector::STATE, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n", 'Checkpoint integrazione anche parziale.');
        $result = $this->files->apply([$operation])[0];
        if ($result['status'] === 'BLOCKED') throw new \RuntimeException('Checkpoint non salvabile: interrompere e verificare permessi/stato installer.');
    }

    public function begin(array $selection, bool $frontend, array $paths, bool $migrations, array $host = []): array
    {
        $state = $this->read();
        $state['modules'] = array_values(array_unique(array_merge($state['modules'] ?? [], $selection)));
        $state['frontend'] = $frontend; $state['paths'] = $paths;
        if ($host) $state['host'] = $host;
        $state['publish_migrations'] = $migrations || ($state['publish_migrations'] ?? false);
        $state['phase'] = 'in_progress'; $state['operations'] = []; $state['processes'] = [];
        $this->save($state);
        return $state;
    }

    public function checkpoint(array &$state, array $result): void
    {
        $relative = $result['relative'];
        $state['operations'][$relative] = $result['status'];
        if ($result['status'] !== 'BLOCKED' && !($result['preserved'] ?? false) && isset($result['content'])) {
            $path = $this->files->path($relative);
            if (is_file($path) && hash_file('sha256', $path) === hash('sha256', $result['content'])) $state['hashes'][$relative] = hash_file('sha256', $path);
        }
        $this->save($state);
    }

    /** Osservazione condivisa da status/doctor. La presenza di una dipendenza non prova la selezione. */
    public function features(array $dependencies): array
    {
        $state = $this->read(); $selection = $this->catalog->expand($this->selection()); $rows = []; $reasons = [];
        $frontConfigured = false;
        if (($state['frontend'] ?? false) && isset($state['paths']['vite'], $state['paths']['css'])) {
            try {
                $alias = $this->frontend->aliasState($this->files->path($state['paths']['vite']));
                $scan = $this->frontend->tailwindState($this->files->path($state['paths']['css']), $this->environment->packageInfo()['path'].'/resources/js');
                $frontConfigured = in_array($alias, ['managed', 'existing'], true) && $scan === 'existing';
            } catch (\Throwable) {}
        }
        foreach ($this->catalog->modules() as $name => $module) {
            $selected = in_array($name, $selection, true);
            $deps = !array_filter($dependencies, fn ($entry) => in_array($name, $entry['modules'], true) && $entry['status'] !== 'INSTALLED' && (!$module['config'] || $entry['manager'] === 'composer' || ($entry['manager'] === 'system' && str_starts_with($entry['name'], 'ext-'))));
            if (!$module['config'] && $selected && !($state['frontend'] ?? false)) $deps = false;
            $configured = $module['config']
                ? ((bool) config('myvue-framework.'.$module['config'], false) || (($state['features'][$name]['configured'] ?? false) && is_file(config_path('myvue-framework.php')) && is_file(config_path('myvue-modules.php'))))
                : ($selected && $frontConfigured);
            $active = $module['config'] ? (bool) config('myvue-framework.'.$module['config'], false) : ($selected && $configured && $deps);
            $blocked = $selected && (!$deps || (!$active && ($state['features'][$name]['blocked'] ?? false)));
            $causes = [];
            if ($selected && !$deps) {
                foreach ($dependencies as $entry) {
                    if (in_array($name, $entry['modules'], true) && $entry['status'] !== 'INSTALLED'
                        && (!$module['config'] || $entry['manager'] === 'composer' || ($entry['manager'] === 'system' && str_starts_with($entry['name'], 'ext-')))) {
                        $causes[] = $entry['manager'].' '.$entry['name'].' '.$entry['constraint'].' ['.$entry['status'].']';
                    }
                }
                if (!$module['config'] && !($state['frontend'] ?? false)) $causes[] = 'Integrazione frontend non selezionata';
            }
            if ($selected && ($prerequisites = $this->catalog->prerequisites($name))) {
                $blocked = true; $causes = array_merge($causes, $prerequisites);
            }
            if ($selected && !$active && !$causes) $causes[] = 'Modulo non attivo/predisposto';
            if ($causes) $reasons[$name] = implode('; ', array_unique($causes));
            $rows[$name] = compact('selected', 'deps', 'configured', 'active', 'blocked') + [
                'status' => !$module['available'] ? 'NON DISPONIBILE' : (!$selected ? 'NON SELEZIONATO' : ($blocked ? 'BLOCCATO' : ($active ? ($module['config'] ? 'ATTIVO' : 'PREDISPOSTO FRONTEND') : 'SELEZIONATO / DA CONFIGURARE'))),
            ];
        }
        $blocks = $this->catalog->blocked($selection, $reasons);
        foreach ($blocks as $name => $reason) {
            // Il flag attivo resta osservabile anche se il modulo è inutilizzabile.
            if ($rows[$name]['blocked'] || array_intersect($this->catalog->modules()[$name]['requires'], array_keys($blocks))) {
                $rows[$name]['blocked'] = true;
                $rows[$name]['status'] = 'BLOCCATO';
            }
            $rows[$name]['reason'] = $reason;
        }
        foreach ($rows as &$row) $row['usable'] = $row['selected'] && $row['active'] && !$row['blocked'];
        unset($row);
        return $rows;
    }
}
