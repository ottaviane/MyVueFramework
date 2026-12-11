<?php
/** File: src/Console/Commands/MailCommand.php — 0.1.0 — 2026-12-06.
 * myvue:mail: controlli senza connessione; prova invio solo con consenso HOST e conferma.
 */
namespace MyVueFramework\Console\Commands;

use Illuminate\Console\Command;
use MyVueFramework\Mail\MyMailService;

final class MailCommand extends Command
{
    protected $signature = 'myvue:mail {--send-test : Invia una email di prova} {--to= : Destinatario della prova} {--yes : Conferma esplicita dell’invio}';
    protected $description = 'Verifica la configurazione SMTP Laravel senza mostrare credenziali; invio di prova facoltativo';

    public function handle(MyMailService $mail): int
    {
        try {
            $s = $mail->check();
            $this->table(['Controllo','Esito'], [['Configurazione', $s['ready'] ? 'pronta (consegna non verificata)' : 'incompleta'], ['TLS obbligatorio', $s['tlsRequired'] ? 'sì' : 'no, solo sviluppo']]);
            foreach ($s['issues'] as $issue) $this->warn($issue);
            $this->line($s['instructions']);
            if (!$this->option('send-test')) return $s['ready'] ? self::SUCCESS : self::FAILURE;
            if (!config('myvue-framework.mail.console_send', false)) throw new \RuntimeException('Invio console non autorizzato dalla configurazione HOST.');
            $to = $this->option('to') ?: ($this->input->isInteractive() ? $this->ask('A quale indirizzo inviare la prova?') : null);
            if (!$to || (!$this->option('yes') && (!$this->input->isInteractive() || !$this->confirm('Inviare ora il messaggio SMTP di prova?', false)))) return self::FAILURE;
            $this->info($mail->sendTest($to)['message']); return self::SUCCESS;
        } catch (\RuntimeException $error) { $this->error($error->getMessage()); return self::FAILURE; }
    }
}
