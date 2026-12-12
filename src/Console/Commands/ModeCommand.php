<?php
/**
 * File: src/Console/Commands/ModeCommand.php
 * Versione componente: 1.0.2
 * Aggiornamento: 2026-12-11
 * Scopo: UX comune del protocollo in due passi; piano, consenso e ripresa.
 * Nessun cambio vendor nel processo Artisan. API CLI in DEVELOPMENT_MODE.md.
 * Target 1.2.0; Da collaudare.
 */
namespace MyVueFramework\Console\Commands;

use Illuminate\Console\Command;
use MyVueFramework\Development\ModeManager;
use Throwable;

abstract class ModeCommand extends Command
{
    use \MyVueFramework\Console\Concerns\ConfirmsInItalian;

    protected string $mode;
    protected const OPTIONS = ' {--path= : Checkout Git esterno esistente o nuova destinazione} {--repository= : Remoto Git HTTPS/SSH autorizzato} {--branch=main : Ramo per una nuova copia, mai cambia checkout esistenti} {--release-version= : Tag RELEASE esatto} {--commit= : Commit SNAPSHOT completo} {--composer= : Eseguibile Composer 2.9.x} {--ttl=3600 : Validità consenso in secondi, massimo 86400} {--status : Sola lettura della modalità effettiva} {--dry-run : Mostra piano senza scrivere} {--yes : Approva il piano senza domanda interattiva} {--resume= : Mostra runner di una transizione, ID oppure latest}';

    public function handle(ModeManager $manager): int
    {
        try {
            if ($this->option('status')) {
                $s = $manager->inspect();
                $this->table(['Modalità dichiarata', 'Osservata', 'Reference'], [[$s['declared'], $s['observed'], $s['reference']]]);
                if ($s['git']) $this->line('Checkout: '.$s['checkout'].'; HEAD attuale '.$s['git']['head'].'; modifiche locali '.($s['git']['dirty'] ? 'presenti, preservate' : 'assenti').'.');
                foreach ($s['issues'] as [$level,$detail]) $this->line($level.': '.$detail);
                return $s['observed'] === 'INCOERENTE' ? self::FAILURE : self::SUCCESS;
            }
            if ($this->option('resume')) {
                $runner = $manager->resume((string) $this->option('resume'));
                $this->runner($runner, '--resume'); return self::SUCCESS;
            }
            $o = [];
            foreach (['path','repository','branch','commit','composer'] as $k) $o[$k] = (string) ($this->option($k) ?? '');
            // Contratto CLI corretto: --version resta riservata a Symfony.
            $o['version'] = (string) ($this->option('release-version') ?? '');
            $o['ttl'] = filter_var($this->option('ttl'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 60, 'max_range' => 86400]]);
            if ($o['ttl'] === false) throw new \RuntimeException('TTL consenso ammesso: 60–86400 secondi.');
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._\/-]*$/D', $o['branch'])) throw new \RuntimeException('Nome ramo non valido.');
            $p = $manager->plan($this->mode, $o);
            $this->table(['Voce','Piano'], [
                ['Destinazione', $this->mode], ['HOST', $p['host']], ['Vendor', $p['vendor']],
                ['Checkout', $p['checkout'] ?? 'nessuno; sorgente remota verificata'],
                ['Versione/commit', $this->mode === 'RELEASE' ? $p['version'] : ($p['commit'] ?: ($p['git']['head'] ?? 'clone nuovo'))],
                ['Manifest operativo', \MyVueFramework\Development\ModeRuntime::manifestName($this->mode)],
                ['Dipendenze HOST riconciliate', implode(', ', array_diff($p['targets'], ['myvue/framework'])) ?: 'nessuna'],
            ]);
            if ($p['git']) $this->line('Git: '.$p['git']['branch'].'; modifiche locali: '.($p['git']['dirty'] ? 'presenti, preservate' : 'assenti').'; upstream: '.($p['git']['upstream'] ?? 'sconosciuto').'; ahead/behind: '.($p['git']['ahead_behind'] ?? 'sconosciuto').'; commit senza remoto noto: '.($p['git']['unpublished'] ?? 'sconosciuti').'. Riferimenti remoti non aggiornati automaticamente.');
            if ($p['shared']) $this->warn('Checkout condiviso con: '.implode(', ', $p['shared']).'. Le modifiche sorgenti si riflettono su tutti gli HOST collegati.');
            $this->warn('Composer risolverà solo il framework e le dipendenze HOST riconciliate, con le dipendenze transitive necessarie. Plugin/script disabilitati. Backup manifest/lock; nessun rollback atomico vendor.');
            $this->line('Il secondo passo verifica il remoto e mostra le variazioni risolte prima di installarle. Non modifica rotte, autenticazione, database o sorgenti HOST.');
            if ($this->option('dry-run')) { $this->info('Piano in sola lettura. Nessun artefatto creato.'); return self::SUCCESS; }
            if (!$this->option('yes') && (!$this->input->isInteractive() || !$this->confirm('Preparare e autorizzare questo cambio modalità?', false))) { $this->warn('Nessuna transizione preparata.'); return self::FAILURE; }
            $this->runner($manager->prepare($p)); return self::SUCCESS;
        } catch (Throwable $e) { if ($this->isWizardCancellation($e)) throw $e; $this->error($e->getMessage()); return self::FAILURE; }
    }

    private function runner(string $path, string $arg = ''): void
    {
        $this->info('Primo passo concluso. Al termine di Artisan eseguire il runner esterno:');
        $this->line("clear\n".escapeshellarg(PHP_BINARY).' '.escapeshellarg($path).($arg ? ' '.$arg : ''));
        $this->line('Ripristino selettivo dei manifest: stesso runner con --restore. Nessun ripristino implicito di vendor o database.');
    }
}
