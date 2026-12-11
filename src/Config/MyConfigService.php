<?php
/**
 * File: src/Config/MyConfigService.php
 * Versione componente: 0.4.0 — Aggiornamento: 2026-12-07
 * Unico motore MyConfig: baseline HOST, lettura, policy, batch/reset/import/export, CAS e provenienza.
 * Binding scoped: niente DB in provider/config:cache, nessun accesso a MyDataApp o User imposto.
 * I parametri infrastrutturali non sono chiavi amministrabili. Segreti esclusi dal catalogo.
 */
namespace MyVueFramework\Config;

final class MyConfigService
{
    private ?array $memo = null;
    private array $baseline = [];
    private array $policy;
    private string $fingerprint;

    public function __construct(private ConfigCatalog $catalog, private ConfigRepository $repository)
    {
        $policy = config('myvue-framework.config.policy', []);
        $defaults = config('myvue-framework.config.defaults', []);
        if (!is_array($policy) || !is_array($defaults) || !is_bool(config('myvue-framework.config.enabled', false))) throw new ConfigException('invalid-host-policy', 503);
        $this->policy = array_intersect_key($policy, array_flip(['locked', 'max_session_minutes', 'max_document_kib', 'max_drop_mib', 'request_isolated', 'allow_session_revival']));
        if (!is_array($this->policy['locked'] ?? [])) throw new ConfigException('invalid-host-policy', 503);
        foreach ($this->policy['locked'] ?? [] as $key) if (!is_string($key) || !isset($catalog->all()[$key])) throw new ConfigException('invalid-host-policy', 503);
        foreach ($catalog->all() as $key => $d) {
            $this->baseline[$key] = isset($d['default_from']) ? config($d['default_from']) : $d['default'];
            $host = config('myvue-framework.config.defaults', []);
            if ($key !== 'session.lifetime_minutes' && array_key_exists($key, $host)) $this->baseline[$key] = $host[$key];
        }
        $this->fingerprint = hash('sha256', json_encode([$catalog->fingerprint(), $this->baseline, $this->policy], JSON_THROW_ON_ERROR));
    }

    public function storageReady(): bool
    {
        try {
            $db = \Illuminate\Support\Facades\DB::connection(config('myvue-framework.config.connection'));
            foreach (['myvue_config', 'myvue_config_state', 'myvue_config_audit'] as $table) if (!$db->getSchemaBuilder()->hasTable($table)) return false;
            $stored = $this->repository->read(false);
            return $stored['catalog'] === null || $stored['catalog'] === $this->catalog->fingerprint();
        } catch (\Throwable) { return false; }
    }

    public function catalog(): array { return $this->catalog->all(); }
    public function active(): bool { return config('myvue-framework.config.enabled', false) === true; }
    private function locked(string $key): bool { return in_array($key, $this->policy['locked'] ?? [], true); }
    private function token(int $revision): string { return $this->fingerprint.':'.$revision; }

    public function snapshot(bool $allowCacheWrite = true): array
    {
        if ($this->memo !== null) return $this->memo;
        $snapshot = ['values' => $this->baseline, 'sources' => [], 'overrides' => [], 'revision' => null,
            'status' => 'defaults', 'catalogMismatch' => false, 'storedCatalog' => null, 'invalid' => [], 'obsolete' => [], 'catalog' => $this->catalog->fingerprint()];
        foreach ($this->catalog() as $key => $d) $snapshot['sources'][$key] = $this->locked($key) ? 'host-locked'
            : (isset($d['default_from']) || array_key_exists($key, config('myvue-framework.config.defaults', [])) ? 'host' : 'package');
        if (!$this->active()) return $this->memo = $snapshot;
        try {
            $stored = $this->repository->read($allowCacheWrite);
            $snapshot['storedCatalog'] = $stored['catalog'];
            $snapshot['catalogMismatch'] = $stored['catalog'] !== null && $stored['catalog'] !== $this->catalog->fingerprint();
            $snapshot['status'] = 'ready'; $snapshot['revision'] = $this->token($stored['revision']);
            $snapshot['overrides'] = $stored['overrides'];
            foreach ($stored['overrides'] as $key => $value) {
                if (!isset($this->catalog()[$key])) { $snapshot['obsolete'][] = $key; continue; }
                if ($this->locked($key)) continue;
                try {
                    $this->validateValue($key, $value);
                    $snapshot['values'][$key] = $value; $snapshot['sources'][$key] = 'database';
                } catch (ConfigException) { $snapshot['invalid'][] = $key; }
            }
        } catch (ConfigException $e) { $snapshot['status'] = 'degraded'; }
        return $this->memo = $snapshot;
    }

