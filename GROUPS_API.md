<!-- Generato da documentation/Wiki/manual/GROUPS_API.md; modificare la fonte, poi build-guide.py. -->
# MyGroups — API e integrazione HOST

Aggiornamento: 2026-12-06. Modulo iniziale **0.1.0**, Unreleased, target stabile
**1.2.0**. La beta pubblica **1.2.0-beta.1 è immutata**. Implementazione verificata
tecnicamente, funzionalità HOST **Da collaudare**. Nessuna migration eseguita negli
applicativi; nessun utente HOST creato o privilegio HOST assegnato durante lo sviluppo.

## Contratto architetturale

Gruppi gerarchici, appartenenze multiple **solo esplicite**, nessuna ereditarietà
ascendente/discendente. La gerarchia organizza, non autorizza. Nessuna tabella di
ruoli o permessi. Gate/middleware Laravel interrogano `GroupsService`, il frontend
riceve soltanto una proiezione delle autorizzazioni e non è mai autorevole.

UUID di sistema riservati e congelati:

| Gruppo | UUID | Simbolo |
| --- | --- | --- |
| /ADMIN | d1b39f08-9dc8-5c79-b9cf-9bbc969ba282 | ADMIN |
| /DEVELOPER | f36f8926-bdd1-5168-aa6e-0710e43cf0e8 | DEVELOPER |

ROOT è logica. I due gruppi sono radici, non eliminabili/modificabili/spostabili,
non accettano figli e non possono diventare ordinari. Nessun SUPERADMIN. Il modello
`Group` espone letture/relazioni/path; le scritture passano dal servizio, non da
mass assignment Eloquent. Protezioni server indipendenti dalla UI.

`hasGroup(ADMIN)` verifica appartenenza, mentre `isAdmin()` verifica prerogativa.
DEVELOPER possiede permanentemente tutte le prerogative ADMIN senza appartenere
implicitamente al gruppo ADMIN. `hasGroup(ADMIN)` resta false se non assegnato;
`isDeveloper()` e `isAdmin()` sono true. ADMIN non diventa DEVELOPER.
La delega delle singole funzionalità ADMIN è descritta in ADMINISTRATION_API.md.

## Storage e compatibilità

Migration pubblicabile: `2026_12_06_000002_create_myvue_groups_tables.php`.
Nomi configurabili in `groups.tables`, senza riutilizzo automatico di tabelle HOST:

| Tabella predefinita | Contenuto / protezioni |
| --- | --- |
| myvue_groups | id BIGINT, uuid univoco immutabile, parent_id FK nullable, name, slug, enum_key univoco, description, position, is_system, timestamps, created_by/updated_by |
| myvue_group_user | group_id FK, user_id compatibile con PK HOST, created_at/created_by; PK composta e indice user_id; cancellazioni FK restrittive |
| myvue_groups_state | singola riga id=1, revision e bootstrapped; coordinamento delle operazioni concorrenti, nessun ruolo/permesso aggiuntivo |

Colonna tecnica generata `parent_scope=COALESCE(parent_id,0)` e indice univoco
parent_scope/slug garantiscono anche l’univocità alla radice sui driver supportati.
Il path non è memorizzato. Gli indici dedicati hanno nomi derivati dalle tabelle,
per non collidere tra installazioni con prefissi differenti.

La tabella tecnica aggiuntiva consente un primo UPDATE di lock anche in SQLite e
un controllo di revisione condiviso. MySQL/MariaDB possono riportare zero righe
modificate per questo UPDATE senza variazioni: la presenza della riga viene
verificata dalla successiva lettura sotto lock, non dal conteggio delle righe
modificate. Il lock anticipato SQLite, il controllo CAS e la transazione restano
invariati (GroupsService 0.5.2). Scritture strutturali/appartenenze/account e
deleghe MyConfig si coordinano sulla **stessa connessione SQL di utenti e MyConfig**.
Nessuna garanzia distribuita fra database diversi. Driver della migration:
SQLite con colonne generate (>=3.31), MySQL/MariaDB compatibili con Laravel 13,
PostgreSQL >=12, oltre ai requisiti Laravel. Nessuna certificazione DDL multi-driver
ricavata dalla sola sintassi PHP.

La migration verifica collisioni prima del DDL, usa la tabella utenti già presente,
inferisce chiavi intere standard; per UUID/ULID/stringhe dichiarare
`groups.users.key_type` e, per string, `key_length`. Tipi interi firmati/non firmati
sono configurabili. La collation HOST viene preservata per la FK. Altri schemi
richiedono adapter/migration HOST. Nessuna conversione di tabelle esistenti.
Su MySQL DDL non transazionale un errore può lasciare nuove tabelle parziali:
fermarsi, verificare e ripristinare manualmente; non cancellare strutture HOST.

La migration predispone ADMIN/DEVELOPER senza appartenenze. La ripetizione del
normale ciclo migrate/installer non riesegue una migration registrata; UUID e
vincoli impediscono duplicazioni. Dati incompatibili non vengono riparati o
reinterpretati automaticamente. `down()` è disponibile per gestione Laravel,
ma non viene richiamato implicitamente da MyGroups/installer.

## Adapter utenti e storage

`groups.storage`: `GroupsStorage` con query Laravel canoniche `groups()`,
`memberships()`, `state()`, connessione `db()` e `ready()`. Default
`DatabaseGroupsStorage`. Un adapter custom deve rispettare colonne, vincoli,
UUID di sistema e lock/revisione; il catalogo esclude la migration Package per
storage custom. Schema e mapping HOST sono predisposti consapevolmente, non convertiti.

