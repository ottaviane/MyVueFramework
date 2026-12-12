<!-- Generato da documentation/Wiki/manual/ADMINISTRATION_API.md; modificare la fonte, poi build-guide.py. -->
# MyUsers e infrastruttura amministrativa

Consolidamento **0.2.0**, 2026-12-07, Unreleased. Release pubblica
1.2.0-beta.1 immutata; target stabile 1.2.0. Nuovi flussi **Da collaudare**.

## Moduli e percorsi

`users` e `administration` sono opt-in nel catalogo unico
`config/myvue-dependencies.php`. Administration richiede users, groups, inertia e
layout; MyGroups conserva la dipendenza da MyConfig. Nessuna sostituzione delle
rotte, del modello utenti o dell'autenticazione HOST. Fortify resta opzionale.

Percorsi predefiniti:

| Percorso | Autorizzazione | Funzione |
| --- | --- | --- |
| `/myvue/admin/{section?}` | `myvue.groups.admin` | Operazioni amministrative |
| `/myvue/developer/{section?}` | `myvue.groups.developer` | Configurazione strutturale e tecnica |
| `/myvue/api/users` | Delega users_manage; DEVELOPER sempre | Elenco paginato/creazione LOCAL |
| `/myvue/api/users/{id}` PATCH | Delega users_manage; solo DEVELOPER per account privilegiati | Modifica campi dichiarati |
| `/myvue/api/users/{id}/status` POST | Come sopra | Attivazione/disattivazione |
| `/myvue/api/users/{id}/notification` POST | Come sopra | Richiesta reset LOCAL o verifica email |
| `/myvue/api/account-lifecycle` GET | DEVELOPER | Progresso effettivo della sostituzione bootstrap |

Ogni rotta richiede autenticazione Laravel; le mutazioni usano web/CSRF e throttle.
Le operazioni utenti richiedono `revision` MyGroups; un conflitto richiede rilettura,
mai retry automatico. `fields` contiene soltanto i campi HOST consentiti.
Creazione HTTP: `password` e `password_confirmation`, senza password nei DTO di risposta.
Notifiche: `operation=reset|verification`. Non si modifica la password LDAP.

Il prefisso è configurabile in `administration.prefix`; il wrapper Inertia in
`administration.page` (default `MyVue/Administration`). L'area precedente `/myvue`
resta disponibile; lo stub Home 0.3.0 affida a MyLayout la voce Admin nativa
quando Administration è attivo. Gli aggiornamenti usano hash, backup e conservazione
delle personalizzazioni dell'installer esistente.

## Catalogo centralizzato delle sezioni

Ogni modulo dichiara `sections` nel catalogo delle dipendenze esistente: nessuna
seconda lista di moduli e nessuna scansione del filesystem a ogni richiesta.
`SectionRegistry` verifica attivazione, prerequisiti, dipendenze e Gate. Il centro Admin mostra anche le sezioni note disabilitate, con stato e motivo;
la navigazione operativa contiene soltanto le destinazioni utilizzabili. Non vengono
inviati URL operativi o payload delle sezioni negate. Le dashboard specialistiche
restano disponibili, con i controlli HTTP indipendenti dalla visibilità.

Descriptor: `id`, `title`, `description`, `component`, `dashboard` (`admin`,
`developer`, `both`), `ability`, `order`, `category`, `documentation`, `requires`
facoltativo, `route` facoltativa. Il modulo proprietario è aggiunto dal catalogo.
La disponibilità è calcolata, non attestata dal solo descriptor. Un componente
futuro deve aggiungere il proprio caricatore Vue, senza riscrivere il menu.

Per una sezione HOST, nel boot di un ServiceProvider:

```php
app(\MyVueFramework\Administration\SectionRegistry::class)->register('administration', [
    'id' => 'host-report',
    'title' => 'Rapporti applicativi',
    'description' => 'Rapporti autorizzati dell’applicativo.',
    'route' => 'host.reports',
    'ability' => 'host.reports.view',
    'dashboard' => 'admin',
]);
```

La rotta HOST deve applicare autonomamente auth e la propria Gate. `register`
richiede un identificativo unico e una rotta/Gate esplicite; il modulo proprietario
deve esistere nel catalogo. Non autorizza automaticamente un endpoint HOST.
Per sezioni frontend aggiuntive, `MyAdministration.sectionLoaders` accetta loader
Vue fidati definiti nel wrapper, senza importare percorsi arbitrari dal database.

Un solo layout amministrativo usa MyLayout e componenti Package. MyUsers, MyGroups,
MyConfig, MyMail e le sezioni sessione/bootstrap sono caricati lazy. Non sono
anticipati MyRoutes, MyPages, MyMenu evoluto o MyWiki; nessun pulsante fittizio per
sessioni altrui o registro attività non disponibile. La ricerca centralizzata
indicizza sezioni e titoli delle impostazioni autorizzate, senza valori riservati.

## MyUsers e adapter HOST

Contratto `MyVueFramework\Users\Contracts\UserAdministration`:

| Metodo | Contratto |
| --- | --- |
| `capabilities()` | Operazioni e campi effettivamente supportati |
| `listing(filters)` | DTO sanitizzati, 25 utenti/pagina con adapter standard |
| `describe(user)` | Identità applicativa, gruppi espliciti, stato; mai model grezzo |
| `create(data, password)` | Creazione LOCAL senza gruppi, hashing Laravel |
| `update(user, data)` | Campi applicativi consentiti, nessuna identità LDAP rimappata |
| `setEnabled(user, bool)` | Stato applicativo dell'account |
| `mode(user)` | LOCAL, LDAP o UNKNOWN |
| `authenticatable(user, mode)` | Compatibilità statica con il metodo d'accesso; non prova credenziali |

Adapter standard `EloquentUserAdministration`: riutilizza il model e i contratti
MyGroups. Campi consentiti in `users.fields` con etichetta, regole Laravel e flag
`unique`. Default name/email; altri schemi richiedono configurazione o adapter.
Creazione negata finché `users.allow_create` non è esplicitamente autorizzato.
Credenziali, fattori, ruoli, ID e colonne di stato non sono campi dati editabili
né serializzabili. Un cambio email invalida la verifica nel model MustVerifyEmail.

Se l'HOST dichiara `groups.users.enabled_column`, viene utilizzata quella colonna.
Altrimenti la disattivazione è conservata nel ciclo account e verificata dal
provider MyGroups: nessuna colonna aggiunta alla tabella utenti standard Laravel.
Il provider HOST personalizzato deve integrare esplicitamente questa verifica.
`users.mode_resolver` oppure l'adapter stabilisce LOCAL/LDAP; per autenticazione
HOST indipendente dichiarare anche `administration.host_auth_mode`. UNKNOWN blocca
le mutazioni che non consentono di verificare la conservazione degli accessi.

