<?php

/** File: src/Groups/EnumGenerator.php — Versione componente: 0.1.0 — 2026-12-06.
 * Generazione nativa PHP/JS/TS deterministica, CAS/hash/backup e journal recuperabile.
 * Solo CLI di sviluppo: nessuna scrittura sorgenti via PHP-FPM, niente runner vendor.
 * Riusa SafeFileWriter; sostituzioni atomiche per file, non promette atomicità multi-file.
 */

namespace MyVueFramework\Groups;

use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Services\Installer\SafeFileWriter;

final class EnumGenerator
{
    private const JOURNAL = 'storage/app/myvue-framework/groups/enums.json';

    public function __construct(private GroupsService $groups, private SafeFileWriter $files) {}

    private function state(): array
    {
        $path = $this->files->path(self::JOURNAL);
        if (! is_file($path)) {
            return ['hashes' => []];
        }
        $state = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        if (! is_array($state['hashes'] ?? null)) {
            throw new GroupsException('journal-enum-non-valido', 409);
        }
        $allowed = [config('myvue-framework.groups.enums.php'), config('myvue-framework.groups.enums.js'), config('myvue-framework.groups.enums.ts')];
        foreach (['hashes', 'pending', 'before'] as $key) {
            foreach (array_keys($state[$key] ?? []) as $path) {
                if (! in_array($path, $allowed, true)) {
                    throw new GroupsException('journal-enum-percorsi-non-autorizzati', 409);
                }
            }
        }
        if (isset($state['backup']) && ! preg_match('~\Astorage/app/myvue-framework/installer/backups/[A-Za-z0-9-]+\z~D', $state['backup'])) {
            throw new GroupsException('backup-enum-percorso-non-valido', 409);
        }
        foreach ($state['pending'] ?? [] as $path => $hash) {
            $file = $this->files->path($path);
            if (is_file($file) && hash_file('sha256', $file) === $hash) {
                $state['hashes'][$path] = $hash;
            }
        }

        return $state;
    }