`groups.users.adapter`: `GroupUsers`; default `EloquentGroupUsers`. Contratto:
find(id,lock), enabled(user), enabledIds(ids,lock), search(search,page,members,
associated), connectionName(), describe(user). La ricerca usa sottoselezione SQL,
25 risultati per pagina e DTO id/label/enabled; niente lista completa o credenziali.

Configurazione utenti: model opzionale (fallback provider del guard), label_column,
enabled_column o enabled_resolver. Senza colonna/callback di abilitazione il modello
Laravel standard non prevede disabilitazione: i record presenti, esclusi quelli
soft-deleted dalle query native, sono abilitati. Per stati personalizzati fornire
cast booleani o resolver che restituisca esattamente true. L’ID auth deve coincidere
con la PK per l’adapter standard; se differisce, fornire adapter HOST.

Non vengono imposti trait o modifiche al modello User. `HasMyGroups` è facoltativo;
se HOST ha già metodi omonimi usare direttamente il servizio. Non presumere che
un flag HOST is_admin equivalga a un gruppo di sistema. Per account privilegiati
esterni a MyGroups configurare `users.protected_resolver`, e includere i campi
identità/stato pertinenti in `users.protected_columns`.

## Servizio, Gate e middleware

```php
use App\Enums\Groups; // sorgente nativo generato nell’HOST
use MyVueFramework\Groups\GroupsService;

$groups = app(GroupsService::class);
$groups->has($user, Groups::AUTORIMESSA_OPERATORI);
$groups->hasAny($user, [Groups::ADMIN, Groups::DEVELOPER]);
$groups->hasAll($user, [Groups::AUTORIMESSA_OPERATORI]);
$groups->explicit($user); // UUID, anche senza ereditarietà
$groups->isAdmin($user);
$groups->isDeveloper($user);
```

Il trait espone hasGroup/hasAnyGroup/hasAllGroups/explicitGroups/isAdmin/isDeveloper.
Sono accettati backed enum UUID, stringhe UUID e, sul backend, enum_key esplicite.
`hasAll([])=true` matematico; il middleware all senza gruppi nega invece l’accesso.
Account disabilitati non ottengono prerogative, ma restano **protetti** se hanno
appartenenze privilegiate: ADMIN non può riattivarli o cambiarne l’identità per
acquisirne il controllo.

Gate nativi: `myvue.groups.view`, `myvue.groups.admin`, `myvue.groups.developer`.
Nessun Gate::before universale o sostituzione delle policy HOST.

```php
Route::middleware(['auth', 'myvue.groups:group,AUTORIMESSA_OPERATORI']);
Route::middleware(['auth', 'myvue.groups:any,ADMIN,DEVELOPER']);
Route::middleware(['auth', 'myvue.groups:all,AUTORIMESSA_OPERATORI,CONTABILITA']);
Route::middleware(['auth', 'myvue.groups:admin']);     // prerogativa effettiva
Route::middleware(['auth', 'myvue.groups:developer']);
Route::middleware(['auth', 'myvue.groups:group,ADMIN']); // appartenenza esplicita
```

Il servizio riusa la cache per richiesta. Verifiche di appartenenza non caricano
l’albero; albero e path sono caricati solo su richiesta e memorizzati per richiesta,
con revisione coerente. Non esiste cache persistente dei privilegi. Ogni mutazione
rilegge utenti/appartenenze sotto lock; dati frontend obsoleti non autorizzano scritture.

Scritture (actor sempre oggetto autenticato, mai dal body):
create(actor,data,revision), update(actor,uuid,data,revision,ackEnum),
move(actor,uuid,parentUuid,beforeUuid,revision), delete(actor,uuid,revision,confirmation),
membership(actor,uuid,userId,grant,revision), importStructure(actor,document,revision,
dryRun,ackEnum). CAS intero obbligatorio; conflitti 409, dinieghi 403.

## Protezione dell’ultimo DEVELOPER

Dopo il bootstrap deve rimanere almeno un DEVELOPER abilitato e localmente
verificabile come autenticabile. ADMIN può non avere membri: il gruppo permane
protetto, ma DEVELOPER possiede comunque autorità amministrativa permanente.
Mutazioni di stato, credenziali, origini, gruppi e configurazioni usano lock,
CAS e gli adapter esistenti. LDAP remoto non può essere garantito permanentemente;
le prove di mapping/accesso e i limiti HOST restano documentati sotto.
Le deleghe ADMIN passano da MyConfig e sono rivalidate lato backend nella transazione.
Nessun parametro può ridurre l’autorità DEVELOPER. `inheritsAdmin()` resta come API
compatibile e restituisce sempre true; il relativo argomento di privilegedEnabled
non può più escludere DEVELOPER. Le appartenenze restano soltanto esplicite.

UserObserver vieta scritture sensibili/cancellazioni sugli account privilegiati
fuori da una mutazione protetta. Gli HOST devono usare:

```php
$groups->accountMutation($actor, $target, function () use ($target) {
    $target->update(['active' => false]);
}, $revision);
```

ADMIN opera su account ordinari, DEVELOPER su quelli privilegiati. La transazione
verifica anche gli amministratori residui e fa rollback se perderebbe l’ultimo.
Dopo rollback ricaricare il model PHP, come nelle normali transazioni Eloquent.
Prima di cancellare un utente rimuovere consapevolmente le appartenenze: le FK
non fanno cascade e non aggirano le protezioni dell’ultimo DEVELOPER.

Il UserProvider Eloquent viene decorato **in memoria**, solo con Groups opt-in:
algoritmi Laravel preservati, rehash/token protetti e stato enabled rispettato.
MyAuth ResetPassword passa dalla guardia dopo validazione/broker nativo.
`credentialMutation` è un punto d’integrazione PHP fidato per sole password/token,
non un endpoint amministrativo o un bypass per cambiare identità/stato.