Notifiche: `users.password_broker`, `users.email_column` e
`users.send_verification` sono consensi HOST. Broker e notifiche sono nativi;
MyMail deve essere pronto. Con MyAuth gestito devono essere abilitate anche le
corrispondenti funzionalità MyConfig. Nessun reset LDAP o gestione dei segreti 2FA.

Un HOST con autenticazione LDAP propria non deve attivare Fortify: il proprio
adapter deve dichiarare modalità e autenticabilità, rispettare i controlli MyGroups
e produrre gli eventi di login richiesti dalle prove di accesso.

Le scritture passano da `UsersService` e `GroupsService.accountMutation`/
`administrationMutation`, con ricaricamento dell'attore e controllo sotto lock.
L'ADMIN non modifica email, credenziali, stato o fattori di un DEVELOPER, anche
quando disabilitato. Le scritture native Fortify dei fattori personali sono
protette da auth/conferma password e guardia transazionale limitata ai campi 2FA.

## Dati e concorrenza

Nuova migration pubblicabile:
`2026_12_06_000003_create_myvue_account_lifecycle_table.php`.
Una sola tabella aggiuntiva `myvue_account_lifecycle` (nome configurabile),
con migration incrementale 2026_12_06_000004 per auth_origin LOCAL/LDAP:

- user_id opaco, is_bootstrap, bootstrap_kind, created_at;
- disabled_at quando non esiste una colonna HOST;
- login_at/login_mode e ricevute di visita MyAdmin/MyDeveloper;
- ldap_verified_at e hash del fingerprint del mapping HOST.

Nessuna password, token o credenziale LDAP/SMTP. Nessuna tabella ruoli/permessi.
La chiave opaca evita di imporre una FK o un model incompatibile agli adapter;
l'HOST gestisce eliminazioni e riuso degli identificativi, non disponibili da MyUsers.
Utenti, ciclo account, gruppi e MyConfig devono usare la stessa connessione SQL.
Con più guard/provider HOST, configurare coerentemente i middleware auth e il
modello del guard scelto: un ID identico appartenente a un’altra tabella/connessione
non identifica lo stesso principal.
Gli adapter personalizzati sono codice fidato e devono rispettare questa atomicità.

Il lock/revisione MyGroups serializza stato, appartenenze e account; MyConfig
conserva il proprio CAS e rivalida le configurazioni riservate nella transazione.
SQL diretto, eventi Eloquent soppressi, job e strumenti HOST che aggirano i servizi
richiedono integrazione esplicita: nessun componente PHP può proteggere da un
operatore che modifica direttamente il database. I campi di mapping LDAP HOST
vanno aggiunti alle colonne protette e mantenuti coerenti dal relativo adapter.

## Bootstrap e transizione LDAP

Nessun account viene creato da provider, migration o normale install/update.
La prima creazione richiede il comando interattivo `myvue:setup accounts`, profilo
NEW e consensi HOST: administration.console_writes/bootstrap_new_allowed,
groups.console_writes/bootstrap_allowed e users.allow_create. Gli account sono
LOCAL distinti, con nomi admin/developer. Nel NEW nativo con MyUsers l'installer
predispone lo username univoco tramite migration autorizzata; il wizard propone
username admin/developer quando il campo esiste. Nel modello senza username resta
l'accesso email; per mapping personalizzati serve il relativo adapter HOST.
Email e password vengono richieste,
password nascoste e confermate, senza argomenti CLI, log o checkpoint di credenziali.

L'intera creazione e prima assegnazione è transazionale. Collisioni annullano
entrambi gli account. Una seconda esecuzione non ripristina password, stato o
appartenenze. Negli EXISTING/LEGACY usare le identità HOST e la prima assegnazione
esplicita MyGroups; nessun bootstrap privilegiato automatico.

La modalità LDAP può essere attivata mantenendo gli account iniziali LOCAL.
I LOCAL con prerogative effettive ADMIN/DEVELOPER accedono allo stesso MyLogin
con username e password abituali; il backend riconosce prima l’identità LOCAL
registrata, indipendentemente da stato o password. L’origine è registrata
esplicitamente e non viene dedotta da un errore LDAP. La loro disattivazione è
fortemente consigliata dopo la verifica dei sostituti, non obbligatoria per LDAP.

Sostituzione guidata in MyDeveloper → Account iniziali:

1. Individuare/creare gli utenti effettivi e assegnare i gruppi espliciti.
2. I sostituti possono essere LOCAL oppure LDAP. Per LOCAL verificare login e
   visite alle dashboard anche quando la modalità generale è LDAP.
3. Per sostituti LDAP predisporre mapping/TLS, usare myvue:setup ldap-check,
   quindi verificare login LDAP e visita reale delle rispettive dashboard.
4. Rileggere le prove e disattivare esplicitamente gli account iniziali, quando
   i sostituti sono pronti. Il backend conserva almeno un DEVELOPER
   effettivamente utilizzabile, considerando entrambe le origini ammesse.

Le prove durano administration.proof_minutes (default 30, limite 1–120) e sono
invalidate dalle modifiche controllate all’identità. Un sostituto LOCAL non
richiede una prova LDAP. Per un sostituto LDAP il fingerprint HOST deve cambiare
al cambio del mapping; niente associazioni implicite per email o nome. Gli account
LOCAL amministrativi consentono manutenzione durante un guasto della directory.
Dettagli e collaudo in AUTH_MAIL_API.md, decisione definitiva del 2026-12-06.

Recupero: autorizzare temporaneamente administration.recovery_allowed nel file
privato HOST, eseguire interattivamente `myvue:setup recover`, selezionare due ID
esistenti/abilitati e confermare. Aggiunge soltanto appartenenze riservate sotto
lock, senza password master, creazione, riattivazione o bypass HTTP. Disabilitare
il consenso dopo l'uso. Se non esistono utenti autenticabili, l'operatore deve
prima ripristinare identità/directory con gli strumenti nativi HOST autorizzati.

## Installazione guidata, senza secondo installer

`myvue:setup prepare` raccoglie nome, modalità finale, tema, sessione, posta e moduli
opzionali; presenta un piano e crea soltanto il profilo nativo
`config/myvue-administration.php`, se assente. I valori HOST espliciti prevalgono;
nessuna sovrascrittura di configurazioni personalizzate. Lo stato segreto non viene
persistito. Per Fortify NEW occorre confermare ownership e lifecycle isolato.

L’azione origin registra origini preesistenti con consenso console; accounts
può creare bootstrap LOCAL anche sotto LDAP e offre l’attivazione LDAP quando
scelta nella guida, senza cambiare password o gruppi già inizializzati.

La procedura è volutamente a passi in processi Laravel nuovi: prepare → installer
esistente → schema/autorizzazioni → configure → accounts. Non si riutilizzano flag
obsoleti rimasti in memoria. Dependencies, migration, backup, hash, checkpoint,
ripresa e idempotenza restano nel motore install/update esistente.