    public function get(string $key): mixed
    {
        $d = $this->catalog->get($key); $s = $this->snapshot();
        if ($this->active() && $d['security'] && ($s['status'] !== 'ready' || in_array($key, $s['invalid'], true))) throw new ConfigException('security-policy-unavailable', 503, [$key]);
        return $s['values'][$key];
    }

    public function describe(string $key): array
    {
        return ['key' => $key, 'value' => $this->get($key), 'present' => true,
            'source' => $this->snapshot()['sources'][$key], 'baseline' => $this->baseline[$key],
            'locked' => $this->locked($key), 'revision' => $this->snapshot()['revision']];
    }

    public function publicSnapshot(): array
    {
        $s = $this->snapshot();
        // Tutte e sole le definizioni del catalogo sono pubbliche, mai config HOST arbitrario.
        foreach ($this->catalog() as $key => $d) if ($d['security'] && ($s['status'] === 'degraded' || in_array($key, $s['invalid'], true))) {
            $s['values'][$key] = null; $s['sources'][$key] = 'unverified';
        }
        $public=array_filter($this->catalog(),fn($d)=>$d['administration']['read']==='public');foreach(['values','sources'] as $map)$s[$map]=array_intersect_key($s[$map],$public);
        return array_intersect_key($s, array_flip(['values', 'sources', 'revision', 'status', 'catalog']));
    }

    public function administrativeSnapshot(ConfigContext $context): array
    {
        $context->authorize('view');
        $s = array_intersect_key($this->snapshot(),array_flip(['values','sources','revision','status','catalog'])); $s['definitions'] = array_values($this->catalog());
        $s['baseline'] = $this->baseline; $s['overrides'] = array_intersect_key($this->snapshot()['overrides'], $this->catalog());
        $s['locked'] = array_values($this->policy['locked'] ?? []);
        if (!$this->ttlSupported()) $s['locked'][] = 'session.lifetime_minutes';
        $s['capabilities'] = [];
        foreach (['view', 'manage', 'export', 'import'] as $action) {
            try { $context->authorize($action); $s['capabilities'][$action] = true; }
            catch (ConfigException) { $s['capabilities'][$action] = false; }
        }
        if(!config('myvue-framework.groups.enabled')) $s['locked']=array_merge($s['locked'],array_keys(array_filter($this->catalog(),fn($d)=>str_starts_with($d['key'],'administration.admin.'))));
        if(config('myvue-framework.administration.enabled') && $context->channel==='http') {
            $privileges = app(\MyVueFramework\Administration\AdministrativePrivileges::class);
            $visible = array_filter($this->catalog(), fn($d) => $privileges->configAllowed($context->principal(), $d));
            foreach(['values','sources','baseline','overrides'] as $map) $s[$map]=array_intersect_key($s[$map],$visible);
            $s['definitions']=array_values($visible);
            $s['locked']=array_values(array_unique(array_merge($s['locked'],array_diff(array_keys($this->catalog()),array_keys($visible)))));
        }
        $s['maxImportBytes'] = (int) config('myvue-framework.config.max_import_bytes', 1048576);
        $s['catalogMismatch'] = $this->snapshot()['catalogMismatch'];
        if ($s['catalogMismatch']) $s['capabilities']['manage'] = false;
        $s['invalid'] = $this->snapshot()['invalid']; $s['obsolete'] = $this->snapshot()['obsolete'];
        return $s;
    }

    private function validateValue(string $key, mixed $value): void
    {
        $this->catalog->validateValue($key, $value);
        $cap = match ($key) {
            'session.lifetime_minutes' => $this->policy['max_session_minutes'] ?? $this->baseline[$key],
            'files.documentation_max_kib' => $this->policy['max_document_kib'] ?? 20480,
            'files.drop_max_mib' => $this->policy['max_drop_mib'] ?? 20,
            default => null,
        };
        if ($cap !== null && $value > $cap) throw new ConfigException('host-limit', 422, [$key]);
    }

