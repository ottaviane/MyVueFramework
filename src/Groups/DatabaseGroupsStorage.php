<?php

/** File: src/Groups/DatabaseGroupsStorage.php — Versione componente: 0.1.0 — 2026-12-06.
 * Gruppi espliciti, gerarchia organizzativa e contratti HOST.
 * API e limiti: GROUPS_API.md; modulo opt-in, nessuna migrazione automatica.
 */

namespace MyVueFramework\Groups;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use MyVueFramework\Groups\Contracts\GroupsStorage;

final class DatabaseGroupsStorage implements GroupsStorage
{
    public function db(): ConnectionInterface
    {
        return DB::connection(config('myvue-framework.groups.connection'));
    }

    private function table(string $key): Builder
    {
        return $this->db()->table(config('myvue-framework.groups.tables.'.$key));
    }

    public function groups(): Builder
    {
        return $this->table('groups');
    }

    public function memberships(): Builder
    {
        return $this->table('memberships');
    }

    public function state(): Builder
    {
        return $this->table('state');
    }

    public function ready(): bool
    {
        try {
            foreach (config('myvue-framework.groups.tables') as $table) {
                if (! $this->db()->getSchemaBuilder()->hasTable($table)) {
                    return false;
                }
            }
            if (! $this->state()->where('id', 1)->exists()) {
                return false;
            }
            foreach (SystemGroups::definitions() as $system) {
                $g = $this->groups()->where('uuid', $system['uuid'])->first();
                if (! $g || ! $g->is_system || $g->parent_id !== null || $g->slug !== $system['slug'] || $g->enum_key !== $system['enum_key'] || $g->name !== $system['name']) {
                    return false;
                }
                if ($this->groups()->where('parent_id', $g->id)->exists()) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
