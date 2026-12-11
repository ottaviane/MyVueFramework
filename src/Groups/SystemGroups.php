<?php

/** File: src/Groups/SystemGroups.php — Versione componente: 0.1.0 — 2026-12-06.
 * Gruppi espliciti, gerarchia organizzativa e contratti HOST.
 * API e limiti: GROUPS_API.md; modulo opt-in, nessuna migrazione automatica.
 */

namespace MyVueFramework\Groups;

/** UUID congelati: non rigenerare, rinominare o associare automaticamente agli utenti. */
enum SystemGroups: string
{
    case ADMIN = 'd1b39f08-9dc8-5c79-b9cf-9bbc969ba282';
    case DEVELOPER = 'f36f8926-bdd1-5168-aa6e-0710e43cf0e8';

    public static function definitions(): array
    {
        return array_map(fn ($g) => ['uuid' => $g->value, 'parent_uuid' => null, 'name' => $g->name, 'slug' => $g->name, 'enum_key' => $g->name, 'description' => 'Gruppo di sistema '.$g->name, 'position' => $g === self::ADMIN ? 0 : 1, 'is_system' => true], self::cases());
    }
}
