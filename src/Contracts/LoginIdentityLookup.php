<?php
/** File: src/Contracts/LoginIdentityLookup.php — 0.1.0 — 2026-12-07.
 * Lookup HOST senza password/stato/ruoli: candidati per colonne/valori normalizzati.
 * Includere disabilitati e soft-delete, conservare tenant, restituire ogni collisione.
 */
namespace MyVueFramework\Contracts;
interface LoginIdentityLookup
{
    /** @return array<\Illuminate\Contracts\Auth\Authenticatable> */
    public function find(array $identifiers): array;
}