    public function ttlSupported(): bool
    {
        return ($this->policy['request_isolated'] ?? false) === true
            && in_array(config('session.driver'), ['database', 'file', 'native'], true);
    }

    private function prepare(array $current, array $changes): array
    {
        if (!array_is_list($changes) || count($changes) > count($this->catalog())) throw new ConfigException('invalid-batch');
        $target = $current; $seen = []; $normalized = [];
        foreach ($changes as $change) {
            if (!is_array($change) || !is_string($change['key'] ?? null)) throw new ConfigException('invalid-batch');
            $key = $change['key']; $d = $this->catalog->get($key);
            if (isset($seen[$key])) throw new ConfigException('duplicate-key', 422, [$key]);
            $seen[$key] = true;
            if ($this->locked($key) || !$d['admin_writable']) throw new ConfigException('locked', 403, [$key]);
            if (($change['op'] ?? null) === 'reset') unset($target[$key]);
            elseif (($change['op'] ?? null) === 'set' && array_key_exists('value', $change)) {
                $this->validateValue($key, $change['value']);
                if ($change['value'] === $this->baseline[$key]) unset($target[$key]);
                else $target[$key] = $change['value'];
            } else throw new ConfigException('invalid-operation', 422, [$key]);
            $has = array_key_exists($key, $target); $had = array_key_exists($key, $current);
            if ($has !== $had || ($has && $target[$key] !== $current[$key])) $normalized[] = $has
                ? ['key' => $key, 'op' => 'set', 'value' => $target[$key]] : ['key' => $key, 'op' => 'reset'];
        }
        $effective = $this->baseline;
        foreach ($target as $key => $value) if (isset($this->catalog()[$key]) && !$this->locked($key)) {
            $this->validateValue($key, $value); $effective[$key] = $value;
        }
        if ($effective['session.warning_below_seconds'] > $effective['session.lifetime_minutes'] * 60) throw new ConfigException('warning-exceeds-lifetime', 422, ['session.warning_below_seconds']);
        foreach ($normalized as $change) if ($change['key'] === 'session.lifetime_minutes') {
            if (!$this->ttlSupported()) throw new ConfigException('unsupported-ttl', 422, [$change['key']]);
            $old = $current[$change['key']] ?? $this->baseline[$change['key']];
            if ($effective[$change['key']] > $old && ($this->policy['allow_session_revival'] ?? false) !== true) throw new ConfigException('ttl-increase-blocked', 422, [$change['key']]);
        }
        return ['changes' => $normalized, 'values' => $effective];
    }

    private function prepareAuthorized(array $current,array $changes,ConfigContext $context,bool $writing=false): array
    {
        $guardedKeys=array_values(array_column(array_filter($changes,fn($c)=>str_starts_with($c['key']??'', 'administration.admin.')||(config('myvue-framework.groups.enabled')&&in_array($c['key']??null,\MyVueFramework\Groups\GroupsService::developerKeys(),true))),'key'));
        $prepare=fn()=> $this->prepare($current,$changes);
        if (!$guardedKeys && !($context->channel==='http' && config('myvue-framework.administration.enabled'))) return $prepare();
        try {
            if (!config('myvue-framework.groups.enabled')) throw new ConfigException('groups-disabled',403,$guardedKeys);
            if ($context->channel!=='http' && !config('myvue-framework.groups.console_writes')) throw new ConfigException('groups-console-forbidden',403,$guardedKeys);
            return app(\MyVueFramework\Groups\GroupsService::class)->guardPolicy($changes,$context,$prepare,$writing);
        } catch (\MyVueFramework\Groups\GroupsException $e) { throw new ConfigException('groups-'.$e->reason,$e->getStatusCode(),$guardedKeys); }
    }

    private function expected(string $expectedRevision): int
    {
        if (!preg_match('/\A'.preg_quote($this->fingerprint, '/').':(0|[1-9][0-9]*)\z/D', $expectedRevision, $m)
            || filter_var($m[1], FILTER_VALIDATE_INT) === false) throw new ConfigException('revision-conflict', 409);
        return (int) $m[1];
    }

    public function validate(array $changes): array { return $this->prepare($this->snapshot()['overrides'], $changes); }

