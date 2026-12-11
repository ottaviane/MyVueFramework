<?php
/** File: src/Administration/AdministrativePrivileges.php — 0.1.0 — 2026-12-07.
 * Delega ADMIN dal catalogo moduli, persistita esclusivamente in MyConfig.
 * DEVELOPER sempre autorizzato nel framework; nessun Gate::before o bypass HOST.
 */
namespace MyVueFramework\Administration;

use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Config\MyConfigService;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Services\Installer\DependencyCatalog;

final class AdministrativePrivileges
{
    private ?array $entries = null;

    public function catalog(): array
    {
        if ($this->entries !== null) return $this->entries;
        $entries = [];
        foreach (app(DependencyCatalog::class)->modules() as $module => $definition) {
            foreach ($definition['administrative_capabilities'] ?? [] as $id => $entry) {
                if (!preg_match('/\A[a-z][a-z0-9_]*\z/D', $id) || isset($entries[$id])) {
                    throw new \LogicException('Prerogativa amministrativa duplicata o non valida.');
                }
                if (!is_string($entry['title'] ?? null) || !is_bool($entry['delegable'] ?? false) || !is_bool($entry['default'] ?? false)) throw new \LogicException('Metadati della prerogativa non validi.');
                $entries[$id] = $entry + ['id' => $id, 'module' => $module, 'category' => 'Sistema',
                    'delegable' => false, 'default' => false, 'description' => '', 'requires' => [],
                    'development_only' => false, 'restriction' => ''];
            }
        }
        return $this->entries = $entries;
    }

    public function allowed(?Authenticatable $user, string $id): bool
    {
        $entry = $this->catalog()[$id] ?? null;
        if (!$entry) return false;
        if ($entry['development_only'] && !app()->environment(['local','development','testing'])) return false;
        if (array_diff($entry['requires'], app(DependencyCatalog::class)->active())) return false;
        $groups = app(GroupsService::class);
        if ($groups->isDeveloper($user)) return true;
        if (!$entry['delegable'] || !$groups->isAdmin($user)) return false;
        try {
            $config = app(MyConfigService::class);
            $snapshot = $config->snapshot(false);
            // Cataloghi precedenti non autorizzano nuove deleghe per presunzione.
            return $snapshot['status'] === 'ready' && !$snapshot['catalogMismatch']
                && $config->get('administration.admin.'.$id) === true;
        } catch (\Throwable) { return false; }
    }

    public function authorize(?Authenticatable $user, string $id): void
    {
        abort_unless($this->allowed($user, $id), 403, 'Prerogativa amministrativa non disponibile.');
    }

    public function configCapability(string $key): string
    {
        return match (true) {
            str_starts_with($key, 'theme.') => 'themes',
            str_starts_with($key, 'session.') => 'sessions',
            str_starts_with($key, 'mail.') => 'smtp',
            str_starts_with($key, 'auth.') => 'authentication',
            default => 'configuration_operational',
        };
    }

    public function configAllowed(?Authenticatable $user, array $definition): bool
    {
        if (app(GroupsService::class)->isDeveloper($user)) return true;
        if (($definition['administration']['write'] ?? 'developer') === 'developer') return false;
        return $this->allowed($user, $this->configCapability($definition['key']));
    }

    public function matrix(?Authenticatable $user): array
    {
        $this->authorize($user, 'admin_privileges');
        $config = app(MyConfigService::class);
        $snapshot = $config->snapshot(false);
        return ['revision' => $snapshot['revision'], 'ready' => $snapshot['status'] === 'ready' && !$snapshot['catalogMismatch'],
            'rows' => array_values(array_map(function ($entry) use ($config) {
                $key = $entry['delegable'] ? 'administration.admin.'.$entry['id'] : null;
                $description = $key ? $config->describe($key) : null;
                return array_replace($entry, ['key'=>$key, 'value'=>$description['value'] ?? false,
                    'default'=>$description['baseline'] ?? false, 'source'=>$description['source'] ?? 'reserved', 'developer'=>true]);
            }, $this->catalog()))];
    }

    /** Definizioni private derivate dal medesimo catalogo; nessun default duplicato. */
    public function configDefinitions(): array
    {
        $result = [];
        foreach ($this->catalog() as $id => $entry) {
            if (!$entry['delegable']) continue;
            $result[] = ['key' => 'administration.admin.'.$id, 'category' => 'Prerogative ADMIN',
                'title' => $entry['title'], 'description' => $entry['description'], 'tooltip' => 'Consente ad ADMIN questa operazione; DEVELOPER resta sempre autorizzato.',
                'default' => $entry['default'], 'type' => 'boolean', 'nullable' => false, 'unit' => null,
                'admin_writable' => true, 'user_overridable' => false, 'instance_overridable' => false,
                'temporary_overridable' => false, 'security' => true, 'sensitive' => false,
                'frontend_visibility' => 'public', 'depends_on' => [], 'rules' => [],
                'apply_mode' => 'prossima richiesta; autorizzazioni verificate lato backend',
                'origin' => 'catalogo moduli: '.$entry['module'],
                'administration' => ['read' => 'developer', 'write' => 'developer', 'dashboard' => 'developer', 'sensitive' => false]];
        }
        return $result;
    }
}
