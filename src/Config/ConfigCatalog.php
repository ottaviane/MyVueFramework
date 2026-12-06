<?php
/**
 * File: src/Config/ConfigCatalog.php
 * Versione componente: 0.2.0 — Aggiornamento: 2026-12-04
 * MyTheme: enum_from=mytheme risolto dal catalogo pubblico unico dei temi.
 * Catalogo modulare PHP/Vue: JSON dichiarativo unico, nessuna query o callback nei file config.
 */
namespace MyVueFramework\Config;

final class ConfigCatalog
{
    private ?array $entries = null;

    public function all(): array
    {
        if ($this->entries !== null) return $this->entries;
        $entries = [];
        foreach (glob(dirname(__DIR__, 2).'/resources/js/Config/Definitions/*.json') as $file) {
            $group = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            foreach ($group['definitions'] as $entry) {
                if (($entry['rules']['enum_from'] ?? null) === 'mytheme') $entry['rules']['enum'] = app(\MyVueFramework\Theme\ThemeCatalog::class)->ids();
                $key = $entry['key'];
                if (!preg_match('/\A[a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*)+\z/D', $key) || isset($entries[$key]) || $entry['sensitive'] || $entry['frontend_visibility'] !== 'public') throw new \LogicException('Catalogo MyConfig non valido.');
                if ($entry['security'] && ($entry['user_overridable'] || $entry['instance_overridable'] || $entry['temporary_overridable'])) throw new \LogicException('Policy MyConfig non valida.');
                $entries[$key] = $entry;
            }
        }
        $visiting = []; $visited = [];
        $check = function ($key) use (&$check, &$visiting, &$visited, $entries) {
            if (!isset($entries[$key]) || isset($visiting[$key])) throw new \LogicException('Dipendenze MyConfig non valide.');
            if (isset($visited[$key])) return;
            $visiting[$key] = true;
            foreach ($entries[$key]['depends_on'] as $dependency) $check($dependency);
            unset($visiting[$key]); $visited[$key] = true;
        };
        foreach (array_keys($entries) as $key) $check($key);
        ksort($entries);
        return $this->entries = $entries;
    }

    public function get(string $key): array
    {
        return $this->all()[$key] ?? throw new ConfigException('unknown-key', 422, [$key]);
    }

    public function fingerprint(): string
    {
        $schema = array_map(fn ($entry) => array_intersect_key($entry, array_flip([
            'key', 'type', 'nullable', 'security', 'admin_writable', 'user_overridable',
            'instance_overridable', 'temporary_overridable', 'rules', 'depends_on',
        ])), $this->all());
        return hash('sha256', json_encode($schema, JSON_THROW_ON_ERROR));
    }

    public function validateValue(string $key, mixed $value): void
    {
        $d = $this->get($key); $rules = $d['rules'];
        $valid = match ($d['type']) {
            'boolean' => is_bool($value),
            'integer' => is_int($value),
            'number' => (is_int($value) || is_float($value)) && is_finite((float) $value),
            'enum', 'string', 'CSS length' => is_string($value),
            default => false,
        };
        if ($value === null && $d['nullable']) return;
        if (!$valid) throw new ConfigException('invalid-type', 422, [$key]);
        if (isset($rules['enum']) && !in_array($value, $rules['enum'], true)) $valid = false;
        if (is_int($value) || is_float($value)) {
            if ($value < ($rules['min'] ?? -INF) || $value > ($rules['max'] ?? INF)) $valid = false;
            if (isset($rules['zero_or_min']) && $value != 0 && $value < $rules['zero_or_min']) $valid = false;
        }
        if (is_string($value) && (mb_strlen($value) < ($rules['min_length'] ?? 0) || mb_strlen($value) > ($rules['max_length'] ?? 4096))) $valid = false;
        if ($d['type'] === 'CSS length') {
            if (!preg_match('/\A([0-9]+(?:\.[0-9]+)?)(px|rem|%|vh)\z/D', $value, $match)
                || !in_array($match[2], $rules['units'], true) || (float) $match[1] <= 0
                || (float) $match[1] > ($rules['max_by_unit'][$match[2]] ?? $rules['max'] ?? 4096)) $valid = false;
        }
        if (!$valid) throw new ConfigException('invalid-value', 422, [$key]);
    }
}
