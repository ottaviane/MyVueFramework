<?php
/** File: src/Auth/Managed/AuthReadiness.php — 0.2.1 — 2026-12-06.
 * Prerequisiti statici LOCAL/LDAP: nessun bind, SMTP, creazione account o modifica schema.
 */
namespace MyVueFramework\Auth\Managed;
final class AuthReadiness
{
    public function inspect(): array
    {
        $issues = []; $warnings=[];
        try {
            app(\MyVueFramework\Config\MyConfigService::class)->snapshot(false);
            $policy = app(AuthPolicy::class);
            $mode = $policy->mode();
            $route = app('router')->getRoutes()->getByName('login.store');
            if (!$route || !in_array(ConfigureAuthRequest::class, $route->middleware(), true)) $issues[] = 'Rotte MyAuth gestito mancanti o cache HOST precedente: verificare ownership e rigenerare la cache rotte.';
            if ($mode === 'LDAP') {
                if (!extension_loaded('ldap') || !config('myvue-framework.ldap.enabled')) $issues[] = 'Attivare il modulo LDAP e l’estensione PHP ldap.';
                $options = config('myvue-framework.auth.managed.ldap');
                if (!$options['directory'] || !$options['identity_attribute'] || !$policy->resolver()) $issues[] = 'Configurare directory, ID stabile e LdapIdentityResolver HOST.';
                if ($options['provisioning'] && (!$options['provisioner'] || !is_a($options['provisioner'], \MyVueFramework\Contracts\LdapAccountProvisioner::class, true))) $issues[] = 'Provisioning opt-in senza adapter HOST valido.';
                $url = parse_url((string) config('myvue-framework.ldap.gc_host'));
                if (!$url || !in_array($url['scheme'] ?? '', ['ldap','ldaps'], true) || empty($url['host'])
                    || (($url['scheme'] ?? '') === 'ldap' && !config('myvue-framework.ldap.use_tls'))
                    || (($url['scheme'] ?? '') === 'ldaps' && config('myvue-framework.ldap.use_tls'))
                    || !config('myvue-framework.ldap.base_dn') || !config('myvue-framework.ldap.bind_dn') || !config('myvue-framework.ldap.bind_password')
                    || (int) config('myvue-framework.ldap.net_timeout') < 1 || (int) config('myvue-framework.ldap.net_timeout') > 30) $issues[] = 'Configurazione LDAP protetta incompleta; timeout 1–30 s, LDAPS oppure StartTLS, certificato verificabile.';
            } else {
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

            return ['mode' => $mode,'localAdministration'=>$policy->localAdministratorsEnabled(), 'ready' => !$issues, 'warnings'=>$warnings, 'issues' => $issues, 'functionalVerified' => false];
        } catch (\Throwable) { return ['mode' => null, 'ready' => false, 'issues' => ['Policy MyConfig o adapter HOST non disponibili. Accesso gestito sospeso.'], 'functionalVerified' => false]; }
    }
}
