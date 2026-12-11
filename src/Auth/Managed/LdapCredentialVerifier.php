<?php
/** File: src/Auth/Managed/LdapCredentialVerifier.php — 0.2.0 — 2026-12-07.
 * Recupera protocollo/ricerca/bind LDAP generici storici tramite LdapCoreService.
 * TLS verificato, filtro escaped, ID univoco, timeout finiti; nessun AuthServer privato.
 * Riassociazione/bind sul client dedicato per richiesta, sempre disconnesso; niente password persistite.
 */
namespace MyVueFramework\Auth\Managed;
use MyVueFramework\Ldap\LdapCoreService;
use RuntimeException;

class LdapCredentialVerifier
{
    /** Valori escaped dal client nativo; modelli di filtro privati HOST. */
    public function searchFilter(string $input): string
    {
        $mode=app(\MyVueFramework\Auth\LoginIdentifiers::class)->mode();$input=trim($input);
        $template=(string)config('myvue-framework.auth.managed.ldap.filter','(uid={username})');
        $custom=$template!=='(uid={username})';$filters=[];
        foreach($mode==='both'?['username','email']:[$mode] as $kind) {
            $attribute=config('myvue-framework.auth.managed.ldap.'.$kind.'_attribute',$kind==='email'?'mail':'uid');
            if(!is_string($attribute)||!preg_match('/\\A[a-zA-Z][a-zA-Z0-9-]*\\z/D',$attribute))throw new RuntimeException('Attributo LDAP non valido.');
            $value=$input;
            if($kind==='username')$value=app(\MyVueFramework\Auth\LoginIdentifiers::class)->usernameValue($value);
            $value=ldap_escape($value,'',LDAP_ESCAPE_FILTER);
            $pattern=$kind==='username'&&$custom?$template:($kind==='email'?config('myvue-framework.auth.managed.ldap.email_filter'):null);
            if($kind==='email'&&$custom&&!$pattern)throw new RuntimeException('Filtro email LDAP HOST esplicito richiesto per preservare le restrizioni del filtro personalizzato.');
            if($pattern!==null) {
                $token='{'.$kind.'}';
                if(!is_string($pattern)||substr_count($pattern,$token)!==1||str_contains(str_replace($token,'',$pattern),'{'))throw new RuntimeException('Modello filtro LDAP non valido.');
                $filters[]=str_replace($token,$value,$pattern);
            } else $filters[]='('.$attribute.'='.$value.')';
        }
        return count($filters)===1?$filters[0]:'(|'.implode('',$filters).')';
    }

    public function verify(string $username, #[\SensitiveParameter] string $password): ?LdapIdentity
    {
        if ($username === '' || $password === '' || str_contains($username, "\0") || strlen($username) > 254 || strlen($password) > 4096) return null;
        if (!extension_loaded('ldap') || !config('myvue-framework.ldap.enabled')) throw new RuntimeException('LDAP non disponibile o non attivato dall’HOST.');
        $url = (string) config('myvue-framework.ldap.gc_host');
        if (!str_starts_with($url, 'ldaps://') && !config('myvue-framework.ldap.use_tls', true)) throw new RuntimeException('LDAP richiede LDAPS o StartTLS verificato.');
        $parts = parse_url($url);
        if (!$parts || !in_array($parts['scheme'] ?? '', ['ldap','ldaps'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || (int) config('myvue-framework.ldap.net_timeout') < 1 || (int) config('myvue-framework.ldap.net_timeout') > 30
            || !config('myvue-framework.ldap.base_dn') || !config('myvue-framework.ldap.bind_password')
            || (($parts['scheme'] ?? '') === 'ldaps' && config('myvue-framework.ldap.use_tls'))) {
            throw new RuntimeException('Configurare URI LDAP/LDAPS, timeout 1–30 secondi, bind privato e StartTLS solo con ldap://.');
        }
        $template = (string) config('myvue-framework.auth.managed.ldap.filter', '(uid={username})');
        $attribute = (string) config('myvue-framework.auth.managed.ldap.identity_attribute', 'entryUUID');
        $directory = (string) config('myvue-framework.auth.managed.ldap.directory', '');
        if (substr_count($template, '{username}') !== 1 || !preg_match('/\A[a-zA-Z][a-zA-Z0-9-]*\z/D', $attribute) || $directory === '') throw new RuntimeException('Configurare filtro e identificativo stabile della directory LDAP.');
        $client = new LdapCoreService();
        try {
            // La policy di certificato viene imposta prima della negoziazione TLS, mai NEVER/ALLOW.
            if (!ldap_set_option(null, LDAP_OPT_X_TLS_REQUIRE_CERT, LDAP_OPT_X_TLS_DEMAND)) throw new RuntimeException();
            $connection = $client->connect();
            $filter = $this->searchFilter($username);
            $search = @ldap_search($connection, (string) config('myvue-framework.ldap.base_dn'), $filter, [$attribute], 0, 2, min(30, max(1, (int) config('myvue-framework.ldap.timelimit', 10))));
            if ($search === false) throw new RuntimeException();
            if (ldap_count_entries($connection, $search) !== 1) return null;
            $entry = ldap_first_entry($connection, $search);
            $dn = ldap_get_dn($connection, $entry); $ids = ldap_get_values_len($connection, $entry, $attribute);
            if (!$dn || !$ids || ($ids['count'] ?? 0) !== 1 || $ids[0] === '') return null;
            if (!@ldap_bind($connection, $dn, $password)) {
                if (ldap_errno($connection) === 49) return null;
                throw new RuntimeException();
            }
            return new LdapIdentity($directory, base64_encode($ids[0]));
        } catch (\Throwable) { throw new RuntimeException('Verifica LDAP temporaneamente non disponibile. Nessun accesso LOCAL alternativo consentito.'); }
        finally { $password = ''; $client->disconnect(); }
    }
}
