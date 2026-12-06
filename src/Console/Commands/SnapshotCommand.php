<?php
/**
 * File: src/Console/Commands/SnapshotCommand.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-06
 * Scopo: Prepara un commit remoto esatto verificabile; protocollo esterno in due passi.
 * API e protezioni: DEVELOPMENT_MODE.md. Target 1.2.0; Da collaudare.
 */
namespace MyVueFramework\Console\Commands;

final class SnapshotCommand extends ModeCommand
{
    protected $signature = 'myvue:snapshot'.self::OPTIONS;
    protected $description = 'Prepara un commit remoto esatto verificabile senza sostituire vendor durante Artisan';
    protected string $mode = 'SNAPSHOT';
}
