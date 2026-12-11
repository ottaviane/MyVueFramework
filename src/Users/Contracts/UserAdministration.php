<?php

/** File: src/Users/Contracts/UserAdministration.php — Versione componente: 0.1.0 — 2026-12-06.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

namespace MyVueFramework\Users\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

/** Adapter fidato HOST: DTO sanitizzati, campi ammessi espliciti, nessuna assegnazione gruppi. */
interface UserAdministration
{
    public function capabilities(): array;

    public function listing(array $filters): array;

    public function describe(Authenticatable $user): array;

    public function create(array $data, string $password): Authenticatable;

    public function update(Authenticatable $user, array $data): void;

    public function setEnabled(Authenticatable $user, bool $enabled): void;

    public function mode(Authenticatable $user): string;

    public function authenticatable(Authenticatable $user, string $mode): bool;
}
