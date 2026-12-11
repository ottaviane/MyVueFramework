<?php
/**
 * File: src/Config/ConfigRepository.php
 * Versione componente: 0.1.1 — Aggiornamento: 2026-12-06
 * Snapshot collettive, cache per revisione e CAS transazionale con audit senza valori.
 * Tre tabelle myvue_config/state/audit; nessuna FK User, query o migration al bootstrap.
 */
namespace MyVueFramework\Config;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class ConfigRepository
{
    private function db() { return DB::connection(config('myvue-framework.config.connection')); }
    private function cacheKey(int $revision): string
    {
        return 'myvue:config:'.hash('sha256', json_encode([$this->db()->getDatabaseName(), $this->db()->getConfig('host'), $this->db()->getConfig('port'), base_path(), config('app.name'), $revision], JSON_THROW_ON_ERROR));
    }

    /** Una lettura della revisione; cache fredda: join atomica stato+valori, non N query per key. */
    public function read(bool $allowCacheWrite = true): array
    {
        try {
            // Una verifica autorizzativa nel CAS non pubblica snapshot non ancora confermate.
            if($this->db()->transactionLevel()>0)$allowCacheWrite=false;
            $state = $this->db()->table('myvue_config_state')->where('id', 1)->first();
            if (!$state) throw new ConfigException('storage-uninitialized', 503);
            $key = $this->cacheKey((int) $state->revision);
            try {
                $cached = $allowCacheWrite ? Cache::store(config('myvue-framework.config.cache_store'))->get($key) : null;
                if (is_array($cached) && $cached['revision'] === (int) $state->revision && $cached['catalog'] === $state->catalog_hash) return $cached;
            } catch (\Throwable) { /* Cache opzionale; DB resta autorevole. */ }
            $data = $this->db()->table('myvue_config_state as s')
                ->leftJoin('myvue_config as c', fn ($join) => $join->whereRaw('1 = 1'))
                ->where('s.id', 1)->select('s.revision', 's.catalog_hash', 'c.key', 'c.value')->get();
            if ($data->isEmpty()) throw new ConfigException('storage-uninitialized', 503);
            $result = ['revision' => (int) $data[0]->revision, 'catalog' => $data[0]->catalog_hash, 'overrides' => []];
            foreach ($data as $row) if ($row->key !== null) $result['overrides'][$row->key] = json_decode($row->value, true, 512, JSON_THROW_ON_ERROR);
            try { if ($allowCacheWrite) Cache::store(config('myvue-framework.config.cache_store'))->put($this->cacheKey($result['revision']), $result, 300); } catch (\Throwable) {}
            return $result;
        } catch (ConfigException $e) { throw $e; }
        catch (\Throwable) { throw new ConfigException('storage-unavailable', 503); }
    }

    public function apply(int $expected, string $catalogHash, ConfigContext $context, callable $prepare, bool $activate = false, ?string $previousCatalog = null): array
    {
        try {
            return $this->db()->transaction(function () use ($expected, $catalogHash, $context, $prepare, $activate, $previousCatalog) {
                // Primo statement nella transazione: CAS di scrittura, sicuro anche su SQLite.
                $count = $this->db()->table('myvue_config_state')->where('id', 1)->where('revision', $expected)
                    ->where(function ($q) use ($activate, $previousCatalog, $catalogHash) {
                        if ($activate) $q->where('catalog_hash', $previousCatalog);
                        else $q->whereNull('catalog_hash')->orWhere('catalog_hash', $catalogHash);
                    })
                    ->update(['revision' => $expected + 1]);
                if ($count !== 1) throw new ConfigException('revision-conflict', 409);
                $rows = $this->db()->table('myvue_config')->get();
                $current = [];
                foreach ($rows as $row) $current[$row->key] = json_decode($row->value, true, 512, JSON_THROW_ON_ERROR);
                $plan = $prepare($current);
                if (!$plan['changes'] && !$activate) {
                    $this->db()->table('myvue_config_state')->where('id', 1)->update(['revision' => $expected]);
                    return ['changed' => false, 'revision' => $expected, 'keys' => []];
                }
                $now = gmdate('Y-m-d H:i:s'); $operations = $activate ? [['key' => '@catalog', 'op' => 'activate']] : [];
                foreach ($plan['changes'] as $change) {
                    $key = $change['key']; $operations[] = ['key' => $key, 'op' => $change['op']];
                    if ($change['op'] === 'reset') $this->db()->table('myvue_config')->where('key', $key)->delete();
                    elseif (array_key_exists($key, $current)) $this->db()->table('myvue_config')->where('key', $key)->update([
                        'value' => json_encode($change['value'], JSON_THROW_ON_ERROR), 'updated_by' => $context->actor, 'updated_at' => $now,
                    ]);
                    else $this->db()->table('myvue_config')->insert([
                        'key' => $key, 'value' => json_encode($change['value'], JSON_THROW_ON_ERROR),
                        'updated_by' => $context->actor, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                $this->db()->table('myvue_config_state')->where('id', 1)->update(['catalog_hash' => $catalogHash]);
                $this->db()->table('myvue_config_audit')->insert([
                    'revision' => $expected + 1, 'operations' => json_encode($operations, JSON_THROW_ON_ERROR),
                    'actor' => $context->actor, 'channel' => $context->channel, 'created_at' => $now,
                ]);
                return ['changed' => true, 'revision' => $expected + 1, 'keys' => array_values(array_diff(array_column($operations, 'key'), ['@catalog']))];
            }, 1); // Nessun retry automatico che riapplichi una richiesta concorrente.
        } catch (ConfigException $e) { throw $e; }
        catch (\Throwable) { throw new ConfigException('storage-unavailable', 503); }
    }
}
