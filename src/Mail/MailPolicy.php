<?php
/** File: src/Mail/MailPolicy.php — 0.1.0 — 2026-12-06.
 * Configura il trasporto nativo prima del suo utilizzo, solo con MyMail opt-in.
 * Nessun segreto serializzato, nessuna query o invio durante il bootstrap.
 */
namespace MyVueFramework\Mail;

final class MailPolicy
{
    public static function apply(): void
    {
        if (!config('myvue-framework.mail.enabled', false)) return;
        $name = config('myvue-framework.mail.mailer') ?: config('mail.default');
        $profile = config('mail.mailers.'.$name);
        if (!is_array($profile) || ($profile['transport'] ?? '') !== 'smtp') return;
        if (config('myvue-framework.mail.require_tls', true)) {
            // Anche una query nel MAIL_URL non può abbassare require_tls.
            if (!empty($profile['url'])) {
                $url = parse_url($profile['url']);
                if ($url === false) throw new \LogicException('MAIL_URL non valido.');
                parse_str($url['query'] ?? '', $options);
                if (isset($options['timeout']) && ((int) $options['timeout'] < 1 || (int) $options['timeout'] > 60)) throw new \LogicException('MAIL_URL richiede un timeout fra 1 e 60 secondi.');
                foreach (['require_tls','verify_peer','verify_peer_name','auto_tls'] as $option) {
                    if (isset($options[$option]) && !filter_var($options[$option], FILTER_VALIDATE_BOOL)) throw new \LogicException('MAIL_URL non può disabilitare TLS o la verifica del certificato.');
                }
            }
            $profile['stream']['ssl']['verify_peer'] = true;
            $profile['stream']['ssl']['verify_peer_name'] = true;
            $profile['stream']['ssl']['allow_self_signed'] = false;
            $profile['auto_tls'] = true;
            $profile['require_tls'] = true;
            $profile['verify_peer'] = true; $profile['verify_peer_name'] = true;
        }
        $profile['timeout'] = min(60, max(1, (int) config('myvue-framework.mail.timeout', 15)));
        config(['mail.mailers.'.$name => $profile]);
    }
}