Con SetupCommand 0.8.0, l'installer NEW unificato coordina `prepare`,
`configure` e `accounts` in processi PHP distinti, mantenendo i consensi e le
validazioni delle azioni. Il flag interno `--installer-stage` restituisce 130
quando viene rifiutato il salvataggio del profilo, delle preferenze o degli
account, evitando il proseguimento della guida. In questo percorso le preferenze
già coincidenti non sono riscritte; il bootstrap già effettuato non è ripetuto.
Il rifiuto della transizione LDAP/HYBRID non annulla gli account LOCAL già creati.
I comandi diretti e il centro di configurazione restano disponibili come prima.

Con SetupCommand 0.7.0, `php artisan myvue:setup` senza azione e senza opzioni
operative apre il centro interattivo: MyConfig, account/credenziali, stato gruppi,
origine e verifica LDAP, controllo SMTP, stato moduli, diagnostica, recupero e
profilo iniziale. Il menu richiama i servizi e i comandi esistenti. Non introduce
un secondo motore per scritture, installazione, gruppi o segreti. Le operazioni
amministrative dirette terminano in modo da poter riaprire un processo fresco;
le azioni esplicite restano disponibili. In assenza di interattività o con
`--dry-run` il comportamento predefinito resta prepare.

I nuovi profili salvano `installation_modules` oltre alle preferenze e alla
modalità richiesta. `prepare` non riscrive mai un profilo esistente: se contiene
la selezione valida, ripropone il comando di installazione, senza eseguirlo.
Non ricostruisce arbitrariamente i moduli dei profili storici. `configure` mostra
valori correnti e preferenze iniziali prima di chiedere il consenso alla loro
applicazione; per personalizzare una configurazione già installata usare MyConfig.
SMTP può essere rinviato; verifica/reset email restano non disponibili finché non
sono configurati e abilitati. LDAP scelto come destinazione consente l’attivazione dopo il bootstrap LOCAL,
con consenso esplicito; gli account iniziali non devono essere ritirati prima. Le configurazioni dei server rimangono private.

Esempio NEW, **da eseguire manualmente in un HOST di sviluppo dedicato**, mai su database esistenti senza autorizzazione separata:

```bash
clear
php artisan myvue:setup prepare --scenario=new --dry-run
php artisan myvue:setup prepare --scenario=new
```

Usare il comando install completo stampato dalla guida (include i moduli scelti).
Esempio minimo con sessione:

```bash
clear
php artisan myvue:install --scenario=new --modules=administration,users,groups,config,inertia,layout,theme,session,auth --bootstrap=yes --frontend=yes --migrations --no-build --dry-run
php artisan myvue:install --scenario=new --modules=administration,users,groups,config,inertia,layout,theme,session,auth --bootstrap=yes --frontend=yes --migrations --no-build
```

Il comando chiede consenso separato per le sole migration Package elencate; è
possibile rinviarne l'esecuzione e ripetere l'installer. Non eseguire migration HOST
indiscriminatamente. In alternativa pubblicare singolarmente:

```bash
clear
php artisan vendor:publish --tag=myvue-groups-migrations
php artisan vendor:publish --tag=myvue-administration-migrations
php artisan vendor:publish --tag=myvue-administration-page
```

Se è stato scelto Fortify, usare anche auth_managed nel piano stampato dalla guida.
Per le scritture CLI strutturali configurare groups.console_actor con un ID
DEVELOPER esistente: il comando accounts mostra gli ID creati e non attribuisce
implicitamente un’identità alle operazioni console successive. Per il solo
configuratore interattivo, in local/development e con entrambi i consensi console,
`O` consente la dichiarazione esplicita di un DEVELOPER abilitato se l'identità HOST
non è già impostata. Vale solo per quella chiamata e non costituisce un login.
Vedere il contratto dell'operatore console in CORE_API.

Per un archivio MyConfig preesistente attivare il nuovo catalogo prima di continuare;
la CLI MyConfig esistente mostra revisione e richiede conferma per l'attivazione.

```bash
clear
php artisan myvue:config --help
php artisan myvue:setup configure
php artisan myvue:setup accounts
php artisan myvue:status
php artisan myvue:doctor
npm run build
```

L'ultimo comando va sostituito con npm run prod se quello è lo script HOST.
Aprire /login, poi /myvue/admin e /myvue/developer. La guida non installa dipendenze,
esegue migration o crea account in dry-run; modalità non interattiva non crea account.

## MyConfig, Inertia e limiti

ConfigCatalog 0.3.0 arricchisce le definizioni del catalogo unico con
`administration.read/write/dashboard/responsibility/sensitive/modules/effective`.
Default compatibili: lettura pubblica dei parametri già pubblici; auth/mail/groups
e TTL sono strutturali, scrivibili solo DEVELOPER. Mai segreti nel catalogo.
Le dichiarazioni di visibilità ristrette sono filtrate dalle proiezioni; l'ADMIN
vede nell'editor operativo soltanto le definizioni pertinenti. Set/reset/import e
batch misti rivalidano i diritti nel motore, non soltanto nel componente Vue.
Le modifiche al contratto aggiornano il fingerprint: cataloghi persistenti precedenti
richiedono attivazione esplicita, senza perdita dei valori compatibili.

Inertia conserva myvueGroups minimale; myvueAdministration è fornito solo alla
pagina amministrativa corrente, con navigazione filtrata, dati della sola sezione
e endpoint relativi. Globalmente vengono aggiunti soltanto i collegamenti consentiti,
non utenti/albero/moduli/diagnostica. Nessun singleton Core o polling duplicato.
MyDeveloper riusa DiagnosticsService, DependencyCatalog, EnvironmentInspector e
ModeManager: nessuna esecuzione arbitraria shell, Composer o aggiornamento web.

Verifiche tecniche: sintassi PHP, simulazioni mirate SQLite in memoria per
bootstrap atomico/idempotenza/hashing, protezioni ADMIN/DEVELOPER, ultime identità,
prove di accesso, DTO, API MyConfig anche batch misti e rotte native. Build produzione
tramite Tester con ingresso temporaneo comprensivo delle sezioni lazy; non attivati
moduli HOST, non eseguite migration reali. Non equivale a collaudo funzionale.

Residui: browser/responsive/accessibilità e due sessioni simultanee; migration sui
driver SQL supportati; concorrenza multiprocesso e ripresa dopo interruzioni;
LDAP reale/provisioning/mapping/transizione, SMTP reale e Fortify/2FA completo;
adapter/schema HOST personalizzati, portata delle protezioni fuori da Eloquent.
MyAudit attuale non fornisce un registro persistente generale interrogabile: si
mantengono gli eventi MyGroups e l'audit MyConfig, senza inventare una dashboard log.
Riscontro storico del primo macro-obiettivo amministrativo: MyRoutes, MyPages,
MyMenu e MyWiki non vi erano ancora inclusi. Sono ora implementati nel sorgente
corrente; consultare le rispettive API per i limiti attuali.


