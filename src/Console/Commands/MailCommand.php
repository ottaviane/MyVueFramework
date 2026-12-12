<?php
/** File: src/Console/Commands/MailCommand.php — 0.1.2 — 2026-12-11.
 * myvue:mail: controlli senza connessione; prova invio solo con consenso HOST e conferma.
 */
namespace MyVueFramework\Console\Commands;

use Illuminate\Console\Command;
use MyVueFramework\Mail\MyMailService;

final class MailCommand extends Command
{
    use \MyVueFramework\Console\Concerns\ConfirmsInItalian;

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
            $to = $this->option('to') ?: ($this->input->isInteractive() ? $this->askValidated('A quale indirizzo inviare la prova?', null, static function ($value) { if (!is_string($value)||!filter_var($value,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$value)) throw new \InvalidArgumentException('Inserire un indirizzo email valido, senza ritorni a capo.'); return $value; }) : null);
            if (!$to || (!$this->option('yes') && (!$this->input->isInteractive() || !$this->confirm('Inviare ora il messaggio SMTP di prova?', false)))) return self::FAILURE;
            $this->info($mail->sendTest($to)['message']); return self::SUCCESS;
        } catch (\RuntimeException $error) { if ($this->isWizardCancellation($error)) throw $error; $this->error($error->getMessage()); return self::FAILURE; }
    }
}
