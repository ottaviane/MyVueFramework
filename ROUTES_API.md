<!-- Generato da documentation/Wiki/manual/ROUTES_API.md; modificare la fonte, poi build-guide.py. -->
# MyRoutes — routing Laravel nativo

Versione iniziale **0.1.0**, 2026-12-06, Unreleased. Target stabile 1.2.0;
release pubblica v1.2.0-beta.1 immutata. Tutti i nuovi flussi **Da collaudare**.

## Autorità, attivazione e autorizzazioni

Il PHP rimane l’unica fonte operativa. Laravel registra ed esegue le rotte senza
consultare MyRoutes, tabelle o documenti JSON proprietari. Disabilitare l’editor
non disabilita i file PHP generati; devono naturalmente restare disponibili i
controller e i middleware applicativi utilizzati, compreso MyGroups se scelto.

Modulo opzionale `routes` nel catalogo unico: richiede `administration`, quindi
MyGroups, MyConfig, utenti, Inertia e layout già predisposti. Nessuna migration
MyRoutes. Parser opzionale **nikic/php-parser ^5.0**: già disponibile nell’ambiente
Tester; nessuna dipendenza installata durante questa implementazione. Agli HOST
che non usano il modulo non viene imposto il parser.

Con i prerequisiti pronti, abilitare il modulo attraverso la configurazione HOST
esistente. `routes.enabled` non abilita le scritture. Per queste servono
`routes.write_enabled=true`, ambiente `local`, `development` o `testing` e,
in console, `groups.console_writes=true`. La allowlist degli ambienti è la stessa
usata dal Development Mode, non `APP_DEBUG`; non serve cambiare modalità Composer.

Sezione registrata dal catalogo in **`/myvue/developer/routes`**, nel wrapper
amministrativo già previsto. Pagina e API richiedono un DEVELOPER effettivo
MyGroups: ADMIN senza DEVELOPER e utenti ordinari sono esclusi. Nessun privilegio
viene attribuito automaticamente. In produzione consultazione e Inspector sono
ammessi; preparazione/applicazione, acquisizione e generatori sono bloccati.

Configurazione HOST disponibile in `myvue-framework.routes`:

```php
'routes' => [
    'enabled' => false,
    'write_enabled' => false,
    'prefix' => 'myvue/routes',
    'roots' => ['web' => 'routes/web.php', 'api' => 'routes/api.php'],
    'contexts' => [
        'web' => ['middleware' => ['web']],
        'api' => ['middleware' => ['api'], 'prefix' => 'api'],
    ],
],
```

Radici e contesti devono corrispondere al `withRouting` reale HOST. Non viene
eseguito né riscritto `bootstrap/app.php`. Un contesto non dimostrato viene
segnalato e impedisce l’applicazione. Le radici assenti, per esempio API non
abilitate, non vengono create implicitamente.

## Censimento e grammatica

`RouteCatalog::runtime()` legge la RouteCollection effettiva: metodi, URI, nome,
action, dominio, middleware dichiarati/ereditati, esclusioni, vincoli, default,
parametri e ordine. Non chiama `gatherMiddleware`, non istanzia controller e non
esegue middleware. Middleware dinamici dei controller restano esplicitamente non
valutati. Alias, gruppi e priorità Laravel sono mostrati separatamente.

`RouteSource` usa AST con risoluzione dei namespace e posizioni nel sorgente,
non riconoscimento regex del PHP. Segue solo include deterministici
`require[_once] __DIR__ . '/sottodirectory/file.php'`, senza risalita. Rifiuta
include duplicati/circolari e percorsi fuori `routes/`, traversal e symlink.
Limiti: 250 file, 2 MiB per sorgente, 8 MiB complessivi, profondità editor 24.
Cache AST per hash del contenuto e limitata all’istanza del servizio; nessun
catalogo di rotte persistente parallelo. Le scansioni avvengono solo su richiesta
amministrativa/CLI, mai nel boot ordinario. La UI filtra e limita a 500 righe;
il catalogo controller è limitato a 1500 file. Nessuna scansione periodica.

