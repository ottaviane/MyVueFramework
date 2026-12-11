<!-- Generato da documentation/Wiki/manual/APPLICATION_DESIGN_API.md; modificare la fonte, poi build-guide.py. -->
# Progettazione applicativa — ApplicationDesign

Documento 0.1.1 · 2026-12-08 · Unreleased · **Da collaudare**.
Target stabile 1.2.0; la beta pubblicata 1.2.0-beta.1 non viene modificata.

## Qualificazione isolata — 2026-12-08

Su sorgenti sintetici: creazione Menu First di ramo/pagina Vue/rotta Inertia,
link condivisi, riordino/spostamento, rinomina e rimozione del solo collegamento;
preview firmata e quattro apply/ripristini inversi tramite `myvue:routes` ufficiale.
Rotte e middleware Laravel effettivi controllati dopo apply; hash dei sorgenti
HOST originari preservati. La verifica tecnica non certifica scritture via browser
su un applicativo reale. Il designer resta una composizione delle infrastrutture
MyTree/MySplit/MyToolbar/MyModal/MyGroups/MyBusy esistenti, con writer RouteWorkspace.

Carico sintetico con 100 / 500 / 1.000 pagine, rotte, controller e voci menu,
3 gruppi e middleware nativi: ricognizione circa 0,88 / 2,19 / 4,23 secondi;
preview circa 0,46 / 1,22 / 2,52 secondi. Una misura a freddo per dimensione,
nessun percentile o stress concorrente. Prima della correzione del parser,
500 elementi richiedevano circa 58 secondi. La correzione è il batching limitato
dello stesso parser, documentato in PAGES_API; nessuna esecuzione dei sorgenti.

## Scopo e responsabilità

**Menu First nella progettazione. Native First nell’esecuzione.**

Il punto di accesso ordinario è MyDeveloper → Progettazione applicativa
(`/myvue/developer/application-design`, con prefisso amministrativo HOST predefinito).
MyRoutes, MyPages, MyMenu e Inspector MyInertia restano strumenti avanzati; i loro
URL e le API precedenti rimangono disponibili. Non servono modifiche a Menus.js
per esporre questa sezione amministrativa.

ApplicationWorkspace è un coordinatore di dominio, non un router o un writer
alternativo. L’albero deriva da registri Laravel e sorgenti HOST; nessuna tabella
aggiuntiva. PHP, Vue e cataloghi JS/TS nativi rimangono le fonti autorevoli.
Le mutazioni del designer riguardano una bozza volatile, non i sorgenti.

## Requisiti e attivazione

Moduli `pages`, `menus`, `routes`, `inertia` e infrastruttura amministrativa già
attivi, MyGroups operativo e utente DEVELOPER. ADMIN ordinario non basta.
Prerequisiti esistenti: nikic/php-parser 5, Node, @babel/parser e compiler Vue
HOST per l’analisi JS/TS. Nessuna nuova dipendenza introdotta da ApplicationDesign.

Il parser deve essere eseguibile dal processo PHP che prepara la preview. Se
AppArmor o altre policy ne impediscono l’avvio, il censimento conserva i file come
protetti e il confronto che richiede il parser viene negato con un errore esplicito.
Non disabilitare AppArmor, non concedere una shell o accessi generalizzati ai
sorgenti. Un eventuale sottoprofilo Node va confinato separatamente da PHP-FPM.
Le policy locali dell’ambiente di sviluppo non appartengono alla distribuzione.

La scrittura richiede ambiente local/development/testing, `routes.write_enabled`,
consenso console MyGroups e attore autorizzato. La disponibilità della UI non
abilita nuove scritture. Nessuna migration necessaria per questo modulo.

## Interfaccia e operazioni

MyTree presenta Menu e navigazione, Pagine fuori menu, Rotte di servizio e API,
Elementi HOST da verificare. L’assenza di cataloghi non svuota il censimento:
rotte effettive e SFC rilevate sono consultabili nei rami dedicati. I binding menu
osservati nei layout HOST sono indicati come dinamici/da verificare, senza eseguirli.

