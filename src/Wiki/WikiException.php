<?php
/** File: src/Wiki/WikiException.php — Versione componente: 0.1.0 — 2026-12-07.
 * Errori di dominio sicuri; nessun contenuto, SQL, percorso o credenziale nel messaggio.
 * API e stato implementativo: WIKI_API.md.
 */
namespace MyVueFramework\Wiki;

final class WikiException extends \Symfony\Component\HttpKernel\Exception\HttpException
{
    public function __construct(public readonly string $reason, int $status = 422)
    {
        parent::__construct($status, 'MyWiki: '.$reason);
    }
}
