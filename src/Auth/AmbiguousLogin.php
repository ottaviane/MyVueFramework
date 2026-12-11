<?php
/** File: src/Auth/AmbiguousLogin.php — 0.1.0 — 2026-12-07. Errore privo di identificativi o credenziali. */
namespace MyVueFramework\Auth;
final class AmbiguousLogin extends \RuntimeException
{
    public function __construct() { parent::__construct('Credenziali non valide.'); }
}
