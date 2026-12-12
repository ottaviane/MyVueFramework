<?php
/** File: src/Auth/Managed/AuthReadiness.php — 0.4.0 — 2026-12-11.
 * Prerequisiti statici LOCAL/LDAP/HYBRID: nessun bind, SMTP, creazione account o modifica schema.
 * Esito generale rigoroso; distingue soltanto la configurazione LDAP assente per la guida NEW HYBRID.
 */
namespace MyVueFramework\Auth\Managed;
final class AuthReadiness
{
    public function inspect(): array
    {
        $issues = []; $warnings=[]; $pending = [];
        try {
            app(\MyVueFramework\Config\MyConfigService::class)->snapshot(false);
            $policy = app(AuthPolicy::class);
            $mode = $policy->mode();
            $route = app('router')->getRoutes()->getByName('login.store');
            if (!$route || !in_array(ConfigureAuthRequest::class, $route->middleware(), true)) $issues[] = 'Rotte MyAuth gestito mancanti o cache HOST precedente: verificare ownership e rigenerare la cache rotte.';
            if (in_array($mode, ['LDAP', 'hybrid'], true)) {
                if (!extension_loaded('ldap') || !config('myvue-framework.ldap.enabled')) $issues[] = 'Attivare il modulo LDAP e l’estensione PHP ldap.';
                $options = config('myvue-framework.auth.managed.ldap');
                // Un resolver dichiarato ma non funzionante è un errore, non una configurazione rinviabile.
                $resolver = $policy->resolver();
                if (!$options['directory'] || !$options['identity_attribute'] || !$resolver) $pending[] = 'Configurare directory, ID stabile e LdapIdentityResolver HOST.';
                if ($options['provisioning'] && (!$options['provisioner'] || !is_a($options['provisioner'], \MyVueFramework\Contracts\LdapAccountProvisioner::class, true))) $issues[] = 'Provisioning opt-in senza adapter HOST valido.';
                $host = config('myvue-framework.ldap.gc_host');
                $url = parse_url((string) $host);
                $tls = config('myvue-framework.ldap.use_tls');
                $timeout = (int) config('myvue-framework.ldap.net_timeout');
                // Un endpoint assente si può configurare in seguito; uno dichiarato ma
                // incompatibile con TLS o con timeout errato resta sempre bloccante.
                if (($host !== null && $host !== '' && (!$url || !in_array($url['scheme'] ?? '', ['ldap','ldaps'], true) || empty($url['host'])
                    || (($url['scheme'] ?? '') === 'ldap' && !$tls)
                    || (($url['scheme'] ?? '') === 'ldaps' && $tls))) || $timeout < 1 || $timeout > 30) {
                    $issues[] = 'Configurazione LDAP non valida; timeout 1–30 s, LDAPS oppure StartTLS, certificato verificabile.';
                }
                if ($host === null || $host === '' || !config('myvue-framework.ldap.base_dn') || !config('myvue-framework.ldap.bind_dn') || !config('myvue-framework.ldap.bind_password')) {
                    $pending[] = 'Configurazione LDAP protetta incompleta; timeout 1–30 s, LDAPS oppure StartTLS, certificato verificabile.';
                }
            }
            if ($mode !== 'LDAP') {
                if ($policy->feature('password_reset') || $policy->feature('email_verification')) {
                    try { app(\MyVueFramework\Mail\MyMailService::class)->assertReady(true); } catch (\RuntimeException) { if($policy->feature('email_verification'))$issues[]='Verifica email obbligatoria senza SMTP pronto.';else $warnings[]='Recupero password LOCAL non disponibile finché SMTP non sarà configurato; il login resta disponibile.'; }
                }
                if ($policy->feature('two_factor')) {
                    $guard = config('fortify.guard') ?: config('auth.defaults.guard');
                    $provider = config('auth.guards.'.$guard.'.provider'); $model = config('auth.providers.'.$provider.'.model');
                    if (!$model || !in_array(\Laravel\Fortify\TwoFactorAuthenticatable::class, class_uses_recursive($model), true)) $issues[] = 'Predisporre trait e schema Fortify 2FA nel modello HOST.';
                }
            }
            if($mode==='LDAP'&&$policy->localAdministratorsEnabled()) {
                if(!config('myvue-framework.groups.enabled'))$issues[]='Accesso amministrativo LOCAL: attivare MyGroups e dichiarare l’origine delle identità.';
                if($policy->feature('two_factor')){ $guard=config('fortify.guard')?:config('auth.defaults.guard');$provider=config('auth.guards.'.$guard.'.provider');$model=config('auth.providers.'.$provider.'.model')?:config('myvue-framework.groups.users.model');if(!$model||!in_array(\Laravel\Fortify\TwoFactorAuthenticatable::class,class_uses_recursive($model),true))$issues[]='2FA LOCAL in modalità LDAP: predisporre trait e schema Fortify HOST.';}
            }
            if($mode==='LDAP'&&$policy->localAdministratorsEnabled()&&$policy->feature('password_reset')&&!$policy->mailAvailable())$warnings[]='Recupero password LOCAL non disponibile: completare SMTP; accesso e cambio password LOCAL non dipendono dalla directory.';

            $installationPending = $mode === 'hybrid' && !$issues && (bool) $pending;
            $issues = array_merge($issues, $pending);
            return ['mode' => $mode,'localAdministration'=>$policy->localAdministratorsEnabled(), 'ready' => !$issues,
                'warnings'=>$warnings, 'issues' => $issues, 'installationPending' => $installationPending, 'functionalVerified' => false];
        } catch (\Throwable) { return ['mode' => null, 'ready' => false, 'issues' => ['Policy MyConfig o adapter HOST non disponibili. Accesso gestito sospeso.'], 'functionalVerified' => false]; }
    }
}
