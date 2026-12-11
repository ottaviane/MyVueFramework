<!-- Generato da documentation/Wiki/manual/WIKI_API.md; modificare la fonte, poi build-guide.py. -->
# MyWiki — biblioteca, editor e guida ufficiale

Versione documento **0.3.3**, aggiornamento **2026-12-08**. Target stabile 1.2.0;
la beta pubblica v1.2.0-beta.1 rimane immutata. Implementazione Unreleased,
**Da collaudare** nell’applicazione HOST. Schema opzionale; migration eseguite
soltanto in Tester su specifica autorizzazione, non negli altri HOST.

## Lettura aggregata dell’albero — correzione mirata beta.2

WikiPolicy **0.2.2** e WikiLibrary **0.1.2** eliminano le interrogazioni ripetute
per posizione, senza una seconda Policy o cache autorizzative persistenti.
La Policy resta l’autorità per `read`, `organize`, restrizioni degli antenati,
identità, gruppi e fingerprint editoriali. Le API HOST esistenti non cambiano.

Il punto interno `withReadContext(user, callback)` passa al callback una copia
locale della stessa Policy: identità verificata, metadati opera, regole e posizioni
indicizzate; gruppi risolti una sola volta quando necessari. È esclusivamente una
lettura sincrona: nessuna scrittura nel callback. Il servizio originale non viene
modificato; un `finally` elimina il contesto anche in caso di eccezione o se un
riferimento alla copia sopravvive. Una nuova lettura rilegge identità, ACL e gruppi.
Un altro utente non può riutilizzare il contesto del precedente.

L’albero riusa le posizioni acquisite per conteggiare le condivisioni; i target
dei link sono letti a lotti limitati, verificando comunque il libro e la Policy
della destinazione. Anche una destinazione eliminata viene risolta una sola volta
nella lettura. Non vengono caricati i corpi documentali, modificati i join ID,
paginati i rami o cambiate le regole di pubblicazione/revoca/accesso agli asset.
Il modulo disattivato rifiuta l’operazione prima di qualsiasi query.

Misure comparabili su stessi SQLite sintetici, stessa sequenza e stesso attore:

| Posizioni piatte | Query prima → dopo | Tempo albero prima → dopo |
|---|---|---|
| 100 | 848 → 21 | 146.3 → 43.5 ms |
| 1000 | 8034 → 7 | 1001.1 → 25.7 ms |
| 5000 | 40034 → 7 | 5049.5 → 139.1 ms |

Il primo campione include l’avvio freddo/schema (14 query aggiuntive anche prima);
i successivi usano lo stesso processo. Scenario gerarchico di 1.001 posizioni,
restrizioni ereditate gruppo/utente e ramo nascosto: 13.492 / 13.434 query prima,
28 / 12 dopo per i due lettori, identico insieme e ordine visibile (890 / 879).
La prima lettura gerarchica include l’avvio/schema e il resolver gruppi.
256 decisioni, fingerprint e revoche confrontati, più controlli su pubblicazioni,
revisioni, condivisioni e asset. Sono evidenze tecniche sintetiche, non collaudo HOST.

Memoria e CPU restano proporzionali ai metadati dell’opera e alle gerarchie;
profondità estreme e tutte le possibili ACL non certificate. Ricerca e lettura dei
contenuti conservano i percorsi esistenti: l’ottimizzazione riguarda l’albero,
non promette un numero costante di query per ogni API MyWiki. Nessuna nuova
funzionalità o modifica al modello DB approvato. Le misure iniziali sotto restano
traccia storica, superata per il costo dell’albero.

## Qualificazione tecnica del candidato beta.2 — 2026-12-08

La biblioteca JSON è stata esercitata su SQLite e storage privati temporanei,
con migration originale e identità sintetiche. Verificati creazione, struttura,
bozze, autosalvataggio/recupero, CAS, revisioni/ripristino, pubblicazione, ricerca,
condivisione per posizione, duplicazione e archivi .mywiki; anche revoca ACL,
appartenenze MyGroups correnti e accesso agli asset. Queste evidenze non certificano
un HOST reale o la UI autenticata. Nessun database applicativo è stato modificato.

WikiPublications **0.1.1** registra nel manifest immutabile il fingerprint ACL
per posizione al momento della pubblicazione. WikiPolicy **0.2.1** e WikiLibrary
**0.1.1** lo confrontano con la policy corrente, dopo l’autorizzazione attuale,
solo per la revisione e la posizione dell’edizione corrente. Questo permette di
pubblicare dopo un cambio ACL senza riscrivere il contenuto. Le edizioni precedenti
senza questa metainformazione mantengono il controllo storico; una nuova revoca
continua a negare l’accesso. Nessuna migration o variazione dello schema approvato.
WikiPortability **0.1.1** respinge con 422 anche manifest con tipi strutturali non
validi, prima di indicizzarli, oltre ai controlli già presenti su ZIP, hash e quote.