    private function save(array $state): void
    {
        $result = $this->files->apply([$this->files->operation(self::JOURNAL, json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), 'Checkpoint enum MyGroups')]);
        if (($result[0]['status'] ?? 'BLOCKED') === 'BLOCKED') {
            throw new GroupsException('journal-enum-non-scrivibile', 503);
        }
        chmod($this->files->path(self::JOURNAL), 0600);
    }

    public function plan(?Authenticatable $actor, bool $typescript = false): array
    {
        $this->groups->authorize($actor, 'developer');
        $state = $this->state();
        $typescript = $typescript || config('myvue-framework.groups.enums.typescript', false) || ($state['typescript'] ?? false) || isset($state['hashes'][config('myvue-framework.groups.enums.ts')]);
        $revision = $this->groups->revision();
        $rows = $this->groups->rows();
        if ($this->groups->revision() !== $revision || $this->groups->structureRevision() !== $revision) {
            throw new GroupsException('revisione-modificata-rileggere', 409);
        }
        usort($rows, fn ($a, $b) => strcmp($a['enum_key'], $b['enum_key']));
        $map = [];
        foreach ($rows as $g) {
            GroupsService::validateKey($g['enum_key']);
            if(!\Illuminate\Support\Str::isUuid($g['uuid']) || isset($map[$g['enum_key']]) || in_array(strtolower($g['uuid']),array_values($map),true))throw new GroupsException('identificativi-storage-non-validi-o-duplicati',409);
            $map[$g['enum_key']] = strtolower($g['uuid']);
        }
        $namespace = config('myvue-framework.groups.enums.namespace', 'App\\Enums');
        if (! preg_match('/\A[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*\z/D', $namespace)) {
            throw new GroupsException('namespace-enum-non-valido');
        }
        $php = "<?php\n/** MyGroups — sorgente generato 0.1.0; modifiche via myvue:groups-enums. */\nnamespace $namespace;\nenum Groups: string\n{\n";
        foreach ($map as $key => $uuid) {
            $php .= "    case $key = '$uuid';\n";
        }$php .= "}\n";
        token_get_all($php, TOKEN_PARSE);
        $js = "/* MyGroups — sorgente generato 0.1.0; UUID portabili, nessuna dipendenza runtime. */\nexport const Groups = Object.freeze(".json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).");\n";
        $sources = ['php' => $php, 'js' => $js];
        if ($typescript) {
            $sources['ts'] = "/* MyGroups — sorgente generato 0.1.0. */\nexport const Groups = ".json_encode($map, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)." as const;\nexport type GroupUuid = typeof Groups[keyof typeof Groups];\n";
        }
        $state = $this->state();
        $operations = [];
        $paths = [];
        foreach ($sources as $kind => $content) {
            $relative = config('myvue-framework.groups.enums.'.$kind);
            $valid = $kind === 'php' ? preg_match('~\Aapp/(?:[A-Za-z0-9_]+/)*Groups\.php\z~D', $relative) : preg_match('~\Aresources/js/(?:[A-Za-z0-9_]+/)*Groups\.'.($kind === 'ts' ? 'ts' : 'js').'\z~D', $relative);
            if (! $valid || isset($paths[$relative])) {
                throw new GroupsException('percorso-enum-non-valido');
            }$paths[$relative] = true;
            $operations[] = $this->files->operation($relative, $content, 'Enum UUID MyGroups', true, $state);
        }

        return ['revision' => $revision, 'catalogHash' => hash('sha256', json_encode($map, JSON_THROW_ON_ERROR)), 'operations' => $operations, 'synchronized' => ! array_filter($operations, fn ($o) => $o['status'] !== 'UNCHANGED'), 'journal' => $state['phase'] ?? null];
    }

    private function authorizeWrite(?Authenticatable $actor): void
    {
        if (! app()->runningInConsole() || ! app()->environment(['local', 'development', 'testing']) || ! config('myvue-framework.groups.console_writes') || ! config('myvue-framework.groups.enums.write_enabled')) {
            throw new GroupsException('generazione-sorgenti-non-autorizzata-in-questo-ambiente', 403);
        }
        $this->groups->authorize($actor, 'developer');
    }

    public function write(?Authenticatable $actor, bool $typescript = false): array
    {
        $this->authorizeWrite($actor);
        $plan = $this->plan($actor, $typescript);

        return $this->groups->withStructureLock($actor, $plan['revision'], function () use ($actor, $typescript) {
            $plan = $this->plan($actor, $typescript);
            if (array_filter($plan['operations'], fn ($o) => $o['status'] === 'BLOCKED')) {
                throw new GroupsException('sorgenti-enum-personalizzati-o-non-sicuri', 409);
            }
            $known = $this->state();
            $owned = ! array_filter($plan['operations'], fn ($o) => ($known['hashes'][$o['relative']] ?? null) !== hash('sha256', $o['content']));
            if ($plan['synchronized'] && $owned && ($known['phase'] ?? null) === 'complete') {
                return $plan;
            }
            if (in_array($known['phase'] ?? null, ['applying', 'partial'], true) && ($known['catalogHash'] ?? null) !== $plan['catalogHash']) {
                throw new GroupsException('ripristinare-prima-generazione-parziale-catalogo-cambiato', 409);
            }
            $directory = $this->files->path('storage/app/myvue-framework/groups');
            if (! is_dir($directory) && ! mkdir($directory, 0700, true)) {
                throw new GroupsException('journal-non-creabile', 503);
            }
            $lockPath = $this->files->path('storage/app/myvue-framework/groups/enums.lock');
            if (file_exists($lockPath) && ! is_file($lockPath)) {
                throw new GroupsException('lock-enum-non-valido', 409);
            }$lock = fopen($lockPath, 'c');
            if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
                throw new GroupsException('generazione-enum-gia-in-corso', 409);
            }chmod($lockPath, 0600);
            try {
                $state = $this->state();
                $paths = array_column($plan['operations'], 'relative');
                $resume = in_array($state['phase'] ?? null, ['applying', 'partial'], true);
                $backup = $resume ? $state['backup'] : $this->files->backup($paths);
                $before = $resume ? $state['before'] : [];
                $pending = [];
                foreach ($plan['operations'] as $o) {
                    if (! $resume) {
                        $before[$o['relative']] = $o['before'];
                    }$pending[$o['relative']] = hash('sha256', $o['content']);
                }
                $state = array_replace($state, ['phase' => 'applying', 'typescript' => count($plan['operations']) === 3, 'revision' => $plan['revision'], 'catalogHash' => $plan['catalogHash'], 'backup' => $backup, 'before' => $before, 'pending' => $pending]);
                $this->save($state);
                $result = $this->files->apply($plan['operations']);
                foreach ($result as $o) {
                    if (($o['applied'] ?? false) || $o['status'] === 'UNCHANGED') {
                        $state['hashes'][$o['relative']] = hash('sha256', $o['content']);
                    }
                }
                $state['phase'] = array_filter($result, fn ($o) => $o['status'] === 'BLOCKED') ? 'partial' : 'complete';
                $this->save($state);
                if ($state['phase'] === 'partial') {
                    throw new GroupsException('generazione-parziale-riprendere-dal-journal', 409);
                }

                return $this->plan($actor, $typescript);
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        });
    }

    public function restore(?Authenticatable $actor): array
    {
        $this->authorizeWrite($actor);
        $state = $this->state();
        if (empty($state['backup']) || empty($state['before'])) {
            throw new GroupsException('backup-enum-assente', 409);
        }

        return $this->groups->withStructureLock($actor, $this->groups->revision(), function () use ($state) {
            $operations = [];
            $remove = [];
            foreach ($state['before'] as $relative => $hash) {
                $path = $this->files->path($relative);
                $current = is_file($path) ? hash_file('sha256', $path) : null;
                if ($current !== ($state['hashes'][$relative] ?? $state['pending'][$relative] ?? null)) {
                    throw new GroupsException('sorgente-modificato-dopo-generazione-ripristino-negato', 409);
                }
                if ($hash === null) {
                    $remove[$relative] = $current;

                    continue;
                }
                $backup = $this->files->path($state['backup'].'/'.$relative.'.bak');
                if (! is_file($backup) || hash_file('sha256', $backup) !== $hash) {
                    throw new GroupsException('backup-enum-non-coerente', 409);
                }
                $operation = $this->files->operation($relative, file_get_contents($backup), 'Ripristino enum MyGroups');
                if (($operation['before'] ?? null) !== $current) {
                    throw new GroupsException('sorgente-cambiato-durante-ripristino', 409);
                }$operations[] = $operation;
            }
            $result = $this->files->apply($operations);
            if (array_filter($result, fn ($o) => $o['status'] === 'BLOCKED')) {
                throw new GroupsException('ripristino-parziale-verificare-backup', 409);
            }
            foreach ($remove as $relative => $hash) {
                $file = $this->files->path($relative);
                if (is_file($file) && hash_file('sha256', $file) === $hash) {
                    if (! unlink($file)) {
                        throw new GroupsException('ripristino-file-non-rimosso',409);
                    }
                }
            }
            $restored = $state;
            $restored['hashes'] = array_filter($state['before'],fn ($hash) => $hash !== null);
            $restored['pending'] = [];
            $restored['phase'] = 'restored';
            $this->save($restored);

            return ['restored' => true];
        });
    }
}