- Seleziona un menu/ramo e **Nuova pagina**: nel caso normale basta il titolo.
  Il riepilogo propone ID, indirizzo, nome rotta, Vue, layout e accesso.
- **Configurazione avanzata** permette nomi/percorsi differenti, riuso di Vue o
  rotta, layout esplicito e controller Laravel quando necessario.
- **Pagina da completare** genera la pagina/catalogo senza attivare una rotta;
  il designer la segnala come incompleta, non come destinazione funzionante.
- Sottomenu, pagine con figli, URL, riferimenti a pagine/rotte, separatori ed
  etichette riusano i tipi del catalogo MyMenu. ACTION è rinviato.
- Il menu contestuale offre proprietà/rinomina, accesso, duplicazione del
  collegamento o creazione indipendente, spostamento, riordino, acquisizione,
  apertura sicura della pagina, sorgenti e rimozione della sola voce.
- DnD e **Sposta…** condividono la stessa azione. Non sono ammesse destinazioni
  cicliche o tipi incapaci di contenere figli. È possibile spostare tra menu.
- Insert crea una pagina, F2 rinomina il titolo, Ctrl+D duplica il collegamento,
  Delete rimuove la voce, Ctrl+Enter avvia il confronto. MyTree mantiene frecce,
  Home/End ed espansione; il pulsante azioni rende disponibile il menu anche touch.

Una rinomina modifica il titolo, non ID tecnico, URI o nome rotta. Uno spostamento
non modifica le protezioni backend. Rimuovere una voce non elimina Vue, controller,
pagina o rotta. Una pagina fuori menu può invece essere rimossa come sola definizione,
previa verifica dei riferimenti rilevati, preservando i suoi sorgenti HOST esistenti.
Le eliminazioni fisiche e le trasformazioni dinamiche rimangono
negli strumenti specialistici: il designer non le improvvisa.

La scheda modifica titolo, icona, descrizione, destinazione, layout e visibilità;
il pulsante aggiunge le proprietà alla bozza. Le autorizzazioni hanno un dialogo
separato con effetti espliciti. Tornare dalla modale non scarta le altre modifiche.
Aggiornare l’inventario con una bozza pendente richiede conferma di scarto.

## Collegamento frontend iniziale

L’albero distingue il menu progettato dal menu dinamico attualmente fornito dal
layout HOST. Creare un catalogo non sostituisce un menu HOST non acquisito.
La scheda segnala quando non vi sono menu nativi registrati nell’entry corrente.
**Predisponi collegamento frontend** aggiunge alla bozza Bootstrap.js e i cataloghi
assenti tramite il generatore Navigation esistente. File già presenti non vengono
sovrascritti implicitamente. Collegare poi esplicitamente il resolver esportato
all’entry Inertia HOST e scegliere `menu="MAIN"` nel MyLayout interessato; il dialogo
mostra l’esempio. Questo intervento iniziale è distinto dalla creazione delle voci.
L’entry e il layout HOST dinamici non vengono riscritti per deduzione.

## Identità, stati e preferenze

ID di pagina e ID di occorrenza menu sono distinti; duplicare un collegamento
assegna una nuova occorrenza e conserva la destinazione. Gli offset AST sono
riferimenti transitori validi soltanto con il token e gli hash dello snapshot.
I gruppi nativi associati ai rami hanno annotazioni `@myvue-branch <id>` durevoli
nei commenti PHP, non interpretate dal runtime Laravel.

Rilevato/protetto/gestito/non determinato descrivono l’affidamento dell’artefatto,
non l’autorizzazione dell’utente finale. Il riferimento da Pages a una SFC non
trasferisce automaticamente la proprietà del file. I badge evidenziano bozze,
incompletezza, protezioni e accessi senza sostituire i dettagli della scheda.

MyDataApp conserva soltanto selezione, espansione, ricerca e filtro per app/utente.
MySplit gestisce autonomamente le dimensioni con chiave
`administration.application-design`. Nessuna bozza, sorgente o piano nello storage
browser. MyUnsavedChanges sorveglia l’uscita; il salvataggio dei sorgenti resta CLI.
Su mobile Albero/Dettaglio si alternano conservando il contesto, senza duplicare
la selezione. I pannelli hanno scroll indipendenti e toolbar esterna fissa.