Misurazione singola su alberi piatti proprietario-only, SQLite locale e MyGroups
nativo, a parità di dati: 100 / 1.000 / 5.000 posizioni. Il conteggio delle posizioni
condivise è aggregato; i gruppi vengono risolti soltanto se richiesti dalle regole.
Nessuna cache autorizzativa persistente. Tempo albero prima → dopo:
225 → 142 ms, 2.126 → 1.063 ms, 10.992 → 5.114 ms; query dopo:
848 / 8.034 / 40.034. A 5.000 posizioni restano costi significativi: non è una
certificazione di scalabilità di alberi profondi, concorrenza o tutte le ACL.
Ricerca dopo: circa 13 / 111 / 572 ms; singola lettura circa 5 ms, 40 query.

Compatibilità HTML storico confermata solo per contenuti fidati o sanificati
preventivamente dall’HOST. Per nuovi applicativi raccomandare JSON. Conservazione
prudenziale degli asset: nessuna garbage collection fisica automatica.

## Contratti e compatibilità

`resources/js/Wiki/MyWiki.vue` **1.2.0** conserva il contratto `legacy` predefinito.
Il nuovo backend si usa esplicitamente con `contract="library-json-v1"`.
`MyWikiVisualEditor.vue` e `MyWikiViewer.vue` **0.2.0** conservano anch’essi il ramo
legacy; le implementazioni originali sono negli omonimi file `MyWikiLegacy*`.
Il nuovo ramo non riconfigura il singleton storico `MyWikiApi`.

```vue
<script setup>
import MyWiki from '@MyVueFramework/Wiki/MyWiki.vue'
// endpoint fornito dal backend HOST; client Axios con cookie/CSRF Laravel.
defineProps({ endpoint: String })
</script>
<template><MyWiki contract="library-json-v1" :endpoint="endpoint" /></template>
```

Il componente espone il nuovo ramo attraverso gli attributi inoltrati:
`endpoint` obbligatorio per la biblioteca persistente, `http` client Axios HOST
opzionale; `guide` oggetto del bundle per la consultazione senza DB. Con `guide` viene scelto il provider locale in sola lettura. MyWikiLibrary non crea nuovi
singleton MyConfig/MyTheme/MyBusy/MyDataApp e non gestisce l’autenticazione HOST.
`createWikiClient({endpoint,http})` crea un trasporto per istanza:
`call(method,path,data,options)`, `url(path)`, `asset(book,asset,join,revision,download)`.
Non ripete automaticamente le scritture. Il trasporto locale `createGuideClient`
implementa soltanto catalogo, albero, lettura e ricerca della guida.

## Attivazione HOST e installer

`myvue-framework.wiki.enabled=false` per impostazione iniziale. Il modulo `wiki`
richiede `config` e `groups`; non obbliga un HOST con layout proprio a usare Inertia.
La pagina generata dall’installer usa Inertia soltanto se si sceglie il bootstrap
frontend. Nessuna gestione di utenti, password o ruoli viene sostituita.

| Configurazione HOST | Significato |
| --- | --- |
| `wiki.connection` | Connessione DB; null eredita quella HOST |
| `wiki.principal_alias` | Alias MyGroups; null usa il provider del guard HOST |
| `wiki.disk` | Disco privato, predefinito `myvue-wiki` |
| `wiki.routes.prefix` | Prefisso predefinito `myvue/wiki` |
| `wiki.routes.middleware` | `web`, `throttle:90,1`; mantenere CSRF/sessione |
| `wiki.page` | Nome wrapper Inertia HOST; l’installer può generare `MyVue/Wiki` |
| `wiki.share_targets` | Callback HOST per destinatari espliciti autorizzati |
| `wiki.ownership_recovery` | false; recupero straordinario separato e tracciato |

Il provider registra i servizi con scope richiesta, una Policy Laravel e il disco
locale privato solo se l’HOST non ne ha già definito uno con quel nome. Gli oggetti
non vanno collocati sotto `public` né esposti con symlink o URL pubbliche.
La configurazione del disco deve dichiarare esplicitamente `visibility=private`.

Migration pubblicabile con il tag `myvue-wiki-migrations`:
`database/migrations/2026_12_07_000006_create_myvue_wiki_tables.php` **0.1.0**.
Dieci tabelle con prefisso `myvue_wiki_`, UUID, chiavi composte, CHECK e RESTRICT.
Le dipendenze circolari sono dichiarate durante CREATE in SQLite e aggiunte dopo
CREATE nei driver MySQL/PostgreSQL. Non vengono disabilitate le FK HOST. Il rollback
rifiuta tabelle Wiki popolate: non è una procedura di cancellazione delle opere.
Solo SQLite isolato è stato eseguito; gli altri driver richiedono verifica reale.

Il Gate HOST `myvue.wiki.create` autorizza la creazione delle opere. Non viene
concesso automaticamente ad ADMIN o DEVELOPER. Tester lo limita agli account
abilitati già riconosciuti da MyGroups, soltanto quando il modulo è attivo.
Il callback dei destinatari restituisce identità risolte dall’HOST, mai password.
Il recupero straordinario richiede anche il Gate `myvue.wiki.recover-owner`,
la configurazione esplicita, un proprietario precedente inutilizzabile e una
motivazione. Non dà accesso implicito ai contenuti personali.

