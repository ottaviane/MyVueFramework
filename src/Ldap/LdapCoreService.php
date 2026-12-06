<?php
/**
 * File: src/Ldap/LdapCoreService.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL LDAP; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Services/Ldap/LdapCoreService.php
 * Scopo: Client LDAP paginato.
 * Configurazione senza server o credenziali predefinite; ext-ldap/mbstring richieste al solo utilizzo.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

// file: app/Services/Ldap/LdapCoreService.php

namespace MyVueFramework\Ldap;

use RuntimeException;

final class LdapCoreService
{
    private const PAGED_RESULTS_OID = '1.2.840.113556.1.4.319';

    private $connection = null;


    /*
    |--------------------------------------------------------------------------
    | Connection
    |--------------------------------------------------------------------------
    */


    public function connect()
    {
        if (!config('myvue-framework.ldap.enabled', false)) {
            throw new RuntimeException('Il modulo LDAP è disattivato.');
        }
        if ($this->connection) return $this->connection;

        if (!extension_loaded('ldap')) {
            throw new RuntimeException('Estensione PHP LDAP non disponibile.');
        }

        $host = config('myvue-framework.ldap.gc_host');
        $port = (int) config('myvue-framework.ldap.gc_port', 3268);

        if (!$host) {
            throw new RuntimeException('LDAP_GC_HOST non configurato.');
        }

        $ldap = @ldap_connect($host, $port);

        if (!$ldap) {
            throw new RuntimeException("Impossibile connettersi a LDAP {$host}:{$port}.");
        }

        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, (int) config('myvue-framework.ldap.version', 3));
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);

        $netTimeout = (int) config('myvue-framework.ldap.net_timeout', 5);

        if ($netTimeout > 0) {
            ldap_set_option($ldap, LDAP_OPT_NETWORK_TIMEOUT, $netTimeout);
        }

        $timelimit = (int) config('myvue-framework.ldap.timelimit', 30);

        if ($timelimit > 0) {
            ldap_set_option($ldap, LDAP_OPT_TIMELIMIT, $timelimit);
        }

        if (config('myvue-framework.ldap.use_tls')) {
            if (!@ldap_start_tls($ldap)) {
                throw new RuntimeException(
                    'LDAP StartTLS fallito: '.ldap_error($ldap)
                );
            }
        }

        $bindDn = config('myvue-framework.ldap.bind_dn');
        $bindPassword = config('myvue-framework.ldap.bind_password');

        if (!$bindDn) {
            throw new RuntimeException('LDAP_BIND_DN non configurato.');
        }

        if (!@ldap_bind($ldap, $bindDn, $bindPassword)) {
            throw new RuntimeException(
                'LDAP bind fallito: '.ldap_error($ldap)
            );
        }

        $this->connection = $ldap;

        return $this->connection;
    }


    public function disconnect(): void
    {
        if (!$this->connection) return;

        @ldap_unbind($this->connection);

        $this->connection = null;
    }


    /*
    |--------------------------------------------------------------------------
    | Ping
    |--------------------------------------------------------------------------
    */


    public function ping(): array
    {
        $this->connect();

        return [
            'ok' => true,
            'host' => config('myvue-framework.ldap.gc_host'),
            'port' => (int) config('myvue-framework.ldap.gc_port', 3268),
            'base_dn' => config('myvue-framework.ldap.base_dn'),
            'filter' => config('myvue-framework.ldap.filter'),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Search paged
    |--------------------------------------------------------------------------
    */


    public function searchPaged(
        ?string $baseDn = null,
        ?string $filter = null,
        ?array $attributes = null
    ): array {

        $ldap = $this->connect();

        $baseDn ??= config('myvue-framework.ldap.base_dn');
        $filter ??= config('myvue-framework.ldap.filter');
        $attributes ??= config('myvue-framework.ldap.attributes', []);

        if (!$baseDn) {
            throw new RuntimeException('LDAP_BASE_DN non configurato.');
        }

        if (!$filter) {
            throw new RuntimeException('LDAP_FILTER non configurato.');
        }

        $pageSize = max(1, (int) config('myvue-framework.ldap.page_size', 2000));
        $timelimit = max(0, (int) config('myvue-framework.ldap.timelimit', 30));

        $cookie = '';
        $result = [];

        do {

            $controls = [[
                'oid' => self::PAGED_RESULTS_OID,
                'iscritical' => true,
                'value' => [
                    'size' => $pageSize,
                    'cookie' => $cookie,
                ],
            ]];

            $search = @ldap_search(
                $ldap,
                $baseDn,
                $filter,
                $attributes,
                0,
                0,
                $timelimit,
                LDAP_DEREF_NEVER,
                $controls
            );

            if ($search === false) {
                throw new RuntimeException(
                    'LDAP search fallita: '.ldap_error($ldap)
                );
            }

            $entries = ldap_get_entries($ldap, $search);

            if ($entries === false) {
                throw new RuntimeException(
                    'ldap_get_entries fallita: '.ldap_error($ldap)
                );
            }

            $count = (int) ($entries['count'] ?? 0);

            for ($i = 0; $i < $count; $i++) {
                $result[] = $this->normalizeRawEntry($entries[$i]);
            }

            $errorCode = 0;
            $matchedDn = null;
            $errorMessage = null;
            $referrals = null;
            $serverControls = null;

            if (!@ldap_parse_result(
                $ldap,
                $search,
                $errorCode,
                $matchedDn,
                $errorMessage,
                $referrals,
                $serverControls
            )) {
                throw new RuntimeException(
                    'ldap_parse_result fallita: '.ldap_error($ldap)
                );
            }

            if ($errorCode !== 0) {
                throw new RuntimeException(
                    "LDAP result error {$errorCode}: ".
                    ($errorMessage ?: ldap_error($ldap))
                );
            }

            $cookie = $this->extractPagedCookie($serverControls);

            @ldap_free_result($search);

        } while ($cookie !== '');

        return $result;
    }


    /*
    |--------------------------------------------------------------------------
    | Raw normalization
    |--------------------------------------------------------------------------
    */


    private function normalizeRawEntry(array $entry): array
    {
        $attributes = [];

        $count = (int) ($entry['count'] ?? 0);

        for ($i = 0; $i < $count; $i++) {

            $originalName = $entry[$i] ?? null;

            if (!$originalName) continue;

            $key = strtolower($originalName);

            $values = $entry[$key] ?? $entry[$originalName] ?? null;

            if (!is_array($values)) continue;

            $valueCount = (int) ($values['count'] ?? 0);

            $normalizedValues = [];

            for ($v = 0; $v < $valueCount; $v++) {

                if (!array_key_exists($v, $values)) continue;

                $normalizedValues[] = $this->safeString($values[$v]);
            }

            $attributes[$key] = $normalizedValues;
        }

        return [
            'dn' => isset($entry['dn'])
                ? $this->safeString($entry['dn'])
                : null,

            'attributes' => $attributes,
        ];
    }


    private function safeString(mixed $value): string
    {
        $value = (string) $value;

        if (mb_check_encoding($value, 'UTF-8')) return $value;

        return base64_encode($value);
    }


    private function extractPagedCookie(?array $controls): string
    {
        if (!$controls) return '';

        if (isset(
            $controls[self::PAGED_RESULTS_OID]['value']['cookie']
        )) {
            return (string)
                $controls[self::PAGED_RESULTS_OID]['value']['cookie'];
        }

        foreach ($controls as $control) {

            if (!is_array($control)) continue;

            if (($control['oid'] ?? null) !== self::PAGED_RESULTS_OID) {
                continue;
            }

            return (string) ($control['value']['cookie'] ?? '');
        }

        return '';
    }


    public function __destruct()
    {
        $this->disconnect();
    }
}