## Ereditarietà e destinazioni condivise

Le protezioni del ramo generano gruppi `Route::middleware(...)->group(...)` nativi,
anche se il ramo è ancora vuoto. Le nuove pagine nel medesimo file possono essere
inserite nei gruppi collegati; le restrizioni annidate si combinano nativamente.
I gruppi MyGroups mantengono appartenenze esplicite: nessuna eredità di membership.

L’interfaccia distingue il vincolo presente nel percorso del menu, la restrizione
proposta e i middleware effettivamente rilevati sulla rotta. Dopo uno spostamento,
il nuovo percorso grafico non dimostra l’eredità della rotta esistente.
La modifica del gruppo nativo già affidato richiede revisione dell’impatto su tutte
le sue rotte e sui riferimenti condivisi, oltre al consenso CLI di sicurezza.
Protezioni HOST aggiuntive non riconosciute impediscono la sostituzione del gruppo.

La protezione di una destinazione esistente aggiunge restrizioni, conservando i
middleware precedenti; **Tutti non rimuove una protezione HOST**. Per rimuovere o
ristrutturare vincoli esistenti usare consapevolmente MyRoutes. Guest insieme ad
auth sui nuovi percorsi viene bloccato; condizioni HOST dinamiche rimangono incerte.

Una pagina condivisa ha una sola protezione backend, indipendente dal menu o dal
referrer. Aggiungere un collegamento non genera middleware né amplia diritti.
Non viene calcolata automaticamente l’unione dei gruppi dei diversi menu.
Creare inizialmente una pagina con più occorrenze e policy di ramo differenti
richiede prima una protezione autonoma, poi i collegamenti successivi.
Rimuovere un ramo già collegato a un gruppo richiede prima una riconciliazione
esplicita negli strumenti avanzati: il gruppo non viene cancellato implicitamente.

## Regole HOST riconosciute

Il ServiceProvider HOST può registrare metadati e middleware nativi espliciti:

```php
use MyVueFramework\ApplicationDesign\ApplicationWorkspace;

app(ApplicationWorkspace::class)->registerRule(
    'review',
    'Operatori della revisione',
    ['can:review-application'],
    'Richiede la Gate HOST review-application, applicata dalla rotta Laravel.'
);
```

Il coordinatore è scoped; registrare dal boot HOST. Il designer non invoca Gate,
Policy o callback per popolare i selettori. Solo le regole registrate sono
selezionabili; i middleware devono essere validi e predisposti dall’HOST. Regole
che richiedono risorse dinamiche restano da configurare nativamente nel contesto
appropriato. `mode: HOST` si usa per l’accesso, non introduce un nuovo motore di
visibilità MyMenu. Le regole standard restano Tutti/Guest/Auth/Gruppi/ADMIN/DEVELOPER.

## MyInertia informativo

La scheda presenta metadati del registro: prop, modulo, strategia, dipendenze,
cache, invalidazione e autorizzazione dichiarata. Nessun resolver dati o callback
HOST viene eseguito per popolare questa sezione. La disponibilità condizionale e
la pertinenza specifica della pagina non sono presunte. Nessun selettore per pagina,
nessuna disattivazione dei provider indispensabili o sostituzione dei controller.
Partial reload, OPTIONAL/DEFERRED/ONCE e lifecycle d’identità restano nativi.

Il fix Navigation.js 0.2.0 evita di scegliere il primo layout quando lo stesso
componente appartiene a pagine con configurazioni differenti. L’argomento opzionale
aggiuntivo `applyPageLayout(module, name, defaultLayout, routeName)` disambigua una
rotta nota. Senza disambiguazione non applica un layout arbitrario; un layout HOST
esplicito rimane prioritario. I chiamanti esistenti con tre argomenti restano validi.

## API HTTP e contributo CLI

Tutte le rotte usano web/auth/Gate DEVELOPER/throttle, CSRF sulle POST e risposte
`no-store, private`. Nessun endpoint apply/restore.