Provider custom o adapter utenti diversi richiedono
`users.protected_writes_integrated=true` dopo integrazione verificata. Scritture
SQL dirette, eventi silenziati, restore soft-delete, job o sistemi utenti esterni
non sono intercettabili universalmente: l’HOST deve usare la stessa transazione/
guardia e il proprio predicato di abilitazione. Non attivare il modulo prima di
questa revisione. Nessun gruppo viene assegnato dal provisioning LDAP; LOCAL e
LDAP condividono soltanto la stessa identità Laravel e le appartenenze esplicite.

## Struttura, import/export e cancellazioni

Slug ASCII maiuscoli con numeri, trattini/underscore; enum_key [A-Z][A-Z0-9_]*,
max 100, identificativi speciali riservati CLASS/CASES/FROM/TRYFROM esclusi.
La proposta deriva dal path; per percorsi lunghi è abbreviata con suffisso hash.
Spostamento/rinomina non modificano UUID o enum_key. Cambiare enum_key richiede
acknowledgeEnumChange e avviso sulle dipendenze del codice applicativo.

Export schema=1 contiene solo gruppi, parent UUID, simboli e metadati strutturali;
nessun utente/appartenenza. Import additivo: anteprima/diff in sola lettura,
validazione dell’intero grafo, applicazione transazionale con CAS, UUID preservati,
nessuna eliminazione implicita. Sistemi riservati invariati; ripetere lo stesso
documento non incrementa la revisione. Scambi simultanei di enum/slug che urtano
vincoli intermedi SQL vanno pianificati con passaggi espliciti; non si riscrivono
riferimenti applicativi o codice HOST automaticamente.

Eliminazione: solo DEVELOPER, gruppo senza figli/appartenenze, conferma enum_key e
`groups.references` HOST che restituisca [] dopo verifica dei riferimenti applicativi.
Callback assente o riferimenti presenti bloccano delete. Non esiste eliminazione
ricorsiva/cascade. Audit attivo: created_by/updated_by e evento Laravel GroupsChanged
post-commit, con revisione/operazione/attore/UUID/ID destinatari, mai credenziali.
L’HOST può collegare il proprio listener audit; nessuna tabella permessi o log di
password aggiunta.

## API HTTP e Inertia

Prefisso configurabile `groups.routes.prefix`, default `/myvue/groups`. Stack
web/auth/throttle e CSRF nativi; autorizzazioni ripetute nel servizio.

| Metodo / URI relativo | Funzione |
| --- | --- |
| GET / | Albero, revisione, capacità e policy MyConfig |
| POST / | Crea gruppo |
| PATCH /{uuid} | Proprietà; ack esplicito per cambio enum |
| DELETE /{uuid} | Elimina con confirmation=enum_key |
| POST /{uuid}/move | parent_uuid e before_uuid nullable; spostamento/ordine |
| GET /{uuid}/users | search, page, associated=1/0; paginazione 25 |
| POST /{uuid}/grant o /revoke | user_id stringa e revision |
| GET /export | Documento strutturale, DEVELOPER |
| POST /import | document, revision, dryRun=true per default, ack opzionale |
| GET /enums | Sincronizzazione/anteprima sorgenti, nessuna scrittura HTTP |
| GET /manage | Pagina Inertia HOST se groups.page configurata, accesso view |

ShareInertiaData aggiunge solo `myvueGroups={uuids,isAdmin,isDeveloper}` per
l’utente corrente; niente albero o utenti a ogni risposta. `useMyGroups()` espone
has/hasAny/hasAll e computed uuids/isAdmin/isDeveloper direttamente nei template:

```js
import { useMyGroups } from '@MyVueFramework/Groups/useMyGroups.js'
import { Groups } from '@/Enums/Groups.js'
const groups = useMyGroups()
groups.has(Groups.AUTORIMESSA_OPERATORI) // solo UUID esplicito
```

`MyGroups.vue`: props endpoints {baseUrl}, httpClient Axios opzionale; eventi
loaded/changed/error minimali. Dalla versione 0.3.0 la schermata usa toolbar,
albero misto gruppi/utenti e scheda descrittiva con MySplit; dettagli del nuovo
contratto di interazione nella sezione Esploratore contestuale più avanti.
Le precedenti tre colonne e i form permanenti sono sostituiti da azioni contestuali.
Token MyTheme, nessuna nuova dipendenza esterna.
L’HOST integra il proprio layout con lo stub `myvue-groups-page`; non è imposto
un MyLayout aggiuntivo. Le autorizzazioni UI si aggiornano alle risposte, senza
polling o secondo stato utente: i dinieghi backend restano immediatamente efficaci.

## Enum nativi e comandi

Comandi:

- `myvue:groups status`: schema/flag/revisione, sola lettura.
- `myvue:groups bootstrap --user=ID --admin-user=ID --revision=N`: prima assegnazione
  esplicita DEVELOPER e ADMIN a utenti esistenti abilitati, anche lo stesso ID.
  Richiede console_writes e bootstrap_allowed; nessun account nuovo e nessuna
  selezione automatica di un amministratore HOST. Ripetizione negata dopo bootstrap.
- `myvue:groups grant|revoke --actor=ID --user=ID --group=UUID --revision=N`.
- `myvue:groups export --actor=ID`; `import --file=relativo.json --revision=N --actor=ID`.
  Import mostra diff; `--dry-run` non scrive, `--yes` conferma, cambio enum con
  `--acknowledge-enum-change`. L’attore CLI è un’identità dichiarata da operatore
  OS fidato, non sostituisce un’autenticazione remota; scritture disattivate per default.
- `myvue:groups-enums --dry-run|--check|--write|--restore`, `--actor=ID`,
  `--typescript`, conferma interattiva o `--yes`. Check exit 0 solo se sincronizzato.

