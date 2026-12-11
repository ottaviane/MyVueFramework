<?php

/** File: src/Groups/GroupsChanged.php — Versione componente: 0.1.0 — 2026-12-06.
 * Gruppi espliciti, gerarchia organizzativa e contratti HOST.
 * API e limiti: GROUPS_API.md; modulo opt-in, nessuna migrazione automatica.
 */

namespace MyVueFramework\Groups;

/** Evento Laravel dopo commit; metadati minimali per audit HOST, mai credenziali/nomi utenti. */
final readonly class GroupsChanged
{
    public function __construct(public int $revision, public string $operation, public ?string $actor, public array $uuids, public array $subjects = []) {}
}