L’installer riutilizza piani, hash, backup e consensi esistenti: schema assente
blocca il modulo, non esegue migration implicitamente. Stub `Wiki.vue.stub` **0.1.0**,
Home **0.4.0**, rotte HOST **0.2.0**. Doctor controlla schema, catalogo, disco, alias
e integrità della guida; questi controlli statici non certificano la fruibilità web.

## MyConfig

Il catalogo opzionale `resources/js/Config/Optional/Wiki.json` **0.1.0** viene
incluso nel catalogo server solo quando Wiki è abilitato. In un HOST già attivo,
abilitare Wiki cambia l’impronta del catalogo: attivare il nuovo catalogo con il
comando ufficiale prima del collaudo; non aggirare il controllo della revisione.

| Chiave | Default | Intervallo | Scrittura |
| --- | --- | --- | --- |
| `wiki.autosave_delay_ms` | 1500 ms | 500–10000 | ADMIN/DEVELOPER autorizzati |
| `wiki.max_document_kib` | 1024 KiB | 64–10240 | DEVELOPER |
| `wiki.max_asset_mib` | 20 MiB | 1–100 | DEVELOPER |
| `wiki.max_archive_mib` | 64 MiB | 1–256 | DEVELOPER |

Nessun override personale o temporaneo di questi limiti. `WikiSettings` usa il
solo MyConfigService backend; i valori pubblici risolti arrivano nel DTO dell’opera.
Il catalogo statico globale JS non incorpora chiavi di moduli disattivati;
l’amministrazione MyConfig.vue riceve le definizioni dal backend. Le modifiche
hanno effetto sulle richieste successive; l’autosalvataggio assume il valore del
DTO caricato, aggiornabile riaprendo l’opera.

## Servizi PHP e modello dati

Namespace `MyVueFramework\Wiki`. I modelli in `Models/` **0.1.0** sono di lettura;
le scritture passano per i servizi e la barriera transazionale comune.

| Servizio | Versione | API principali |
| --- | --- | --- |
| `WikiStore` | 0.2.0 | `schemaReady`, `ready`, `requireReady`, `book`, `table`, `mutate(book,expectedVersion,callback)` |
| `WikiPrincipal` | 0.2.0 | Identità HOST abilitata e gruppi MyGroups; nessun ruolo documentale implicito |
| `Policies\WikiPolicy` | 0.2.0 | `allows/authorize`, otto azioni, `revision`, `asset`, `create` |
| `Content\DocumentSchema` | 0.3.1 | `empty`, `validate`, `canonical`, `text`, `html` |
| `WikiService` | 0.2.0 | `createBook/createNode/saveNode/saveDraft/drafts`, visibilità e proprietà |
| `WikiLibrary` | 0.1.0 | Catalogo/albero/contenuto/ricerca, move/share/link/remove, history/restore, metadati/permessi/destinatari |
| `WikiAssets` | 0.1.0 | `upload`, `response`, classificazione MIME unica upload/import |
| `WikiPublications` | 0.1.0 | `publish`: edizione intera, manifest immutabile e pin agli asset |
| `WikiReferences` | 0.1.0 | Riferimenti derivati e `rebuild` conservativo |
| `WikiOperations` | 0.1.0 | Journal, stato per attore e riconciliazione esplicita delle ricevute |
| `WikiPortability` | 0.1.0 | `export/download`, `planImport/import`, `duplicate`, `planGuide` |
| `WikiGuide` | 0.1.1 | Checksum bundle completo, indice e capitoli frontend |
| `WikiSettings`, `WikiRoutes`, controller, comando | 0.1.0 | Configurazione, bundle verificato, rotte native, HTTP e consultazione CLI |

La barriera aggiorna versione e sequenza dell’opera prima della mutazione e
verifica il CAS: nessun last-write-wins silenzioso. Versione dell’opera e versione
del nodo sono distinte. Le revisioni sono immutabili; ripristinare crea una nuova
revisione. Bozze private per utente/workspace/versione, submission ID per gli
esiti ripetuti. Il salvataggio non scarta digitazioni successive all’invio.
Le bozze basate su una revisione ormai superata non sono applicate automaticamente.

Contenuto e posizione sono distinti: share conserva l’identità del contenuto;
duplicate crea nuova opera, UUID e copie fisiche degli asset. Lo spostamento
verifica cicli, intero sottoalbero e compatibilità delle ACL per contenuti condivisi.
Un cambio di confine autorizzativo richiede conferma esplicita.
La rimozione è logica e non cancella fisicamente revisioni o allegati.

## Autorizzazioni e storico

Azioni `read`, `download`, `contribute`, `edit`, `organize`, `publish`, `export`,
`administer`. Una concessione all’opera è limitata dalle restrizioni degli antenati.
`personal` è riservata al proprietario; la condivisione richiede passaggio esplicito
a `restricted`, senza copia. `authenticated` e `public` concedono lettura secondo
la visibilità, non automaticamente download, modifica o esportazione.
ADMIN/DEVELOPER non scavalcano questa Policy.

