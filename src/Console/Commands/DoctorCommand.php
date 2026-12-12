<?php
/**
 * File: src/Console/Commands/DoctorCommand.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-11
 * Scopo: Comando Artisan myvue:doctor; classificazioni OK/WARNING/ERROR/NOT APPLICABLE; PENDING solo nel controllo installazione, senza scritture.
 * API e limiti documentati in INSTALLATION.md.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Console\Commands;

use Illuminate\Console\Command;
use MyVueFramework\Services\Installer\DiagnosticsService;
use MyVueFramework\Services\Installer\EnvironmentInspector;

class DoctorCommand extends Command
{
    /** Esito esplicito, solo per --installation-check: configurazione esterna rinviata. */
    public const CONFIGURATION_PENDING = 3;
    protected $signature = 'myvue:doctor {--frontend=auto : auto, yes o no} {--vite=} {--css=} {--installation-check : Distingue LDAP non ancora configurato in HYBRID; exit 3 se unico impedimento}';
    protected $description = 'Diagnostica non distruttiva di MyVueFramework e dei soli moduli/capacità selezionati';

    public function handle(DiagnosticsService $diagnostics, EnvironmentInspector $environment): int
    {
        try {
            $mode = $this->option('frontend');
            if (!in_array($mode, ['auto', 'yes', 'no'], true)) { $this->error('--frontend deve essere auto, yes o no.'); return self::INVALID; }
            $paths = $this->option('vite') || $this->option('css') ? $environment->paths($this->option('vite'), $this->option('css')) : null;
            $rows = $diagnostics->inspect($mode === 'auto' ? null : $mode === 'yes', [], $paths, (bool) $this->option('installation-check'));
            $this->table(['Stato', 'Controllo', 'Dettaglio'], array_map(fn ($row) => [$row['status'], $row['item'], $row['detail']], $rows));
            $this->line('Nessuna modifica o collaudo funzionale. Versioni Node/NPM tramite --version; migration soltanto letture DB quando pertinenti.');
            if (array_filter($rows, fn ($row) => $row['status'] === 'ERROR')) return self::FAILURE;
            if ($this->option('installation-check') && array_filter($rows, fn ($row) => $row['status'] === 'PENDING')) return self::CONFIGURATION_PENDING;
            return self::SUCCESS;
        } catch (\Throwable $e) { $this->error('Diagnostica incompleta: '.$e->getMessage()); return self::FAILURE; }
    }
}
