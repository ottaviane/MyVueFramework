<?php
/**
 * File: src/Console/Commands/ReleaseCommand.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-06
 * Scopo: Prepara il ritorno a un tag ufficiale Composer; protocollo esterno in due passi.
 * API e protezioni: DEVELOPMENT_MODE.md. Target 1.2.0; Da collaudare.
 */
namespace MyVueFramework\Console\Commands;

final class ReleaseCommand extends ModeCommand
{
    protected $signature = 'myvue:release'.self::OPTIONS;
    protected $description = 'Prepara il ritorno a un tag ufficiale Composer senza sostituire vendor durante Artisan';
    protected string $mode = 'RELEASE';
}