Sono gestibili le dichiarazioni native statiche:

- `get`, `post`, `put`, `patch`, `delete`, `options`, `match`, `any`; HEAD resta
  implicito quando aggiunto da Laravel.
- Controller/action qualificati, array `[Controller::class, 'action']`, invokable;
  controller ereditato dal gruppo e azione stringa.
- `resource` e `apiResource`, mantenute come costrutti, con `only`, `except`,
  `names`, `parameters`, `shallow`, binding/scoping nativi supportati.
- `redirect`, `permanentRedirect`, `view` con dati letterali.
- Gruppi annidati con prefix, name, middleware, controller, domain, where; anche
  `Route::group([...], function () {...})` con attributi letterali supportati.
- Vincoli `where`, `whereNumber/Alpha/AlphaNumeric/Uuid/Ulid/In`, defaults,
  esclusioni middleware e riferimenti enum MyGroups sincronizzati.

**Sola lettura:** corpi delle closure HOST, condizioni, variabili, macro,
callback `missing`, gruppi che catturano variabili, include dinamici, espressioni
non letterali, modificatori ripetuti non normalizzabili e contesti non provabili.
Le closure di handler staticamente riconoscibili possono essere correlate al
runtime usando un handler inerte nel solo Router di analisi: il corpo originale
non è eseguito né copiato nei file generati. Non se ne certifica la cache.
Classi/azioni ereditate non dimostrate staticamente e autoload HOST non convenzionali
richiedono intervento manuale. Non vengono caricati controller per completare il
catalogo. Nessuna promessa di equivalenza per PHP arbitrario.

Classificazioni: `MANAGED` (affidamento esplicito, grammatica valida), `ACQUIRABLE`
(dichiarazione statica correlata), `READ_ONLY` (dinamica/non dimostrata), `SYSTEM`
(rotte framework), `CONFLICT` (origine ambigua). I file Package/vendor non sono
radici consentite. Una modifica manuale invalida i piani; il PHP viene riletto.
Se rimane nella grammatica può essere nuovamente editato, altrimenti è protetto.

## Editor, gruppi e controller

`resources/js/Routes/MyRoutes.vue` riceve soltanto `endpoints.baseUrl`, fornito
da MyDeveloper. Usa MySplit e i token MyTheme; nessun singleton Core aggiuntivo.
Albero ricorsivo `RouteTree.vue`, selezione multipla, DnD nativo e pulsanti
prima/dopo/trasferimento, duplicazione, ricerca, proprietà, preview PHP e confronto.
Le bozze rimangono esclusivamente in memoria, separate per file; rilettura con
conferma. Non sono memorizzate nello storage del browser.

Gli spostamenti di nodi nello stesso albero e tra file gestiti dello stesso
contesto sono proposti con valori effettivi prima/dopo; possono cambiare l’eredità.
Niente cicli o passaggi WEB/API. Il trasferimento tra file usa l’apposita operazione;
il DnD lavora sull’albero del file selezionato. Rinomina/spostamento file conserva
gli include, consentendo solo riferimenti discendenti dal genitore comune. Se
servirebbe `../`, viene richiesta una riorganizzazione esplicita, senza inventare
un nuovo meccanismo di caricamento. Eliminazione solo di file gestiti vuoti.

Middleware: selezione dal catalogo, guard per auth/guest, limiti throttle, firma
relativa, Gate/policy can; altri parametri rimangono stringhe controllate e visibili.
L’ordine dichiarato non certifica l’ordine effettivo dei middleware dei controller.

MyGroups usa esclusivamente `myvue.groups:group|any|all|admin|developer,...`.
La UI distingue appartenenza esplicita ed ADMIN/DEVELOPER effettivi, propone UUID
oppure `Groups::CASE->value` nativi. Enum assenti/non sincronizzati bloccano quei
riferimenti; gli UUID devono esistere. Nessuna seconda ACL o assegnazione implicita.
La revisione gruppi è parte della precondizione del piano.