PHP app/Enums/Groups.php e JS resources/js/Enums/Groups.js, TS opzionale,
sono generati dallo stesso mapping enum_key→UUID ordinato. Nessun ID numerico o
loader runtime proprietario. Namespace/percorsi configurabili e da mantenere
coerenti con l’autoload HOST. TypeScript viene controllato anche nelle esecuzioni
successive dopo essere stato richiesto/generato.

Scrittura solo CLI local/development/testing, DEVELOPER, console_writes e
`groups.enums.write_enabled=true`. Niente scritture sorgenti HTTP/PHP-FPM.
SafeFileWriter fornisce controlli path/symlink, hash e backup privati. Il journal
`storage/app/myvue-framework/groups/enums.json` conserva stato/hashes/checkpoint;
una generazione interrotta è riprendibile sullo stesso catalogo. Se il catalogo
cambia durante una generazione parziale occorre prima ripristinare e ripianificare.
File manualmente modificati bloccati, nessun --force. Restore controlla hash e backup,
rimuove solo file creati dal ciclo e ancora coerenti; nessuna sovrascrittura di
modifiche successive. Atomicità per file, non multi-file; dopo guasto verificare
journal/backup. Metadati/backup privati mai nella distribuzione.

## Predisposizione e collaudo manuale

Solo su HOST di sviluppo autorizzato; non eseguito dall’agente. Per un EXISTING:
revisionare prima modello, chiavi/stato/privilegi HOST, adapter e connessione unica.
Predisporre MyConfig/schema e autorizzazioni console secondo CORE_API; attivare il
catalogo aggiornato con la revisione completa, dopo aver drenato vecchi writer.

```bash
clear
php artisan vendor:publish --tag=myvue-groups-migrations
php artisan vendor:publish --tag=myvue-groups-page
php artisan myvue:config --list
```

Dopo autorizzazione esplicita alla sola migration pubblicata:

```bash
clear
php artisan migrate --path=database/migrations/2026_12_06_000002_create_myvue_groups_tables.php
```

Attivazione catalogo (se necessario; nessuna migration implicita):

```bash
clear
read -r -p 'Revisione MyConfig completa: ' MYVUE_CONFIG_REVISION
php artisan myvue:config --activate-catalog --revision="$MYVUE_CONFIG_REVISION" --dry-run
php artisan myvue:config --activate-catalog --revision="$MYVUE_CONFIG_REVISION" --yes
php artisan myvue:install --scenario=existing --modules=groups,inertia --frontend=yes --bootstrap=no --migrations --no-build --dry-run
```

Applicare il piano installer solo dopo averlo revisionato, con i consensi previsti.
Per pagina Inertia configurare groups.page=MyVue/Groups, alias e modulo Inertia;
layout/menu restano HOST. Per backend senza Inertia la pagina non va configurata.
Status/doctor espongono schema, privilegi e sincronizzazione enum, senza riparazioni.

Per la **prima assegnazione soltanto**, impostare consapevolmente console_writes e
bootstrap_allowed, scegliere due ID HOST già esistenti (nessun nuovo utente):

```bash
clear
php artisan myvue:groups status
read -r -p 'ID HOST del DEVELOPER: ' MYVUE_DEVELOPER_ID
read -r -p 'ID HOST dell’ADMIN (anche lo stesso): ' MYVUE_ADMIN_ID
read -r -p 'Revisione MyGroups: ' MYVUE_GROUPS_REVISION
php artisan myvue:groups bootstrap --user="$MYVUE_DEVELOPER_ID" --admin-user="$MYVUE_ADMIN_ID" --revision="$MYVUE_GROUPS_REVISION" --dry-run
php artisan myvue:groups bootstrap --user="$MYVUE_DEVELOPER_ID" --admin-user="$MYVUE_ADMIN_ID" --revision="$MYVUE_GROUPS_REVISION"
```

Disabilitare bootstrap_allowed dopo la riuscita. Non dedurre privilegi da nomi
utenti, email, appartenenza LDAP o flag HOST non mappati. Con sorgenti autorizzati
alla scrittura in sviluppo e attore DEVELOPER:

```bash
clear
php artisan myvue:groups-enums --actor="$MYVUE_DEVELOPER_ID" --dry-run
php artisan myvue:groups-enums --actor="$MYVUE_DEVELOPER_ID" --write
php artisan myvue:groups-enums --actor="$MYVUE_DEVELOPER_ID" --check
php artisan myvue:doctor
```

Aprire `/myvue/groups/manage` dopo la configurazione della pagina. Collaudare
progressivamente: DEVELOPER/ADMIN/ordinario, delega ADMIN on/off senza membership
implicite, gruppi/enum/spostamenti/ordine, drag/drop e pulsanti, più utenti/pagine,
cicli/duplicati, dinieghi diretti API, ultimi amministratori, account disabilitati,
modifiche credenziali, import/export fra ambienti e sorgenti personalizzati.

Verifiche di sviluppo: sintassi PHP, fixture privata SQLite **in memoria** per
invarianti/rollback/CAS/deleghe/prerogative/account/audit/import/enum, generazione e ripristino
in directory temporanea, rotte serializzabili; nessuna migration HOST eseguita.
Compilazione produzione Tester positiva con MyGroups.vue/useMyGroups e catalogo
condiviso, tramite alias Composer e output temporaneo rimosso. Non certifica DnD,
accessibilità browser, DDL MySQL/PostgreSQL, concorrenza multi-processo o adapter HOST
reali. Le verifiche descritte non modificano account o applicativi reali.


## Infrastruttura amministrativa — aggiornamento 2026-12-06

