<?php

/** File: src/Groups/Contracts/GroupUsers.php — Versione componente: 0.1.0 — 2026-12-06.
 * Gruppi espliciti, gerarchia organizzativa e contratti HOST.
 * API e limiti: GROUPS_API.md; modulo opt-in, nessuna migrazione automatica.
 */

namespace MyVueFramework\Groups\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Query\Builder;

/** HOST: nessuna creazione utenti; ricerca paginata e predicato di effettiva abilitazione. */
interface GroupUsers
{
    public function find(string $id, bool $lock = false): ?Authenticatable;

    public function enabled(Authenticatable $user): bool;

    public function enabledIds(array $ids, bool $lock = false): array;

    public function search(string $search, int $page, ?Builder $members = null, bool $associated = true): array;

    public function connectionName(): string;

    public function describe(Authenticatable $user): array;
}
