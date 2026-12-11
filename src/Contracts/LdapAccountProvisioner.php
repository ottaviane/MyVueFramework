<?php
/** File: src/Contracts/LdapAccountProvisioner.php — 0.1.0 — 2026-12-06.
 * Provisioning opt-in HOST: transazione unica, vincolo univoco su directory+ID stabile,
 * nessun match LOCAL per email/nome, password LDAP o assegnazione privilegi/gruppi.
 * Deve restituire la stessa identità persistente anche in caso di chiamate concorrenti.
 */
namespace MyVueFramework\Contracts;
use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Auth\Managed\LdapIdentity;
interface LdapAccountProvisioner
{
    public function provision(LdapIdentity $identity): Authenticatable;
}