Una revisione richiede una posizione corrente, viva, dello stesso nodo e un
contesto autorizzativo verificabile. Gli snapshot storici con impronta ACL diversa
sono negati; la testa corrente usa le autorizzazioni correnti in modalità semplice o per chi
ha diritto di modifica nella modalità editoriale. Questo consente di continuare
la redazione dopo un trasferimento/cambio ACL esplicito, senza aprire lo storico.
Gli snapshot precedenti rimangono soggetti al controllo conservativo.
I lettori editoriali ricevono solo le revisioni della pubblicazione corrente.
Posizioni eliminate, revoche e asset fuori contesto sono negati. Un UUID non è
una credenziale. Le restrizioni devono essere applicate tramite i servizi, non
scrivendo direttamente nelle tabelle.

## Contratto HTTP

Prefisso predefinito `/myvue/wiki`; nomi `myvue.wiki.*`. Tutte le rotte usano il
gruppo web; scritture, bozze, storico, permessi, import e operazioni richiedono
anche autenticazione. Le letture eventualmente pubbliche restano soggette alla Policy.

| Percorso relativo | Metodi / uso |
| --- | --- |
| `/manage` | GET wrapper Inertia autenticato |
| `/books` | GET catalogo filtrato; POST nuova opera personale |
| `/books/{book}/tree`, `/search?q=` | GET albero e ricerca autorizzati |
| `/books/{book}/nodes/{join}` | GET; PUT titolo/contenuto con versione nodo; DELETE con versione opera |
| `/books/{book}/nodes` | POST nuovo contenuto con versione opera e parent opzionale |
| `/books/{book}/nodes/{join}/drafts` | GET proprie bozze; PUT workspace/base/draft version e submission UUID |
| `/books/{book}/nodes/{join}/history`, `/restore` | GET storico; POST ripristino con versione nodo |
| `/books/{book}/nodes/{join}/assets` | POST multipart `file` e idempotency key opzionale |
| `/books/{book}/assets/{asset}?join=&revision=` | GET autorizzato; `download=1`, Range singolo se seekable |
| `/books/{book}/move`, `/share`, `/link` | POST struttura con versione opera |
| `/books/{book}/metadata`, `/visibility` | PATCH versione opera e modifiche guidate |
| `/books/{book}/permissions`, `/recipients` | GET regole/destinatari; PUT sostituzione regole con versione |
| `/books/{book}/owner` | POST destinatario esplicito, versione e motivazione |
| `/books/{book}/publish` | POST versione opera, etichetta e idempotency key |
| `/books/{book}/export`, `/duplicate`, `/reindex` | POST versione opera; duplicazione ammette root di sottoalbero |
| `/books/{book}/print` | GET stampa dell’edizione consultabile |
| `/imports/plan`, `/imports/guide` | POST piano archivio o copia della guida |
| `/imports/commit` | POST `operation_uuid`, `confirmed=true` |
| `/operations/{operation}`, `/reconcile`, `/archive` | GET stato, POST riconciliazione, GET archivio autorizzato |

Errori di validazione 422, conflitti 409, limiti 413; fallimenti non confermati 503.
Nessuna risposta espone SQL, stack, password o percorsi fisici. Prima di ripetere
una scrittura dall’esito incerto verificare il journal; nessun retry cieco.

## Editor, viewer e media

JSON ProseMirror nell’involucro `schema_version=1.0.0`,
`editor_schema=mywiki-prosemirror-1`; unico documento modificabile autorevole.
Tipi salvabili: paragrafi, titoli, liste, citazioni, codice, separatori, tabelle,
immagini, allegati, PDF, audio/video, callout, interruzione pagina ed esempi compilati.
Segni: grassetto, corsivo, sottolineato, barrato, codice, apice/pedice, link,
textStyle e highlight. ID di blocco UUID, protocolli/stili/tipi chiusi e budget
su byte/nodi/profondità; nessun HTML eseguibile o binario nel JSON.
Editor e viewer condividono questi tipi; non viene salvato HTML come seconda copia.
Il backend produce soltanto HTML escapato e attributi verificati per la stampa.
Gli attributi nativi Tiptap delle celle (`align`, anche null) sono validati e
proiettati; verificato il JSON prodotto realmente dall’editor, non solo JSON manuale.

Tiptap è caricato soltanto entrando nell’editor. Il viewer non monta l’editor. L’anteprima PDF riusa useMyDocumentViewer e il
contenitore globale già presente in MyLayout; un HOST con layout proprio deve
montare il contenitore ufficiale come da DOCUMENT_VIEWER_API. Rimane disponibile
il collegamento PDF diretto autorizzato come fallback.
Upload e incolla/drop riusano MyFileUploader **1.2.0**, con `uploadFiles` esposto;
anteprime blob temporanee sono revocate all’uscita. MIME/hash verificati, nuovi
oggetti immutabili, I/O fuori dalle transazioni. Risposte private con nosniff e
controllo del contesto anche per Range; allegati generici forzati come download.
Il rilevamento MIME non sostituisce un antivirus. Configurare anche limiti PHP/webserver.

