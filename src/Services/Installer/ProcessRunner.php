<?php
/**
 * File: src/Services/Installer/ProcessRunner.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-03
 * Scopo: Processi autorizzati con argv, cwd HOST, timeout e avanzamento senza output riservato.
 * Gestori: output non acquisito; wizard Artisan: terminale TTY diretto, nessun buffer.
 * Nessuna password o altro segreto conservato nei checkpoint.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */
namespace MyVueFramework\Services\Installer;

use Symfony\Component\Process\Process;

class ProcessRunner
{
    /** Solo per wizard Artisan interattivi: stdin/stdout/stderr sul terminale, mai buffer di password. */
    public function interactiveAvailable(): bool
    {
        return Process::isTtySupported();
    }

    public function runInteractive(array $arguments): int
    {
        if (!$this->interactiveAvailable()) throw new \RuntimeException('Terminale interattivo non disponibile.');
        $process = new Process($arguments, base_path());
        $process->setTty(true);
        $process->setTimeout(null); // Attesa della risposta umana, non timeout dei gestori.
        try { return $process->run(); }
        catch (\Symfony\Component\Process\Exception\ProcessSignaledException $error) {
            return 128 + $process->getTermSignal();
        }
    }

    public function run(array $arguments, callable $progress, int $timeout = 900, bool $diagnostic = false): int
    {
        $process = new Process($arguments, base_path(), [
            'npm_config_logs_max' => '0', 'npm_config_update_notifier' => 'false',
            'npm_config_audit' => 'false', 'npm_config_fund' => 'false',
            'COMPOSER_NO_INTERACTION' => '1',
        ]);
        $process->setTimeout($timeout);
        // Nessun buffer/log di output esterno: avanzamento temporale e solo exit code.
        $process->disableOutput();
        try {
            $process->start(); $last = 0;
            while ($process->isRunning()) {
                $elapsed = (int) (microtime(true) - $process->getStartTime());
                if ($elapsed >= $last + 5) { $progress('Processo in esecuzione: '.$elapsed.' s'); $last = $elapsed; }
                $process->checkTimeout(); usleep(100000);
            }
            $code = $process->getExitCode() ?? 1;
            $progress(($diagnostic ? 'Diagnostica' : 'Processo').' terminato: exit '.$code.'.');
            return $code;
        } catch (\Throwable) {
            $process->stop(1);
            $progress('Processo interrotto/non disponibile o timeout; verificare i manifest e riprendere l’installer.');
            return 1;
        }
    }
}
