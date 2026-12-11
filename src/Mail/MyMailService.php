<?php
/**
 * File: src/Mail/MyMailService.php — Versione componente: 0.1.0 — 2026-12-06
 * Mail Laravel nativo: SMTP da config/mail.php/.env, mai credenziali in MyConfig.
 * API check(): metadati sanitizzati; sendTest(to): invio esplicito, sincrono e limitato.
 * Nessuna connessione SMTP durante check(), nessun output SMTP o errore grezzo nei log.
 */
namespace MyVueFramework\Mail;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use MyVueFramework\Config\MyConfigService;
use RuntimeException;

final class MyMailService
{
    public function enabled(): bool
    {
        return config('myvue-framework.mail.enabled', false)
            && app(MyConfigService::class)->get('mail.enabled') === true;
    }

    public function check(): array
    {
        app(MyConfigService::class)->snapshot(false); // Diagnosi in sola lettura, cache compresa.
        $issues = [];
        if (!$this->enabled()) $issues[] = 'Modulo MyMail disattivato.';
        $name = config('myvue-framework.mail.mailer') ?: config('mail.default');
        $transport = config('mail.mailers.'.$name, []);
        if (($transport['transport'] ?? null) !== 'smtp') $issues[] = 'Selezionare un mailer SMTP nativo Laravel; log/array non provano la consegna.';
        $url = isset($transport['url']) && $transport['url'] ? parse_url($transport['url']) : [];
        if ($url === false) { $issues[] = 'URL SMTP non valido.'; $url = []; }
        if (!($url['host'] ?? $transport['host'] ?? null)) $issues[] = 'Host SMTP non configurato.';
        $port = $url['port'] ?? $transport['port'] ?? 587;
        if (filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false) $issues[] = 'Porta SMTP non valida.';
        if (!filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)) $issues[] = 'Indirizzo mittente non valido.';
        $scheme = $url['scheme'] ?? $transport['scheme'] ?? 'smtp';
        if (!in_array($scheme, ['smtp','smtps'], true)) $issues[] = 'Schema SMTP non supportato: utilizzare smtp o smtps.';
        $version = class_exists(\Composer\InstalledVersions::class) && \Composer\InstalledVersions::isInstalled('symfony/mailer') ? \Composer\InstalledVersions::getVersion('symfony/mailer') : null;
        $safeMailer = is_string($version) && preg_match('/^(\d+)\.(\d+)\.(\d+)/', $version, $v)
            && (((int) $v[1] === 7 && version_compare($version, '7.4.24', '>=')) || ((int) $v[1] === 8 && version_compare($version, '8.1.12', '>=')));
        if (!$safeMailer) $issues[] = 'Richiesto Symfony Mailer con correzioni TLS: ^7.4.24 o ^8.1.12; verificare il lock con consenso HOST prima di aggiornare.';
        // TLS è imposto da MailPolicy prima della costruzione del trasporto Laravel.
        if (!config('myvue-framework.mail.require_tls', true) && !app()->environment(['local', 'testing'])) $issues[] = 'TLS obbligatorio fuori da local/testing.';
        return ['ready' => !$issues, 'issues' => $issues, 'mailer' => is_string($name) ? $name : null,
            'tlsRequired' => (bool) config('myvue-framework.mail.require_tls', true),
            'credentialsConfigured' => (bool) ($url['pass'] ?? $transport['password'] ?? false),
            'deliveryVerified' => false,
            'instructions' => 'Configurare MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_SCHEME, MAIL_USERNAME, MAIL_PASSWORD e MAIL_FROM_ADDRESS nell’ambiente privato Laravel.'];
    }

    public function assertReady(bool $nativeNotifications = false): void
    {
        if (!$this->check()['ready']) throw new RuntimeException('MyMail non pronto: verificare la configurazione SMTP privata.');
        if ($nativeNotifications && config('myvue-framework.mail.mailer') && config('myvue-framework.mail.mailer') !== config('mail.default')) {
            throw new RuntimeException('Le notifiche auth native devono utilizzare il mailer predefinito Laravel verificato da MyMail.');
        }
    }

    public function sendTest(string $recipient, string $actor = 'console'): array
    {
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $recipient)) throw new RuntimeException('Destinatario non valido.');
        $this->assertReady();
        $key = 'myvue:mail:test:'.hash('sha256', $actor);
        if (RateLimiter::tooManyAttempts($key, 3)) throw new RuntimeException('Limite raggiunto: attendere prima di un altro invio di prova.');
        RateLimiter::hit($key, 3600);
        try {
            Mail::mailer(config('myvue-framework.mail.mailer') ?: config('mail.default'))
                ->send(config('myvue-framework.mail.test_view', 'myvue::mail.test'), ['application' => config('app.name')],
                    fn ($message) => $message->to($recipient)->subject('Verifica email '.config('app.name')));
        } catch (\Throwable) {
            throw new RuntimeException('Invio non riuscito. Verificare rete, TLS e credenziali sul server; dettagli riservati non esposti.');
        }
        return ['accepted' => true, 'message' => 'Messaggio accettato dal trasporto SMTP; verificare la ricezione nella casella.'];
    }
}