## Portabilità e operazioni lunghe

`.mywiki` v1.0.0 è ZIP con manifest e asset dichiarati. Piano prima della conferma,
limiti compressione/quote, rifiuto symlink/zip-slip/file duplicati, hash e MIME.
Import crea esclusivamente un’opera personale indipendente; non importa utenti,
ACL o privilegi HOST e non sovrascrive opere. UUID e riferimenti sono rimappati.
Tipografia e profilo carta passano attraverso lo stesso validatore dei metadati.

L’export iniziale contiene l’edizione attualmente consultabile, non tutte le
revisioni o le bozze. L’import iniziale accetta posizioni di contenuto; archivi con
link fra opere sono rifiutati esplicitamente. Non è un backup integrale del DB HOST.
Le operazioni acquisizione/pubblicazione/export/import usano journal e MyBusy;
non viene simulata una percentuale. La riconciliazione verifica ricevute già
committate; uno staging interrotto richiede un nuovo piano. Nessun worker o secondo
sistema di code introdotto. Oggetti dall’esito incerto vengono conservati.

## Tipografia, guida e stampa

Profili dell’opera con font serif/sans-serif/monospace, dimensioni/interlinea e
larghezza di lettura; stampa browser A4/A5/Letter e margini con CSS separato dal
tema applicativo. Nessuna dipendenza PDF server. Lettura continua carica il
contenuto successivo autorizzato progressivamente; albero e preferenze di posizione
usano MyDataApp senza salvare il contenuto o sostituire i dati HOST.

La guida Composer in `documentation/Wiki/` deriva dai manoscritti pubblici versionati,
capitoli gerarchici, API ed esempi compilati originali dal registro chiuso. `manifest.json`
registra le impronte; `WikiGuide` le controlla. Il bundle è in sola lettura senza
DB e importabile come nuova opera. Il codice degli esempi è compilato e
whitelisted: nessun eval, import arbitrario o template proveniente dal DB.
`DemoPlayground` **0.3.0** è ora in Package; Tester usa un wrapper che inoltra gli
slot, non una seconda implementazione.

`php artisan myvue:wiki --guide-check` controlla il bundle;
`--guide-markdown` ne emette la proiezione Markdown su stdout. Nessuna scrittura DB.
La transizione editoriale è stata completata: i manoscritti in
`documentation/Wiki/manual` sono la fonte autorevole e le API Markdown nella
radice sono proiezioni generate. Aggiornare fonte, guida e checksum insieme;
non distribuire documenti interni o duplicare la manutenzione manuale.
Il generatore di sviluppo `documentation/Wiki/build-guide.py` **0.4.0** usa solo
la libreria standard Python e risolve i percorsi rispetto al Package; non viene
eseguito dall’HOST né richiede Python nel runtime Laravel. Mantiene una whitelist
di documenti pubblici e UUID deterministici. Dopo una modifica alle API:

Dalla radice Package:

```bash
clear
python3 documentation/Wiki/build-guide.py
```

Dalla radice dell’applicazione HOST che carica il Package:

```bash
clear
php artisan myvue:wiki --guide-check
```

## Verifiche e collaudo manuale

TLS/NPM ripristinati senza modificare certificati o strict-ssl. Dodici dipendenze
esatte autorizzate installate in Tester, 56 nuovi pacchetti nel lock, nessuna
versione preesistente cambiata. Audit completo NPM: zero vulnerabilità segnalate
alla verifica del 2026-12-07; non è garanzia di assenza di vulnerabilità future.
Licenze effettive conservate in `licenses/wiki-dependencies.txt`.

Verifiche tecniche isolate: DDL SQLite e FK, CAS, bozze/idempotenza, Policy negative,
revoche e storico, upload con hash e accesso contestuale, pubblicazione,
export/import indipendente, zip-slip, registrazione rotte/CSRF. Browser con dati
fittizi: guida, editor, bozza e salvataggio; nessun errore JavaScript bloccante,
anche su origine HTTP senza crypto.randomUUID. Queste prove non certificano il
collaudo dell’applicazione autenticata né gli altri driver DB.

In Tester aprire `/wiki`: guida disponibile subito; biblioteca persistente
volutamente disattivata finché migration e attivazione non saranno autorizzate.
Dopo attivazione: creare opera personale e figli, modificare/bozza/salvare,
provare due schede e ripristino; verificare con due utenti visibilità e revoche,
asset diretti e Range, pubblicazione e ricerca; esportare/importare e confrontare
copie, stampare e verificare persistenza dopo refresh/login. Collaudo finale utente.

## Limiti dichiarati

Da verificare su HOST: DB MySQL/MariaDB/PostgreSQL, concorrenza fra processi,
Storage remoto/interruzioni, accessibilità e resa su browser/dispositivi diversi,
revoche strutturali complete e qualità editoriale della conversione.
Non implementati: merge delle bozze obsolete, raccolta automatica degli orfani,
purge/retention operativa, backup storico integrale, import di link fra opere,
PDF professionale server, formule/OCR/collaborazione e impaginazione avanzata.
La guida frontend è ora suddivisa per capitoli: l’indice non contiene i documenti
completi e le sezioni vengono richieste quando consultate. Il bundle completo resta
riservato agli usi che lo richiedono esplicitamente, come verifica e importazione. Nessuna attestazione di
consegna definitiva o di collaudo completo A–M: vedere BACKLOG e roadmap.

