<?php

/** File: src/Groups/HasMyGroups.php — Versione componente: 0.1.0 — 2026-12-06.
 * Gruppi espliciti, gerarchia organizzativa e contratti HOST.
 * API e limiti: GROUPS_API.md; modulo opt-in, nessuna migrazione automatica.
 */

namespace MyVueFramework\Groups;

/** Trait facoltativo: nessuna relazione o modifica invasiva al model HOST. */
trait HasMyGroups
{
    public function hasGroup(\BackedEnum|string $group): bool
    {
        return app(GroupsService::class)->has($this, $group);
    }

    public function hasAnyGroup(array $groups): bool
    {
        return app(GroupsService::class)->hasAny($this, $groups);
    }

    public function hasAllGroups(array $groups): bool
    {
        return app(GroupsService::class)->hasAll($this, $groups);
    }

    public function explicitGroups(): array
    {
        return app(GroupsService::class)->explicit($this);
    }

    public function isAdmin(): bool
    {
        return app(GroupsService::class)->isAdmin($this);
    }

    public function isDeveloper(): bool
    {
        return app(GroupsService::class)->isDeveloper($this);
    }
}
