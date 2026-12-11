<?php
/** File: src/Contracts/LdapIdentityResolver.php — 0.1.0 — 2026-12-06.
 * Associazione HOST esplicita tramite ID LDAP stabile; mai ricerca automatica per email.
 * resolve deve verificare univocità/mapping persistente; isLinked distingue utenti LDAP da LOCAL.
 */
namespace MyVueFramework\Contracts;
use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Auth\Managed\LdapIdentity;
interface LdapIdentityResolver
{
    public function resolve(LdapIdentity $identity): ?Authenticatable;
    public function isLinked(Authenticatable $user): bool;
}