MyUsers, bootstrap guidato e dashboard modulari MyAdmin/MyDeveloper sono implementati
inizialmente in Unreleased, **Da collaudare**. Contratti, migration separata,
configurazione HOST, procedure console, transizione LDAP e limiti in
[ADMINISTRATION_API.md](ADMINISTRATION_API.md). Nessun cambiamento alla beta pubblica
1.2.0-beta.1 o ad applicativi reali; target stabile 1.2.0. MyGroups rimane l’autorità
per le prerogative, MyConfig l’unico motore delle configurazioni.


### Coesistenza amministrativa LOCAL/LDAP — 2026-12-06

Decisione definitiva implementata: in LDAP sono ammessi anche ADMIN/DEVELOPER
LOCAL espliciti, compresi i bootstrap. Unico MyLogin con selezione backend trasparente e precedenza delle identità LOCAL,
nessun fallback automatico o associazione per email. Origini immutabili, funzioni
LOCAL per origine e revoca delle sessioni dopo perdita delle prerogative.
Migration incrementale auth_origin da pubblicare/eseguire con consenso distinto;
attivazione esplicita del nuovo catalogo MyConfig. API e procedura manuale in
[AUTH_MAIL_API.md](AUTH_MAIL_API.md). Nessuna nuova pubblicazione; nuovi flussi
Da collaudare su HOST reali. MyRoutes resta il prossimo macro-obiettivo.

## Ultimo DEVELOPER e identificativi — 2026-12-07

Il controllo di utilizzabilità considera anche auth.login_identifier e la risoluzione
non ambigua dei suoi identificativi. Cambi username, email o modalità non devono
escludere l’ultimo DEVELOPER; username non deriva da name. Protezioni delle colonne
identificative HOST e transazioni MyUsers/Config restano attive. AUTH_MAIL_API.md
contiene i contratti e i limiti relativi alle directory esterne.

## Esploratore contestuale — 2026-12-07

MyGroups.vue **0.3.0**, GroupsService **0.5.0**. Props `endpoints={baseUrl}`,
`httpClient` Axios opzionale ed eventi `loaded/changed/error` preservati. Nuove
interazioni condivise in [SHARED_INTERACTIONS_API.md](SHARED_INTERACTIONS_API.md);
standard permanente in [UX_GUIDELINES.md](UX_GUIDELINES.md). **Da collaudare**.

La schermata contiene toolbar a icone, albero misto e scheda descrittiva separati da
MySplit. Nessun form permanente. Selezione, menu contestuale/ellipsis, tastiera e DnD
condividono le azioni. Gruppi protetti riconoscibili; utenti disabilitati e privilegiati
distinti. Ogni appartenenza mostra un’occorrenza dello stesso utente, senza duplicarlo.

Creazione: nome e descrizione facoltativa; padre dalla selezione, radice se selezionata
la radice. UUID/slug/percorso/Enum/posizione generati dal motore. `suggestSlug(name)`
propone il nome nel percorso; duplicati di slug tra fratelli sono rifiutati, collisioni
dell’Enum generato ricevono suffisso. Rinomina con solo `name` rigenera lo slug e conserva
UUID/Enum; `slug` esplicito mantiene la precedenza. Spostamento conserva UUID/Enum.
Le impostazioni avanzate permettono di consultare/copiare UUID e modificare slug/Enum;
la conferma conseguenze appare solo per cambio esplicito dell’Enum esistente.

### Estensioni del motore

| Metodo | Contratto |
| --- | --- |
| `transferMembership(actor,userId,from,to,copy,revision)` | Una revisione/transazione; move rimuove solo from, copy aggiunge solo to; preserva ogni altra appartenenza |
| `associateUsers(actor,ids,uuid,revision)` | Batch atomico, autorizzazioni e utenti ricontrollati sotto lock |
| `duplicateStructure(actor,uuid,parent,revision)` | Copia gruppo e discendenti con UUID/Enum nuovi; nessun utente o appartenenza copiato |
| `UsersService.create(actor,fields,password,revision,groupUuid=null)` | Argomento aggiuntivo opzionale; account LOCAL e appartenenza nella stessa transazione; nessun orfano su errore |
| `UsersService.delete(actor,id,revision)` | Opzionale: contratto DeletesUsers, consenso allow_delete, controllo riferimenti HOST e tutte le guardie account |

Le vecchie API rimangono disponibili. Nuove rotte relative a `groups.routes.prefix`:

| Metodo | Percorso | Funzione |
| --- | --- | --- |
| GET | `/explorer` | Gruppi con conteggi diretti, revision, capabilities, userFields, summary |
| GET | `/explorer/users?scope=group&group=UUID&search=…&page=1` | Utenti diretti del gruppo, 25 per pagina |
| GET | `/explorer/users?scope=unassigned` | Utenti senza alcuna appartenenza |
| GET | `/explorer/users?scope=all&search=…` | Ricerca utenti anche non caricati nell’albero |
| GET | `/explorer/users/{id}` | Scheda sicura, origine, appartenenze, prerogative |
| POST | `/explorer/associate` | `{group,user_ids,revision}`, massimo 100 utenti per batch |
| POST | `/explorer/transfer` | `{user_id,from,to,copy,revision}` |
| POST | `/{uuid}/duplicate` | `{parent_uuid,revision}` |
| POST | `/explorer/users` | `{fields,password,password_confirmation,group?,revision}` |
| PATCH | `/explorer/users/{id}` | `{fields,revision}`; nessuna password o prerogativa nei campi |
| POST | `/explorer/users/{id}/status` | `{enabled,revision}` |
| DELETE | `/explorer/users/{id}` | `{revision}`, solo capability esplicitamente disponibile |