Il catalogo controller analizza i sorgenti nei percorsi PSR-4 HOST sotto `app`,
con classi, hash e metodi pubblici; esclude costruttori, metodi magici eccetto
`__invoke`, middleware e metodi infrastrutturali. Ereditarietà non presunta.

`ControllerSource` usa gli stub di **ControllerMakeCommand Laravel**, senza
eseguirne `handle`: simple, invokable, resource, apiResource e sottodirectory.
Le azioni generate rispondono **501**, non simulano logica applicativa. La nuova
azione viene inserita mediante posizione AST senza riscrivere i metodi esistenti;
duplicati, trait o ereditarietà non dimostrabile bloccano l’inserimento. Nessuna
sovrascrittura di controller. Preview, hash, conferme e backup sono identici alle rotte.

## Acquisizione e validazione

Acquisizione esplicita di una dichiarazione radice statica o gruppo completo:
statement originale e import sono copiati, al posto esatto rimane un include
nativo. I byte estranei alla dichiarazione, commenti HOST compresi, sono preservati.
Non si acquisiscono automaticamente file dall’installer. Un gruppo dipendente da
variabili/contesto non dimostrabile resta manuale.

Il confronto impiega un **Router Laravel separato** e la RouteCollection reale,
senza `eval`, `require` del PHP proposto o dispatch. Le rotte dichiarate vengono
registrate con le API native, incluse espansioni resource. L’origine è associata
solo per fingerprint completo non ambiguo. Per sostituire un blocco, i relativi
indici runtime devono essere contigui: se codice dinamico intercalato impedisce
di dimostrare l’ordine, l’applicazione è bloccata. Non si corregge l’HOST per forzarlo.

Errori: nomi e metodi/URI/domini duplicati anche contro rotte HOST preservate,
parametri invalidi, azioni/controller non dimostrati, middleware non registrati,
include problematici, enum incoerenti, sintassi e serializzazione native delle
rotte statiche proposte. Avvisi: precedenze/pattern e domini potenzialmente
sovrapposti; non rappresentano una prova universale di intersezione dei regex.
`intentionalWarnings` distingue gli avvisi dichiarati intenzionali dagli errori;
`unknown` conserva i limiti relativi al codice HOST non eseguito.

`RouteWorkspace::inspect(actor, {method, uri, host, scheme?})` usa
`RouteCollection::match(Request::create(...))` su copie delle rotte. Restituisce
match e parametri, origine quando dimostrata, concorrenti, oppure 404/405 con
Allow. Schema HTTP/HTTPS predefinito da app.url, modificabile con `scheme`/`--scheme`.
Nessun HTTP reale, controller, middleware, model binding o autenticazione
simulata. **Il match non certifica l’autorizzazione.**

## Piani e scritture protette

Sequenza: analisi → richiesta strutturata → PHP/diff/rotte proposte → validazione
→ conferma digest → piano firmato → CLI autorizzata → lock → hash → backup →
applicazione → verifica → completamento o rollback. Anche il rinnovo dell’anteprima
viene confrontato col digest confermato, senza accettare modifiche sopravvenute.

La UI può scrivere piani privati, **mai sorgenti PHP**. Non occorre attribuire a
PHP-FPM permessi sui sorgenti. Applicazione/restauro avvengono da CLI con utente
filesystem autorizzato; non serve un runner che sostituisca vendor, perché qui
non si cambia il pacchetto in esecuzione. Riutilizzato `SafeFileWriter` per percorsi,
backup e sostituzioni atomiche; coordinamento MyRoutes per transazione recuperabile.

Piani/journal HMAC con APP_KEY, privati sotto `storage/app/myvue-framework/routes`
(directory 0700, file 0600), ID casuali, attore fissato, piani applicabili per
un’ora. Metadati di proprietà contengono soltanto percorsi/hash. I piani conservano
PHP prima/dopo per anteprima e ripristino, **non sono letti dal Router**. Backups
ulteriori nel percorso privato dell’installer. Non distribuire questi archivi.
Rotazione APP_KEY invalida firme e recupero automatico: mantenere backup sicuri.

