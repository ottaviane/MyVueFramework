<?php
/** File: src/Users/Contracts/DeletesUsers.php — 0.1.0 — 2026-12-07.
 * Capability HOST facoltativa: eliminazione con controllo esplicito dei riferimenti.
 */
namespace MyVueFramework\Users\Contracts;
use Illuminate\Contracts\Auth\Authenticatable;
interface DeletesUsers { public function delete(Authenticatable $user): void; }
