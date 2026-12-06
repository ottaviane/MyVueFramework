<?php
/**
 * File: src/Console/Commands/DevCommand.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-06
 * Scopo: Prepara il collegamento a un checkout Git locale; protocollo esterno in due passi.
 * API e protezioni: DEVELOPMENT_MODE.md. Target 1.2.0; Da collaudare.
 */
namespace MyVueFramework\Console\Commands;

final class DevCommand extends ModeCommand
{
    protected $signature = 'myvue:dev'.self::OPTIONS;
    protected $description = 'Prepara il collegamento a un checkout Git locale senza sostituire vendor durante Artisan';
    protected string $mode = 'DEVELOPMENT';
}