Sono ricontrollati sorgenti inclusi, controller, manifest/lock Composer,
bootstrap/app.php, contesti, RouteCollection, middleware, revisione MyGroups e
metadati di affidamento. Nuovi file o cambiamenti esterni invalidano il piano.
Un lock non bloccante serializza gli strumenti MyRoutes. Non blocca editor esterni:
il CAS per file e il rifiuto di sovrascrivere cambiamenti successivi restano essenziali.

Ogni file è sostituito atomicamente, **non** si promette atomicità filesystem
multi-file. Un rifiuto avvia rollback dei soli file ancora riconoscibili; in caso
di interruzione rimane il journal e viene impedita un’altra applicazione finché
non si ripristina. `restore` protegge modifiche successive e piani più recenti.
Nessun comando shell arbitrario, cache produzione, migration, Composer o build
sono eseguiti da MyRoutes. La cache rotte HOST richiede un deploy separato.

## CLI e interscambio

Tutte le operazioni richiedono `--actor` DEVELOPER effettivo, oppure l’attore HOST
configurato in `groups.console_actor`. Output JSON leggibile (`--json` accettato).
`list`, `scan`, `inspect`, `export` non scrivono. `preview`/`validate` non scrivono
neppure piani; `import` prepara soltanto dopo consenso, `--dry-run` lo impedisce.
`apply` e `restore` richiedono conferma interattiva o `--yes` esplicito.

```bash
clear
php artisan myvue:routes list --actor=ID_DEVELOPER --json
php artisan myvue:routes scan --actor=ID_DEVELOPER --json
php artisan myvue:routes inspect --actor=ID_DEVELOPER --method=GET --uri=/example --host=app.test --json
php artisan myvue:routes export --actor=ID_DEVELOPER --json
```

Richiesta acquisizione (salvare manualmente un JSON relativo all’HOST):

```json
{"action":"acquire","path":"routes/web.php","node":"ID_DA_SCAN","target":"routes/custom/example.php"}
```

Richiesta modifica: `{"action":"replace","path":"routes/custom/example.php",
"nodes":[...]}`; i nodi si ricavano dal censimento, non contengono PHP arbitrario.
Gruppo: `kind: group`, `ops`, `children`. Rotta: `kind: route`, `ops`;
ogni operazione è `{method, args}`; classe PHP `{class: "App\\..."}`, enum
`{enum: "App\\Enums\\Groups", case: "EXAMPLE"}`. ID distinti obbligatori.
Altre azioni: `create` (+parent/nodes), `move` (+target), `transfer` (+target/nodes
come ID), `delete` (solo vuoto), `controller` (+class/type), `action` (+class/method).

Export completo: `format: myvue.routes.exchange.v1`, `files: [{path,nodes}]` dei
soli file gestiti statici. È importabile come bundle atomico pianificato; mai
acquisizione implicita o sostituzione di file sconosciuti.

```bash
clear
php artisan myvue:routes preview --actor=ID_DEVELOPER --file=storage/app/routes-request.json --json
php artisan myvue:routes validate --actor=ID_DEVELOPER --file=storage/app/routes-request.json --json
php artisan myvue:routes import --actor=ID_DEVELOPER --file=storage/app/routes-request.json --dry-run --json
php artisan myvue:routes import --actor=ID_DEVELOPER --file=storage/app/routes-request.json --json
```

Dopo il confronto, usare ID e digest restituiti (non sono costanti):

```bash
clear
php artisan myvue:routes apply --actor=ID_DEVELOPER --plan=ID_PIANO --digest=DIGEST --acknowledge-security-change
php artisan myvue:routes restore --actor=ID_DEVELOPER --plan=ID_PIANO
```

API HTTP: GET baseUrl censisce; POST `/inspect`, `/preview`, `/prepare`.
Preview riceve `{request: ...}`; prepare richiede anche il `digest` mostrato.
Autenticazione, Gate DEVELOPER, throttle e CSRF nativi; risposte no-store.
Non esistono endpoint HTTP di apply/restore.

## Verifiche e collaudo residuo