Se il passaggio LDAP offerto dopo la creazione bootstrap non riesce, gli account
già creati rimangono intatti. Una nuova esecuzione non ripristina credenziali o
privilegi; completare la configurazione da MyConfig con l’identità autorizzata.

## Integrazione MyRoutes — 2026-12-06

Sezione lazy `routes` registrata dal catalogo unico nel dashboard DEVELOPER,
`/myvue/developer/routes`. Wrapper amministrativo e adapter pagina 0.1.1 passano
`endpoints.baseUrl`, senza duplicare cataloghi o introdurre menu paralleli.
Autorizzazione DEVELOPER effettiva anche nelle API; nessuna concessione automatica
ad ADMIN. [API, scritture CLI e limiti](ROUTES_API.md). Nuovo flusso Da collaudare.

## MyPages/MyMenu — 2026-12-06

Sezioni pages/menus dal catalogo unico, MyDeveloper DEVELOPER e loader lazy condiviso
NavigationEditor. Adapter pagina e MyAdministration 0.1.2 passano endpoint/module,
nessuna voce menu permanente HOST. API PAGES_API.md/MENU_API.md. Da collaudare.

## MyInertia Inspector — 2026-12-07

Sezione inertia dal catalogo unico, MyDeveloper e API solo DEVELOPER. Adapter
0.1.3, loader lazy, solo metadata e misure naturali temporanee. Nessun payload
eseguito dall’Inspector né segreti stampati dalla CLI. INERTIA_API.md.

## Autorità e centro unificato — 2026-12-07

`/myvue/admin` è l’ingresso **Admin** per ADMIN e DEVELOPER. MyLayout 1.8.0 lo
presenta automaticamente, desktop e mobile, con `showAdmin=true`, senza Menus.js,
wrapper o voce MyMenu. URL da MyInertia e prerogative da MyGroups; in loro assenza
non compare. `showAdmin=false` è solo presentazionale. Voci equivalenti già visibili
nei menu principale, laterale o utente evitano la duplicazione. I layout proprietari
HOST restano indipendenti; nessuna modifica automatica di menu EXISTING/LEGACY.

DEVELOPER conserva ogni prerogativa del framework, senza bypass delle Gate HOST,
dei vincoli ambientali o delle guardie di integrità. Le appartenenze sono esplicite.
Il vecchio parametro `groups.developer_inherits_admin` è rimosso dal catalogo:
valori persistiti sono ignorati come obsoleti, conservati per tracciabilità e non
riattivabili; nessuna cancellazione silenziosa e nessuna migration dedicata.
Attivare il catalogo MyConfig aggiornato prima dell’uso di MyGroups.

### Prerogative amministrative

Sezione `/myvue/developer/privileges`, API `GET|PATCH /myvue/api/admin-privileges`,
solo DEVELOPER. La matrice deriva da `administrative_capabilities` del catalogo moduli:
`id` stabile, title/description/category, delegable/default, requires e limitazioni.
Nuovi descriptor delegabili generano automaticamente definizioni private MyConfig
`administration.admin.<id>`: nessuna tabella permessi o persistenza parallela.

Default ADMIN abilitati: utenti ordinari, associazioni applicative, consultazione
gruppi, configurazioni operative, temi, sessioni e futura consultazione audit.
Struttura gruppi e diagnostica in lettura delegabili ma disabilitate inizialmente.
Sono sempre riservati: deleghe stesse, account privilegiati, gruppi di sistema,
provider d’identità, configurazioni strutturali e strumenti che scrivono sorgenti.
SMTP/LDAP, enum, rotte/pagine/menu e Inspector rimangono riservati nelle loro
implementazioni attuali: non si delegano strumenti capaci di escalation indiretta.
I segreti SMTP/LDAP rimangono privati HOST. Audit e Wiki non diventano disponibili
per il solo fatto che la relativa scheda è dichiarata.

Salvataggio con riepilogo delle scelte, conferma, revisione CAS; conflitti 409,
nessun retry implicito. Reset predefiniti e audit MyConfig senza valori. Le mutazioni
rileggono attore/deleghe sotto lock: frontend obsoleti non autorizzano richieste.
MyInertia aggiorna solo props necessarie; il catalogo delle schede è restituito
esclusivamente nella pagina amministrativa e la matrice nel proprio endpoint.

### Schede e compatibilità

Categorie dal catalogo, ricerca, identità/prerogative, avviso bootstrap e ritorno
all’applicativo (`administration.return_url`). Stati: disponibile, non autorizzata,
modulo non attivato/non installato, dipendenza/configurazione incompleta, blocco
ambientale, funzione futura. Schede disabilitate visibili senza collegamento operativo.
I titoli non attestano funzioni non implementate (ad esempio Audit/Wiki).
Sezioni HOST continuano ad applicare la propria Gate anche a DEVELOPER.

### Credenziali e Tester

