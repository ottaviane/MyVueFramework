<?php
/** File: src/Auth/Managed/LdapIdentity.php — 0.1.0 — 2026-12-06.
 * Identità verificata: namespace directory HOST + ID stabile codificato base64.
 * Nessuna password né attributo personale; non inviare questi metadati al frontend.
 */
namespace MyVueFramework\Auth\Managed;
final readonly class LdapIdentity
{
    public function __construct(public string $directory, public string $externalId) {}
}