    public function preview(array $changes, string $expectedRevision, ConfigContext $context): array
    {
        $context->authorizeChanges($changes); $s = $this->snapshot(false);
        if (!$this->active() || $s['status'] !== 'ready') throw new ConfigException('storage-unavailable', 503);
        if ($s['catalogMismatch']) throw new ConfigException('catalog-upgrade-required', 409);
        $this->expected($expectedRevision);
        if ($s['revision'] !== $expectedRevision) throw new ConfigException('revision-conflict', 409);
        return $this->prepareAuthorized($s['overrides'], $changes, $context) + ['revision' => $s['revision'], 'dryRun' => true];
    }

    public function apply(array $changes, string $expectedRevision, ConfigContext $context): array
    {
        $this->preview($changes, $expectedRevision, $context);
        try { $result = $this->repository->apply($this->expected($expectedRevision), $this->catalog->fingerprint(), $context,
            fn ($current) => $this->prepareAuthorized($current, $changes, $context, true)); }
        finally { $this->invalidate(); }
        return $result + ['token' => $this->token($result['revision'])];
    }

    /** Attivazione esplicita di schema nuovo: convalida i dati, conserva le obsolete, esclude vecchi writer. */
    public function activateCatalog(string $revision, ConfigContext $context, bool $dryRun = true, array $changes = []): array
    {
        $context->authorize('manage');
        if ($context->channel === 'http') throw new ConfigException('console-required', 403);
        $s = $this->snapshot(false);
        if (!$this->active() || $s['status'] !== 'ready') throw new ConfigException('storage-unavailable', 503);
        $expected = $this->expected($revision);
        if ($s['revision'] !== $revision) throw new ConfigException('revision-conflict', 409);
        $plan = $this->prepareAuthorized($s['overrides'], $changes, $context);
        if ($dryRun || (!$s['catalogMismatch'] && !$plan['changes'])) return ['changes' => $plan['changes'], 'catalogActivation' => $s['catalogMismatch'], 'revision' => $revision, 'dryRun' => $dryRun];
        try { $result = $this->repository->apply($expected, $this->catalog->fingerprint(), $context,
            fn ($current) => $this->prepareAuthorized($current, $changes, $context, true), $s['catalogMismatch'], $s['storedCatalog']); }
        finally { $this->invalidate(); }
        return $result + ['token' => $this->token($result['revision'])];
    }

    public function set(string $key, mixed $value, string $revision, ConfigContext $context): array
    { return $this->apply([['key' => $key, 'op' => 'set', 'value' => $value]], $revision, $context); }
    public function reset(array $keys, string $revision, ConfigContext $context): array
    { return $this->apply(array_map(fn ($key) => ['key' => $key, 'op' => 'reset'], $keys), $revision, $context); }
    public function invalidate(): void { $this->memo = null; } // Cache per revisione, nessun flush globale.

    public function export(ConfigContext $context): array
    {
        $context->authorize('export');
        if ($this->snapshot()['status'] !== 'ready') throw new ConfigException('storage-unavailable', 503);
        $entries = [];
        foreach (array_intersect_key($this->snapshot()['overrides'], $this->catalog()) as $key => $value) {
            if(config('myvue-framework.administration.enabled')&&$context->channel==='http'&&!app(\MyVueFramework\Groups\GroupsService::class)->isDeveloper($context->principal())&&!app(\MyVueFramework\Administration\AdministrativePrivileges::class)->configAllowed($context->principal(),$this->catalog()[$key]))continue;
            $this->validateValue($key, $value); $entries[] = ['key' => $key, 'op' => 'set', 'value' => $value];
        }
        return ['schema' => 1, 'catalog' => $this->catalog->fingerprint(), 'changes' => $entries];
    }

    public function import(array $document, string $revision, ConfigContext $context, bool $dryRun = true): array
    {
        $context->authorize('import');
        if (($document['schema'] ?? null) !== 1 || ($document['catalog'] ?? null) !== $this->catalog->fingerprint()
            || !is_array($document['changes'] ?? null)) throw new ConfigException('invalid-import');
        return $dryRun ? $this->preview($document['changes'], $revision, $context) : $this->apply($document['changes'], $revision, $context);
    }
}
