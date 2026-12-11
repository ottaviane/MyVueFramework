<?php

/** File: src/Groups/Contracts/GroupsStorage.php — Versione componente: 0.1.0 — 2026-12-06.
 * Gruppi espliciti, gerarchia organizzativa e contratti HOST.
 * API e limiti: GROUPS_API.md; modulo opt-in, nessuna migrazione automatica.
 */

namespace MyVueFramework\Groups\Contracts;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/** Query canoniche Laravel sulla stessa connessione; stato id=1/revision/bootstrapped. */
interface GroupsStorage
{
    public function db(): ConnectionInterface;

    public function groups(): Builder;

    public function memberships(): Builder;

    public function state(): Builder;

    public function ready(): bool;
}