## Revisione ergonomica e lettura per posizione — 2026-12-08

`Components/MyWikiLibrary.vue` **0.2.0**, `wiki-library.css` **0.2.0**;
`Composables/useWikiReading.js` **0.1.0** è un coordinatore interno Wiki, non un
nuovo singleton o componente generico. MyLayout, MySplit, MyTree, MyToolbar,
MyQuickHelp, MyDataApp e le API backend restano quelli esistenti.

La radice Wiki riempie l’altezza assegnata dall’HOST (`height:100%; min-height:0`).
L’HOST deve fornire un contenitore con altezza risolta: con MyLayout fixedLayout
è sufficiente un wrapper `h-full min-h-0 overflow-hidden`, senza titolo/footer
esterni o min-height artificiale. La toolbar MyToolbar e l’intestazione sono fuori
dai pannelli scorrevoli. MySplit prende lo spazio residuo; i suoi pannelli Wiki
contengono i due scrollport indipendenti. Nessuna modifica globale allo scrolling
HOST e nessun nuovo motore di layout.

Il pannello sinistro mantiene fissi selettore opera e ricerca; solo albero e
risultati scorrono. Il destro ha un proprio viewport documentale. La microguida è
inizialmente ridotta (le preferenze precedenti restano rispettate); l’importazione
è accessibile dalla toolbar senza occupare una riga permanente. Sotto 720 px
MySplit passa alla disposizione verticale ridimensionabile. Entrambi i pannelli
mantengono un’area scorrevole propria; nessuno scroll esterno concorrente.

Lettura continua predefinita, alternativa a capitolo singolo. Le sezioni seguono
l’ordine dei **join** fornito dall’albero autorizzato; il node UUID non identifica
la posizione. I titoli duplicati nella proiezione vengono soppressi senza cambiare
i documenti: primo heading uguale al titolo del nodo e titolo di figlio uguale a
quello del genitore immediatamente precedente privo di corpo. Le sezioni vuote
non producono riquadri/padding; i capitoli condividono una sola superficie di
lettura. I caratteri dell’opera rimangono distinti dal tema dei controlli.

Il clic su una posizione già caricata scorre soltanto il documento; per un salto
lontano si apre una nuova finestra di lettura. IntersectionObserver sul viewport
destro rileva la sezione corrente e i bordi di precaricamento. Lo scrolling non
richiama il metodo di selezione che carica un documento: non esiste un ciclo
albero → fetch → scroll → fetch. Gli scroll programmatici sono protetti fino
all’assestamento del renderer asincrono. Le sezioni precedenti sono inserite con
compensazione dell’altezza soltanto quando l’utente risale; non alterano il
ripristino iniziale del segnalibro. ResizeObserver conserva le misure.

Al cambio di sezione si espandono i soli antenati mancanti, preservando gli altri
rami. L’albero si sposta della sola distanza necessaria. Wheel/puntatore/tastiera
sull’albero sospendono per 1,6 secondi il suo autoscroll, senza modificare il
lettore. La Wiki fornisce a MyTree `hasChildren` ricavato dai parentId, come richiesto
dalla sua API, rendendo espansione manuale e tastiera effettivamente utilizzabili.

Caricamento progressivo, massimo due richieste concorrenti e deduplica per join.
Le richieste di precaricamento sono silent per MyBusy. Dopo il passaggio, i corpi
lontani vengono rimossi mantenendo segnaposti delle dimensioni misurate; obiettivo
18 corpi, preservando quelli ancora prossimi al viewport. Non è un limite alla
lunghezza dell’opera. La finestra contiene le sezioni visitate in ordine e metadati
leggeri, non tutti i documenti dell’opera. Un errore ferma l’avanzamento automatico
dal bordo interessato e non genera una cascata di richieste. Nuova selezione e
cambio opera cancellano/fence-ano richieste e callback precedenti. Observer,
listener, timer e registrazioni sono rimossi allo smontaggio.

Preferenza MyDataApp per app/utente/istanza: `{book, join, offset, continuous,
expanded}`. Offset in pixel dall’inizio della posizione, ripristinato dopo il
montaggio del viewer. MySplit mantiene separatamente le dimensioni, con la propria
API persistenceKey. Nessun contenuto documentale, bozza o asset è memorizzato in
MyDataApp. Il contesto deve essere inizializzato dall’HOST; nessun avvio di Core
alternativi per rendere persistenti questi dati. Un cambio di larghezza/profilo
può cambiare l’impaginazione: il bookmark resta ancorato al join e all’offset,
non a un carattere del testo.

### Guida distribuita progressiva

