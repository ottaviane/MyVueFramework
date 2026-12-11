<?php
/** File: src/Auth/Managed/AccountController.php — 0.1.0 — 2026-12-06.
 * Pagina account autenticata; operazioni tutte delegate ai controller Fortify.
 */
namespace MyVueFramework\Auth\Managed;
final class AccountController
{
    public function __invoke() { return (app('myvue.auth.security-view'))(); }
}