| Metodo / percorso predefinito | Funzione |
|---|---|
| GET `/myvue/application-design` | Inventario, sorgenti statici, gruppi, provider sicuri, binding, copertura e token |
| POST `/myvue/application-design/preview` | Confronto della bozza, diagnostica e sorgenti prospettici |
| POST `/myvue/application-design/verify` | Stesso motore di verifica/preview, senza scritture |
| POST `/myvue/application-design/prepare` | Rivalida digest/token e prepara il piano firmato privato |

Preview/verify ricevono `{request: ...}`; prepare richiede anche `digest`.
La richiesta strutturata è utilizzabile anche da `myvue:routes preview/validate`:

```json
{
  "action": "application",
  "token": "TOKEN_DAL_CENSIMENTO",
  "catalogs": {"pages": {}, "menus": {}, "layouts": {}},
  "creations": [],
  "acquire": [],
  "acquireRoutes": [],
  "branchRules": {},
  "pageRules": {},
  "reviewSecurity": false,
  "bootstrapNavigation": false
}
```

I cataloghi sono quelli della bozza completa, non un patch arbitrario. `creations`
riusa il contratto wizard Navigation (`id`, `page`, `componentMode`, `routeMode`,
`controllerMode`, `newRoute`); il coordinatore combina i risultati su overlay in
memoria. `acquire` consente affidamenti espliciti dei soli cataloghi statici.
`acquireRoutes` acquisisce un blocco PHP radice per piano tramite il motore esistente;
più acquisizioni o forme complesse rimangono negli strumenti avanzati.
`branchRules` usa ID di occorrenza, `pageRules` ID di pagina; `reviewSecurity`
conferma la lettura degli effetti, non sostituisce le guardie backend o il consenso CLI.

Un token obsoleto restituisce 409 e conserva la bozza nel browser. Dati non
interpretabili producono protezione/diagnostica; trasformazioni non dimostrate sono
negate. Le segnalazioni correlate con certezza a una pagina offrono il collegamento
all’elemento; per condizioni generali resta disponibile il contesto del rapporto.

## Applicazione e ripristino

Si usa esclusivamente il comando restituito da prepare, con attore/ID/digest reali:

```bash
clear
php artisan myvue:routes apply --actor=ID_DEVELOPER --plan=ID_PIANO --digest=DIGEST --acknowledge-security-change
```

Dopo un’applicazione autorizzata, aggiorna l’inventario e riconcilia la bozza.
Per il ripristino protetto già disponibile:

```bash
clear
php artisan myvue:routes restore --actor=ID_DEVELOPER --plan=ID_PIANO
```

Writer e journal sono gli stessi di MyRoutes: HMAC, attore, scadenza, snapshot
sorgenti/runtime/middleware, revisione gruppi, ownership, lock e backup. Il nuovo
piano verifica anche il contesto Navigation/Inertia e le regole HOST registrate.
Le scritture sono atomiche per file e recuperabili, non una transazione multi-file.
Nuovi Vue/controller precedono le rotte, gli include precedono i cataloghi finali;
cache e deploy HOST rimangono espliciti. Nessun permesso generale a PHP-FPM.

## Limiti e collaudo

La ricognizione è limitata alle radici consentite e alla grammatica statica
esistente. Alias non risolti, controller dinamici, layout ambigui e policy con
risorse non diventano associazioni editabili per deduzione. Non si presume copertura
esaustiva delle dichiarazioni già sovrascritte nel registro runtime.
La UI non esegue conversioni backend LEGACY, non scrive vendor/checkout Package e
non cambia autenticazione, utenti, database o layout proprietari degli HOST.

Il collaudo integrato deve verificare ramo → pagina → accesso → riordino → confronto
→ apply CLI autorizzato → navigazione; inoltre condivisione, rinomina, spostamento,
rimozione della sola voce, hash concorrenti, ripristino, tastiera e touch.
Build e verifiche isolate non certificano la matrice funzionale completa. I risultati
puntuali sono registrati nel registro di avanzamento; nuove versioni Da collaudare.
