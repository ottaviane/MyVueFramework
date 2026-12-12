<?php
/**
 * File: config/myvue-framework.php
 * Versione componente: 0.20.1
 * Aggiornamento: 2026-12-11
 * Ambito: CORE configurazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Integrazione nuova del codice storico nel pacchetto
 * Scopo: Attivazione indipendente dei servizi core e dei moduli opzionali; nessun segreto o server predefinito.
 * Pubblicazione: tag myvue-framework-config. Callable cacheabili tramite Class@method o binding dei contratti.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

return [
    'wiki' => [
        'enabled'=>false, 'connection'=>null, 'contract'=>'library-json-v1',
        'principal_alias'=>null, // Alias HOST obbligatorio; default WikiPrincipal riusa GroupUsers/MyGroups.
        'ownership_recovery'=>false, // Richiede anche Gate HOST esplicito, non ADMIN/DEVELOPER impliciti.
        'disk'=>'myvue-wiki', // Disco privato locale predefinito; eventuale definizione HOST preservata.
        'routes'=>['enabled'=>true,'prefix'=>'myvue/wiki','middleware'=>['web','throttle:90,1']],
        'page'=>null, // Wrapper Inertia HOST che usa MyWiki contract=library-json-v1.
        'share_targets'=>null, // Callback HOST opzionale, directory di condivisione autorizzata.
        'limits'=>['document_bytes'=>1048576,'document_nodes'=>10000,'document_depth'=>64],
    ],
    'busy'=>['enabled'=>false], // Core frontend opt-in; nessuno schema o payload operativo backend.
    'pages'=>['enabled'=>false,'node'=>'node','components'=>'resources/js/Pages','layout_components'=>'resources/js/Layouts',
        'sources'=>['pages'=>'resources/js/Navigation/Pages.js','menus'=>'resources/js/Navigation/Menus.js','layouts'=>'resources/js/Navigation/Layouts.js']],
    'menus'=>['enabled'=>false],
    'routes' => [
        'enabled'=>false, 'write_enabled'=>false, // Consenso HOST separato; mai abilitato dall’installer.
        'prefix'=>'myvue/routes',
        'roots'=>['web'=>'routes/web.php','api'=>'routes/api.php'],
        // Dichiarare esattamente i contesti withRouting HOST; nessuna esecuzione di bootstrap/app.php.
        'contexts'=>['web'=>['middleware'=>['web']], 'api'=>['middleware'=>['api'],'prefix'=>'api']],
    ],
    'administration' => [
        'enabled'=>false, 'page'=>'MyVue/Administration', 'prefix'=>'myvue', 'return_url'=>'/',
        'accounts_table'=>'myvue_account_lifecycle', 'console_writes'=>false,
        'bootstrap_new_allowed'=>false, 'recovery_allowed'=>false, 'proof_minutes'=>30,
        // Solo account iniziali: null conserva Password::defaults(); la deroga richiede conferma CLI in local/development.
        'bootstrap_passwords' => ['min_length' => null, 'development_min_length' => 4],
        'host_auth_mode'=>'UNKNOWN', 'identity_fingerprint'=>null,
        'middleware'=>['web','auth','throttle:60,1'],
    ],
    'users' => [
        'enabled'=>false, 'adapter'=>\MyVueFramework\Users\EloquentUserAdministration::class,
        'allow_delete'=>false, 'references'=>null, // Eliminazione opt-in con controllo dei riferimenti HOST.
        'allow_create'=>false, 'default_mode'=>'UNKNOWN', 'mode_resolver'=>null,
        'username_migration'=>false, // Opt-in separato: mai nello schema users automatico EXISTING/LEGACY.
        // Campi HOST espressamente editabili: mai gruppi/ruoli/credenziali/fattori.
        'fields'=>['name'=>['label'=>'Nome','rules'=>['string','max:255']],
            'email'=>['label'=>'Email','rules'=>['email','max:254'],'unique'=>true]],
        'password_broker'=>null, 'email_column'=>'email', 'send_verification'=>false,
    ],
    'groups' => [
        'enabled' => false, 'connection' => null,
        'storage' => \MyVueFramework\Groups\DatabaseGroupsStorage::class,
        'tables' => ['groups'=>'myvue_groups','memberships'=>'myvue_group_user','state'=>'myvue_groups_state'],
        'console_writes' => false, 'console_actor' => null, 'bootstrap_allowed' => false,
        'developer_config_keys' => [], // Estensioni HOST a chiavi MyConfig riservate.
        'references' => null, // Callable HOST(uuid): array di riferimenti; assente blocca delete.
        'users' => [
            'adapter'=>\MyVueFramework\Groups\EloquentGroupUsers::class, 'model'=>null,
            'key_type'=>null, 'key_length'=>191, 'label_column'=>'name', 'enabled_column'=>null,
            'enabled_resolver'=>null, 'protected_resolver'=>null,
            'protected_columns'=>['is_admin','is_active','active','status','deleted_at'],
            'protected_writes_integrated'=>false, // Obbligatorio per adapter/provider HOST custom.
        ],
        'routes'=>['enabled'=>true,'prefix'=>'myvue/groups','middleware'=>['web','auth','throttle:60,1']],
        'page'=>null, // Wrapper Inertia HOST che usa Groups/MyGroups.vue.
        'enums'=>['write_enabled'=>false,'typescript'=>false,'php'=>'app/Enums/Groups.php','namespace'=>'App\\Enums','js'=>'resources/js/Enums/Groups.js','ts'=>'resources/js/Enums/Groups.ts'],
    ],
    'theme' => ['target' => 'document', 'catalogs' => []], // File JSON HOST pubblici, temi additivi completi; collisioni rifiutate.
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
    'mail' => [
        'enabled' => false, 'mailer' => null, // null: mail.default Laravel; SMTP e segreti in config/mail.php/.env.
        'require_tls' => true, 'timeout' => 15, 'console_send' => false,
        'ability' => null, // Gate HOST obbligatorio per check/test HTTP.
        'test_view' => 'myvue::mail.test',
        'routes' => ['enabled' => true, 'prefix' => 'myvue/mail'],
    ],
    'auth' => [
        'enabled' => false,
        'mode' => 'LOCAL',
        'managed' => [
            'origin_resolver'=>null, // Origine HOST locale esplicita, senza richieste al server LDAP.
            'default_origin'=>'LOCAL', // Compatibilità solo in modalità globale LOCAL, mai nel contesto LDAP.
            'local_identity_lookup'=>\MyVueFramework\Auth\Managed\EloquentLocalIdentityLookup::class, // Ricerca LOCAL senza filtri su stato/password/ruoli; adapter per scope HOST.
            'enabled' => false, // Opt-in esplicito: ownership delle rotte/callback Fortify.
            'request_isolated' => false, // PHP-FPM ordinario verificato; niente mutazioni concorrenti della config.
            'page' => null, // Pagina Inertia HOST che usa Auth/MyAuthPage.vue.
            'actions' => ['create_user' => null, 'reset_password' => null, 'update_password' => null],
            'ldap' => [
                'directory' => null, 'identity_attribute' => 'entryUUID', 'filter' => '(uid={username})',
                'username_attribute'=>'uid', 'email_attribute'=>'mail', 'email_filter'=>null,
                'identity_resolver' => null, // Contracts/LdapIdentityResolver, mapping stabile persistente HOST.
                'provisioning' => false, 'provisioner' => null, // Contracts/LdapAccountProvisioner, transazionale HOST.
            ],
        ],
        'authenticator' => \MyVueFramework\Auth\LaravelAuthenticator::class,
        'guard' => null, // null: guard Laravel dell'host
        'username_input' => 'u',
        'password_input' => 'p',
        'identifiers' => ['lookup'=>\MyVueFramework\Auth\EloquentLoginIdentityLookup::class, 'username_column'=>null, 'email_column'=>null, 'lowercase_username'=>null],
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
        'override_shared' => false, // Compatibilità: true è il consenso HOST esplicito alla vecchia sovrascrittura.
        'encrypt_history' => true,
        'user_resolver' => null, // callable / Class@method(Request $request)
        'user_fields' => ['name', 'email', 'username'], // id ottenuto da Authenticatable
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
    'pdf_render' => ['enabled'=>false],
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