`Documentation/guide.js` **0.1.0** esporta `createBundledGuide()`;
`Services/createGuideClient.js` **0.2.1** accetta anche `loadNode(id)` asincrono,
oltre al precedente oggetto completo con `nodes[id].content`.

```js
import { createBundledGuide } from '@MyVueFramework/Wiki/Documentation/guide.js'
const guide = createBundledGuide()
// <MyWiki contract="library-json-v1" :guide="guide" />
```

Il generatore produce `index.json` e `chapters/*.json`, con checksum nel manifest.
L’indice contiene titoli, join e metadati; i moduli dei capitoli sono importati
pigramente con un registro compilato chiuso. Nessun percorso/import proveniente
dal DB. Ricerca e stampa complete caricano deliberatamente i capitoli necessari
all’operazione richiesta; la consultazione iniziale non carica guide.json completo.
Il browser può conservare nella cache i capitoli già consultati. La compatibilità
con il bundle JSON integrale e l’importazione come copia indipendente sono invariate.
La revisione editoriale dei contenuti resta pendente.

### Verifiche della revisione

Browser Chrome effettivo con MyLayout e wrapper Tester reali, Inertia inizializzata
e dati fittizi isolati, senza credenziali/DB HOST. Verificate altezza/scorrimenti,
intestazioni, selezione per join, espansione di rami inizialmente chiusi, ritorno
al bookmark, modalità singola, nodi condivisi, cambio opera e responsive. Su un
albero di 400 posizioni la prova di avanzamento ha visitato 26 sezioni mantenendo
18 corpi montati; non è un benchmark o una certificazione per ogni opera/browser.
La guida ha richiesto inizialmente due capitoli e nessun bundle integrale.
Riscontro visivo definitivo affidato all’utente; versioni **Da collaudare**.

Il ridimensionamento e il ripristino sono verificati da tastiera nel browser
(280 → 360 px, poi 360 px dopo refresh). Il trascinamento con puntatore resta da
confermare manualmente: nel controllo CDP di questo ambiente la pointer capture
si perde anche su un semplice elemento HTML nativo indipendente da MySplit.
MySplit non è stato alterato per compensare tale limite dell’infrastruttura.

## Guida ufficiale e fonte editoriale

La fonte modificabile della guida è documentation/Wiki/manual. I file API e le
proiezioni Markdown nella radice sono generati: non aggiornarli separatamente.
L’indice editoriale è documentation/Wiki/editorial.json; contratti Vue effettivi
in contracts.json sono derivati dai sorgenti e non modificabili a mano.
Example First: esempi originali compilati, controlli DemoPlayground, copia MyLabel,
eventi fittizi, montaggio al viewport e pulizia dei listener. Nessun codice ricevuto
nei documenti viene eseguito. Il registro accetta solo enum, booleani e stringhe
con limite dichiarato (256 caratteri per i controlli testuali correnti). I riferimenti interni usano join UUID verificati e
riusano il percorso di navigazione della biblioteca.

La larghezza di lettura è una preferenza MyDataApp distinta dalla tipografia
(editore/opera) e dal profilo di stampa: Libro, Manuale tecnico (default guida,
massimo 1200 px) ed Esteso. Il contenuto si adatta sempre al pannello effettivo.
DemoPlayground mantiene tabs come default HOST; mobileLayout=stack dispone gli
esempi Wiki verticalmente. Varianti immediate prima dei controlli, codice senza
infrastruttura dimostrativa e tabelle con scroll locale. Nessun nuovo token.

Gli esempi MyLayout, MyConfig, MyGroups, ApplicationDesign e MyWiki usano il
frame HOST documentale quando disponibile: realm separato, dati fittizi in memoria,
nessuna rete amministrativa e nessuna mutazione di singleton o preferenze HOST.
Il renderer compilato è `Wiki/Documentation/Examples/IsolatedScenarios.vue` nel
Package; il wrapper HOST inoltra solo exampleName. Il wrapper HOST può fornire
myvue.wiki.examples.frameUrl; il Package non dipende
mai da Tester. La pagina del frame deve essere protetta, consentire solo gli esempi
compilati e controllare origine/source dei messaggi. Se manca questo adapter, il
codice di integrazione resta disponibile con una spiegazione esplicita.

MyConfig e MyGroups sono visualizzati in sola lettura con capability dimostrative;
le scritture amministrative e l’applicazione dei piani non sono simulate come esiti
reali. L’esempio MyFileUploader rimane disabilitato: nessun file utente viene inviato.
Le copie richiedono Clipboard API in contesto sicuro (HTTPS/localhost) e permessi
browser. In HTTP resta la copia manuale del codice selezionabile.

La guida descrive dev-main/target 1.2.0. Il tag 1.2.0-beta.1 è immutato e non
contiene le evoluzioni successive. Il collaudo definitivo rimane dell’utente.

## Precisione dello ScrollSpy

