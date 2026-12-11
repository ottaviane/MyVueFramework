<?php
/**
 * File: config/myvue-dependencies.php
 * Versione componente: 0.19.0
 * Aggiornamento: 2026-12-08
 * Scopo: Fonte dichiarativa unica dei requisiti, delle capacità frontend e dei moduli disponibili.
 * Vincoli frontend: linea compatibile con lo stack consolidato, non versioni imposte ai manifest esistenti. DomPDF non richiesto.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

$catalog = [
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
            '@tiptap/core'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@tiptap/pm'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@tiptap/vue-3'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@tiptap/starter-kit'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@tiptap/extension-table'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@tiptap/extension-text-style'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@tiptap/extension-text-align'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@tiptap/extension-highlight'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@tiptap/extension-subscript'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@tiptap/extension-superscript'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@tiptap/extension-unique-id'=>['version'=>'3.35.1','section'=>'dependencies','modules'=>['wiki']],
            '@floating-ui/dom'=>['version'=>'1.7.4','section'=>'dependencies','modules'=>['wiki']],
            'axios' => ['version' => '^1.0.0', 'section' => 'dependencies', 'modules' => ['busy', 'auth', 'session', 'inertia', 'files', 'layout', 'wiki_frontend', 'config', 'mail', 'groups', 'users', 'administration']],
            '@babel/parser'=>['version'=>'^7.0','section'=>'devDependencies','modules'=>['pages','menus']],
            '@heroicons/vue' => ['version' => '^2.0.0', 'section' => 'dependencies', 'modules' => ['heroicons']],
        ],
    ],
    'composer' => [
        'symfony/process'=>['version'=>'^7.4 || ^8.0','modules'=>['pdf_render']],
        'laravel/fortify' => ['version' => '^1.37', 'modules' => ['auth_managed']],
        'illuminate/mail' => ['version' => '^13.0', 'modules' => ['mail']],
        'illuminate/notifications' => ['version' => '^13.0', 'modules' => ['auth_managed']],
        'symfony/mailer' => ['version' => '^7.4.24 || ^8.1.12', 'modules' => ['mail']],
        'nikic/php-parser' => ['version'=>'^5.0','modules'=>['routes']],
        'illuminate/auth' => ['version' => '^13.0', 'modules' => ['auth', 'audit', 'groups', 'wiki']],
        'illuminate/http' => ['version' => '^13.0', 'modules' => ['auth', 'session', 'inertia', 'files', 'documentazione', 'digital_sign', 'config', 'groups', 'wiki']],
        'illuminate/routing' => ['version' => '^13.0', 'modules' => ['auth', 'session', 'inertia', 'documentazione', 'config', 'groups', 'wiki']],
        'illuminate/database' => ['version' => '^13.0', 'modules' => ['session', 'audit', 'documentazione', 'config', 'groups', 'wiki']],
        'illuminate/filesystem' => ['version' => '^13.0', 'modules' => ['files', 'documentazione', 'wiki']],
        'inertiajs/inertia-laravel' => ['version' => '^3.0', 'modules' => ['inertia']],
        'tightenco/ziggy' => ['version' => '^2.0', 'modules' => ['layout', 'inertia']],
        'setasign/fpdi' => ['version' => '^2.0', 'modules' => ['pdf']],
        'setasign/fpdf' => ['version' => '^1.0', 'modules' => ['pdf']],
    ],
    'platform_extensions' => ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl', 'pcre', 'pdo', 'session', 'tokenizer', 'xml'],
    'extensions' => [
        'zip'=>['modules'=>['wiki']],
        'ldap' => ['modules' => ['ldap']],
        'mbstring' => ['modules' => ['ldap', 'ldap_users', 'digital_sign']],
        'iconv' => ['modules' => ['digital_sign']],
    ],
    'modules' => [
        'pdf_render'=>['config'=>'pdf_render.enabled','requires'=>[],'available'=>true,'note'=>'WeasyPrint 70.0 e Bubblewrap Linux opzionali, runtime readonly dedicato/condiviso e font HOST; nessuna installazione di sistema o migration automatica.'],
        'busy'=>['config'=>'busy.enabled','requires'=>[],'available'=>true,'note'=>'Core frontend opt-in: registro volatile e progress nativo. Entry HOST proprietarie richiedono attivazione esplicita, senza riscrittura automatica.'],
        'pages'=>['sections'=>[['id'=>'pages','documentation'=>'PAGES_API.md','title'=>'Pagine','description'=>'Catalogo, layout e creazione guidata nativa','component'=>'pages','dashboard'=>'developer','ability'=>'myvue.groups.developer','order'=>71]],'config'=>'pages.enabled','requires'=>['routes'],'available'=>true,'note'=>'Sorgenti HOST JS/TS opt-in; parser Babel/Node solo per gli editor e la CLI.'],
        'menus'=>['sections'=>[['id'=>'menus','documentation'=>'MENU_API.md','title'=>'Menu','description'=>'Navigazione gerarchica e anteprima visuale','component'=>'menus','dashboard'=>'developer','ability'=>'myvue.groups.developer','order'=>72]],'config'=>'menus.enabled','requires'=>['routes'],'available'=>true,'note'=>'Definizioni native indipendenti dalla rappresentazione, nessuna tabella.'],
        'routes'=>['sections'=>[['id'=>'routes','title'=>'Rotte','description'=>'Catalogo e sorgenti Laravel nativi, anteprime e Inspector','component'=>'routes','dashboard'=>'developer','ability'=>'myvue.groups.developer','order'=>70]],'config'=>'routes.enabled','requires'=>['administration'],'available'=>true,'note'=>'AST PHP opzionale, scritture solo console di sviluppo con consenso separato.'],
        'administration'=>['sections'=>[['id'=>'overview','title'=>'Panoramica','description'=>'Stato dell’applicativo e avvisi','component'=>'overview','dashboard'=>'both','ability'=>'myvue.groups.view','order'=>0],['id'=>'bootstrap','title'=>'Account iniziali','description'=>'Sostituzione guidata e accessi verificati','component'=>'bootstrap','dashboard'=>'developer','ability'=>'myvue.groups.developer','order'=>15],['id'=>'modules','title'=>'Moduli','description'=>'Selezione, dipendenze e prerequisiti','component'=>'modules','dashboard'=>'developer','ability'=>'myvue.groups.developer','order'=>90],['id'=>'diagnostics','title'=>'Diagnostica','description'=>'Controlli condivisi con Doctor; nessuna riparazione automatica','component'=>'diagnostics','dashboard'=>'developer','ability'=>'myvue.groups.developer','order'=>95]],'config'=>'administration.enabled','requires'=>['groups','users','inertia','layout'],'available'=>true,'note'=>'Dashboard opt-in, schema account e wrapper HOST; nessuna assegnazione automatica.'],
        'users'=>['sections'=>[['id'=>'users','title'=>'Utenti','description'=>'Identità HOST, stato e credenziali locali','component'=>'users','dashboard'=>'both','ability'=>'myvue.groups.admin','order'=>20]],'config'=>'users.enabled','requires'=>['groups'],'available'=>true,'note'=>'Adapter utenti e campi autorizzati HOST; nessuna conversione utenti.'],
        'groups' => ['sections'=>[['id'=>'groups','title'=>'Gruppi','description'=>'Struttura e appartenenze esplicite','component'=>'groups','dashboard'=>'both','ability'=>'myvue.groups.view','order'=>30]],'config'=>'groups.enabled','requires'=>['config'],'available'=>true,'note'=>'Gruppi espliciti, adapter utenti HOST e schema dedicato; nessun account/privilegio iniziale automatico.'],
        'mail' => ['sections'=>[['id'=>'mail','title'=>'Email','description'=>'Verifica SMTP e messaggio di prova','component'=>'mail','dashboard'=>'developer','ability'=>'myvue.groups.developer','order'=>50]],'config' => 'mail.enabled', 'requires' => ['config'], 'available' => true, 'note' => 'SMTP nativo privato; Gate e invio console separati.'],
        'auth_managed' => ['sections'=>[['id'=>'authentication','title'=>'Autenticazione','description'=>'Modalità LOCAL/LDAP e funzionalità native','component'=>'config','dashboard'=>'developer','ability'=>'myvue.groups.developer','order'=>45]],'config' => 'auth.managed.enabled', 'requires' => ['auth', 'config', 'inertia'], 'available' => true, 'note' => 'Fortify opzionale, ownership HOST esplicita, lifecycle isolato e pagina HOST obbligatori; nessuna migration utenti automatica.'],
        'config' => ['sections'=>[['id'=>'configuration','title'=>'Configurazione','description'=>'Valori, provenienza e operazioni consentite','component'=>'config','dashboard'=>'both','ability'=>'myvue.groups.view','order'=>40]],'config' => 'config.enabled', 'requires' => [], 'available' => true, 'note' => 'MyConfig: schema pronto e policy/Gate HOST; nessuna attivazione prima delle migration.'],
        'auth' => ['config' => 'auth.enabled', 'requires' => [], 'available' => true, 'note' => 'Guard/adapter HOST; pagina login da configurare.'],
        'session' => ['sections'=>[['id'=>'session','title'=>'Sessione','description'=>'Stato della sessione corrente, senza gestione simulata delle altre sessioni','component'=>'session','dashboard'=>'both','ability'=>'myvue.groups.view','order'=>60]],'config' => 'session.enabled', 'requires' => [], 'available' => true, 'note' => 'Reader database o SessionStatus HOST.'],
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
        'wiki'=>['config'=>'wiki.enabled','requires'=>['config','groups'],'available'=>true,'note'=>'Biblioteca JSON opt-in; migration, catalogo MyConfig e policy HOST da predisporre. Guida Composer senza import obbligatorio.'],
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
        'wiki'=>['2026_12_07_000006_create_myvue_wiki_tables'],
        'users'=>['2026_12_06_000003_create_myvue_account_lifecycle_table','2026_12_06_000004_add_myvue_auth_origin'],
        'groups' => ['2026_12_06_000002_create_myvue_groups_tables'],
        'config' => ['2026_12_04_000001_create_myvue_config_tables'],
        'documentazione' => [
            '2026_06_18_164158_create_doc_capitoli_table',
            '2026_06_18_164205_create_doc_sezioni_table',
            '2026_06_18_164212_create_doc_documents_table',
        ],
    ],
];

// MyInertia: punti di distribuzione dei moduli, mai una seconda selezione/attivazione.
$adapter=\MyVueFramework\Inertia\ModuleContext::class;
foreach ([
    'wiki'=>['wiki'=>['prop'=>'myvueWiki','resolve'=>[$adapter,'wiki'],'mode'=>'ALWAYS']],
    'inertia'=>[
        'app'=>['prop'=>'app','resolve'=>[$adapter,'app'],'identity'=>false],
        'user'=>['prop'=>'auth','resolve'=>[$adapter,'user'],'mode'=>'ALWAYS'],
        'navigation'=>['prop'=>'myvueNavigation','resolve'=>[$adapter,'navigation'],'mode'=>'ALWAYS','available'=>[$adapter,'navigationAvailable']],
    ],
    'auth_managed'=>['auth'=>['prop'=>'myvueAuth','resolve'=>[$adapter,'auth'],'mode'=>'ALWAYS','available'=>[$adapter,'managed']]],
    'groups'=>['groups'=>['prop'=>'myvueGroups','resolve'=>[$adapter,'groups'],'mode'=>'ALWAYS']],
    'config'=>['config'=>['prop'=>'myvueConfig','resolve'=>[$adapter,'config'],'identity'=>false]],
    'session'=>['session'=>['prop'=>'myvueSession','resolve'=>[$adapter,'session'],'mode'=>'OPTIONAL']],
    'administration'=>['administration'=>['prop'=>'myvueAdministrationLinks','resolve'=>[$adapter,'administration'],'mode'=>'ALWAYS','authorize'=>[$adapter,'administrationAllowed']]],
    'mail'=>['mail'=>['prop'=>'myvueMail','resolve'=>[$adapter,'mail'],'mode'=>'ALWAYS','authorize'=>[$adapter,'mailAllowed']]],
] as $module=>$providers)$catalog['modules'][$module]['contexts']=$providers;
$catalog['modules']['inertia']['sections']=[['id'=>'inertia','title'=>'MyInertia','description'=>'Provider, caricamento e misure sicure del contesto','component'=>'inertia','dashboard'=>'developer','ability'=>'myvue.groups.developer','order'=>73,'requires'=>['administration'],'documentation'=>'INERTIA_API.md']];
foreach(['app'=>'Informazioni applicative pubbliche','user'=>'Identità pubblica dell’utente corrente','auth'=>'Funzionalità MyAuth e URL di accesso','groups'=>'UUID espliciti e prerogative effettive','config'=>'Snapshot e revisione della configurazione pubblica','navigation'=>'Rotta e parametri scalari correnti','session'=>'Configurazione del reader MySession; polling indipendente','administration'=>'Collegamenti amministrativi autorizzati','mail'=>'Endpoint MyMail autorizzati'] as $id=>$description)foreach($catalog['modules'] as &$module)if(isset($module['contexts'][$id]))$module['contexts'][$id]['description']=$description;unset($module);
// Prerogative framework: unica dichiarazione per deleghe MyConfig e schede amministrative.
$catalog['modules']['users']['administrative_capabilities']['users_manage']=['title'=>'Gestione utenti ordinari','delegable'=>true,'default'=>true,'category'=>'Gestione operativa','description'=>'Dati e stato degli utenti ordinari; account privilegiati protetti.'];
$catalog['modules']['groups']['administrative_capabilities']['memberships']=['title'=>'Associazioni gruppi applicativi','delegable'=>true,'default'=>true,'category'=>'Gestione operativa','description'=>'Associazioni esplicite; gruppi di sistema e utenti privilegiati riservati.'];
$catalog['modules']['groups']['administrative_capabilities']['groups_view']=['title'=>'Consultazione gruppi','delegable'=>true,'default'=>true,'category'=>'Gestione operativa','description'=>'Consulta struttura e appartenenze autorizzate.'];
$catalog['modules']['groups']['administrative_capabilities']['groups_structure']=['title'=>'Struttura dei gruppi','delegable'=>true,'default'=>false,'category'=>'Gestione operativa','description'=>'Crea e modifica gruppi applicativi, mai gruppi di sistema.'];
$catalog['modules']['groups']['administrative_capabilities']['system_memberships']=['title'=>'Assegnazione gruppi di sistema','delegable'=>false,'default'=>false,'category'=>'Sviluppo','description'=>'Operazione mai delegabile.','restriction'=>'Operazione mai delegabile.'];
$catalog['modules']['groups']['administrative_capabilities']['enums']=['title'=>'Generazione enum','delegable'=>false,'default'=>false,'category'=>'Sviluppo','description'=>'Scrive sorgenti: soltanto DEVELOPER da console autorizzata.','restriction'=>'Scrive sorgenti: soltanto DEVELOPER da console autorizzata.'];
$catalog['modules']['config']['administrative_capabilities']['configuration_operational']=['title'=>'Configurazioni operative','delegable'=>true,'default'=>true,'category'=>'Configurazione','description'=>'Parametri operativi, esclusi i parametri strutturali e le deleghe.'];
$catalog['modules']['config']['administrative_capabilities']['configuration_structural']=['title'=>'Configurazioni strutturali','delegable'=>false,'default'=>false,'category'=>'Configurazione','description'=>'Impostazioni capaci di alterare sicurezza o codice: mai delegate.','restriction'=>'Impostazioni capaci di alterare sicurezza o codice: mai delegate.'];
$catalog['modules']['theme']['administrative_capabilities']['themes']=['title'=>'Gestione temi','delegable'=>true,'default'=>true,'category'=>'Configurazione','description'=>'Tema generale e preferenze grafiche consentite.'];
$catalog['modules']['session']['administrative_capabilities']['sessions']=['title'=>'Gestione sessioni','delegable'=>true,'default'=>true,'category'=>'Gestione operativa','description'=>'Configurazione e sessione corrente; nessun controllo fittizio di altre sessioni.'];
$catalog['modules']['audit']['administrative_capabilities']['audit_view']=['title'=>'Consultazione audit','delegable'=>true,'default'=>true,'category'=>'Gestione operativa','description'=>'Delega predisposta; interfaccia di consultazione non ancora disponibile.'];
$catalog['modules']['mail']['administrative_capabilities']['smtp']=['title'=>'Configurazione SMTP','delegable'=>false,'default'=>false,'category'=>'Configurazione','description'=>'Trasporto e segreti HOST restano privati; controllo e invio di prova riservati.','restriction'=>'Trasporto e segreti HOST restano privati; controllo e invio di prova riservati.'];
$catalog['modules']['ldap']['administrative_capabilities']['ldap']=['title'=>'Configurazione LDAP','delegable'=>false,'default'=>false,'category'=>'Configurazione','description'=>'Provider di identità e mapping protetti contro escalation indirette.','restriction'=>'Provider di identità e mapping protetti contro escalation indirette.'];
$catalog['modules']['auth_managed']['administrative_capabilities']['authentication']=['title'=>'Autenticazione e sicurezza','delegable'=>false,'default'=>false,'category'=>'Configurazione','description'=>'Modalità, recupero e sicurezza riservati a DEVELOPER.','restriction'=>'Modalità, recupero e sicurezza riservati a DEVELOPER.'];
$catalog['modules']['routes']['administrative_capabilities']['routes']=['title'=>'MyRoutes','delegable'=>false,'default'=>false,'category'=>'Sviluppo','description'=>'Modifica codice nativo: mai delegabile; vincoli ambientali conservati.','restriction'=>'Modifica codice nativo: mai delegabile; vincoli ambientali conservati.'];
$catalog['modules']['pages']['administrative_capabilities']['pages']=['title'=>'MyPages e layout','delegable'=>false,'default'=>false,'category'=>'Sviluppo','description'=>'Sorgenti e middleware riservati.','restriction'=>'Sorgenti e middleware riservati.'];
$catalog['modules']['menus']['administrative_capabilities']['menus']=['title'=>'MyMenu','delegable'=>false,'default'=>false,'category'=>'Sviluppo','description'=>'Sorgenti e condizioni di visibilità riservati.','restriction'=>'Sorgenti e condizioni di visibilità riservati.'];
$catalog['modules']['inertia']['administrative_capabilities']['inertia']=['title'=>'MyInertia Inspector','delegable'=>false,'default'=>false,'category'=>'Sviluppo','description'=>'Diagnostica infrastrutturale senza payload riservati.','restriction'=>'Diagnostica infrastrutturale senza payload riservati.'];
$catalog['modules']['administration']['administrative_capabilities']['diagnostics']=['title'=>'Diagnostica tecnica','delegable'=>true,'default'=>false,'category'=>'Sistema','description'=>'Consultazione sanitizzata, nessuna riparazione o comando.'];
$catalog['modules']['administration']['administrative_capabilities']['admin_privileges']=['title'=>'Gestione prerogative ADMIN','delegable'=>false,'default'=>false,'category'=>'Configurazione','description'=>'Solo DEVELOPER può modificare questa matrice.','restriction'=>'Solo DEVELOPER può modificare questa matrice.'];
$catalog['modules']['administration']['administrative_capabilities']['developer_accounts']=['title'=>'Gestione account DEVELOPER','delegable'=>false,'default'=>false,'category'=>'Gestione operativa','description'=>'Credenziali, identità e stato non delegabili.','restriction'=>'Credenziali, identità e stato non delegabili.'];
$sectionCapabilities=['users'=>'users_manage','groups'=>'groups_view','configuration'=>'configuration_operational','session'=>'sessions','mail'=>'smtp','authentication'=>'authentication','routes'=>'routes','pages'=>'pages','menus'=>'menus','inertia'=>'inertia','diagnostics'=>'diagnostics','bootstrap'=>'developer_accounts'];
foreach($catalog['modules'] as &$module)foreach($module['sections']??[] as $i=>$section){$cap=$sectionCapabilities[$section['id']]??null;$module['sections'][$i]['capability']=$cap;foreach($catalog['modules'] as $owner)if(isset($owner['administrative_capabilities'][$cap??'']))$module['sections'][$i]['category']=$owner['administrative_capabilities'][$cap]['category'];}unset($module);
$catalog['modules']['administration']['sections'][]=['id'=>'privileges','title'=>'Prerogative amministrative','description'=>'Delega controllata delle funzionalità ad ADMIN','component'=>'privileges','dashboard'=>'developer','ability'=>'myvue.groups.developer','capability'=>'admin_privileges','category'=>'Configurazione','order'=>42];
$catalog['modules']['theme']['sections'][]=['id'=>'themes','title'=>'MyTheme','description'=>'Aspetto generale dell’applicativo','component'=>'config','dashboard'=>'both','ability'=>'myvue.groups.view','category'=>'Configurazione','order'=>'65','capability'=>'themes'];
$catalog['modules']['ldap']['sections'][]=['id'=>'ldap','title'=>'LDAP','description'=>'Identità e connessioni protette','component'=>'config','dashboard'=>'both','ability'=>'myvue.groups.view','category'=>'Configurazione','order'=>'65','capability'=>'ldap'];
$catalog['modules']['audit']['sections'][]=['id'=>'audit','title'=>'Audit','description'=>'Consultazione eventi; interfaccia futura','component'=>'future','dashboard'=>'both','ability'=>'myvue.groups.view','category'=>'Gestione operativa','order'=>'65','capability'=>'audit_view','future'=>true];
$catalog['modules']['documentazione']['sections'][]=['id'=>'documentation','title'=>'Documentazione','description'=>'Portale documentale amministrativo futuro','component'=>'future','dashboard'=>'both','ability'=>'myvue.groups.view','category'=>'Documentazione','order'=>'65','future'=>true];
$catalog['modules']['wiki_backend']['sections'][]=['id'=>'wiki','title'=>'Wiki storico','description'=>'Contratto storico con backend HOST; la nuova biblioteca è il modulo wiki','component'=>'future','dashboard'=>'both','ability'=>'myvue.groups.view','category'=>'Documentazione','order'=>'65','future'=>true];
// L’identificativo appartiene anche al login LOCAL semplice, senza imporre Fortify.
$catalog['modules']['auth']['sections']=$catalog['modules']['auth_managed']['sections'];
foreach($catalog['modules']['auth']['sections'] as &$section)$section['requires']=['config','administration'];unset($section);
unset($catalog['modules']['auth_managed']['sections']);
$catalog['modules']['auth']['administrative_capabilities']['authentication']=$catalog['modules']['auth_managed']['administrative_capabilities']['authentication'];
unset($catalog['modules']['auth_managed']['administrative_capabilities']['authentication']);
// ApplicationDesign: punto di ingresso ordinario; strumenti storici restano raggiungibili.
$catalog['modules']['pages']['sections'][]=['id'=>'application-design','title'=>'Progettazione applicativa','description'=>'Progetta dal menu: pagine, rotte e accessi nativi coordinati','component'=>'application-design','dashboard'=>'developer','ability'=>'myvue.groups.developer','category'=>'Sviluppo','order'=>69,'requires'=>['routes','menus','inertia'],'documentation'=>'APPLICATION_DESIGN_API.md'];
return $catalog;