`GroupWorkspace` è una proiezione, non un motore parallelo. Le pagine utenti sono
lazy; espansione/selezione sono conservate quando ancora valide, ricerca globale
utenti nel ramo “Utenti trovati”. Pagina ulteriore tramite “Carica altri utenti”.
Gli utenti trovati si associano dal menu; non vengono trascinati con una sorgente
fittizia perché possono avere più appartenenze. Taglia/incolla e Ctrl+trascinamento
usano solo gli ID in RAM e passano sempre dal medesimo comando. Nessun dato sensibile
in storage browser o DataTransfer. Le operazioni privilegiate richiedono conferma.

### Cancellazione e integrazione HOST

Eliminazione gruppi ancora vietata senza `groups.references`; deve restituire `[]`
solo dopo una verifica effettiva dei riferimenti applicativi. Gruppo vuoto e non di
sistema obbligatorio. Non impostare un resolver vuoto per abilitare il pulsante.
Eliminazione utenti predefinita **disabilitata**: `users.allow_delete=false`,
`users.references=null`. Il contratto aggiuntivo `DeletesUsers` non modifica
l’interfaccia UserAdministration degli adapter esistenti. I riferimenti applicativi
restano responsabilità HOST. Ultimo DEVELOPER, bootstrap, origini LOCAL/LDAP,
revoche e guardie contro escalation restano attivi anche nelle nuove operazioni.

### SQLite: causa e correzione mirata

Nel log Tester del 2026-12-07, l’errore riguarda `DatabaseStore::incrementOrDecrement`
invocato da RateLimiter/ThrottleRequests sulla tabella cache. Non dimostra una scrittura
MyConfig in una transazione MyGroups: ConfigRepository già evita la cache durante
transazioni business. La vecchia UI avviava inoltre due GET parallele dopo il salvataggio.

Su PHP 8.3 SQLite ignorava il lockForUpdate del contatore: una transazione che legge
prima di scrivere può fallire nell’upgrade del lock con un altro writer.
`SqliteDatabaseStore` 0.1.0 estende il DatabaseStore Laravel: nella stessa transazione
esegue prima un UPDATE neutro del contatore, poi delega l’operazione nativa. Stessi
contatori, TTL, prefix, serializzazione, lock e throttle; nessun timeout aumentato,
nessun retry illimitato, nessuna transazione disabilitata. Per altri driver delega
immediatamente al parent. Driver registrato: `myvue-sqlite-database`, opt-in nei
`cache.stores.<nome>.driver`. Tester lo seleziona per lo store database esistente.
Non elimina la normale contesa di un database SQLite con molti writer o transazioni
HOST lunghe: monitorare i log, senza considerare il controllo isolato una prova di carico.

L’esploratore serializza le richieste. Se il backend conferma la modifica ma il refresh
fallisce: “Modifica salvata. La vista non è stata aggiornata…”, nessuna ripetizione
automatica. Se l’esito di rete è incerto: aggiornare prima di riscrivere. In entrambi
i casi le scritture sono bloccate fino a refresh riuscito. SQL/stack non sono mostrati;
GroupHttpErrors registra route/codici/frame senza query, binding o argomenti sensibili.

### Collaudo manuale essenziale in Tester

Aprire Centro Admin → Gruppi (oppure Centro Developer → Gruppi) con gli account già
esistenti. Nessuna migration necessaria, nessun account ricreato o password cambiata.

1. Tasto destro sulla radice → Nuovo gruppo: compilare solo nome. Selezionarlo e
   creare un sottogruppo; verificare percorso automatico e scheda descrittiva.
2. Rinominare con F2 e spostare/riordinare con DnD; consultare i dettagli avanzati:
   UUID/Enum invariati. Provare una destinazione circolare o di sistema: deve essere negata.
3. Espandere i gruppi, cercare e selezionare un utente ordinario; associare a più gruppi.
   Spostare una sua occorrenza: cambiare soltanto quella appartenenza; Ctrl aggiunge.
4. Verificare toolbar, ellipsis touch, Maiusc+F10, frecce e copia/taglia/incolla;
   modifiche privilegiate confermate e mai consentite ad attori non autorizzati.
5. Simulare assenza di rete dopo una modifica in ambiente di prova: distinguere
   esito incerto e refresh fallito, aggiornare prima di una nuova scrittura.
6. Verificare temi, mobile, focus, lunghe strutture e paginazione con dati dimostrativi.
   Non usare l’ultimo DEVELOPER o i bootstrap come dati eliminabili di prova.

Build e fixture isolate non attestano l’usabilità: conferma definitiva nel browser
dell’utente. Elenco residui in BACKLOG.md. Nessun collaudo con directory LDAP reale.

Verifiche eseguite su fixture isolate: generazione dal nome, UUID/Enum stabili,
cicli e gruppi di sistema, trasferimento/copia senza perdita di altre appartenenze,
duplicazione senza utenti, batch atomico, rollback creazione con appartenenza negata,
ultimo DEVELOPER e revisioni CAS. Client con trasporto simulato: serializzazione,
salvataggio confermato seguito da refresh fallito, nessuna query mostrata, scritture
bloccate fino a refresh. Cache: due processi, 24 incrementi senza perdita né blocchi
e decremento verificato. Build produzione Tester positiva. Nessun test su database
applicativi; lettura finale conferma quattro utenti e bootstrap 3/4 nei gruppi attesi.
Password e dati applicativi non modificati; nessuna migration eseguita.

## Perfezionamento estetico — 2026-12-07

MyGroups **0.3.1**, useGroupsExplorer **0.1.1**, GroupWorkspace **0.2.0**.
La struttura generale dell’esploratore è approvata come base dall’utente;
le nuove rifiniture sono **Da collaudare**.

- Icone: cartelle oro, utenti/ADMIN informativi, DEVELOPER viola; utenti disabilitati
  distinguibili per icona, etichetta e indicatore, mai soltanto per colore.