useWikiReading 0.1.1 conserva IntersectionObserver per vicinanza e attivazione.
Il listener passivo esistente richiede anche un controllo della sezione corrente,
accorpato in una sola requestAnimationFrame: quando due sezioni sono entrambe
parzialmente visibili nel margine, il solo attraversamento della linea 24px non
modifica necessariamente le soglie 0/1 dell’observer. La selezione segue ora la
linea effettiva senza attendere l’uscita completa della sezione precedente.
L’offset interno non viene persistito a ogni frame: resta il debounce 180ms; una
nuova sezione o navigazione esplicita conserva il salvataggio immediato precedente.

WikiGuide 0.2.0 verifica sia i manoscritti canonici sia le proiezioni e gli indici
editoriali mediante checksum e whitelist di percorsi. Mantiene la lettura delle
fonti precedenti del bundle per compatibilità. L’export Markdown conserva profondità
reale e ancore join dei collegamenti interni; nessuna scrittura o import implicito.

WikiCommand 0.1.1 distingue fonte editoriale consolidata e collaudo funzionale
ancora affidato all’utente; un checksum positivo non è una certificazione UX.


## Consolidamento pre-release: ricerca, risorse ed esempi

`MyWikiLibrary.vue` **0.4.1** annulla la ricerca precedente quando cambia il testo,
l’opera, l’identità o il componente viene smontato. Un risultato può aggiornare
l’interfaccia soltanto se appartiene ancora alla ricerca corrente. Le operazioni
in primo piano concorrenti mantengono lo stato occupato fino all’ultima conclusione.
Le anteprime object URL vengono revocate al cambio opera, al cambio identità,
alla sostituzione dello stesso allegato e allo smontaggio.

`createGuideClient.js` **0.2.1** conserva il contratto
`call(method, path, data, options)` del client biblioteca e rispetta `options.signal`.
La query vuota restituisce zero risultati senza importare capitoli. La prima ricerca
non vuota attraversa il testo dell’intera guida: è una ricerca locale completa,
non una ricerca remota indicizzata. Il testo normalizzato è riutilizzato solo
all’interno dell’istanza della guida pubblica immutabile. Non vengono memorizzati
documenti privati, identità o risultati autorizzativi in questa cache. I risultati
rimangono distinti per posizione join, anche per contenuti condivisi.
L’annullamento arresta il lavoro successivo; non può annullare un import ESM già
avviato. Gli import già completati possono restare nella cache nativa del browser.

`DocumentSchema.php` **0.3.1** rifiuta con errore di dominio 422 le chiavi esempio
di tipo diverso da stringa, prima dell’accesso al registro. Il registro viene letto
una sola volta per ogni validazione e riletto alla validazione successiva: nessuna
cache persistente o condivisa che renda obsoleta la whitelist.

Il registro documentale contiene ora **54 esempi compilati**, incluse le nuove
composizioni MyUsers/MyMail e MyIcon/sette wrapper SVG. Usano gli stessi
DemoPlayground, renderer e iframe già disponibili, senza esecuzione di codice JSON.
MyUsers mostra un utente fittizio selezionabile e ricercabile; MyMail dimostra il
check senza SMTP. Il trasporto documentale rifiuta tutte le scritture, compresi
creazione utenti e invio email. Queste fixture non attestano autorizzazioni,
transazioni, consegna SMTP o autenticazione reali. I figli interni e i contratti
legacy non vengono automaticamente promossi a playground autonomi o collaudati.


### Compatibilità dei consumer Wiki storici

`wikiTree.js` **1.1.0** aggiunge `wikiChapterFor(node, allNodes)`: restituisce il
capitolo già selezionato, cerca il capitolo del paragrafo nella stessa posizione
libro oppure restituisce null. Non interroga il backend e non mantiene stato.
`useMyWiki.js` e `useMyWikiExtractedBooks.js` **1.1.1** riusano questa utility invece
di mantenerne due copie. Le loro API e il contratto HTML storico sono invariati;
la biblioteca JSON non viene mescolata con il singleton storico MyWikiApi.


Gli esempi privi di props configurabili non mostrano una colonna di controlli vuota:
`MyWikiExample` **0.3.1** omette lo slot controls e `DemoPlayground` **0.3.1** usa
l’intera larghezza per anteprima ed eventi. Nessuna nuova prop o infrastruttura;
quando i controlli esistono, colonne e comportamento responsive restano invariati.


## Esportazione PDF comune

WikiPdfExport 0.1.0 e MyWikiLibrary 0.5.0 usano il servizio comune. Ambiti opera/ramo/sezione/multipla, snapshot editor o bozza persistente, salvata/pubblicata, autorizzazioni attuali su artefatti privati. Stampa browser e archivi .mywiki preservati. La guida compilata è esportabile senza tabelle Wiki. Contratti e limiti in [PDF_API.md](PDF_API.md).

## Guida editoriale a sette parti

Il bundle corrente distingue introduzione, installazione, manuale operativo,
riferimento API, esempi, risoluzione dei problemi e storia. I join preesistenti
restano stabili; i rimandi ai contratti non richiedono duplicazione dei capitoli.
L’export PDF usa le stesse sorgenti compilate, non i soli capitoli caricati nel
browser. Il manifest delle figure verifica anche hash della fixture PDF e del
bootstrap documentale; esempi di servizi proiettati come codice/risultato.
