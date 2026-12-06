<?php
/**
 * File: src/Ldap/LdapUsersService.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL LDAP; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Services/Ldap/LdapUsersService.php
 * Scopo: Normalizzatore Active Directory storico, incluse euristiche nome/cognome; nessuna sincronizzazione di utenti.
 * Configurazione senza server o credenziali predefinite; ext-ldap/mbstring richieste al solo utilizzo.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

// file: app/Services/Ldap/LdapUsersService.php

namespace MyVueFramework\Ldap;

use Illuminate\Support\Str;

final class LdapUsersService
{
    public function __construct(
        private readonly LdapCoreService $ldap
    ) {}


    /*
    |--------------------------------------------------------------------------
    | Public API
    |--------------------------------------------------------------------------
    */


    public function all(): array
    {
        if (!config('myvue-framework.ldap.users_enabled', false)) {
            throw new \LogicException('La normalizzazione Active Directory è disattivata.');
        }
        $entries = $this->ldap->searchPaged(
            attributes: $this->attributes()
        );

        $users = [];

        foreach ($entries as $entry) {

            $user = $this->normalize($entry);

            if (!$user['username']) continue;

            $users[] = $user;
        }

        usort(
            $users,
            fn ($a, $b) =>
                strcasecmp(
                    ($a['cognome'] ?? '').' '.($a['nome'] ?? ''),
                    ($b['cognome'] ?? '').' '.($b['nome'] ?? '')
                )
        );

        return $users;
    }


    /*
    |--------------------------------------------------------------------------
    | LDAP attributes
    |--------------------------------------------------------------------------
    */


    private function attributes(): array
    {
        $configured = config('myvue-framework.ldap.attributes', []);

        $extra = [
            'cn',
            'name',
            'sn',
            'givenName',
            'initials',
            'displayName',

            'sAMAccountName',
            'userPrincipalName',
            'mail',

            'userAccountControl',
            'distinguishedName',

            'objectGUID',
            'objectSid',

            'employeeID',
            'employeeNumber',

            'department',
            'title',
            'company',
            'description',
            'physicalDeliveryOfficeName',

            'telephoneNumber',
            'mobile',
            'facsimileTelephoneNumber',

            'streetAddress',
            'l',
            'st',
            'postalCode',

            'memberOf',

            'whenCreated',
            'whenChanged',

            'accountExpires',
            'pwdLastSet',

            'lastLogon',
            'lastLogonTimestamp',
            'logonCount',
            'badPwdCount',
            'primaryGroupID',
        ];

        return array_values(array_unique([
            ...$configured,
            ...$extra,
        ]));
    }


    /*
    |--------------------------------------------------------------------------
    | Normalize
    |--------------------------------------------------------------------------
    */


    private function normalize(array $entry): array
    {
        $attributes = $entry['attributes'] ?? [];

        $principalName = strtolower(trim(
            $this->first($attributes, 'userprincipalname') ?? ''
        ));

        $username = $this->usernameFromPrincipal($principalName);

        $mail = strtolower(trim(
            $this->first($attributes, 'mail') ?? ''
        ));

        $displayName = $this->cleanDisplayName(
            $this->first($attributes, 'displayname')
            ?? $this->first($attributes, 'cn')
            ?? ''
        );

        $cn = $this->cleanDisplayName(
            $this->first($attributes, 'cn') ?? ''
        );

        $sn = $this->cleanDisplayName(
            $this->first($attributes, 'sn') ?? ''
        );

        $givenName = $this->cleanDisplayName(
            $this->first($attributes, 'givenname') ?? ''
        );


        /*
        |--------------------------------------------------------------------------
        | Nome / cognome
        |--------------------------------------------------------------------------
        |
        | La fonte primaria è:
        |
        |     sn
        |     givenName
        |
        | displayName + username viene usato esclusivamente come fallback.
        |
        */

        if ($sn !== '' && $givenName !== '') {

            $person = [
                'cognome' => mb_strtoupper($sn),
                'nome' => mb_strtoupper($givenName),
                'source' => 'sn+givenName',
                'confidence' => 'high',
            ];

        } else {

            $person = $this->splitPersonName(
                $displayName ?: $cn,
                $username
            );
        }


        $uac = (int) (
            $this->first($attributes, 'useraccountcontrol') ?? 0
        );


        return [

            /*
            |--------------------------------------------------------------------------
            | Identità applicativa
            |--------------------------------------------------------------------------
            */

            'username' => $username,

            'user_principal_name' =>
                $principalName !== '' ? $principalName : null,

            'mail' =>
                $mail !== '' ? $mail : null,


            /*
            |--------------------------------------------------------------------------
            | Anagrafica
            |--------------------------------------------------------------------------
            */

            'display_name' => $displayName,
            'cn' => $cn,

            'sn' => $sn,
            'given_name' => $givenName,

            'cognome' => $person['cognome'],
            'nome' => $person['nome'],

            'name_parse_source' => $person['source'],
            'name_parse_confidence' => $person['confidence'],


            /*
            |--------------------------------------------------------------------------
            | LDAP identity
            |--------------------------------------------------------------------------
            */

            'sam_account_name' =>
                $this->first($attributes, 'samaccountname'),

            'dn' =>
                $entry['dn']
                ?? $this->first($attributes, 'distinguishedname'),

            'object_guid' =>
                $this->first($attributes, 'objectguid'),

            'object_sid' =>
                $this->first($attributes, 'objectsid'),

            'user_account_control' => $uac,

            'enabled' => ($uac & 2) === 0,


            /*
            |--------------------------------------------------------------------------
            | Organizzazione
            |--------------------------------------------------------------------------
            */

            'employee_id' =>
                $this->first($attributes, 'employeeid'),

            'employee_number' =>
                $this->first($attributes, 'employeenumber'),

            'department' =>
                $this->first($attributes, 'department'),

            'title' =>
                $this->first($attributes, 'title'),

            'company' =>
                $this->first($attributes, 'company'),

            'description' =>
                $this->first($attributes, 'description'),

            'office' =>
                $this->first(
                    $attributes,
                    'physicaldeliveryofficename'
                ),


            /*
            |--------------------------------------------------------------------------
            | Contatti
            |--------------------------------------------------------------------------
            */

            'telephone' =>
                $this->first($attributes, 'telephonenumber'),

            'mobile' =>
                $this->first($attributes, 'mobile'),

            'fax' =>
                $this->first(
                    $attributes,
                    'facsimiletelephonenumber'
                ),

            'street_address' =>
                $this->first($attributes, 'streetaddress'),

            'city' =>
                $this->first($attributes, 'l'),

            'state' =>
                $this->first($attributes, 'st'),

            'postal_code' =>
                $this->first($attributes, 'postalcode'),


            /*
            |--------------------------------------------------------------------------
            | Groups
            |--------------------------------------------------------------------------
            */

            'member_of' =>
                $this->values($attributes, 'memberof'),


            /*
            |--------------------------------------------------------------------------
            | Dates / account
            |--------------------------------------------------------------------------
            */

            'when_created' =>
                $this->first($attributes, 'whencreated'),

            'when_changed' =>
                $this->first($attributes, 'whenchanged'),

            'account_expires' =>
                $this->first($attributes, 'accountexpires'),

            'pwd_last_set' =>
                $this->first($attributes, 'pwdlastset'),

            'last_logon' =>
                $this->first($attributes, 'lastlogon'),

            'last_logon_timestamp' =>
                $this->first($attributes, 'lastlogontimestamp'),

            'logon_count' =>
                $this->first($attributes, 'logoncount'),

            'bad_pwd_count' =>
                $this->first($attributes, 'badpwdcount'),

            'primary_group_id' =>
                $this->first($attributes, 'primarygroupid'),


            /*
            |--------------------------------------------------------------------------
            | Raw
            |--------------------------------------------------------------------------
            */

            'raw' => $attributes,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Username
    |--------------------------------------------------------------------------
    */


    private function usernameFromPrincipal(?string $principal): ?string
    {
        $principal = strtolower(trim((string) $principal));

        if ($principal === '') return null;

        $username = strtolower(
            trim(Str::before($principal, '@'))
        );

        return $username !== '' ? $username : null;
    }


    /*
    |--------------------------------------------------------------------------
    | Fallback nome / cognome
    |--------------------------------------------------------------------------
    */


    private function splitPersonName(
        string $displayName,
        ?string $username
    ): array {

        $displayName = $this->cleanDisplayName($displayName);

        if ($displayName === '') {
            return [
                'cognome' => '',
                'nome' => '',
                'source' => 'none',
                'confidence' => 'none',
            ];
        }

        $tokens = preg_split(
            '/\s+/u',
            $displayName,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        if (!$tokens) {
            return [
                'cognome' => '',
                'nome' => '',
                'source' => 'none',
                'confidence' => 'none',
            ];
        }

        if (count($tokens) === 1) {
            return [
                'cognome' => mb_strtoupper(
                    $this->removeTrailingNumbers($tokens[0])
                ),
                'nome' => '',
                'source' => 'display_name',
                'confidence' => 'low',
            ];
        }


        $username = strtolower(trim((string) $username));

        $usernameName = '';
        $usernameSurname = '';

        if (str_contains($username, '.')) {
            $usernameName = Str::before($username, '.');
            $usernameSurname = Str::after($username, '.');
        }

        $usernameName = preg_replace(
            '/\d+$/',
            '',
            $usernameName
        );

        $usernameNameComparable =
            $this->comparable($usernameName);

        $usernameSurnameComparable =
            $this->comparable($usernameSurname);


        /*
        |--------------------------------------------------------------------------
        | Cerca cognome da sinistra
        |--------------------------------------------------------------------------
        |
        | giovanni1.deluca
        |
        | DE       => de
        | DE LUCA  => deluca
        |
        */

        if ($usernameSurnameComparable !== '') {

            for ($i = 1; $i < count($tokens); $i++) {

                $surname = implode(
                    ' ',
                    array_slice($tokens, 0, $i)
                );

                if (
                    $this->comparable($surname)
                    !== $usernameSurnameComparable
                ) {
                    continue;
                }

                $name = implode(
                    ' ',
                    array_slice($tokens, $i)
                );

                return [
                    'cognome' => mb_strtoupper(
                        $this->removeTrailingNumbers($surname)
                    ),

                    'nome' => mb_strtoupper(
                        $this->removeTrailingNumbers($name)
                    ),

                    'source' =>
                        'display_name+username_surname',

                    'confidence' => 'high',
                ];
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Cerca nome da destra
        |--------------------------------------------------------------------------
        */

        if ($usernameNameComparable !== '') {

            for ($i = count($tokens) - 1; $i >= 1; $i--) {

                $name = implode(
                    ' ',
                    array_slice($tokens, $i)
                );

                if (
                    $this->comparable(
                        $this->removeTrailingNumbers($name)
                    )
                    !== $usernameNameComparable
                ) {
                    continue;
                }

                $surname = implode(
                    ' ',
                    array_slice($tokens, 0, $i)
                );

                return [
                    'cognome' => mb_strtoupper(
                        $this->removeTrailingNumbers($surname)
                    ),

                    'nome' => mb_strtoupper(
                        $this->removeTrailingNumbers($name)
                    ),

                    'source' =>
                        'display_name+username_name',

                    'confidence' => 'high',
                ];
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Ultimo fallback
        |--------------------------------------------------------------------------
        */

        return [
            'cognome' => mb_strtoupper(
                $this->removeTrailingNumbers($tokens[0])
            ),

            'nome' => mb_strtoupper(
                $this->removeTrailingNumbers(
                    implode(
                        ' ',
                        array_slice($tokens, 1)
                    )
                )
            ),

            'source' => 'display_name_fallback',
            'confidence' => 'low',
        ];
    }


    private function comparable(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') return '';

        $value = Str::ascii($value);
        $value = mb_strtolower($value);

        return preg_replace(
            '/[^a-z0-9]/',
            '',
            $value
        ) ?? '';
    }


    private function cleanDisplayName(?string $value): string
    {
        $value = trim((string) $value);

        $value = preg_replace(
            "/'{2,}/u",
            "'",
            $value
        );

        $value = preg_replace(
            '/\s+/u',
            ' ',
            $value
        );

        return trim($value ?? '');
    }


    private function removeTrailingNumbers(string $value): string
    {
        $parts = preg_split(
            '/\s+/u',
            trim($value),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        if (!$parts) return '';

        foreach ($parts as &$part) {
            $part = preg_replace(
                '/(?<=\p{L})\d+$/u',
                '',
                $part
            ) ?? $part;
        }

        unset($part);

        return implode(' ', $parts);
    }


    /*
    |--------------------------------------------------------------------------
    | LDAP helpers
    |--------------------------------------------------------------------------
    */


    private function first(
        array $attributes,
        string $name
    ): ?string {

        $values = $this->values(
            $attributes,
            $name
        );

        return $values[0] ?? null;
    }


    private function values(
        array $attributes,
        string $name
    ): array {

        $name = strtolower($name);

        $values = $attributes[$name] ?? [];

        if (!is_array($values)) return [];

        return array_values($values);
    }
}