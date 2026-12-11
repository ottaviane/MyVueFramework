<?php

/** File: src/Contracts/LocalIdentityLookup.php — Versione componente: 0.1.0 — 2026-12-06.
 * Selezione trasparente e deterministica del provider. Contratto e limiti: AUTH_MAIL_API.md.
 */

namespace MyVueFramework\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

/** Ricerca per username già normalizzato, indipendente da password, stato, ruoli e scope di abilitazione.
 * Restituisce una sola identità registrata LOCAL o null se assente. Errori/ambiguità devono fallire,
 * mai restituire null. Tenant e altri vincoli HOST devono essere mantenuti dall'adapter.
 */
interface LocalIdentityLookup
{
    public function find(string $username, string $field): ?Authenticatable;
}