`myvue:setup accounts` richiede dati, password nascoste conformi alla policy HOST
(con eccezione temporanea di sviluppo esplicita, descritta in [Installazione](INSTALLATION.md#default-e-password-degli-account-iniziali)),
conferma e consenso finale; nessun account è creato automaticamente. I nomi proposti
sono admin/developer, assegnati esclusivamente ai rispettivi gruppi. I vecchi utenti
sono conservati. Una collisione annulla la transazione senza riutilizzo implicito.
Per cambiare le sole credenziali di un LOCAL esistente:

```bash
clear
php artisan myvue:setup credentials --user=ID_ACCOUNT
```

Il comando richiede consenso console HOST e input nascosto; nessuna password in argv,
output o journal, nessun cambio dei gruppi. Gli adapter utenti personalizzati vanno
verificati prima dell’uso del comando standard Eloquent. L’invariante riguarda almeno
un DEVELOPER utilizzabile; ADMIN può essere vuoto. Le prove recenti dei sostituti restano raccomandazioni informative, non un vincolo
aggiuntivo permanente dei bootstrap; la continuità del DEVELOPER è obbligatoria.

Verifiche essenziali isolate positive su deleghe/revoche, account privilegiati,
assenza ADMIN e ultimo DEVELOPER; collaudo browser e concorrenza multiprocesso
restano Da collaudare. Nessuna certificazione su un server LDAP reale.

## Username effettivo e autenticazione — 2026-12-07

MyUsers 0.3.0 mostra e gestisce username solo quando esiste una colonna HOST univoca,
con controlli di collisione verso le email. Le identità privilegiate restano protette
sotto lock/CAS; il bootstrap chiede nome visualizzato e username separatamente.
MyDeveloper → Autenticazione è disponibile anche per MyAuth semplice, senza imporre
Fortify, e contiene auth.login_identifier (default both), riservato DEVELOPER.
Migration opzionale, contratti, precedenze e procedura manuale in AUTH_MAIL_API.md.

## Layout amministrativo condiviso — 2026-12-07

MyAdministration **0.3.0**: intestazione con sezione, identità, badge ADMIN/DEVELOPER,
breadcrumb reali, ritorno all’applicativo e aiuto contestuale espandibile. Nessun
riferimento grafico a file Markdown o collegamento fittizio a MyWiki. La futura
assistenza MyWiki potrà sostituire/integrare questo punto contestuale.

Menu comprimibile: icone con nome accessibile, tooltip e aria-current su desktop;
su mobile il pulsante comprime/espande l’elenco, preservando i normali Link Inertia.
Le voci continuano a provenire dal catalogo backend autorizzato; nessun controllo
HOST duplicato. `sectionLoaders` ed `endpoints` esistenti conservati.

Preferenza `myvue.administration.sidebar_collapsed`: registrata nel singleton
MyDataApp senza sostituire appName/userKey o altri item. Scope user, storage local,
lifetime permanent. In assenza di contesto utente inizializzato resta volatile;
nessuna persistenza nel namespace guest. Verificata su storage simulato la separazione
tra utenti e la conservazione del contesto/item HOST. MyDataApp non modificato.

Il workspace Gruppi misura il viewport disponibile e usa flex/grid con min-height:0;
sidebar e pannelli hanno scroll indipendenti. Su schermi piccoli il flusso rimane
responsive. Avviso bootstrap sempre presente quando il backend lo richiede, compatto
con icona e dettagli espandibili; messaggio e protezioni originali conservati.
Nessuna modifica ad account, sessioni, API di sicurezza, backend o sorgenti HOST.

**Da collaudare**: resa visiva, ergonomia del menu, zoom, touch, scroll e ridimensionamento.
La struttura generale MyGroups già approvata non certifica queste nuove rifiniture.

## Navigazione ridimensionabile — 2026-12-07

MyAdministration **0.4.0** usa MySplit originale tra sidebar e contenuto per tutte le
sezioni, con scroll indipendenti e dimensione del viewport misurata. Nessun duplicato
in MyGroups. Colonna estesa limitata al 40% della larghezza utile, testo flessibile,
ellipsis e title per le voci lunghe; compressa con icone centrate e nome accessibile.
Avviso bootstrap con summary flex, icona e indicatore esplicito; contenuto intatto.

Preferenze MyDataApp scope user, local/permanent:

| Chiave | Valore | Ambito |
| --- | --- | --- |
| myvue.administration.sidebar_collapsed | booleano | Stato del menu, già esistente |
| myvue.split.administration.navigation | record MySplit version=1 per asse | Larghezza estesa condivisa fra sezioni; default desktop 216px |
| myvue.split.groups.workspace | record MySplit version=1 per asse | Pannelli operativi di MyGroups; default 42% orizzontale, metà verticale |

Nessuna reinizializzazione di appName/userKey o cancellazione di item HOST. Assenza di
contesto inizializzato: sola memoria volatile. Scrittura su resize-end non annullato;
nessuna memorizzazione durante pointermove, resize del contenitore o compressione.
La larghezza precedente rimane disponibile e viene ripristinata quando il menu si espande.
Rapporti operativi distinti per asse, così il valore mobile non sostituisce quello desktop.

Verifica Chrome in fixture isolata con componenti originali e trasporto fittizio:
trascinamento esterno +24px, tastiera +10px, compressione 60px e ripristino esatto;
nessuna scrittura della preferenza prima del rilascio. Separazione tra utenti
verificata anche con storage simulato. Non è un collaudo dell’autenticazione HOST.

## Rifiniture preventive MyGroups — 2026-12-07

UsersService 0.5.0 / AccountLifecycle 0.3.2: blocco esplicito della disattivazione
del proprio account e proiezioni di disponibilità senza scritture. Le protezioni
bootstrap e ultimo DEVELOPER utilizzabile restano effettive anche nelle mutazioni.
La causa storica non viene riscritta: i precedenti rifiuti potevano dipendere dal
sostituto bootstrap non verificato. Il successivo collaudo ha rilevato che tale
vincolo era improprio per le operazioni account: è rimosso nella correzione seguente. Contratto errori,
DTO e collaudo circoscritto in [GROUPS_API.md](GROUPS_API.md). Nessuna gestione di
account reali eseguita per queste rifiniture; gli altri editor non sono riprogettati.

## Correzione delle protezioni account privilegiati — 2026-12-07

La grafica MyGroups, la selezione e MyQuickHelp sono **approvate dall’utente**.
Nessuna ulteriore rifinitura estetica. Le nuove regole funzionali qui descritte sono
**Da collaudare** nell’HOST.

Causa: UsersService applicava `assertAccess(proof:true,exclude:target)` a qualunque
account bootstrap. La prova richiede un DEVELOPER non-bootstrap con login e visita
recenti, anche per ritirare un semplice ADMIN. BootstrapSection aggiungeva lo stesso
blocco globale tramite canRetire. Non era un problema dei Gate: questi conservano
DEVELOPER come autorità framework, ADMIN delegato e gruppi espliciti.

UsersService **0.5.1** e AccountLifecycle **0.3.3** applicano agli account iniziali gli
stessi invarianti degli altri account: non disattivare/eliminare sé stessi; conservare
almeno un DEVELOPER abilitato, con credenziali/identificativo utilizzabili nell’origine
ammessa. L’ultimo ADMIN può essere disattivato o rimosso; ADMIN/DEVELOPER come gruppi
restano permanenti. Rimozione di appartenenza, disattivazione e cancellazione restano
operazioni distinte. Non cambia l’autorità dei Gate né vengono concessi privilegi.

`assertReplacement(id)` verifica ora continuità escludendo l’account; non impone
prove aggiuntive per il flag bootstrap. `assertAccess(proof:true)` resta disponibile
per verifiche esplicite; mapping/fingerprint LDAP richiesti nelle transizioni protette
restano invariati. La cache metadata è riletta durante le verifiche di scrittura;
preletture UI non sostituiscono lock, CAS e controlli finali transazionali.

`replacementStatus(actor?)` conserva accounts/revision/mode e canRetire; aggiunge
`accounts[].retirement={allowed,...motivo}` e `verifiedReplacement` informativo.
canRetire riassume se esiste un bootstrap attivo disattivabile dall’attore; non è
un’autorizzazione globale. Senza actor nessuna azione è autorizzata. AdministrationController
**0.2.1** passa l’attore autenticato. BootstrapSection **0.2.2** usa il singolo account,
mostra la motivazione e non presenta le prove recenti come requisito obbligatorio.
La sostituzione con identità effettive e la verifica degli accessi restano consigliate.

GroupWorkspace **0.4.1**, GroupsController **0.3.2** e UsersController **0.1.2** usano
GroupsException **0.2.1**: `presentation(developer=false)` riceve il contesto dal
backend, mai da una dichiarazione client. Per ADMIN il rimedio può coinvolgere
un DEVELOPER; per DEVELOPER indica controlli e configurazioni precise. Nessuna rotta
fittizia: le protezioni di cancellazione non hanno un interruttore amministrativo
web e rimangono configurazioni fidate HOST.

Eliminazione fisica con adapter standard EloquentUserAdministration **0.4.1**:

- In `config/myvue-framework.php`, `users.allow_delete=true` è un consenso HOST
  separato; non viene attivato automaticamente.
- `users.references` deve essere un callback fidato che controlla i riferimenti
  applicativi e restituisce esattamente `[]` soltanto quando assenti.
- Per adapter personalizzati, `users.adapter` deve implementare
  `MyVueFramework\Users\Contracts\DeletesUsers`, dichiarare la capability delete
  e garantire il proprio controllo dei riferimenti.
- Verificare vincoli SQL, record collegati e policy di conservazione prima di
  predisporre l’eliminazione. Nessun bypass per il DEVELOPER.
- L’errore `riferimenti-utenti-presenti` comunica il numero di riferimenti quando
  disponibile e il callback da verificare. I risultati grezzi HOST non sono
  pubblicati: eventuali dettagli applicativi possono contenere dati privati.

Il divieto sul proprio account usa codici distinti `disattivazione-utente-corrente`
e `eliminazione-utente-corrente`. Le cause di cancellazione mancanti sono calcolate
per il messaggio senza esporre segreti o risultati grezzi dei riferimenti.

Verifiche essenziali positive su database SQLite **isolato**, nessun utente Tester
modificato: bootstrap ADMIN/ultimo ADMIN, self status/delete, bootstrap DEVELOPER con
sostituto utilizzabile anche senza prove recenti, ultimo DEVELOPER con sostituto
non utilizzabile, revoche e proiezioni UI, account amministrativi LOCAL in modalità
LDAP e perdita delle prerogative, gruppi permanenti, messaggi ADMIN/DEVELOPER,
riferimenti HOST con rollback. Due processi concorrenti sullo stesso database e
revisione: una sola disattivazione applicata, seconda respinta da CAS, un DEVELOPER
utilizzabile conservato. Non è un collaudo multiprocessore su MySQL/PostgreSQL né
un accesso a LDAP reale. Compilazione produzione Tester positiva.

Collaudo manuale essenziale: ricaricare il centro Admin come developer, selezionare
admin e verificare che “Disattiva account” sia disponibile; l’eventuale disattivazione
è lasciata all’utente. Verificare il proprio account: disattivazione ed eliminazione
vietate. Su un altro account, con eliminazione HOST non predisposta, leggere le
indicazioni su adapter/consenso/callback, senza abilitare la cancellazione per prova.
Nella sezione Account iniziali controllare disponibilità per riga e assenza di un
blocco globale dovuto alle prove recenti. Nessun altro macro-obiettivo avviato.

## Consolidamento condiviso — MyAdministration 0.5.0

MyLayout resta l’unica struttura generale. MyAdministration è il contenitore
funzionale delle sezioni autorizzate; la sua area operativa è ora section con
etichetta accessibile, evitando il secondo main annidato.

Prop aggiuntiva withLayout:Boolean=true. Il default conserva l’involucro MyLayout.
Dentro un MyLayout già presente, il contesto di ownership esistente evita
automaticamente di montarne un altro. Con :with-layout="false" il componente monta
soltanto il contenuto amministrativo in un div, anche con layout HOST proprietario:
nessun header o contenitore globale aggiuntivo, nessuna inizializzazione Core.

```vue
<HostLayout>
  <MyAdministration :context="context" :with-layout="false" />
</HostLayout>
```

Il layout/bootstrap HOST resta responsabile di altezza/spazio scrollabile,
Inertia/Ziggy, CSS/MyTheme, contesto MyDataApp e dei contenitori MyAlert/MyModal/
DocumentViewer eventualmente richiesti dalle sezioni. Deve coordinare MySession e
MyBusy una sola volta, secondo i relativi contratti, e preservare protezioni backend
e DTO autorizzati. Non occorre una seconda istanza di MyLayout per accedere ai servizi.

La persistenza delle dimensioni è delegata a MySplit (persistenceKey
administration.navigation); sospesa su mobile e quando il menu è compresso,
riattivata all’espansione desktop senza salvare 60/48px come preferenza. Soltanto
sidebar_collapsed rimane gestita direttamente qui. MyGroups 0.7.0 delega i propri
assi a MySplit con groups.workspace, senza calcoli/persistenza consumer paralleli.
Migrazione delle vecchie chiavi e reset in LAYOUT_COMPONENTS_API.md.

## Adeguamento generale delle interfacce — 2026-12-07

Macro-obiettivo implementato in Unreleased, **Da collaudare dall’utente**. MyGroups
resta il riferimento, senza modifiche al suo codice o alla sua estetica. Nessun
nuovo componente generico, token, dipendenza o motore backend.

Registro storico della fase: i campi sono presentati per modulo per conservare
leggibilità e associazioni anche su carta, senza ridurre il testo.

**MyUsers**

- **Versione precedente:** 0.3.0
- **Nuova versione:** 0.4.0
- **Miglioramenti:** Elenco/scheda, selezione, ricerca, filtri, form su richiesta
- **Componenti riutilizzati:** MySplit, MyModal, MyContextMenu, MyQuickHelp, MyToolbar, MyBusy
- **Duplicazioni eliminate:** Conferme browser e azioni divergenti; dimensioni affidate a MySplit
- **Verifiche tecniche:** Montaggio, selezione, modale, annullo, feedback e rilascio
- **Residui:** CRUD/SMTP con adapter HOST reale

**Prerogative amministrative**

- **Versione precedente:** 0.1.0
- **Nuova versione:** 0.2.0
- **Miglioramenti:** Ricerca, icone, spiegazione blocchi, riepilogo prima/dopo
- **Componenti riutilizzati:** MyToolbar, MyButton, MyQuickHelp, actionCatalog, MyBusy
- **Duplicazioni eliminate:** Barra di comandi separata dai suggerimenti
- **Verifiche tecniche:** Checkbox, riepilogo, conferma e annullo senza PATCH
- **Residui:** CAS e cambio deleghe reale

**MyRoutes**

- **Versione precedente:** 0.2.0
- **Nuova versione:** 0.3.0
- **Miglioramenti:** Azioni, menu contestuale, conferme, ricerca e splitter persistente
- **Componenti riutilizzati:** MySplit, MyContextMenu, MyModal, MyToolbar, MyQuickHelp, MyBusy
- **Duplicazioni eliminate:** Falso menu inline, pulsanti e conferme browser
- **Verifiche tecniche:** Montaggio, selezione, duplicazione bozza, submit Inspector
- **Residui:** Generazione/applicazione/rollback CLI reali

**MyPages**

- **Versione precedente:** NavigationEditor 0.1.0
- **Nuova versione:** 0.2.0
- **Miglioramenti:** Catalogo, wizard su richiesta, confronto, bozze conservate fra cataloghi
- **Componenti riutilizzati:** MySplit, MyModal, MyToolbar, MyQuickHelp, MyBusy
- **Duplicazioni eliminate:** Controlli nativi e conferme/prompt browser
- **Verifiche tecniche:** Montaggio, wizard e controlli sorgenti
- **Residui:** Wizard multifile e scritture HOST reali

**MyMenu**

- **Versione precedente:** NavigationEditor 0.1.0
- **Nuova versione:** 0.2.0
- **Miglioramenti:** Menu contestuale, selezione, nomenclatura in modale
- **Componenti riutilizzati:** Catalogo azioni condiviso, MyContextMenu, RouteTree, MySplit
- **Duplicazioni eliminate:** Menu inline duplicato, prompt browser
- **Verifiche tecniche:** Montaggio e rappresentazione catalogo
- **Residui:** DnD/trasferimento rami e visibilità con casi HOST reali

**MyConfig**

- **Versione precedente:** 0.3.0
- **Nuova versione:** 0.4.0
- **Miglioramenti:** Ricerca per categoria, etichette italiane, modifiche pendenti, dettagli tecnici compressi
- **Componenti riutilizzati:** MyToolbar, MyQuickHelp, MyModal, MyThemeSelector, MyConfig esistente
- **Duplicazioni eliminate:** Comandi indipendenti dalla microguida; nessun catalogo parallelo
- **Verifiche tecniche:** Montaggio e caricamento del catalogo reale con trasporto isolato
- **Residui:** Validazione, conflitti, reset/import/export reali

**MyAuth amministrativo**

- **Versione precedente:** MyConfig 0.3.0
- **Nuova versione:** MyConfig 0.4.0
- **Miglioramenti:** Categoria Autenticazione e note LOCAL/LDAP contestuali
- **Componenti riutilizzati:** Stesso editor MyConfig e catalogo Auth
- **Duplicazioni eliminate:** Nessun nuovo pannello auth o motore di validazione
- **Verifiche tecniche:** Montaggio della categoria filtrata
- **Residui:** Effetti delle policy sui flussi autentici; nessuna modifica ai flussi pubblici

**MyMail**

- **Versione precedente:** 0.1.0
- **Nuova versione:** 0.2.0
- **Miglioramenti:** Verifica, prova su richiesta e conferma esplicita
- **Componenti riutilizzati:** MyModal, MyToolbar, MyQuickHelp, MyBusy
- **Duplicazioni eliminate:** Form destinatario permanente e confirm browser
- **Verifiche tecniche:** Verifica fittizia, apertura/annullo; nessun invio SMTP
- **Residui:** Accettazione/consegna SMTP reale e timeout

**MySession amministrativo**

- **Versione precedente:** SessionSection 0.1.0
- **Nuova versione:** 0.2.0
- **Miglioramenti:** Scheda live, stato iniziale distinto, aggiornamento manuale
- **Componenti riutilizzati:** useMySession observeOnly, MyBadge, MyToolbar, MyBusy
- **Duplicazioni eliminate:** Nessun monitor/polling aggiunto
- **Verifiche tecniche:** Montaggio del pannello osservatore
- **Residui:** Scadenza effettiva, polling/logout reali

**MyInertia**

- **Versione precedente:** Inspector 0.1.0
- **Nuova versione:** 0.2.0
- **Miglioramenti:** Ricerca provider, controlli con guard, microguida
- **Componenti riutilizzati:** useMyInertia, MyToolbar, MyQuickHelp, MyBusy
- **Duplicazioni eliminate:** Pulsanti nativi e richieste ripetibili durante l’attesa
- **Verifiche tecniche:** Montaggio e metadata fittizi
- **Residui:** Finestra misure, partial reload e autorizzazioni reali

**Moduli**

- **Versione precedente:** MyAdministration 0.5.0
- **Nuova versione:** 0.6.0
- **Miglioramenti:** Stati distinti, filtri, prerequisiti progressivi
- **Componenti riutilizzati:** MyAdministration, MyBadge, MyToolbar, MyQuickHelp
- **Duplicazioni eliminate:** Nuovo pannello o logica di attivazione evitati
- **Verifiche tecniche:** Montaggio e dati isolati
- **Residui:** Nessuna installazione/attivazione eseguita

**Diagnostica**

- **Versione precedente:** MyAdministration 0.5.0
- **Nuova versione:** 0.6.0
- **Miglioramenti:** Ricerca/esiti, dettagli leggibili, refresh del contesto
- **Componenti riutilizzati:** MyAdministration, MyBadge, MyInertia
- **Duplicazioni eliminate:** Nessun secondo doctor o servizio di riparazione
- **Verifiche tecniche:** Montaggio dei risultati
- **Residui:** Verifiche backend dipendenti dall’HOST

**Account iniziali**

- **Versione precedente:** BootstrapSection 0.2.2
- **Nuova versione:** 0.3.0
- **Miglioramenti:** Guida espandibile, motivazioni e conferme coerenti
- **Componenti riutilizzati:** MyModal, MyToolbar, MyQuickHelp, MyBusy
- **Duplicazioni eliminate:** Confirm browser e istruzioni permanenti ingombranti
- **Verifiche tecniche:** Montaggio, disattivazione vietata disabilitata
- **Residui:** Sostituzione/ritiro reali; account non modificati

**Panoramica**

- **Versione precedente:** MyAdministration 0.5.0
- **Nuova versione:** 0.6.0
- **Miglioramenti:** Ricerca dei collegamenti, stato sintetico e versioni espandibili
- **Componenti riutilizzati:** MyCard, MyPanel, MyBadge, MyToolbar, MyInertia
- **Duplicazioni eliminate:** Nessuna dashboard concorrente o inizializzazione Core
- **Verifiche tecniche:** Montaggio dei collegamenti autorizzati
- **Residui:** Accettazione ergonomica e navigazione autentica

RouteTree 0.2.1 conserva props/eventi e motore DnD, usa icone e selezione semantiche;
il menu contestuale è raggiungibile anche con Maiusc+F10. Le altre scorciatoie
provengono dai cataloghi effettivi: F2 modifica utente, Insert nuovo LOCAL,
Ctrl+S dove è disponibile il salvataggio, Ctrl+D duplica la bozza, Canc rimuove
dalla bozza. Sono locali all’editor e non intercettano la digitazione nei campi.
Nessun suggerimento di gesture non implementate.

### Contratti e responsabilità conservati

Props endpoints/httpClient, eventi pubblici, gate, transazioni, revisioni e API
backend rimangono invariati. Ogni esecuzione HTTP esplicita ha feedback immediato,
guard locale e scope MyBusy per istanza; interceptor e feedback usano lo stesso
registro. Letture iniziali automatiche silent nei nuovi wrapper, dove supportato;
MyConfig conserva il proprio coordinamento Core esistente. Polling non aggiunto.
Operazioni indipendenti di moduli differenti non bloccano l’intera applicazione.

MyUsers non richiede UUID per operare: mostra numero di appartenenze e rimanda alla
sezione Gruppi; riferimenti tecnici compressi. canManage/capabilities e identità
corrente disabilitano i divieti determinabili. L’ultimo DEVELOPER, i vincoli HOST e
le protezioni non presenti nel DTO restano verificati dal server: l’UI non inventa
motivazioni né certifica autorizzazioni. Nessuna assegnazione implicita di gruppi.
Password soltanto nel form in RAM, ripulite su chiusura/esito/unmount. Nessun segreto
SMTP o LDAP raccolto. Invio email solo dopo scelta del destinatario e conferma.

MyRoutes/MyPages/MyMenu restano editor Native First: bozza in RAM → preview →
confronto → prepare → applicazione CLI autorizzata. Nessuna scrittura di sorgenti
nel browser. I nuovi splitter usano administration.users.workspace,
administration.routes.workspace e administration.pages.workspace/
administration.menus.workspace, senza storage consumer. Preferenze help gestite
da MyQuickHelp/MyDataApp, non da registri locali paralleli. La rilettura esplicita
confermata scarta le bozze; il cambio fra cataloghi pagine/layout conserva le bozze
in memoria fino alla rilettura o all’uscita dalla pagina.

Le sezioni Moduli/Diagnostica/Panoramica richiedono l’aggiornamento del contesto
administration tramite MyInertia; non lanciano Composer, migration o riparazioni.
Conservati withLayout e modalità solo contenuto: nessun layout/container duplicato.

### Verifiche e collaudo residuo

Parse script/template Vue positivo; audit dei riferimenti/import e produzione
Tester verificati. Chrome con componenti originali, DTO e trasporto isolati:
montaggio delle 14 sezioni, console senza errori bloccanti, un solo main;
interazioni essenziali indicate nella tabella. Queste prove non usano account,
SMTP, backend o database reali e non attestano la riuscita di scritture applicative.
Nessuna suite massiva né collaudo autenticato costruito artificialmente.

Supporto MyToolbar 1.1.3: corretta la propagazione di wrap ai gruppi interni,
senza nuove API. Verifica visiva mirata Classic desktop/Midnight: utenti,
configurazione e rotte a 390px, panoramica a 1440px; nessun overflow del documento.
I token del tema effettivo sono stati controllati, oltre alla presenza del parametro.
Produzione Tester: npm run build exit 0 dopo le ultime modifiche. Audit dei
riferimenti dichiarati positivo per le 11 unità amministrative.

In alcune aperture/ridimensionamenti della fixture Vite è comparso l’avviso DOM
ResizeObserver loop completed with undelivered notifications: montaggio e
interazioni restano operativi. Nessuna modifica indiscriminata a observer o servizi
Core per silenziarlo; verificare se ricorre nel collaudo HOST reale. Non è stato
osservato un errore JavaScript che interrompa il rendering.

Procedura manuale con utenti già esistenti autorizzati:

1. Aprire Admin e scorrere le sezioni nell’ordine della tabella, in tema chiaro e
   scuro; verificare selezioni, focus, contrasto e responsive.
2. Utenti: ricerca/filtri/paginazione, scheda, F2, menu contestuale, annullo delle
   modali. Verificare su identità di collaudo consentite le scritture e i divieti.
3. Prerogative/MyConfig/Auth: confrontare modifiche pendenti, annullare, poi verificare
   CAS e validazione mediante operazioni esplicitamente autorizzate dall’operatore.
4. Rotte/pagine/menu: agire sulle bozze; verificare corrispondenza di toolbar,
   menu e scorciatoie, piano invalidato dopo modifica e diff prima della console.
   Applicazione/rollback richiedono un distinto collaudo autorizzato dell’HOST.
5. Posta: controllo statico e annullo della prova; eventuale invio reale solo a
   destinatario autorizzato. Sessione/Inertia: verificare singleton e feedback,
   senza confondere richiesta conclusa con un esito funzionale dimostrato.
6. Moduli/Diagnostica/Panoramica: filtri, rilettura del contesto e collegamenti;
   Bootstrap: motivazioni dei divieti e annullo, senza ritiri non autorizzati.

Restano aperti: accettazione estetica utente; touch fisico, Firefox/Safari e zoom;
verifica esaustiva dei 20 temi (macro-obiettivo MyTheme separato); errori/rete e
scenari concorrenti reali; operazioni amministrative di scrittura e protezioni
HOST. Nessun nuovo risultato estende i precedenti collaudi backend o della beta.

## Refresh operativo — MyAdministration 0.6.1

Panoramica, Moduli e Diagnostica richiedono la prop nativa `myvueAdministration`
con MyInertia.reloadProps, invece del provider dei soli link. Il wrapper HOST
standard continua a passare quel DTO come context; firme/sectionLoaders invariati.
La guardia refreshing evita doppi invii; partial reload preserva istanza, filtri,
selezioni e preferenze. Non forza il reload dei singoli editor né delle loro bozze;
essi mantengono le API dedicate. Errori non diventano messaggi di salvataggio.

## Progettazione applicativa — 2026-12-08

MyDeveloper espone la sezione `application-design` quando pages/menus/routes/inertia
sono attivi. Sostituisce le quattro voci ordinarie nella navigazione e nelle schede
principali; i vecchi URL e gli strumenti specialistici restano in Strumenti avanzati.
Gate DEVELOPER, disponibilità e collegamenti derivano dal registro autorizzato,
senza menu o wrapper HOST aggiuntivi. [Contratto completo](APPLICATION_DESIGN_API.md).


## Esempi sicuri MyUsers e MyMail

La guida comprende i componenti originali MyUsers e MyMail in un iframe documentale
che usa il client HTTP compilato in memoria. In MyUsers seleziona la lettrice
fittizia per leggere la scheda; prova la ricerca senza modificare account reali.
In MyMail usa «Verifica configurazione»: il messaggio dichiara che SMTP non è
consultato e il pulsante di invio resta indisponibile. Il client respinge comunque
ogni verbo di scrittura. Nell’applicativo reale restano obbligatori endpoint HOST,
Gate, policy, CSRF e consensi previsti dalle API; una demo non li sostituisce.