Eseguite verifiche puntuali isolate con HOST temporaneo e SQLite in memoria:
AST/runtime, acquisizione/ripristino byte esatti, gruppi/resource/attributi,
controller ereditato, closure HOST conservata senza esecuzione, Inspector
200/404/405, piani obsoleti/alterati, lock, rollback con rifiuto di scrittura
simulato, variazione contesti, traversal/symlink, diniego produzione e non-DEVELOPER,
generatori Laravel con 501 e inserimento azione senza perdita dei metodi.
Compilazione produzione **positiva** con `npm run build` in Tester: configurazione
ed output temporanei, entry applicativa/CSS e entry di verifica MyAdministration;
presenza degli asset MyRoutes, RouteTree e delle sezioni lazy controllata.
Nessuna modifica o attivazione nei sorgenti/configurazioni HOST di Tester, nessun
artefatto sovrascritto in public/build. Queste verifiche non certificano un HOST reale.

Collaudo manuale essenziale, su una copia di sviluppo autorizzata:

1. Prerequisiti amministrativi pronti, parser disponibile, attore DEVELOPER;
   visitare `/myvue/developer/routes` e confrontare il catalogo con le rotte native.
2. Verificare che ADMIN ordinario/non autenticato non acceda a pagina/API;
   in produzione verificare sola lettura senza abilitare scritture.
3. Acquisire una rotta statica di prova, confrontare diff e rotte prima/dopo,
   preparare il piano e applicare da CLI; niente modifica implicita ad altri file.
4. Rileggere, modificare props/gruppi/ordine; verificare Inspector e URI effettivi.
   Verificare enum, middleware e trasferimenti tra due file nello stesso contesto.
5. Modificare manualmente un file dopo preview: apply deve rifiutare; verificare
   restore senza sovrascrivere modifiche successive. Backup/journal restano privati.
6. Generare un controller di prova: preview, applicazione autorizzata e risposta
   501 finché non viene implementata la logica HOST.

Restano manuali UX/DnD responsive, FPM/CLI con utenti filesystem distinti,
interruzione reale del processo, cache/build produzione HOST, routing dinamico e
integrazione su applicativi reali. Queste verifiche non attestano gli applicativi HOST reali.
Il catalogo nativo è il punto di integrazione futuro MyPages/MyMenu: nessuno dei
due nuovi sistemi è implementato qui; il componente UI MyPages esistente è distinto.

## Estensioni coordinate MyPages/MyMenu — 2026-12-06

RouteSource/RouteCatalog/RouteWorkspace e MyRoutes/RouteTree 0.2.0 aggiungono
Route::inertia del provider Inertia nativo e contributi strutturati NavigationWorkspace.
Le nuove risorse Vue/JS/TS entrano nel medesimo piano firmato/backup/journal/rollback,
con snapshot anche di frontend e enum JS/TS. Nessun secondo writer o PHP proveniente
dal browser. Nuove azioni Inertia solo nel wizard coordinato; generatori generici
restano 501. Dettagli in PAGES_API.md. Nuovi flussi Da collaudare.

## Interfacce amministrative — 2026-12-07

MyRoutes 0.3.0 / RouteTree 0.2.1: comandi da actionCatalog condiviso con toolbar/menu/help; conferme MyModal, MyBusy per richieste e persistenza MySplit administration.routes.workspace. Inspector mantiene submit esplicito. Contratti e workflow Native First invariati; nessuna apply dal browser.

Dettagli, versioni, verifiche e collaudi residui in ADMINISTRATION_API.md. Nuove interfacce Da collaudare.

## ApplicationDesign — 2026-12-08

ApplicationDesign contribuisce allo stesso RouteWorkspace con `action: application`, senza un nuovo writer. RouteWorkspace 0.3.0 normalizza i nomi controller FQCN (inclusi i redirect Laravel) e riconosce i middleware FQCN risolvibili da Composer senza istanziarli. Gruppi nativi, overlay, snapshot e percorso CLI in [APPLICATION_DESIGN_API](APPLICATION_DESIGN_API.md).
