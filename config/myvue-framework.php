<?php
/**
 * File: config/myvue-framework.php
 * Versione componente: 0.4.0
 * Aggiornamento: 2026-12-05
 * Ambito: CORE configurazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Integrazione nuova del codice storico nel pacchetto
 * Scopo: Attivazione indipendente dei servizi core e dei moduli opzionali; nessun segreto o server predefinito.
 * Pubblicazione: tag myvue-framework-config. Callable cacheabili tramite Class@method o binding dei contratti.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

return [
    'theme' => ['catalogs' => []], // File JSON HOST pubblici, temi additivi completi; collisioni rifiutate.
    'config' => [
        'enabled' => false, // Attivare dopo migration e revisione delle policy HOST.
        'connection' => null,
        'cache_store' => null,
        'console_writes' => false, // Consenso HOST distinto dalle autorizzazioni installer.
        'max_import_bytes' => 1048576,
        'defaults' => [], // Sole chiavi del catalogo; TTL deriva sempre da session.lifetime.
        'policy' => [
            'locked' => [],
            'max_session_minutes' => null, // null: baseline session.lifetime HOST.
            'max_document_kib' => 20480,
            'max_drop_mib' => 20,
            'request_isolated' => false, // Dichiarare true solo con lifecycle verificato (PHP-FPM ordinario).
            'allow_session_revival' => false, // Un aumento/reset può riaccettare vecchie sessioni non eliminate.
        ],
        'abilities' => ['view' => null, 'manage' => null, 'export' => null, 'import' => null],
        'routes' => [
            'enabled' => true, 'prefix' => 'myvue/config', 'name' => 'myvue.config.',
            'public_middleware' => ['throttle:60,1'], // Stateless: non aggiungere web/StartSession.
            'admin_middleware' => ['web', 'auth', 'throttle:30,1'],
        ],
    ],
    'auth' => [
        'enabled' => false,
        'authenticator' => \MyVueFramework\Auth\LaravelAuthenticator::class,
        'guard' => null, // null: guard Laravel dell'host
        'username_input' => 'u',
        'password_input' => 'p',
        'username_column' => 'email', // configurabile, nessun model imposto
        'credentials' => null, // callable / Class@method(Request $request): array
        'validation' => null, // null: username/password richiesti; [] per adapter differenti
        'success_redirect' => '/',
        'logout_redirect' => '/',
        'login_page' => null, // pagina Inertia HOST; installer opt-in può predisporre il wrapper
        'csrf' => [
            'enabled' => true,
            'middleware_groups' => ['web'], // Solo il verificatore Laravel standard viene specializzato.
            'timeout_ms' => 15000,
        ],
        'login_response' => null, // callable / Class@method per GET login
        'routes' => [
            'enabled' => true,
            'login_uri' => '/login',
            'login_name' => 'login',
            'csrf_uri' => '/myvue/auth/csrf',
            'csrf_name' => 'myvue.auth.csrf',
            'logout_uri' => '/logout',
            'logout_name' => 'logout',
            'login_middleware' => ['web', 'guest'],
            'attempt_middleware' => ['web', 'guest', 'throttle:6,1'],
            'logout_middleware' => ['web', 'auth'],
        ],
    ],
    'session' => [
        'enabled' => false,
        'status' => \MyVueFramework\Session\UserActivity::class,
        'routes' => [
            'enabled' => true,
            'uri' => '/api/user-activity',
            'name' => 'api.user-activity.show',
            'aliases' => ['/my-session/status'],
            // Lettura cookie senza StartSession: il polling non rinnova la sessione.
            'middleware' => [\Illuminate\Cookie\Middleware\EncryptCookies::class],
        ],
    ],
    'inertia' => [
        'enabled' => false,
        'middleware_group' => 'web',
        'override_shared' => false,
        'user_resolver' => null, // callable / Class@method(Request $request)
        'user_fields' => ['name', 'email'], // id ottenuto da Authenticatable
    ],
    'audit' => ['enabled' => false, 'guard' => null],
    'ldap' => [
        'enabled' => false,
        'users_enabled' => false, // adapter Active Directory indipendente dal client base
        'gc_host' => null,
        'gc_port' => 3268,
        'bind_dn' => null,
        'bind_password' => null,
        'version' => 3,
        'use_tls' => true,
        'net_timeout' => 5,
        'timelimit' => 30,
        'base_dn' => null,
        'filter' => null,
        'attributes' => [],
        'page_size' => 2000,
    ],
    'digital_sign' => ['enabled' => false],
    'pdf' => ['enabled' => false],
    'files' => [
        'enabled' => false,
        'disk' => 'local', // definizione del disco nell'applicazione HOST
        'directory' => 'myvue-framework',
    ],
    'documentazione' => [
        'enabled' => false,
        'disk' => 'local',
        'directory' => 'documentazione',
        'page' => null, // pagina Inertia opzionale dell'host
        'routes' => [
            'enabled' => true,
            'prefix' => 'documentazione',
            'name' => 'documentazione.',
            'middleware' => ['web', 'auth'],
        ],
        // Gate dell'host; in assenza di definizioni l'accesso è negato.
        'abilities' => [
            'view' => 'myvue-documentazione.view',
            'manage' => 'myvue-documentazione.manage',
        ],
    ],
];