- Toolbar originale MyToolbar/MyButton in variante ghost compatta: creazione verde,
  modifica informativa, eliminazione rossa, secondarie neutre. Disabilitati senza
  chip cromatico e senza opacità, motivi e semantica native del pulsante preservati.
- Scheda con intestazione, badge, etichette/valori allineati e sezioni; dettagli
  tecnici e protezioni espandibili. Nessuna modifica alle operazioni backend.
- MySplit senza gap aggiuntivo; altezza fornita dal workspace amministrativo.
  Fuori da esso viene misurato lo spazio del viewport, con cleanup di observer/listener.
  Albero e scheda scorrono separatamente, toolbar rimane nella cornice dell’editor.
- GroupWorkspace aggiunge soltanto `isAdmin`/`isDeveloper` alle pagine utenti già
  autorizzate per distinguere l’iconografia. Prerogative dal motore esistente:
  nessun nuovo gruppo, privilegio o controllo autorizzativo nel client.

Verifica nel browser: Classic e Graphite; disponibilità/disabilitazione delle azioni,
selezione/focus, lunga lista con scroll indipendenti, dimensionamento finestra,
menu amministrativo compresso, touch e modali. Ripetere le interazioni essenziali
(DnD, tastiera, appartenenze multiple) con dati dimostrativi, senza usare gli ultimi
account privilegiati come materiale distruttivo di prova. Contrasti statici e build
non costituiscono approvazione estetica. Fixture client/backend isolate positive.

## Rifiniture dei dettagli — 2026-12-07

MyGroups **0.4.0**, explorer **0.1.2**: toolbar con icone nude, wrapper inline-flex,
conteggio con icona utente e spiegazione, zero omessi nell’albero ma presenti nella
scheda, guide gerarchiche e preferenza delle dimensioni operative per utente/asse.
Nessuna modifica a transazioni, revisioni, appartenenze o autorizzazioni.

Corretto anche il minimo mobile da 65dvh che, in presenza della navigazione esterna,
poteva far eccedere l’editor dal pannello assegnato e nascondere la scheda tecnica.
Ora il componente rispetta lo spazio realmente assegnato dal MySplit esterno; albero
e scheda rimangono scorrevoli. In modalità compressa il menu libera spazio operativo.

Collaudo manuale Tester: ridimensionare i due separatori, comprimere/espandere il menu,
cambiare sezione e ricaricare; verificare la larghezza della navigazione conservata.
Confrontare utenti differenti. Verificare Classic/Graphite, rami profondi, nomi lunghi,
contatori diretti e focus. Non usare dati privilegiati come prova distruttiva.
Accettazione finale **Da collaudare**; la verifica browser isolata non certifica i
flussi reali di autenticazione, i dati applicativi o tutte le condizioni responsive.

## Verifica ingegneristica dei dettagli UI — 2026-12-07

**Ambiente isolato, nessun accesso al database o login Tester.** Chrome headless locale,
componenti originali Package, CSS/font di Tester (Figtree e Font Awesome), trasporto
HTTP fittizio e profilo browser temporaneo. Nessuna dipendenza installata.

Verificati e osservati gli screenshot Classic/Graphite a 1440×1000, Classic mobile
390×844 e viewport 1152×800 con densità 1,25. Quest’ultima è emulazione di viewport /
densità: non equivale a una verifica dei comandi zoom dell’interfaccia Chrome.

- Due separatori desktop presenti; un separatore operativo mobile.
- Icona toolbar senza sfondo, display flex; differenza fra centro del box icona
  e centro del pulsante misurata 0px, senza compensazioni per singolo glifo.
- Separatore esterno: trascinamento +24px e comando tastiera +10px effettivi;
  preferenza invariata durante movimento, aggiornata al rilascio.
- Compressione a 60px e ripristino esatto della larghezza estesa; nessun overflow
  orizzontale della pagina o sidebar dopo la correzione delle voci lunghe.
- Screenshot osservati: guide gerarchiche, contatori con icona, selezione, avviso
  bootstrap e resa chiara/scura. Corretto il minimo mobile che nascondeva la scheda.
- Fixture di preferenze: separazione utenti, preservazione item HOST, ignorati resize
  annullati/automatici, rapporti distinti horizontal/vertical. Controlli sintattici e
  client essenziali positivi. Produzione compilata tramite Tester.

**Da collaudare dall’utente:** flussi reali Tester, lunghi dataset e rami profondi,
comandi zoom del browser, touch fisico, menu contestuali/modalità assistive e valutazione
estetica definitiva. Nessuna certificazione di backend/LDAP/autenticazione da questi
controlli UI e nessuna modifica a utenti, password o appartenenze.

## Microguida nella scheda — 2026-12-07

MyGroups 0.5.0 e useGroupsExplorer 0.2.0 integrano MyQuickHelp 0.1.0 nel fondo del
secondo pannello: area informativa con scroll indipendente e guida nel flusso flex,
mai sovrapposta. ID personale groups.details. Scheda e struttura operativa preservate.

La guida proietta il catalogo originale; metadati help/interactions selezionano le
operazioni più utili. Copy/cut distinguono struttura e appartenenza. Scorciatoie non
duplicate nella pagina. Gesti privilegiati potenzialmente protetti non consigliati;
la modifica utenti attende la scheda autorizzata. Incolla verifica la compatibilità
della destinazione anche nella disponibilità del catalogo. Dopo 401/403 le scritture
rimangono sospese fino a lettura autorizzata, senza indebolire le verifiche backend.
Nessuna modifica a transazioni, revisioni, origini o dati.

API, preferenze, verifiche e procedura manuale in QUICK_HELP_API.md. Tutti i nuovi
flussi restano **Da collaudare**; fixture Chrome non sostituisce login/logout reali.

