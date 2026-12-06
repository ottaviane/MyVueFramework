<?php
/**
 * File: config/myvue-dependencies.php
 * Versione componente: 0.5.0
 * Aggiornamento: 2026-12-05
 * Scopo: Fonte dichiarativa unica dei requisiti, delle capacità frontend e dei moduli disponibili.
 * Vincoli frontend: linea compatibile con lo stack consolidato, non versioni imposte ai manifest esistenti. DomPDF non richiesto.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

return [
    'target' => '1.2.0',
    'compatibility' => [
        'php' => '^8.3', 'laravel' => '^13.0',
        // Engine dichiarato dai tool Vite consolidati; NPM verificato come disponibilità.
        'node' => '^20.19.0 || >=22.12.0',
    ],
    // CORE frontend: Vue >=3.4 per defineModel; Inertia Link/router/usePage; classi Font Awesome 6/7.
    // Tailwind 4 e tool Vite sono il profilo generato dall’installer, non dipendenze backend.
    // Pinia non importata dai sorgenti recuperati: configurazione eventuale esclusivamente HOST.
    'npm' => [
        'required' => [
            'vue' => ['version' => '^3.4.0', 'section' => 'dependencies'],
            '@inertiajs/vue3' => ['version' => '^3.0', 'section' => 'dependencies'],
            '@fortawesome/fontawesome-free' => ['version' => '^6.0 || ^7.0', 'section' => 'dependencies'],
            'tailwindcss' => ['version' => '^4.0', 'section' => 'devDependencies'],
            '@tailwindcss/vite' => ['version' => '^4.0', 'section' => 'devDependencies'],
            'vite' => ['version' => '^8.0', 'section' => 'devDependencies'],
            '@vitejs/plugin-vue' => ['version' => '^6.0', 'section' => 'devDependencies'],
            'laravel-vite-plugin' => ['version' => '^3.0', 'section' => 'devDependencies'],
        ],
        'optional' => [
            'axios' => ['version' => '^1.0.0', 'section' => 'dependencies', 'modules' => ['auth', 'session', 'inertia', 'files', 'layout', 'wiki_frontend', 'config']],
            '@heroicons/vue' => ['version' => '^2.0.0', 'section' => 'dependencies', 'modules' => ['heroicons']],
        ],
    ],
    'composer' => [
        'illuminate/auth' => ['version' => '^13.0', 'modules' => ['auth', 'audit']],
        'illuminate/http' => ['version' => '^13.0', 'modules' => ['auth', 'session', 'inertia', 'files', 'documentazione', 'digital_sign', 'config']],
        'illuminate/routing' => ['version' => '^13.0', 'modules' => ['auth', 'session', 'inertia', 'documentazione', 'config']],
        'illuminate/database' => ['version' => '^13.0', 'modules' => ['session', 'audit', 'documentazione', 'config']],
        'illuminate/filesystem' => ['version' => '^13.0', 'modules' => ['files', 'documentazione']],
        'inertiajs/inertia-laravel' => ['version' => '^3.0', 'modules' => ['inertia']],
        'tightenco/ziggy' => ['version' => '^2.0', 'modules' => ['layout', 'inertia']],
        'setasign/fpdi' => ['version' => '^2.0', 'modules' => ['pdf']],
        'setasign/fpdf' => ['version' => '^1.0', 'modules' => ['pdf']],
    ],
    'platform_extensions' => ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl', 'pcre', 'pdo', 'session', 'tokenizer', 'xml'],
    'extensions' => [
        'ldap' => ['modules' => ['ldap']],
        'mbstring' => ['modules' => ['ldap', 'ldap_users', 'digital_sign']],
        'iconv' => ['modules' => ['digital_sign']],
    ],
    'modules' => [
        'config' => ['config' => 'config.enabled', 'requires' => [], 'available' => true, 'note' => 'MyConfig: schema pronto e policy/Gate HOST; nessuna attivazione prima delle migration.'],
        'auth' => ['config' => 'auth.enabled', 'requires' => [], 'available' => true, 'note' => 'Guard/adapter HOST; pagina login da configurare.'],
        'session' => ['config' => 'session.enabled', 'requires' => [], 'available' => true, 'note' => 'Reader database o SessionStatus HOST.'],
        'inertia' => ['config' => 'inertia.enabled', 'requires' => [], 'available' => true, 'note' => 'Props; bootstrap/pagine dell’host.'],
        'audit' => ['config' => 'audit.enabled', 'requires' => [], 'available' => true, 'note' => 'Colonne e guard HOST.'],
        'ldap' => ['config' => 'ldap.enabled', 'requires' => [], 'available' => true, 'note' => 'Server/bind/TLS HOST, senza segreti nel pacchetto.'],
        'ldap_users' => ['config' => 'ldap.users_enabled', 'requires' => ['ldap'], 'available' => true, 'note' => 'Normalizzatore Active Directory.'],
        'digital_sign' => ['config' => 'digital_sign.enabled', 'requires' => [], 'available' => true, 'note' => 'Analisi strutturale, non verifica crittografica.'],
        'files' => ['config' => 'files.enabled', 'requires' => [], 'available' => true, 'note' => 'Storage generico, senza endpoint universale.'],
        'documentazione' => ['config' => 'documentazione.enabled', 'requires' => [], 'available' => true, 'note' => 'API doc_*, Gate view/manage e storage HOST.'],
        'pdf' => ['config' => 'pdf.enabled', 'requires' => [], 'available' => true, 'note' => 'FPDI/FPDF necessari soltanto all’utilizzo.'],
        'theme' => ['config' => null, 'requires' => ['config'], 'available' => true, 'note' => 'MyTheme: catalogo/token frontend, tema generale MyConfig; bootstrap anticipato Blade HOST.'],
        'layout' => ['config' => null, 'requires' => [], 'available' => true, 'note' => 'Capacità frontend: MyLayout importa Axios tramite MySession.'],
        'heroicons' => ['config' => null, 'requires' => [], 'available' => true, 'note' => 'Capacità frontend opzionale.'],
        'wiki_frontend' => ['config' => null, 'requires' => [], 'available' => true, 'note' => 'Frontend disponibile; backend HOST o futuro, non incluso.'],
        'wiki_backend' => ['config' => null, 'requires' => [], 'available' => false, 'note' => 'Sorgenti PHP non recuperati; nessuna implementazione sostitutiva.'],
    ],
    'routes' => [
        'config' => [], // Endpoint configurabili propri; verificati dall’integrazione MyConfig.
        'auth' => [
            ['method' => 'GET', 'uri_config' => 'auth.routes.login_uri', 'name_config' => 'auth.routes.login_name'],
            ['method' => 'POST', 'uri_config' => 'auth.routes.login_uri'],
            ['method' => 'POST', 'uri_config' => 'auth.routes.logout_uri', 'name_config' => 'auth.routes.logout_name'],
        ],
        'session' => [
            ['method' => 'GET', 'uri_config' => 'session.routes.uri', 'name_config' => 'session.routes.name'],
        ],
        'documentazione' => [
            ['method' => 'GET', 'uri' => '/tree', 'suffix' => 'tree'],
            ['method' => 'GET', 'uri' => '/tree-admin', 'suffix' => 'tree.admin'],
            ['method' => 'POST', 'uri' => '/capitoli', 'suffix' => 'capitoli.store'],
            ['method' => 'PUT', 'uri' => '/capitoli/{capitolo}', 'suffix' => 'capitoli.update'],
            ['method' => 'DELETE', 'uri' => '/capitoli/{capitolo}', 'suffix' => 'capitoli.destroy'],
            ['method' => 'POST', 'uri' => '/sezioni', 'suffix' => 'sezioni.store'],
            ['method' => 'PUT', 'uri' => '/sezioni/{sezione}', 'suffix' => 'sezioni.update'],
            ['method' => 'DELETE', 'uri' => '/sezioni/{sezione}', 'suffix' => 'sezioni.destroy'],
            ['method' => 'POST', 'uri' => '/documents', 'suffix' => 'documents.store'],
            ['method' => 'PUT', 'uri' => '/documents/{document}', 'suffix' => 'documents.update'],
            ['method' => 'DELETE', 'uri' => '/documents/{document}', 'suffix' => 'documents.destroy'],
            ['method' => 'GET', 'uri' => '/documents/{document}/download', 'suffix' => 'documents.download'],
            ['method' => 'GET', 'uri' => '/documents/{document}/preview', 'suffix' => 'documents.preview'],
            ['method' => 'POST', 'uri' => '/reorder', 'suffix' => 'reorder'],
        ],
    ],
    'migrations' => [
        'config' => ['2026_12_04_000001_create_myvue_config_tables'],
        'documentazione' => [
            '2026_06_18_164158_create_doc_capitoli_table',
            '2026_06_18_164205_create_doc_sezioni_table',
            '2026_06_18_164212_create_doc_documents_table',
        ],
    ],
];