## Errori e disponibilità preventive — 2026-12-07

UsersService 0.5.0 rifiuta esplicitamente la disattivazione dell’account corrente
con `disattivazione-utente-corrente` (422). Prima la causa poteva essere la prova
mancante del sostituto bootstrap o l’ultimo DEVELOPER. Il collaudo successivo ha
accertato che la prova obbligatoria bootstrap era impropria: la correzione delle
protezioni, riportata sotto, la separa dalle operazioni account.

GroupsException 0.2.0 conserva reason/status; aggiunge parametri descrittivi
facoltativi e `presentation()`: `{errorFormat:'myvue.application',reason,message,
resolution,parameters}`. I parametri ammessi sono user/group/ability, mai credenziali,
query o errori grezzi. GroupsController 0.3.1 e UsersController 0.1.1 restituiscono
la stessa presentazione. GroupHttpErrors 0.1.2 conserva i log sanitizzati e non
promette l’assenza di una scrittura quando non verificabile.

GroupWorkspace 0.4.0 aggiunge alla scheda utente `isCurrent` e `operations`:
`status`, `delete`, `memberships` e `revoke[groupUuid]`. Ogni disponibilità contiene
`allowed`; i divieti conosciuti includono motivo e rimedio. Sono proiezioni di lettura,
non autorizzazioni permanenti. UsersService.operationAvailability(actor,target)
riutilizza gli stessi controlli della scrittura; AccountLifecycle.assertAccess
aggiunge `lockUsers=true`, disabilitato solo nella prelettura. Le mutazioni mantengono
lock, revisione, transazione e rivalutazione finale.

Explorer 0.3.0 disabilita stato/rimozioni note come vietate; copia di appartenenza
privilegiata ancora consentita al DEVELOPER, spostamento dell’ultimo DEVELOPER vietato.
Nessun allentamento dei controlli backend. Le capacità appena osservate non sono
aggiornate via push: modifiche concorrenti sono controllate in scrittura.
Una grant già presente resta idempotente: `changed=false` mostra “Nessuna modifica
necessaria”, senza inventare un errore o un nuovo salvataggio.

MyGroups 0.5.0 conserva struttura/API e usa le nuove proiezioni del composable.
Guida da catalogo: menu contestuale, Ctrl+trascina, trascinamento, modifica
raggruppata icona/F2/doppio clic; le altre azioni rimangono nel menu completo.
MyTree seleziona l’ID dell’occorrenza (ramo + utente), non tutte le copie dell’identità.

Verifiche essenziali: fixture PHP SQLite in memoria (nessun database HOST),
proiezione self/ultimo DEVELOPER, vincolo sostituto bootstrap distinto, duplicati,
cicli, permessi, risposta HTTP e filtraggio parametri; fixture Vue per serializzazione
ed esiti. Chrome isolato con dati fittizi: Classic/Graphite desktop e Classic mobile,
ancoraggio, preferenze, filtri e raggruppamento. Non certificano account/sessioni
reali né tutte le combinazioni concorrenti. Nuove rifiniture **Da collaudare**.

Collaudo manuale: entra come developer, seleziona la propria occorrenza e verifica
“Disattiva account” disabilitato con motivo nel menu; non occorre disattivare davvero
l’account. Seleziona un utente ordinario associato: osserva menu, Ctrl+trascina e
modifica raggruppata; confronta due occorrenze dello stesso utente. Verifica selezione
persistente, focus e destinazioni valide/vietate in tema chiaro e scuro; riduci/espandi
la guida e ricarica. Eseguire mutazioni solo su dati dimostrativi autorizzati.

## Protezioni privilegiate corrette — 2026-12-07

Il collaudo grafico MyGroups/MyQuickHelp è approvato. Le operazioni sui bootstrap
seguono ora gli stessi invarianti degli account equivalenti: ADMIN può essere vuoto,
almeno un DEVELOPER deve restare utilizzabile, non è consentito disattivare o
eliminare il proprio account. Nessuna prova recente obbligatoria aggiuntiva per il
solo flag bootstrap. I gruppi ADMIN/DEVELOPER restano permanenti; lock e CAS invariati.
GroupWorkspace 0.4.1 proietta motivazioni contestuali all’attore. Contratti aggiornati,
eliminazione HOST protetta e verifiche isolate in ADMINISTRATION_API.md, sezione
“Correzione delle protezioni account privilegiati”. Nuovi flussi Da collaudare.

## Feedback MyBusy — 2026-12-07

MyGroups 0.6.0 / explorer 0.4.0: scope d’istanza, feedback immediato nei pulsanti,
read/mutate comprendono la rilettura. Il registro conserva saved-refresh-failed,
uncertain, failed e unchanged senza cambiare i messaggi applicativi, i guard o CAS.
Catalogo azioni 0.4.0 espone running e supporta busy metadata condivisi fra toolbar,
menu e tastiera; dettagli in BUSY_API.md. MyBusy non autorizza operazioni backend.
Nuovo feedback Da collaudare; approvazione grafica precedente conservata.

## Responsabilità condivise — MyGroups 0.7.0 / explorer 0.4.1

Il componente mantiene estetica e interazioni approvate. MySplit gestisce ora
misure e persistenza con persistenceKey=groups.workspace; MyGroups non registra
né salva panel_sizes. Default 42% orizzontale, metà verticale; vecchie percentuali
migrate automaticamente dal solo MySplit, senza cancellazioni. Dettagli/precedenza/
resetSizes in LAYOUT_COMPONENTS_API.md. La navigazione esterna rimane separata.
Il caricamento iniziale automatico dell’explorer usa MyBusy silent; i comandi
espliciti di lettura/aggiornamento mantengono il feedback normale e i guard esistenti.
