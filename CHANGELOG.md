<!-- Generato da documentation/Wiki/manual/CHANGELOG.md; modificare la fonte, poi build-guide.py. -->
# Changelog

Le versioni ufficiali del framework seguono Semantic Versioning e sono distribuite
tramite tag Git e Composer. Le versioni negli header dei componenti sono indipendenti.
Registrare in `Unreleased` ogni modifica significativa fino a una release autorizzata.

## Unreleased

Nessuna modifica successiva alla beta.3 registrata al momento della pubblicazione.

## [1.2.0-beta.3] - 2026-12-12

Consolidamento di otto patch principali e correzione 08.1 MariaDB, realizzati da
ChatGPT e collaudati dall’utente su FinalTest e Autorimessa_sviluppo. La conferma
del 12 dicembre supera le riserve di collaudo riportate nelle note progressive
sottostanti soltanto per questo perimetro, senza certificare i moduli opzionali.

- Centro interattivo myvue:setup e CLI MyConfig riprogettata, operatore DEVELOPER
  da terminale, autenticazione HYBRID e identificativo username nativo.
- Installer unificato, ripresa delle installazioni parziali, diagnostica dei
  servizi esterni e correzioni dell’attivazione incrementale dei moduli.
- AppLayout/GuestLayout con configurazioni HOST dichiarative e homepage
  pubblica Inertia Hello.vue.
- Compatibilità MySQL/MariaDB del lock MyGroups, senza modifiche alle migration.
- Residui espliciti: LDAP reale, moduli opzionali, adeguamento incrementale delle
  configurazioni HOST (futura patch 09), uniformazione diagnostica LDAP
  nell’installer ordinario e redirect predefinito del logout verso Hello.
- Deployment PDF resta opzionale e soggetto ai limiti infrastrutturali già
  documentati; nessuna nuova qualificazione FPM/worker attestata da questa release.

### Note progressive delle patch consolidate

- Correzione 08.1: GroupsService **0.5.2**, compatibilità del lock MyGroups
  con MySQL/MariaDB. L'UPDATE senza variazioni non prova l'assenza della riga
  di stato; verifica sulla lettura bloccante successiva. Lock anticipato SQLite,
  CAS, transazioni e autorizzazioni invariati. Sintassi e controllo isolato
  del metodo; bootstrap reale MariaDB da collaudare. Nessuna migration.

- Patch 08: recupero dell'attivazione incrementale MyGroups con MyAuth Managed
  già attivo. DependencyCatalog **0.17.1**, ManagedAuthServiceProvider **0.2.2**.
  Quando selezionati insieme, un nuovo Managed attende Groups; il planner può
  predisporre Groups dopo Managed nativo solo con evidenza volatile della base
  Eloquent originale, definizioni runtime intatte, stesso modello e assenza di
  cache/collisioni. Il bootstrap successivo applica le guardie native; Doctor non
  presume la protezione futura. Nessun bypass, modifica a flag esistenti o
  migration automatica. Sintassi e 16 verifiche simulate positive; collaudo
  Laravel/MariaDB incrementale ancora necessario. Lo username in HOST già
  configurati resta soggetto al consenso separato documentato.

- Standard layout HOST NEW (patch 07): HostIntegrator **0.8.0**, InstallCommand
  **0.8.3**, DiagnosticsService **0.15.1**, MyLayout **1.11.0** e useNavigation
  **0.2.0**. Generazione AppLayout/GuestLayout con configurazioni dichiarative,
  Hello/Hello pubblica, link Accedi/ritorno, Admin nativo e wrapper senza
  duplicazioni. MyTheme anche pubblico; build frontend necessaria.
  Migrazione della sola homepage gestita NEW, preservando personalizzazioni
  e scenari esistenti; vecchia Blade conservata per compatibilità, non default.
  Nessuna modifica ai provider, guardie, migration o dipendenze.
  Collaudo Laravel/browser e build HOST ancora da effettuare.
- Collaudo utente patch 06 (2026-12-11): rendering della homepage Blade
  confermato; sostituita nel nuovo standard NEW dalla pagina Inertia.

- Homepage pubblica NEW: HostIntegrator **0.7.0**, InstallCommand **0.8.2**,
  vista Blade `myvue::welcome` **0.1.0**. Nome HOST, versioni rilevabili,
  crediti, link GitHub e Accedi, tema automatico chiaro/scuro; nessuna build
  o dipendenza aggiuntiva. Area `/myvue` ancora protetta. Solo rotta NEW
  standard o precedente redirect gestito con hash verificato; rotte
  personalizzate ed EXISTING/LEGACY preservati. Da collaudare nel browser.
- Collaudo utente patch 05 (2026-12-11): Doctor `--installation-check` su
  FinalTest restituisce PENDING LDAP ed exit 3; ripresa guida NEW conclusa
  con avviso, senza nuove migration, dipendenze o account. LDAP reale non
  collaudato. Nessuna release pubblicata.

- Esito guida NEW HYBRID: InstallCommand **0.8.1**, DoctorCommand **0.2.0**,
  DiagnosticsService **0.15.0**, AuthReadiness **0.4.0**. Configurazione LDAP
  mancante classificata PENDING soltanto nel controllo esplicito di installazione
  (exit 3); Doctor ordinario rimane rigoroso, altri errori sempre bloccanti.
  Guida e ripresa distinguono moduli configurati da servizio LDAP non pronto.
  Nessuna modifica runtime a policy, provider, migrazioni o credenziali.
  Verifiche puntuali in memoria positive; nuovo esito da collaudare.
- Collaudi utente 2026-12-11 registrati: patch CLI 01/02 (navigazione, valori,
  salvataggio, operatore e HYBRID/LOCAL), bootstrap 03 (username, homepage,
  titolo, tema), guida 04 da Laravel vergine (FinalTest, SQLite, 11 moduli,
  cinque migration, account, preferenze, build e accesso web LOCAL riusciti).
  Riserva: Doctor finale 1 per LDAP non configurato, affrontato sopra. LDAP
  effettivo, moduli opzionali, MariaDB e altri scenari non attestati da questo
  collaudo; nessuna release automatica.

- Guida NEW unificata: InstallCommand **0.8.0**, IntegrationCommand **0.7.1**,
  SetupCommand **0.8.0**, ProcessRunner **0.2.0**. Un solo comando interattivo
  coordina il profilo, l'installer esistente, MyConfig, il bootstrap degli account,
  la build con consenso e Doctor. Processi Artisan TTY isolati, senza buffer
  di password; rifiuto di un passo obbligatorio distinto dal successo.
  Ripresa dal profilo e checkpoint esistenti, senza ripetere un piano già
  configurato, preferenze coincidenti o bootstrap eseguito. Comandi diretti,
  dry-run, non interattività, EXISTING/LEGACY e update preservati. Nessun nuovo
  storage o modifica a provider, migration o dipendenze. Da collaudare su HOST.

- Bootstrap NEW: DependencyCatalog **0.17.0**, InstallerService **0.10.0**,
  MigrationManager **0.2.0**, IntegrationCommand e InstallCommand **0.7.0**,
  DiagnosticsService **0.14.0**, HostIntegrator **0.6.0** e MyLayout **1.10.2**.
  Riutilizzo della migration username originale nel piano NEW nativo con MyUsers,
  consensi separati, catalogo condiviso con anteprima/diagnostica e percorsi
  autorizzati conservati fino all'esecuzione. Homepage welcome originale di NEW
  con MyAuth sostituita dal redirect protetto verso /myvue, senza alterare rotte
  personalizzate o EXISTING/LEGACY. Nome applicativo riusato nel logo testuale.
  Nessun backfill, migrazione di HOST preesistenti, nuova dipendenza o modifica
  dei provider/guardie. Da collaudare su Laravel e build frontend.

- Rifinitura CLI: ConfigCommand **0.4.0**, ConfirmsInItalian **0.3.1** e
  Definitions/Theme.json **0.3.1**. Titoli, ordine logico, valori allineati,
  unità di misura esplicite, SALVATO/IN ATTESA distinti. `O` permette di
  scegliere esplicitamente un DEVELOPER esistente per il solo configuratore
  CLI local/development quando l'HOST non ha già definito l'attore e ha
  autorizzato entrambe le scritture console. Nessuna assegnazione di gruppi,
  persistenza dell'identità o login web; l'attore HOST eventualmente impostato
  non viene sostituito. Le modifiche strutturali sono precontrollate; preview,
  autorizzazione finale transazionale e CAS rimangono nel motore. I comandi
  diretti e l'installer mantengono il comportamento preesistente. Da collaudare.

- Configurazione CLI: ConfigCommand **0.3.0**, SetupCommand **0.7.0** e
  ConfirmsInItalian **0.3.0** riusano MyConfig e i comandi amministrativi esistenti.
  Menu numerati con 0 indietro/esci, titoli e valori leggibili, selezione diretta
  di booleani/enum, R ripristino, D rimozione della modifica in attesa, S riepilogo
  e salvataggio, A per mostrare anche le categorie associate a moduli non attivi.
  Le descrizioni Auth **0.4.1** rappresentano HYBRID senza modificare il fingerprint
  dello schema. Setup senza azione apre il centro interattivo; prepare conserva
  la selezione iniziale dei moduli nei nuovi profili e ripropone il comando
  successivo senza eseguirlo. I profili storici restano intatti. Non cambia la
  sicurezza, il motore MyConfig, le azioni esplicite, il consenso delle migration,
  il bootstrap account o l'installer. Da collaudare su HOST Laravel.

- Ripristino default nei wizard: ConfirmsInItalian **0.2.1** mostra i default
  e li valida anche con Invio, senza default per i segreti; SetupCommand **0.6.1**
  propone admin/admin@local.it e developer/developer@local.it. Password bootstrap
  senza minimo rigido 12: configurazione **0.20.1**, EloquentUserAdministration
  **0.5.1** e AccountLifecycle **0.4.1** verificano policy Laravel/minimo HOST e
  deroga temporanea esplicitamente confermata solo nel bootstrap CLI local/development
  (minimo di sviluppo default 4). Nessun bypass in produzione, policy globali,
  password nascoste/confermate, hashing e transazioni preservati.
  Regola permanente di conservazione dei default negli AGENTS.md. Da collaudare.

- Wizard interattivi resilienti: ConfirmsInItalian **0.2.0**, SetupCommand **0.6.0**,
  EloquentUserAdministration **0.5.0**, ConfigCommand **0.2.2**, IntegrationCommand
  **0.6.8**, ModeCommand **1.0.2** e Mail/Groups/GroupsEnums/Navigation/RoutesCommand
  **0.1.2**. Validazione immediata e retry dei campi, password e conferma ripetibili,
  lookup tempestivo degli account, prevalidazione readonly riusata da MyUsers,
  recupero dei campi obsoleti dopo rollback del bootstrap e annullamento volontario
  condiviso. MyConfig valida le modifiche prima di aggiungerle al draft.
  Transazioni, controlli finali, consensi e protezioni restano invariati.
  Direttiva permanente negli AGENTS.md; contratto in INSTALLATION.md.
  Sintassi e verifiche isolate non attestano i flussi HOST/LDAP reali: Da collaudare.

- Conferme Artisan uniformate al meccanismo italiano dell’installer mediante
  `ConfirmsInItalian` **0.1.0**: [S/n]/[s/N], s/si/sì/n/no e y/yes, normalizzazione
  di maiuscole/spazi e ripetizione delle risposte non valide. Default, consensi,
  opzioni e non interattività invariati; grafica dell’installer conservata.
  InstallCommand **0.6.4**, IntegrationCommand **0.6.7**, SetupCommand **0.5.1**,
  ModeCommand **1.0.1**, ConfigCommand **0.2.1**, MailCommand, GroupsCommand,
  GroupsEnumsCommand, NavigationCommand e RoutesCommand **0.1.1**.
  Convenzione permanente negli AGENTS.md. Collaudo funzionale Da collaudare.

- InstallCommand **0.6.3**: sezione ESECUZIONE DELLE MIGRATION con moduli,
  descrizioni, conteggio e dipendenze dal piano effettivo; conseguenze SI/NO e
  promemoria backup. Domanda dedicata al piano simulato con --dry-run. Default NO,
  interpretazione delle risposte, pubblicazione e autorizzazioni invariati.
  Presentazione Da collaudare dall’utente.

- InstallCommand **0.6.2**: conferme interattive italiane [S/n] e [s/N], con default
  originali; risposte s/si/sì/n/no e y/yes normalizzate per maiuscole e spazi.
  Risposte sconosciute segnalate e domanda ripetuta tramite validazione Symfony.
  Non interattività, opzioni e autorizzazioni operative invariati; nessun multilingua.
  Correzione Da collaudare dall’utente.

- InstallCommand **0.6.1**: corretti i nomi dinamici dei moduli con prerequisiti
  mancanti (valori del piano, non indici); elenco puntato. Separate le operazioni
  in attesa dei prerequisiti Inertia dagli interventi protetti; conteggi dinamici
  e messaggio di rivalutazione soltanto con operazioni dei gestori pianificate.
  Struttura grafica approvata dall’utente; queste due correzioni Da collaudare.

Sviluppi successivi alla pubblicazione di **v1.2.0-beta.2**.

- InstallCommand **0.6.0**, IntegrationCommand **0.6.4**: presentazione guidata del
  solo myvue:install, sezioni nell’ordine requisiti/moduli/dipendenze/database e
  riepilogo, larghezza ordinaria massima 80 colonne, colori semantici e verbosity
  -v/-vv/-vvv. Conteggi dagli interventi pianificati, consensi distinti e default
  conservati; punti di presentazione opt-in senza cambiare myvue:update o LEGACY.
  Nessuna modifica al motore o agli HOST; interfaccia **Da collaudare** dall’utente.

- IntegrationCommand **0.6.3**: domanda di pubblicazione migration guidata dal
  piano effettivo, descrizioni dal catalogo, distinzione mancanti/presenti/protette
  e omissione dei consensi inutili; default NO e consensi di esecuzione invariati.
- Banner iniziale di simulazione e domanda riferita al piano con --dry-run. Nessun
  cambiamento al motore, alle migration, alle dipendenze o agli HOST.
- Principio permanente per le domande significative in AGENTS e UX_GUIDELINES;
  intervento circoscritto, non riscrittura delle altre interfacce installer.

## [1.2.0-beta.2] - 2026-12-11

Pre-release pubblicata su GitHub e Packagist. Il tag e l’archivio della release rimangono immutabili.

- PdfService0.2.1: generazione consentita solo tramite lanciatore fidato; rimosso
  il percorso diretto non qualificato. Modulo opzionale e disattivato per default.
- Consolidamento documentale e distribuzione beta.2: verifiche/evidenze distinte
  dal collaudo utente; nessun runtime, dato HOST o cronologia privata distribuiti.

### Runtime PDF indipendente — 2026-12-09

- Deployment 0.2.0: percorso Bubblewrap assoluto esplicito in manifest, launcher,
  overlay e AppArmor, con hash/versione/proprietà/permessi/capability e nessun fallback.
- Runtime condiviso separato dalla registrazione HOST; admin supporta dry-run,
  preflight/apply/status/verify/rollback e fase runtime. Worker opt-in.
- Recipe build Bubblewrap 0.13.1 e backend runtime 0.1.0: due build con hash
  confrontati, wheel offline e journal. Nessuna modifica al Bubblewrap di sistema.
- Release/tag/sorgenti autenticati; compilazione sospesa per Meson/libcap development
  mancanti. Sintassi e prove non privilegiate non attestano un nuovo runtime operativo.

- Deployment PDF: prerequisito Bubblewrap >=0.12.0, hash/versione vincolati e rifiuto setuid; versione locale non ammessa. Nessun aggiornamento di sistema automatico.

### Isolamento PDF per HOST — 2026-12-08

- PdfService/configurazione PDF 0.2.0: lanciatore fidato (obbligatorio dalla0.2.1) con controllo
  ownership/permessi/versione e fallimento senza fallback nel percorso configurato.
- Worker renderer Python 0.1.1: verifica della label enforced, capability zero e
  NoNewPrivs nel percorso fidato. DiagnosticsService 0.13.1 / StatusCommand 0.6.1
  distinguono metadati, isolamento HOST e verifica effettiva.
- Modello di deployment 0.1.0: identità/FPM/worker per HOST, profili indipendenti,
  entry C senza setuid, manifest/budget/snapshot privati, mount allowlist e runtime
  readonly. Preparazione amministrativa ispezionabile, journal, backup/rollback;
  nessuna applicazione di sistema autonoma. Vecchia candidata condivisa ritirata.
- Verifiche non privilegiate mirate; attivazione, label kernel effettive e PDF da
  FPM/worker rimangono Da applicare/verificare dopo intervento amministrativo.


### Attivazione PDF Tester e revisione editoriale — 2026-12-08

- PdfService 0.1.1: copertina senza header/footer ripetuti, indice gerarchico
  discreto, tipografia di tabelle/codice e didascalie. Contratti invariati.
- WikiPdfExport 0.1.1: esempi di servizi come codice e risultati della fixture;
  PdfController 0.1.1: diagnostica redatta con classe/file/riga, senza dati.
- MyPdfConfigurator 0.1.1: corretto lo spazio riservato al pannello nascosto
  nelle schede mobili, senza modifiche a MySplit o nuove API.
- MyModal 1.3.4: body assente non riserva spazio; altezza percentuale solo in
  viewFull. Conferme compatte e API/slot invariati.
- Guida: build-guide 0.5.0, estrattore 0.1.1, sette parti e distinzione corrente/
  storico; capture/entry 0.2.0, scenari 0.3.0 e fixture amministrative 0.2.0
  per stati significativi e PDF sintetico del servizio comune. Da collaudare.
  Ogni cattura parte da un documento pulito, senza dialoghi residui.
- Attivazione MyWiki/PdfProfiles/pdf_render autorizzata solo in Tester, backup e
  runtime isolato; nessun libro dimostrativo o modifica ad altri HOST.


- Infrastruttura PDF comune iniziale 0.1.0: PdfService/WeasyPrint 70.0 confinato,
  modulo opzionale pdf_render, sei profili originali, repository SQL opzionale CAS,
  MyPdfConfigurator e WikiPdfExport. Nessuna migration su database esistenti.
- WikiLibrary 0.2.0, WikiPolicy 0.3.0, WikiReferences 0.2.0, DocumentSchema 0.4.0,
  WikiOperations 0.2.0 e MyWikiLibrary 0.5.0: snapshot/draft asset, selezioni PDF,
  policy attuali, journal esistente, Laravel Queue e preview/download autorizzati.
- Provider 0.21.0, catalogo dipendenze 0.19.0, configurazione framework 0.20.0,
  DependencyCatalog 0.16.0, InstallerService 0.9.0, DiagnosticsService 0.13.0 e
  StatusCommand 0.6.0: predisposizione opzionale e diagnostica distinta del PDF.
- Esempi statici dei componenti originali: tool documentale Node/CDP senza nuove
  dipendenze; fixture MyWikiScenarios/scenarios 0.2.1 correggono il contesto mancante
  dell’esempio MyQuickHelp. API in PDF_API.md. Tutte le nuove funzionalità restano
  Da collaudare dall’utente; nessuna pubblicazione o modifica della beta.1.


- WikiPolicy 0.2.2 / WikiLibrary 0.1.2: costruzione albero con contesto volatile
  per singola lettura nella stessa Policy, dati aggregati e target link a lotti;
  nessuna cache persistente dei diritti, nessuna riduzione delle autorizzazioni.
  SQLite piatto 1.000/5.000: 8.034/40.034 → 7 query; gerarchia con restrizioni:
  13.492/13.434 → 28/12 query con stessa visibilità e ordine. Avvio freddo incluso
  nel primo campione; test di revoca, contesto, pubblicazione e asset pertinenti.
- IntegrationCommand 0.6.2, InstallerService 0.8.3, activation-worker 0.1.1:
  riepilogo aggiornato dal piano post-migration osservato in nuovo processo;
  rimossa l’istruzione MyConfig ormai obsoleta dopo schema pronto. Variante update
  con nuove migration/consensi/checkpoint/ripresa verificata in SQLite nuovo isolato.
- Candidato beta.2 locale rigenerato dopo queste correzioni; i precedenti ZIP
  conservano valore di evidenza storica, non sono il candidato corrente.

- ModeCommand 1.0.0: cambio CLI autorizzato `--version` → `--release-version`;
  rimossa la collisione con Symfony per dev/release/snapshot, nessun alias
  incompatibile o alterazione delle opzioni globali. Campo piano `version`
  invariato, aggiornati API/script d’esempio e guida ufficiale.
- ModeRuntime 0.1.1: diagnostica coerente con la nuova opzione; sostituzione
  RELEASE/SNAPSHOT del solo symlink vendor registrato, dopo backup/consenso,
  senza seguire o modificare checkout dirty. Collegamenti cambiati bloccati.
- Ripresa della qualificazione tramite comandi Artisan e runner effettivi in
  ambienti temporanei; candidato e ZIP precedenti superati dal nuovo inventario.
  Nessuna modifica alla beta.1 pubblicata, nuovo tag o pubblicazione.

- Qualificazione tecnica del candidato locale beta.2, senza rilascio: biblioteca
  persistente/ACL/assets/archivi in SQLite isolato, writer ApplicationDesign via
  CLI ufficiale, NEW/EXISTING/LEGACY e ripresa dopo errore controllato. Evidenze
  circoscritte; collaudo HOST reale e transizioni remote non certificati.
- WikiPublications 0.1.1, WikiPolicy 0.2.1 e WikiLibrary 0.1.1: fingerprint per
  posizione nel manifest di pubblicazione, autorizzazioni correnti preservate,
  conteggi condivisi aggregati e risoluzione gruppi solo ove necessaria.
- WikiPortability 0.1.1: tipi strutturali degli archivi verificati prima dell’uso;
  contenuti malformati rifiutati con 422 invece di TypeError.
- NativeSources/navigation-source 0.3.0 e NavigationWorkspace 0.2.1: stesso parser
  AST in lotti limitati, errori per sorgente, nessuna esecuzione del codice HOST.
  Ottimizzazione motivata da misure; 500 elementi da circa 58 a 2,2 secondi.
- DependencyCatalog 0.15.1, DependencyManager 0.1.2 e InstallerService 0.8.2:
  valutazione condivisa dei pin numerici identici, senza ampliare i range ammessi.
  HostIntegrator 0.5.1 corregge il tokenizer NEW; StatusCommand 0.5.1 aggiorna la
  diagnostica Wiki. IsolatedScenarios 0.2.1 corregge il resolver dimostrativo
  MyLayout per il ramo guest (contratto `route().current()`).
- Traccia della qualificazione iniziale: rilevata collisione `--version` con
  Symfony, inizialmente sospesa in attesa della decisione; ora risolta con
  l’autorizzazione e le versioni riportate sopra. Le evidenze iniziali del motore
  restano distinte dalla successiva qualificazione dei comandi pubblici.

- DemoPlayground/MyWikiExample 0.3.1 eliminano la colonna vuota nei playground
  senza props configurabili, preservando lo standard a due colonne dove utile.
- Consolidamento pre-release per il candidato futuro **1.2.0-beta.2**; nessuna
  modifica alla beta pubblica v1.2.0-beta.1 o al target stabile 1.2.0.
- wikiTree 1.1.0 condivide il resolver capitolo già presente in due consumer;
  useMyWiki e useMyWikiExtractedBooks 1.1.1 conservano le API storiche.
- createGuideClient 0.2.1: query vuote senza carichi, indice per posizione,
  riutilizzo del testo per istanza e annullamento compatibile con il client Wiki.
- MyWikiLibrary 0.4.1: ricerche superate annullate, risultati tardivi scartati,
  stato occupato coerente con operazioni concorrenti, rilascio delle anteprime.
- DocumentSchema 0.3.1: chiavi esempio non stringa respinte con 422 invece di
  TypeError; registro letto una sola volta nella singola validazione.
- Composizioni documentali Examples 0.2.0: registro esteso da 44 a 54 esempi
  con MyUsers/MyMail e icone originali, fixture senza scritture o rete reale.
  Rotta iframe dimostrativa HOST 0.4.2 aggiornata senza privilegi aggiuntivi.
- Metadati distribuzione: ext-zip dichiarata tra i suggerimenti per gli archivi
  Wiki; registri operativi BACKLOG/ROADMAP e progetto WIKI_FOUNDATIONS esclusi
  dagli archivi. Le esclusioni non proteggono la cronologia o il repository pubblico.
- Audit Composer/NPM del grafo installato senza advisory, controlli mirati su
  writer, catalogo, JSON e identità in fixture isolate. Nuove modifiche Da collaudare;
  nessuna certificazione generale HOST, backend opzionali o sicurezza assoluta.

- Guida ufficiale: fonte editoriale trasferita in documentation/Wiki/manual con
  proiezioni Markdown generate, rami per dominio e contratti Vue effettivi derivati
  dai sorgenti. Riferimenti interni verificati, paragrafi identici condivisi e
  cronologia separata dalle regole correnti. Corrette informazioni obsolete sul
  logout canonico e sui token MyTheme; beta pubblicata immutata.
- WikiCommand 0.1.1 distingue il consolidamento della fonte dal collaudo utente.
- WikiGuide 0.2.0 verifica fonti Wiki/proiezioni e indici con whitelist; export
  Markdown gerarchico con ancore join, mantenendo la compatibilità dei bundle.
- useWikiReading 0.1.1 corregge il ritardo dello ScrollSpy alla linea di lettura:
  riusa il listener passivo con una rAF, conservando il debounce per la posizione.
- MyWikiLibrary 0.4.0: Libro, Manuale tecnico ed Esteso con preferenza MyDataApp,
  indipendenti da tipografia e stampa. CSS 0.3.0 e MyWikiDocument 0.3.0 migliorano
  larghezze, tabelle, identificativi, codice e copia tramite MyLabel.
- MyWikiExample 0.3.0: varianti immediate, esempi compilati originali anche per
  infrastrutture complesse, codice d’uso e caricamento al viewport con segnaposto
  iniziale compatto. DemoPlayground 0.3.0 aggiunge mobileLayout=stack, mantenendo
  tabs come default retrocompatibile. Composizioni e fixture documentali 0.1.0,
  nessun nuovo componente generico, token, libreria o motore parallelo.
- Tester: Library 0.2.0, app.js 0.6.1, rotte 0.4.1 ed ExampleFrame 0.1.0 riusano
  l’isolamento delle demo esistenti: identità fittizia, singleton separati, trasporti
  in memoria e scritture amministrative rifiutate. Nessuna modifica a HOST reali.


- Guida MyWiki A/B: ricognizione editoriale, piano gerarchico e modello MyButton
  Example First da approvare prima del blocco C. Fonte API unica, codice copiabile
  con MyLabel, componenti originali e DemoPlayground 0.2.1 (scrollport annidato).
  MyWikiExample 0.2.0: props/slot/icone, varianti, reset, eventi locali e montaggio
  al viewport. MyWikiDocument 0.2.0/MyWikiLibrary 0.3.0: link join verificati e
  navigazione sincronizzata all’albero. DocumentSchema 0.3.0: whitelist frammenti
  interni e stringhe limitate; CSS biblioteca 0.2.1 preserva identificativi nelle
  tabelle. Generatore 0.3.0 conserva fonti tecniche, ID stabili e capitoli lazy.
  Direttive Example First e Single Source of Truth consolidate negli AGENTS.
  MyButton runtime invariato a 1.4.0; beta pubblicata intatta.


### Direttive Component First — 2026-12-08

- Consolidati gli AGENTS.md del workspace, Package e Tester: consultazione preventiva
  dell’inventario, riuso/composizione ed evoluzione retrocompatibile prima di nuovi
  componenti; vietate duplicazioni per comodità e repliche interne nelle viste di dominio.
- Formalizzate le responsabilità dei componenti condivisi in ApplicationDesign,
  compreso MyFileUploader per l’acquisizione dei file, e il resoconto di riuso,
  evoluzioni, nuove unità e duplicazioni al termine di ogni macro-blocco.
  Approvazione preventiva confermata per nuovi componenti generici/evoluzioni sostanziali.
- Sole direttive/documentazione; nessuna modifica runtime o versione di componente.

### ApplicationDesign — implementazione iniziale approvata, 2026-12-08

- ApplicationWorkspace/Controller, rotte e vista di dominio ApplicationDesign,
  composable e modello **0.1.0**: inventario correlato senza cache persistente,
  albero operativo, creazione rapida/avanzata, acquisizione esplicita, bozza unica,
  gruppi Laravel nativi e protezioni delle destinazioni condivise. ACTION rinviata.
- RouteCatalog **0.3.0**, RouteWorkspace **0.3.0**, NativeSources **0.2.0** e
  NavigationWorkspace **0.2.0**: overlay in memoria, riuso generatori, include
  additivi, controllo contesto e writer/HMAC/backup/journal/CLI esistenti.
- Parser navigation-source.mjs **0.2.0** rileva binding menu nei template senza
  eseguirli. Normalizzati controller FQCN/redirect Laravel e middleware risolvibili
  staticamente per evitare falsi errori su pattern Laravel legittimi.
- MyTree **0.5.1** mantiene un punto di ingresso da tastiera quando il filtro
  nasconde la selezione; stato controllato e API invariati.
- Navigation.js **0.2.0** evita layout arbitrari per componenti condivisi ambigui;
  il quarto argomento routeName è opzionale, i layout HOST espliciti sono preservati.
- MyAdministration **0.7.0**, AdministrationController **0.3.0**, provider **0.20.0**
  e catalogo dipendenze **0.18.0**: punto d’ingresso unificato, strumenti avanzati
  e collegamenti dalle rotte autorizzate. MyInertia informativo senza payload resolver.
- Aggiornati progetto approvato, direttive, API, inventari, roadmap/backlog e guida
  ufficiale MyWiki; nessuna migration, modifica agli utenti o agli applicativi reali,
  commit o distribuzione.
  Risultati tecnici separati dal collaudo definitivo, nuove versioni Da collaudare.

### Progettazione applicativa unificata — proposta, 2026-12-08

- Analisi statica di MyRoutes, MyPages/MyMenu e MyInertia; progetto Menu First / Native
  First conservato nel workspace in `Design/ApplicationDesign/PROJECT.md`, con
  tre illustrazioni statiche. Proposta da approvare, non una funzionalità disponibile.
- Definiti riuso del writer, identità/occorrenze, acquisizione HOST, ereditarietà
  nativa e protezioni delle destinazioni condivise; nessuna modifica runtime,
  versione di componente, database o applicativo HOST.

### MyConfig — ripristino delle letture amministrative ESM, 2026-12-08

- MyConfig.js 0.3.2 usa il modulo Axios disponibile quando mancano client HOST
  esplicito e globale legacy: il configuratore non dipende più da window.axios.
  Priorità dei client esistenti, controlli same-origin, CSRF, CAS e retry invariati.
- MyConfig.vue 0.4.1 distingue errori di client HTTP e risposta non conforme.
  Il difetto interessa le sezioni amministrative basate su MyConfig, non il solo
  selettore Tema; nessun workaround Tester o modifica al catalogo/autorizzazioni.
- Catalogo Tester rilevato ready alla revisione 13: nessun reset, riattivazione,
  modifica delle preferenze o migration. Verifiche e collaudo distinti.


### MyWiki — revisione organica dell’ergonomia, 2026-12-08

- MyWikiLibrary 0.2.0 e wiki-library.css 0.2.0: spazio residuo MyLayout completo,
  due scrollport indipendenti, comandi/selettore/ricerca fissi, MyToolbar originale,
  microguida compatta, lettura consequenziale senza pulsante Continua.
- useWikiReading 0.1.0: sincronizzazione bidirezionale per join, reveal degli
  antenati con scroll minimo, rispetto dell’esplorazione manuale, caricamento
  progressivo deduplicato/cancellabile, segnaposti misurati e bookmark MyDataApp.
  Adapter Wiki hasChildren per il contratto effettivo MyTree; nessuna modifica a MyTree.
- createGuideClient 0.2.0, Documentation/guide.js 0.1.0 e generatore 0.2.0:
  indice leggero e capitoli lazy, bundle integrale/import precedenti conservati.
  WikiGuide 0.1.1 verifica anche questi checksum. Nessuna modifica al DB.
- Wrapper Tester Wiki 0.1.1 e TesterLayout 0.4.4: pagina piena soltanto per Wiki,
  senza intestazione/footer HOST ridondanti. Altre pagine preservate.
- Verifiche browser mirate con dati isolati distinte dal collaudo funzionale finale;
  versioni Da collaudare. Nessuna nuova dipendenza, token, componente generico o release.


### MyWiki — ripresa TLS e implementazione iniziale A–M, 2026-12-07

- Risolto il blocco TLS senza cambiare certificati/protezioni; dodici dipendenze
  autorizzate installate in Tester, 56 nuovi pacchetti, nessuna versione preesistente
  aggiornata. Audit NPM completo zero vulnerabilità segnalate; notice/licenze conservate.
- WikiStore, WikiPrincipal, WikiPolicy, DocumentSchema e WikiService **0.2.0**:
  backend autorizzato, CAS, JSON chiuso, bozze/riferimenti/storico conservativo.
  Nuovi servizi biblioteca/assets/pubblicazioni/portabilità/journal/guida, controller,
  rotte native e comando **0.1.0**. Migration **0.1.0** preparata, non eseguita sui DB HOST.
- MyWiki **1.2.0**, VisualEditor/Viewer **0.2.0**: nuovo contratto opt-in con editor
  Tiptap lazy, viewer indipendente, albero, ricerca, permessi, bozze, stampa e media;
  implementazioni storiche conservate. Nuove unità Wiki **0.1.0**. Compatibilità
  UUID anche su domini locali HTTP senza crypto.randomUUID.
- Verificato il JSON reale delle tabelle Tiptap; supporto dell’attributo nativo
  align con whitelist coerente in editor, validatore, viewer e stampa.
- MyTree **0.5.0** placementResolver opzionale; MyFileUploader **1.2.0** uploadFiles
  esposto con protezione concorrenza; DemoPlayground **0.2.0** promosso in Package,
  wrapper HOST Tester. Sei stili Wiki storici adattati a @reference Tailwind 4.
- Provider/config backend **0.19.0**, dipendenze **0.17.0**, ConfigCatalog **0.5.0**,
  ModuleContext **0.2.0**, DependencyCatalog **0.15.0**, DiagnosticsService **0.12.0**,
  HostIntegrator **0.5.0**, Home stub **0.4.0**, rotte HOST **0.2.0**, Wiki stub **0.1.0**:
  opt-in Wiki, prerequisiti/schema, catalogo opzionale, diagnostica e wrapper gestiti.
- Guida Composer popolata da 22 sorgenti pubblici, gerarchia e due playground reali;
  import indipendente. Markdown attuale autorevole fino al riesame editoriale.
- Verifiche essenziali SQLite isolato, ACL/asset/archivi e montaggio browser con
  dati fittizi; compilazione Tester distinta dal collaudo HOST. Limiti in WIKI_API,
  BACKLOG e roadmap; nessuna certificazione finale A–M, nessuna nuova pubblicazione.


### MyWiki — prima tranche backend A, 2026-12-07

- Fondamenta approvate: migration Wiki 0.1.0 con dieci tabelle, UUID, CHECK/FK
  restrittive e relazioni circolari; nessuna esecuzione sui database applicativi.
  Undici modelli di lettura e sei unità di servizio/validazione/policy 0.1.0.
- WikiService: opere personali, posizioni iniziali, snapshot/CAS, bozze private per
  istanza con riconciliazione, visibilità senza duplicazione e proprietà controllata.
  Nessun bypass documentale ADMIN/DEVELOPER, storico/asset subordinati al contesto.
- Provider/configurazione 0.18.0: servizi scoped, Policy nativa e migration pubblicabile;
  modulo disattivato. Catalogo dipendenze 0.16.0: dodici pacchetti approvati soltanto
  per il nuovo modulo wiki, distinto dalla facciata frontend legacy preservata.
- Verifiche essenziali PHP e SQLite :memory: positive nei limiti di WIKI_API.md.
  MySQL/MariaDB/PostgreSQL non eseguiti. Nessun frontend modificato/build richiesta.
- Installazione dipendenze bloccata da UNABLE_TO_VERIFY_LEAF_SIGNATURE anche con
  CA di sistema. Nessun bypass TLS, installazione, modifica manifest/lock Tester
  o dichiarazione di audit/licenze transitive risolte. B–M e guida completa aperti.
- WIKI_FOUNDATIONS 0.1.1, WIKI_API 0.1.0, inventari/roadmap/backlog/notice/direttive
  aggiornati; nessun HOST reale, account, beta pubblicata o operazione Git toccati.

### MyWiki — fondamenta esecutive, 2026-12-07

- Decisioni architetturali D1–D8 approvate dall'utente; WIKI_FOUNDATIONS.md 0.1.0
  definisce campi, indici, relazioni e vincoli delle dieci tabelle, schema JSON,
  dipendenze precise proposte, prima consegna utilizzabile e funzionalità rinviate.
  Approvazione inizialmente richiesta, poi acquisita nella tranche successiva;
  nessuna dipendenza installata, migration creata/eseguita o attivazione HOST.
- Direttiva permanente nei tre AGENTS.md pertinenti: una modifica funzionale non
  è conclusa senza aggiornamento della documentazione ufficiale. I documenti attuali
  restano autorevoli fino alla conversione verificata della futura guida Wiki.
- Roadmap e stato Wiki allineati all'autorizzazione, senza dichiarare implementato
  il backend né collaudati i componenti. Beta pubblicata e target stabile invariati.

### Design System MyTheme — 2026-12-07

- MyTheme/useMyTheme/catalog/ThemeBootstrap 0.2.0: root circoscritte, target
  document/scoped e portale condiviso; default storico document conservato.
  Config 0.17.0, HostIntegrator 0.4.1, InstallerService 0.8.1 e stub entry 0.3.1:
  nuove configurazioni NEW=document/EXISTING=scoped, nessun cambio implicito HOST.
- profiles.json 0.1.0 / definizioni Theme 0.3.0 / CSS 0.5.0: tre profili indipendenti
  e sette token ergonomici approvati; Normale conserva la geometria. Palette 0.3.0
  e 63 token cromatici invariati; nessuna dipendenza o tabella aggiunta.
- MyThemeSelector 0.2.0: purpose=personal con anteprima immediata, profilo, conferma,
  annullamento e ripristino; persistenza MyDataApp app/utente subordinata a MyConfig.
  Nuove chiavi theme.profile/theme.personal_enabled (default normal/false).
- MyConfig 0.3.1: evento context-reset; anteprime e risposte pendenti invalidate.
  useMyConfig 0.2.0 con provenienza props condivisa per rispettare size esplicite.
- MySmartSelect/MyInput 1.3.0, MyButton 1.4.0, MyToolbar 1.2.0, MyQuickHelp 0.3.0,
  MyTree 0.4.0: token semantici/profili. Otto insufficienze scure del riepilogo
  MySmartSelect corrette: 1,277–3,032:1 prima, 10,879–13,095:1 dopo.
- Radici semantiche di base/Layout/Login; ModalContainer 1.2.2, AlertContainer
  1.0.1, ContextMenu 0.2.2, DocumentViewer 1.0.1 e MyGroups 0.7.1 condividono
  il portale. MyModal 1.3.3 diretto conserva il nodo e i wrapper HOST.
  Cornice viewer tematizzata; bianco dei contenuti PDF/immagini conservato.
- Demo MyTheme Tester 0.2.0 e galleria 20×3; API, inventari (330 unità), standard UX,
  direttive, roadmap/backlog aggiornati. Build produzione e rendering con dati
  isolati positivi, senza modifiche DB/HOST reali; nuove integrazioni Da collaudare.
  Catalogo MyConfig da attivare manualmente con il comando ufficiale e revisione.
  Nessun commit, tag o pubblicazione; beta v1.2.0-beta.1 immutata.


### Consolidamento generale — Fase B, 2026-12-07

- DocDocumentController 0.2.1: acquisizione verificata, transazione/lock/confronto
  del percorso, cleanup dopo commit/rollback, 409 concorrente ed esiti incerti;
  nessun allegato reale toccato. La beta pubblicata conserva il difetto precedente.
- MyDataApp 1.3.1: ownership indipendente del watcher, reset senza doppia scrittura,
  HMR con ref/contesto preservati e un watcher per preferenza.
- catalog 0.4.1 / Navigation 0.1.2: medesimo insieme JSON del backend tramite glob
  eager; Pages/Inertia e resolver senza unknown-key; nessun default/schema cambiato.
- useMyInertia 0.3.0: reloadProps additivo sulla coda comune;
  MyAdministration 0.6.1 aggiorna il DTO operativo con un solo partial reload.
- MySplit 0.4.1 / MyQuickHelp 0.2.1: altezza HOST rispettata, misure nel frame
  successivo deduplicate, cleanup; nessun filtro degli avvisi ResizeObserver.
- MyModal 1.3.2 / MyModalContainer 1.2.1: focus/Tab/Escape/aria e dialoghi sovrapposti;
  MyAlert JS 1.1.1, MySmartSelect 1.2.1, MyUnsavedChanges 1.0.1,
  MySession 1.4.1 / useMySession 1.1.1: timer/listener/HMR ripuliti senza cambiare API.
- Inventario 329 unità, API e pianificazione aggiornati; MyLog approfondito senza
  riscrittura. Wiki e consolidamento MyTheme rinviati; specializzazioni conservate.
- Build produzione Tester e rendering browser con dati isolati positivi. Audit NPM
  ancora incompleto: certificato HTTPS Fortinet non verificabile con le CA configurate;
  nessuna protezione TLS disabilitata o dipendenza aggiornata. Correzioni Da collaudare.


### Censimento generale — Fase A, 2026-12-07

- Analisi di 329 unità e confronto con le varianti Legacy; inventario e rapporto
  privati in PreReleaseAudit/Components-2026-12-07. Nessuna modifica runtime.
- Rilevati disallineamento del catalogo frontend Pages/Inertia, lifecycle del
  watcher MyDataApp, refresh del DTO amministrativo e causa condizionale del
  ResizeObserver, oltre ai limiti preesistenti. Correzioni soltanto proposte.
- Audit Composer senza advisory segnalati; audit NPM incompleto per catena TLS.
  Nessuna build, dependency update, migration, modifica dati o pubblicazione.
### Adeguamento generale delle interfacce amministrative — 2026-12-07

- MyUsers 0.4.0: elenco/scheda, modali, selezione, catalogo azioni, menu contestuale,
  microguida, splitter persistente e feedback; nessuna modifica ai dati o agli adapter.
- AdminPrivileges 0.2.0, MyRoutes 0.3.0, NavigationEditor 0.2.0 e RouteTree 0.2.1:
  toolbar e comandi condivisi, ricerca, modali e selezioni coerenti. Bozze native,
  revisioni, preview/prepare/CLI e protezioni sorgenti preservati.
- MyConfig 0.4.0: categorie in italiano, ricerca, dettagli progressivi e riepilogo
  dei valori prima/dopo. Stesso editor per Auth, nessun nuovo sistema configurativo.
- MyMail 0.2.0, SessionSection 0.2.0, MyInertiaInspector 0.2.0 e BootstrapSection
  0.3.0: feedback/guard, guide pertinenti e operazioni occasionali su richiesta.
- MyToolbar 1.1.3: wrap applicato anche ai gruppi interni e min-width coerenti;
  controlli raggiungibili nei pannelli stretti, API preservata.
- MyAdministration 0.6.0: panoramica, moduli e diagnostica con ricerca, filtri,
  stati e dettagli progressivi; rilettura mediante MyInertia. Nessuna riparazione.
- Build e verifiche browser mirate separate dal collaudo funzionale utente;
  matrice e limiti in ADMINISTRATION_API.md. Aggiornati inventari e direttive.
  Nessun nuovo componente generico, token, dipendenza, migration o rilascio.



### Consolidamento infrastrutture condivise — 2026-12-07

- MySplit 0.4.0: persistenceKey/persistent, misure MyDataApp per app/utente/asse,
  salvataggio soltanto su resize valido concluso, resetSizes e diagnostica sicura.
  Migrazione non distruttiva delle chiavi sidebar_width/panel_sizes, nessun HTML id
  come chiave, nessuna scrittura su clamp, breakpoint, collasso o annullamento.
- MyAdministration 0.5.0: withLayout=true retrocompatibile, modalità solo contenuto,
  rilevamento MyLayout antenato e section operativa al posto del main annidato.
  Conservata sidebar_collapsed; dimensioni delegate a MySplit, come MyGroups 0.7.0.
- MyBusy 0.2.0: registrazione anticipata indipendente dal renderer pronto;
  useGroupsExplorer 0.4.1 rende silenziosa la prima lettura automatica.
  createMyAuth 0.7.0 e MyLayout 1.10.0 condividono logout, guard immediato, esiti
  canonici, feedback e rilascio; nessuna imposizione del backend MyAuth/Fortify.
- HostIntegrator 0.4.0 / stub app.js 0.3.0: bootstrap anticipato e progress nativo
  successivo, protezioni hash/backup esistenti conservate. Tester app 0.6.0 allineata.
- Aggiornati contratti, inventari, roadmap e principi permanenti di responsabilità
  unica. Compilazione produzione Tester positiva; prove browser/limiti in LAYOUT_COMPONENTS_API.
  Nessun dato, utente, password, appartenenza o database modificato; nessun rilascio.


### Regressione bloccante MyLayout — 2026-12-07

- MyLayout 1.9.1: import useMyBusy spostato dal commento descrittivo allo script
  setup. L’header conteneva il testo dell’import, ma nessuna dichiarazione era
  eseguibile; la build non segnalava il riferimento libero, che interrompeva setup.
- Audit dei riferimenti/import/export in 16 moduli MyBusy e integrazioni recenti:
  nessun altro riferimento non dichiarato individuato. Nessuna riprogettazione.
- Build produzione Tester positiva. Chrome reale: Dashboard, Login e MyGroups
  montati con i bundle di produzione originali e dati isolati; zero errori JS al
  montaggio. In MyGroups verificati spinner locale, barra nativa unica e rilascio.
  Accesso HTTP reale a Tester /dashboard come ospite: redirect login e rendering
  riusciti, senza errori JS. Non è un login autenticato né un test del backend.
- Rafforzate le direttive permanenti: compilazione necessaria ma non sufficiente,
  controllo mirato di esecuzione e console prima di attestare il funzionamento.
  Nessun dato, account, credenziale o configurazione HOST modificato.

### MyBusy — coordinamento Core delle operazioni — 2026-12-07

- MyBusy/useMyBusy 0.1.0: registro reattivo volatile, operazioni concorrenti,
  scope/action, chiusura idempotente, normal/blocking/silent, esiti distinti e recenti
  limitati. Eventi MyEvents senza payload HTTP; cleanup/reset identità/HMR.
- Adapter Axios idempotente per client registrati, incluse istanze derivate dei
  servizi; dispatch nativo e interceptor HOST preservati. Nessun patch di fetch
  o axios.create, nessun retry; sequenze logiche con metadata espliciti.
- Unico renderer progress nativo Inertia con ownership esplicita e ripristino dei
  metodi pubblici. Ritardo 150 ms, minimo 250 ms, prolungamento 5 s; percentuali
  misurate, altrimenti barra indeterminata, token esistenti e reduced motion.
- MyLayout 1.9.0, MyButton 1.3.0, MyLogin 1.4.0, MyGroups 0.6.0/explorer 0.4.0 e
  actionCatalog 0.4.0: feedback locale e catalogo condiviso, blocco per area,
  conferme/modali e stati di salvataggio preservati. Login 0.3.0/createMyAuth 0.6.0:
  login-CSRF-retry e logout correlati; MySession 1.4.0 con polling silent.
- useMyInertia/bridge 0.2.0, MyConfig JS 0.3.0, MyForm/MyFileUploader 1.1.0,
  CSS MyTheme 0.4.0: integrazione progressiva senza nuovi singleton concorrenti.
- Modulo busy opt-in, config 0.16.0/catalogo 0.15.0/HostIntegrator 0.3.0 e stub entry
  0.2.0; file HOST personalizzati preservati con i meccanismi esistenti. Tester
  attivato nel bootstrap, senza dati o migration. API in BUSY_API.md.
- Fixture tecniche essenziali e build positive; collaudo visivo, focus/modali e
  navigazione reale Da collaudare. Nessuna pubblicazione o modifica HOST reali.

### Coerenza delle protezioni account privilegiati — 2026-12-07

- UsersService 0.5.1 / AccountLifecycle 0.3.3: eliminato il vincolo di sostituto
  non-bootstrap con prove recenti per ogni operazione bootstrap; stessa continuità
  degli altri account. Disattivazione ultimo ADMIN consentita quando rimane un
  DEVELOPER utilizzabile; self-delete ora esplicitamente vietato come self-disable.
- Prove informative e verifiche di transizione LDAP preservate; metadata riletti
  nelle scritture, nessuna rimozione dei lock/CAS/consensi.
- BootstrapSection 0.2.2 e AdministrationController 0.2.1: disponibilità per account,
  senza blocco globale canRetire; nessuna modifica estetica.
- GroupsException 0.2.1, GroupWorkspace 0.4.1, GroupsController 0.3.2,
  UsersController 0.1.2: rimedi adattati a ADMIN/DEVELOPER, con configurazioni HOST
  precise per eliminazione e controlli dei riferimenti; nessuna auto-abilitazione.
- EloquentUserAdministration 0.4.1: rifiuto riferimenti applicativi tipizzato,
  quantità quando nota e nessun dettaglio privato dei collegamenti nel JSON.
- Verifiche essenziali isolate incluse due richieste concorrenti positive;
  produzione frontend Tester compilata. Nessuna migration o modifica di dati reali.
  Grafica MyGroups approvata; nuove correzioni funzionali Da collaudare.

### Rifiniture MyGroups: spiegare e prevenire — 2026-12-07

- GroupsException 0.2.0: codici preservati, messaggi contestuali, parametri pubblici
  filtrati e indicazioni risolutive. GroupsService 0.5.1, GroupsController 0.3.1,
  UsersController 0.1.1 e GroupHttpErrors 0.1.2 condividono la presentazione sicura.
- UsersService 0.5.0: disattivazione del proprio account rifiutata esplicitamente;
  protezioni bootstrap/ultimo DEVELOPER mantenute. AccountLifecycle 0.3.2 permette
  la medesima verifica preventiva senza lock; GroupWorkspace 0.4.0 proietta
  disponibilità e motivazioni per stato, eliminazione e rimozione appartenenze.
- useGroupsExplorer 0.3.0: azioni e DnD coerenti con le disponibilità note, messaggi
  backend senza ricostruzioni arbitrarie; operazione già applicata distinta da
  salvataggio, esito incerto e refresh fallito.
- actionCatalog 0.3.0 / MyQuickHelp 0.2.0: icone reali, modalità alternative
  raggruppate; menu contestuale e Ctrl+trascinamento prioritari. Preferenze conservate.
- MyTree 0.3.1: selezione più evidente, marker 4px e semibold; destinazione vietata
  distinta. Nessun nuovo token: contrasto del testo sulla miscela selezionata
  verificato sui 20 temi, minimo 6,18:1. Struttura MyGroups/MyQuickHelp approvata;
  nuove rifiniture Da collaudare. Nessuna migration o modifica di dati reali.
- Consolidati principi permanenti in UX_GUIDELINES e direttive agenti private.

### MyQuickHelp e assistenza contestuale — 2026-12-07

- MyQuickHelp 0.1.0, generico: microguida da catalogo, tastiera/mouse/touch,
  espansione con un clic, ancoraggio nel pannello e preferenza personale MyDataApp.
- actionCatalog 0.2.0: hints e metadati dichiarativi, azioni disponibili soltanto;
  nessuna seconda lista di shortcut o comandi nella vista.
- MyGroups 0.5.0 / explorer 0.2.0: prima integrazione, suggerimenti da selezione e
  capacità, footer separato dalle informazioni scorrevoli. Incolla coerente con
  destinazione e modifica utenti solo dopo la scheda autorizzata; stop scritture
  dopo 401/403 fino a rilettura, nessun bypass frontend o modifica backend.
- Principio permanente in AGENTS e UX_GUIDELINES, API/inventari aggiornati.
  Nessun token, dipendenza, store o schema nuovo; persistenza solo MyDataApp.
  Verifiche mirate e build produzione tramite Tester; accettazione Da collaudare.

### Cura dei dettagli e MySplit amministrativo — 2026-12-07

- MyAdministration 0.4.0: split esterno nativo per tutte le sezioni, ripristino
  larghezza dopo compressione, preferenza MyDataApp per utente salvata a resize-end.
- MyGroups 0.4.0: rapporti operativi distinti per asse, minimi mobile corretti;
  explorer 0.1.2, MyTree 0.3.0/treeModel 0.2.0 con guide e contatori comprensibili.
- CSS 0.3.1, MyButton 1.2.3, MyBadge 1.2.2, MyToolbar 1.1.2, MyContextMenu 0.2.1:
  baseline/cascata Font Awesome normalizzate, icone nude e centratura condivisa.
- MySplit 0.3.1: linea 1px semantica con bersaglio ampio, hover/focus preservati.
  Token, solver, API pubbliche e sicurezza invariati. Nessun colore rigido nuovo.
- Chrome su fixture isolata: screenshot chiaro/scuro/mobile, pointer/keyboard,
  salvataggio differito e collapse/restore positivi; limiti dettagliati in GROUPS_API.md.
  Accettazione dell’utente ancora Da collaudare; nessuna modifica dati o pubblicazione.

### Perfezionamento estetico autorizzato — 2026-12-07

- Catalogo/CSS/ThemeCatalog 0.3.0: sei token nuovi, tre coppie primary/folder/developer
  surface/foreground nei 20 temi; 57 token precedenti identici, fallback HOST additivi.
  Nuove coppie >=7:1; semantica e rapporti in THEME_API.
- MyGroups 0.3.1, MyTree/MyContextMenu 0.2.0, explorer 0.1.1: selezione attenuata,
  icone semantiche, toolbar ghost, azioni disabilitate neutre, scheda compatta,
  MySplit con spazio misurato e scorrimenti indipendenti. MyThemeSelector 0.1.2.
- GroupWorkspace 0.2.0: sole booleane presentazionali ADMIN/DEVELOPER nelle pagine
  autorizzate, nessun cambiamento alle regole o alle scritture del motore.
- MyAdministration 0.3.0: menu comprimibile con preferenza MyDataApp per utente,
  header/identità/badge/breadcrumb, avviso bootstrap compatto ed aiuto contestuale.
- Verifiche isolate e contrasti statici positivi, produzione tramite Tester;
  accettazione estetica e collaudo visivo nel browser ancora affidati all’utente.
  Nessuna migration, dipendenza nuova, modifica dati o pubblicazione.

### Perfezionamento estetico: direttive e proposta MyTheme — 2026-12-07

- Registrato in UX_GUIDELINES lo standard di semantica cromatica, densità,
  qualità estetica funzionale e accessibilità dell’amministrazione condivisa.
- Analizzato il catalogo dei 20 temi: proposta di tre coppie semantiche per selezione
  attenuata, cartelle e DEVELOPER in THEME_API, in attesa di autorizzazione.
  Nessun token, componente o comportamento runtime modificato in questa fase.

### Direttive di evoluzione intelligente — 2026-12-07

- Consolidati AGENTS del workspace, Package e Tester e UX_GUIDELINES: proposta
  e autorizzazione preventiva per nuovi componenti generici o evoluzioni sostanziali;
  riutilizzo senza forzature, nessuna duplicazione o specializzazione superflua.
- Obiettivi simultanei di funzionalità, risorse, modularità, manutenibilità, sicurezza
  e usabilità per ogni profilo, incluso MyDeveloper. Nessuna modifica al runtime.
- Procedura di avviso per ogni attesa di intervento consolidata nelle direttive
  globali Codex, esterne alla distribuzione del framework.

### MyGroups: esploratore contestuale e contatori SQLite — 2026-12-07

- MyGroups 0.3.0: toolbar a icone, albero misto gruppi/utenti con MySplit, schede
  descrittive e modali; creazione dal solo nome, dettagli tecnici compressi, ricerca
  utenti sul backend, pagine lazy, tastiera, menu touch e DnD con Ctrl per copia.
- MyTree, MyContextMenu, actionCatalog, treeModel e useGroupsExplorer 0.1.0:
  interazioni condivise, richieste seriali e clipboard solo RAM; nessun singleton Core nuovo.
- GroupsService 0.5.0: trasferimenti e associazioni multiple atomici, duplicazione
  della sola struttura, slug/Enum automatici, UUID/Enum conservati in rinomina/spostamento.
- GroupWorkspace/GroupHttpErrors 0.1.0; controller/rotte 0.3.0, adapter ricerca 0.3.0,
  provider gruppi 0.2.0: conteggi/DTO sicuri, paginazione e diagnostica senza SQL nel JSON.
- UsersService/adapter 0.4.0: creazione nel gruppo con rollback unico; contratto
  DeletesUsers 0.1.0 opzionale. Eliminazione disabilitata senza consenso e verifica HOST.
- SqliteDatabaseStore 0.1.0, provider 0.17.0: driver cache opt-in che acquisisce il
  lock di scrittura prima della lettura del contatore Laravel. Il log del caso Tester
  individua RateLimiter/DatabaseStore, non una invalidazione MyConfig dentro la transazione.
  Tester cache 0.1.0 adotta il driver mantenendo tabelle, TTL, contatori e throttle.
- Configurazione 0.15.0 e DependencyCatalog 0.14.0; nessuna migration o dipendenza nuova.
  Esiti di salvataggio e refresh distinti, scritture bloccate quando l’esito è incerto.
- Standard permanente in AGENTS e UX_GUIDELINES; API/inventari/backlog aggiornati.
  Fixture isolate backend/client e contatori SQLite concorrenti positive; build produzione
  Tester positiva. Compilazione e accettazione visuale sono distinte.
  Nuovo flusso **Da collaudare**, nessuna pubblicazione o modifica agli HOST reali.

### MyAuth/MyLogin: username, email o entrambi — 2026-12-07

- MyConfig Auth 0.4.0: auth.login_identifier=email|username|both, default both,
  solo DEVELOPER nella sezione Autenticazione, disponibile anche senza Fortify gestito.
- LoginIdentifiers/lookup/contratto/errore 0.1.0: identità selezionata prima della
  password; collisioni e duplicati rifiutati, LOCAL non ripiega su LDAP. Niente lookup name.
- MyLogin 1.3.0: campo unico, label/placeholder/HTML dinamici; both non impone email,
  email non troncate. Stub Login 0.2.0 e wrapper Tester adeguati.
- LaravelAuthenticator e resolver Fortify 0.3.0: ID selezionato univoco, timebox e
  provider Laravel; wire u/p, 2FA, remember, CSRF e sessioni conservati.
- LDAP verifier 0.2.0: attributi username/email, OR con escaping nativo e univocità
  prima del bind; filtri personalizzati richiedono email_filter esplicito coerente.
- MyUsers/adapter 0.3.0 e bootstrap 0.4.0: username reale univoco e controlli incrociati;
  guardie delle identità e dell’ultimo DEVELOPER anche nei cambi modalità.
- Migration username 0.1.0 pubblicabile separatamente, mai automatica negli HOST;
  eseguita solo in Tester dopo consenso e backup. ID 3/4 aggiornati tramite MyUsers,
  password/email/ID/appartenenze preservati. Default both, MyConfig ready, Doctor exit 0.
- Header, inventari e API aggiornati. Verifiche mirate e produzione frontend Tester
  positive; LDAP/TLS e ciclo Fortify completo da collaudare. Nessun nuovo rilascio.

### Centro Admin nativo, DEVELOPER permanente e deleghe ADMIN — 2026-12-07

- MyLayout 1.8.0: showAdmin=true/MyConfig, voce desktop/mobile da MyInertia/MyGroups,
  deduplica dei menu esistenti; nessuna voce applicativa o wrapper richiesto.
- Home.vue.stub 0.3.0 rimuove i link manuali; writer hash/backup/personalizzazioni
  invariato. Centro Admin a categorie, ricerca e schede disabilitate con motivo.
- GroupsService 0.4.0: DEVELOPER sempre ADMIN come prerogativa, UUID espliciti;
  rimosso switch dal catalogo, valori vecchi obsoleti conservati; ADMIN può essere vuoto.
- AdministrativePrivileges/AdminPrivileges 0.1.0: deleghe dal catalogo moduli in
  MyConfig, conferma/CAS/reset/audit. Protezioni backend su utenti privilegiati,
  gruppi di sistema, configurazioni strutturali e sorgenti; nessun Gate bypass HOST.
- AccountLifecycle/SetupCommand 0.3.0: ultimo DEVELOPER utilizzabile e bootstrap
  protetti; credenziali LOCAL esistenti via input nascosto, nessun privilegio automatico.
- ConfigCatalog/ConfigContext/MyConfigService 0.4.0, UsersService 0.3.0,
  AuthPolicy 0.2.2, IdentityOrigins e MailController 0.2.1; catalogo/provider/diagnostica e inventari aggiornati.
- Tester: profilo amministrativo, wrapper e migration pubblicati; account/password
  da procedura ufficiale. Schema e attivazioni completati con consenso e backup: configured,
  Doctor exit 0, dati conservati; bootstrap e collaudo manuale restano da eseguire.
- Verifiche essenziali isolate e produzione frontend Tester positive; flussi nuovi
  Da collaudare. Beta pubblica e applicativi reali invariati; nessuna pubblicazione.

### MyInertia: orchestrazione e contesto condiviso — 2026-12-07

- Nuove unità 0.1.0: ContextRegistry/ModuleContext, facade MyInertia, Inspector,
  adapter HTTP/CLI, useMyInertia/bridge/proiezioni frontend, sezione lazy MyDeveloper
  e catalogo MyConfig diagnostico. Provider nello stesso catalogo dei moduli.
- ShareInertiaData 0.7.0 delega al catalogo, conserva shared HOST e ripristina il
  factory dopo risposta. Chiavi native esistenti uniche fonti; myvueContext solo
  metadata. ALWAYS/LAZY/OPTIONAL/DEFERRED/ONCE nativi, graph e collisioni validati.
- createMyAuth 0.4.1 e MyLayout 1.7.1 condividono un solo observer MyConfig/identità;
  useMyGroups/Navigation/useNavigation 0.1.1 proiettano le stesse props. MyConfig
  0.2.1 protegge risposte amministrative tardive; MySession 1.3.1 invalida polling
  vecchi e mantiene l’owner, senza avvii guest o secondi timer.
- History nativa e stamp d’identità, revalidation SDK, tombstone nei partial per
  dati personali non richiesti/negati. Snapshot pubblici non duplicati, temporanei
  e preview invalidati al cambio identità/prerogative. LOCAL/LDAP/2FA invariati.
- Diagnostica DEVELOPER solo metadata, misure naturali campionate con durata/cap,
  risultati temporanei nella stessa sessione/identità. Nessun provider lanciato
  dall’Inspector, nessuna query attribuita arbitrariamente, nessun payload nei log.
- Provider 0.14.0, configurazioni 0.12.0, DependencyCatalog 0.11.0, adapter MyDeveloper
  0.1.3; comando myvue:inertia. API INERTIA_API.md, inventari/roadmap/backlog allineati.
- Verifiche essenziali native Inertia/Vue e compilazione produzione Tester positive;
  funzionale Da collaudare. Nessuna installazione/migration, modifica HOST o nuova
  pubblicazione. Beta pubblica immutata; prossimo: componenti grafici e MyTheme.

### MyPages/MyMenu e layout nativi — 2026-12-06

- Nuove unità 0.1.0: NativeSources/NavigationWorkspace, adapter HTTP/CLI, parser
  Babel/compiler Vue, cataloghi frontend, useMyPages/useMyMenu, MyMenu/MenuBranch,
  editor MyDeveloper e definizione MyConfig pages.default_layout.
- Sorgenti HOST JS/TS unici; cataloghi distinti pagine/menu/layout, filtro ricorsivo
  comune, visibilità combinata, gruppi/enum, breadcrumb e menu multipli. Nessuna tabella,
  interprete PHP/JS arbitrario, page builder o router alternativo.
- MyLayout 1.7.0: menu/sidebarMenu/userMenu opzionali, desktop/mobile ricorsivi;
  ramo storico vociDiMenu e MyPages.vue 2.1.1 conservati. Layout espliciti/persistenti
  HOST preservati; configurazione resolver e acquisizioni sempre opt-in.
- RouteSource/RouteCatalog/RouteWorkspace, MyRoutes.vue e RouteTree 0.2.0: Route::inertia
  nativo, piani coordinati PHP/Vue/JS/TS e riuso dell’albero. Stesso writer, firma,
  digest, backup, lock/CAS, journal e rollback; produzione/FPM non scrivono sorgenti.
- Wizard: crea/riusa/rinvia componenti, rotte, controller e menu; action Inertia solo
  nello specifico piano coordinato, generatori MyRoutes generici ancora 501.
  Protezione accesso reale esplicitamente selezionabile senza rimuovere middleware HOST.
- Provider 0.13.0, configurazioni 0.11.0, DependencyCatalog 0.10.0, adapter MyDeveloper
  0.1.2 e ShareInertiaData 0.6.0: sezioni automatiche e solo contesto corrente minimale.
- Verifiche essenziali isolate su AST, visibilità, 150 livelli, layout, generazione,
  ripristino/rollback, concorrenza e dinieghi. Build produzione Tester; funzionale
  Da collaudare. Nessuna modifica/attivazione HOST, migration o installazione.
- API PAGES_API.md/MENU_API.md, inventari, roadmap e backlog aggiornati. Prossimo:
  consolidamento Inertia/contesto condiviso. Beta pubblica e tag immutati.

### MyRoutes nativo e MyDeveloper — 2026-12-06

- Nuove unità MyRoutes 0.1.0: RouteSource (AST nikic/php-parser 5 opzionale),
  RouteCatalog, RouteWorkspace, ControllerSource, RoutesController, RoutesCommand,
  rotte HTTP, MyRoutes.vue e RouteTree.vue. PHP Laravel unica autorità, nessuna tabella.
- Censimento runtime/statico, classificazioni, gruppi e resource nativi, acquisizione
  esplicita, editor MySplit/DnD e alternative a pulsanti, cataloghi controller/middleware,
  MyGroups/enum, Inspector senza dispatch e generatori Laravel con azioni 501.
- CLI myvue:routes list/scan/inspect/export/import/preview/validate/apply/restore:
  anteprime strutturate, digest/HMAC, DEVELOPER, consenso HOST, ambiente di sviluppo,
  lock, CAS, backup, journal e rollback. FPM non scrive sorgenti; produzione sola lettura.
- Provider 0.12.0, configurazione/catalogo dipendenze 0.10.0, DependencyCatalog 0.9.0;
  AdministrationController e MyAdministration.vue 0.1.1: sezione lazy dal catalogo
  unico `/myvue/developer/routes`. Nessuna attivazione o modifica agli HOST reali.
- Verifiche essenziali in fixture temporanea positive: AST/Router nativo, preservazione
  byte/rollback, Inspector 200/404/405, piani alterati/obsoleti, lock, traversal/symlink,
  dinieghi e generatori. Compilazione produzione Tester registrata in ROUTES_API.md.
  Funzionale **Da collaudare**; costrutti dinamici e ordine non dimostrabile protetti.
- API e procedura manuale in ROUTES_API.md; inventario/roadmap/backlog allineati.
  Nessuna installazione, migration, commit o pubblicazione. Beta pubblica immutata.

### MyAuth: precedenza LOCAL trasparente — 2026-12-06

- Rimossa la sintassi speciale non approvata da autenticazione, interfaccia,
  configurazione e documentazione. L’utente inserisce soltanto username/password.
- AuthPolicy/ResolveIdentity/ManagedAuthServiceProvider 0.2.1: normalizzazione
  Fortify prima della scelta, ricerca LOCAL indipendente da password/stato/ruoli,
  ID candidato fissato nella richiesta e nessun fallback. Un LOCAL disabilitato,
  ordinario o con password errata non può far partire un tentativo LDAP.
- Nuovi LocalIdentityLookup ed EloquentLocalIdentityLookup 0.1.0: identità registrate
  visibili anche con soft delete, collisioni rifiutate; scope HOST custom richiedono
  adapter esplicito invece di cancellare vincoli tenant. IdentityOrigins 0.2.0
  espone registeredOrigin senza consultare la directory o inferire per assenza.
- Config 0.9.0, AuthReadiness/EloquentUserAdministration/AccountLifecycle/
  SetupCommand/MyUsers/BootstrapSection 0.2.1, definizioni Auth 0.3.1: eliminati
  parametro/DTO/hint obsoleti; messaggi login generici. Nessun selettore aggiunto.
- Conservate origini, separazione credenziali/privilegi, bootstrap, ultime identità
  utilizzabili, 2FA, broker LOCAL, remember e revoche sessione/MySession.
- Verifiche mirate SQLite/sessione in memoria con directory simulata: LOCAL valido,
  errato, disabilitato, ordinario, omonimo LDAP e normalizzazione; soft delete,
  scope/duplicati e parametri client; nessuna chiamata LDAP sui rifiuti LOCAL.
  Conservati controlli su revoche, challenge e ultime prerogative. Build produzione
  Tester positiva senza avvisi; collaudo Fortify/TOTP/LDAP reali ancora da effettuare.
- API, direttive, inventari e roadmap aggiornati. Nessuna nuova migration o
  dipendenza, modifica HOST/HOST pilota/Sandbox/Legacy/vendor o sorgenti Tester.
  Nessun commit/tag/pubblicazione; beta pubblica 1.2.0-beta.1 intatta, target 1.2.0.

### Decisione definitiva: amministratori LOCAL in LDAP — 2026-12-06

- MyAuth gestito 0.2.0: provider generale distinto dall’origine immutabile LOCAL/
  LDAP. Unico MyLogin; la prima selezione esplicita proposta per LOCAL è stata sostituita
  dalla precedenza backend trasparente registrata sopra. Nessun fallback e collisioni negate.
- IdentityOrigins/ManagedUserProvider/EnsureIdentityAccess 0.1.0: registro locale o
  contratto HOST autorevole, sessioni e remember rivalidati; perdita delle prerogative
  revoca il LOCAL in LDAP. Ordinary LOCAL negati, anche con password corretta.
- Migration incrementale 000004 per auth_origin, senza alterare migration precedenti:
  solo bootstrap già certi ricevono LOCAL; altri utenti richiedono adozione esplicita.
  MyUsers e provisioning verificato registrano origini senza collegare email/nome.
- AuthPolicy/ResolveIdentity/ConfigureAuthRequest/ManagedAuthServiceProvider/
  AuthReadiness/CreateLocalUser/MyAuthPage 0.2.0, RequireFeature 0.3.0: funzioni LOCAL
  indipendenti dal provider generale; pipeline 2FA scelta per identità, challenge
  revocabili e fattori esistenti conservati. CompleteLocalPasswordReset 0.1.0 delega
  anche la rotazione finale remember nativa sotto guardia MyGroups.
- AccountLifecycle/SetupCommand/MyUsers/UsersService/EloquentUserAdministration/
  BootstrapSection 0.2.0: LOCAL creabili e gestibili anche in LDAP, nessun gruppo
  automatico; bootstrap utilizzabile e ritiro consigliato, non richiesto per LDAP.
  Nuova azione console myvue:setup origin; password robuste e 2FA raccomandate.
- GroupsService/UserObserver 0.3.0: protezione delle ultime identità utilizzabili
  di entrambe le origini; auth.mode e auth.local_admin_enabled strutturali protetti.
  MyConfigService 0.3.1 corregge le chiavi strutturali rifiutate e invalida le snapshot
  anche dopo rollback. ConfigRepository 0.1.1 evita letture/scritture di cache
  condivisa durante le verifiche di policy non ancora confermate.
- Auth.json 0.3.0 con auth.local_admin_enabled=true; config 0.8.0, catalogo moduli
  0.9.0, provider 0.11.0 e DependencyCatalog 0.8.0: migration/prerequisiti e pagine
  coerenti. Nuovo catalogo da attivare esplicitamente negli archivi precedenti.
- Verifiche essenziali positive in SQLite/sessione Laravel in memoria con directory
  simulata: selezione provider, collisioni, origini, manutenzione LOCAL offline senza accessi
  LDAP, revoche sessione/remember/challenge, broker e ultime prerogative. Build
  produzione Tester positiva senza avvisi incluse MyAuthPage e sezioni lazy.
- DiagnosticsService 0.9.1 distingue SMTP assente per recupero opzionale da errori
  bloccanti dell’autenticazione. Le capacità UI mostrano reset/verifica email solo
  quando la posta è configurata, senza ridurre l’obbligo di verifica email scelto.
- API, direttive, inventari, roadmap/backlog aggiornati: la coesistenza è attuata,
  non rinviata. Fortify end-to-end/TOTP/SMTP/LDAP reali e concorrenza Da collaudare.
  Nessuna installazione/migration HOST o modifica di HOST pilota, Legacy, Sandbox,
  vendor o sorgenti/configurazioni Tester. Nessun commit/tag/push/pubblicazione;
  beta pubblica 1.2.0-beta.1 intatta, target stabile 1.2.0.

### MyUsers, bootstrap e dashboard modulari — 2026-12-06

- Nuovi MyUsers/Administration 0.1.0: adapter utenti HOST, elenco/ricerca/filtri/
  ordinamento/paginazione, LOCAL senza gruppi automatici, stato, broker/notifiche
  nativi, sola visibilità dello stato email/2FA; nessuna gestione password LDAP.
- Una migration opt-in per il ciclo account: bootstrap, disattivazione applicativa
  senza colonne User imposte e prove recenti di login/accesso. Nessuna migration,
  identità o privilegio applicato a un HOST durante lo sviluppo.
- GroupsService/EloquentGroupUsers/UserObserver 0.2.0: lock condiviso per utenti,
  ultime identità autenticabili, protezione dei fattori, provenienza model/connessione
  e recupero console esplicito. RequireFeature 0.2.0 preserva i flussi nativi 2FA.
- MyConfigService/ConfigContext/ConfigCatalog 0.3.0: metadati consultazione/scrittura/
  dashboard/responsabilità/moduli/efficacia nel catalogo unico; parametri strutturali
  solo DEVELOPER, controllo anche su batch misti/reset/import e proiezioni filtrate.
  Nuovo fingerprint: attivazione esplicita negli archivi precedenti.
- Catalogo dipendenze 0.8.0 con sezioni dichiarate dai moduli, API di registrazione
  HOST e nessuna scansione runtime. MyAdministration 0.1.0 condiviso da MyAdmin e
  MyDeveloper: MyLayout, navigazione/ricerca autorizzata, sezioni lazy e contesto
  Inertia della sola pagina; ShareInertiaData 0.5.0 aggiunge solo link autorizzati.
- myvue:setup 0.1.0: guida prepare/configure/accounts/ldap-check/recover, profilo
  nativo additivo, password nascoste/confermate, nessuna credenziale nei checkpoint.
  Bootstrap transazionale e non ripetibile; LDAP senza fallback LOCAL permanente,
  prove preventive del mapping e successive visite reali prima del ritiro iniziali.
- Provider 0.10.0, config 0.7.0, DependencyCatalog 0.7.0, DiagnosticsService 0.9.0,
  ConfigurationService/HostIntegrator 0.2.0, InstallerService 0.8.0 e flusso condiviso
  install/update 0.6.1: prerequisiti, pagine pubblicabili, protezioni e rivalutazione
  post-migration estesa ai moduli del catalogo. Home.stub 0.2.0 aggiornabile con hash.
- ADMINISTRATION_API, inventari/stati, roadmap/backlog e direttive aggiornati.
  Verifiche essenziali SQLite in memoria positive: collisioni/idempotenza bootstrap,
  hashing nativo, ultime identità, dinieghi/escalation, prove di accesso, DTO, catalogo
  e middleware. Build produzione Tester positiva senza avvisi, incluse sezioni lazy.
  Corretto un errore di chiusura option nel nuovo MyUsers emerso nel primo build.
- Tutti i flussi nuovi Da collaudare: LDAP/SMTP/Fortify reali, browser, adapter HOST,
  driver SQL e concorrenza. Nessun test massivo o installazione; HOST pilota, Legacy,
  Sandbox e sorgenti/configurazioni Tester invariati. Nessun commit/tag/pubblicazione;
  beta pubblica 1.2.0-beta.1 intatta, target 1.2.0. Prossimo macro-obiettivo MyRoutes,
  poi integrazione MyPages/MyMenu: non anticipati.

### MyGroups — implementazione iniziale 2026-12-06

- Nuovo modulo MyGroups 0.1.0: gruppi gerarchici senza ereditarietà, appartenenze
  multiple esplicite, UUID portabili e simboli; nessun ruolo/permesso separato.
  ADMIN/DEVELOPER con UUID riservati immutabili, senza figli o privilegi automatici.
- Migration opt-in per myvue_groups/group_user/state: FK HOST restrittive, PK
  compatibile e scope generato per unicità degli slug anche alla radice. Terza
  tabella solo tecnica per lock/revisione; collisioni e conversioni HOST rifiutate.
- Motore transazionale con CAS, protezione ultimi ADMIN/DEVELOPER abilitati,
  account privilegiati anche disabilitati, guardia Eloquent e adapter HOST.
  UserProvider nativo decorato per rehash/token; MyAuth ResetPassword 0.2.0 integra
  i flussi già verificati nativamente senza attribuire gruppi a utenti LOCAL/LDAP.
- MyConfig: definizione Groups 0.1.0, switch developer_inherits_admin=true solo
  DEVELOPER, controllo ripetuto nel CAS per set/reset/import/CLI e chiavi HOST
  riservate. MyConfigService/ConfigContext 0.2.0; motore e storage MyConfig unici.
- Gate/middleware Laravel, ShareInertiaData 0.4.0 e useMyGroups 0.1.0: solo UUID
  espliciti e prerogative correnti nel contesto, cache per richiesta e nessun albero
  o elenco utenti distribuito globalmente. Provider 0.9.0, config 0.6.0.
- MyGroups.vue/stub HOST 0.1.0: MySplit, albero piatto, ricerca, utenti paginati,
  pulsanti/drag-and-drop, proprietà/enum, policy, conferme e import/export solo
  strutturale con anteprima. Catalogo frontend MyConfig 0.4.0, MyTheme semantico.
- EnumGenerator 0.1.0: PHP/JS/TS nativi deterministici, anteprima/check, hash,
  backup, journal/ripresa/ripristino; solo CLI di sviluppo con consenso e DEVELOPER,
  mai scritture sorgenti PHP-FPM. Comandi myvue:groups e myvue:groups-enums 0.1.0.
- Catalogo dipendenze 0.7.0 / DependencyCatalog 0.6.0 / DiagnosticsService 0.8.0:
  modulo groups opt-in, migration separata, prerequisiti/UUID/privilegi/enum in
  status/doctor. Nessuna installazione di librerie o alterazione HOST eseguita.
- GROUPS_API, inventari/stati, roadmap/backlog e direttive aggiornati. Fixture
  SQLite in memoria e sorgenti temporanei: invarianti, rollback, autorizzazioni,
  import idempotente e protezione/ripristino enum verificati; nessuna migration HOST.
  Build produzione Tester positiva per MyGroups/useMyGroups/catalogo condiviso.
  Tutte le nuove funzionalità **Da collaudare** su HOST reali e driver diversi.
- HOST pilota, Legacy, Sandbox e sorgenti/configurazioni applicative Tester invariati.
  Nessun commit, tag, push o pubblicazione; beta 1.2.0-beta.1 immutata, target 1.2.0.
  Prossimo macro-obiettivo: account bootstrap, installazione guidata, MyAdmin/MyDeveloper.


### Chiusura implementazione iniziale MyAuth/MyMail — 2026-12-06

- Su conferma utente considerato concluso il perimetro iniziale, senza promuovere
  i flussi funzionali a Collaudato. Build produzione tramite Tester ripetuta su
  richiesta: positiva senza errori/avvisi, incluse MyAuthPage/MyMail con alias
  Composer e output temporaneo isolato poi rimosso; nessuna correzione necessaria.
- Verifica SMTP mirata: lock/installato Tester Mailer e Mime v7.4.24, runtime
  Composer Mailer coerente e API require_tls presente. Vincolo catalogo
  ^7.4.24 || ^8.1.12 conforme alle soglie correttive dei due avvisi TLS segnalati;
  nessun aggiornamento dipendenze né prova di consegna/TLS remoto eseguiti.
- Backlog, API, roadmap e registro aggiornati con i residui LOCAL/2FA, LDAP,
  provisioning e SMTP. MyGroups richiede discussione architetturale preventiva,
  implementazione non avviata. Nessuna modifica HOST pilota, migration, suite,
  commit, tag o pubblicazione. Versioni sorgenti e target 1.2.0-beta.1/1.2.0 invariati.


### Verifica frontend MyAuth/MyMail e direttive operative — 2026-12-06

- Compilazione di produzione positiva con npm run build di Tester, includendo
  MyAuthPage/MyMail mediante un ingresso temporaneo e l’alias Composer esistente.
  App/CSS e componenti compilati nello stesso blocco; output di verifica isolato
  e rimosso. Nessuna modifica a sorgenti applicativi o configurazioni HOST.
- Primo tentativo aggiuntivo non valido per risoluzione Axios dal percorso fisico
  Package; corretta la sola configurazione temporanea usando l’alias symlink HOST.
  Nessun difetto Package corretto per compensare l’infrastruttura di verifica.
- AGENTS pertinenti allineati alla compilazione frontend di sviluppo per blocchi;
  nessun hook nel runtime o istruzione operativa aggiunta alla distribuzione.
- Aggiornati API/registro/roadmap: nuove funzioni ancora Da collaudare, LDAP/SMTP e
  flussi end-to-end non certificati. Nessun incremento delle versioni dei sorgenti:
  questa ripresa comprende verifica e documentazione, senza modifiche funzionali.


### MyAuth LOCAL/LDAP e MyMail — 2026-12-06

- MyAuth/useMyAuth 1.5.0, createMyAuth 0.4.0 e trasporto login 0.2.0: capacità
  Inertia, challenge 2FA distinto dal successo e completamento con lock comune;
  recupero CSRF provato conservato, nessun replay del challenge.
- MyLogin 1.2.0, MyAuthPage 0.1.0 e stub Auth 0.1.0: login unico LOCAL/LDAP,
  remember e flussi account nativi, nessun segreto nello storage/negli eventi.
- Backend Managed 0.1.0: Fortify opzionale con ownership HOST esplicita, policy
  MyConfig, password broker LOCAL isolato da LDAP, rotte/cache native, schema/trait
  HOST 2FA verificati e protezione degli input riservati dal flash.
- LDAP: verifica protetta con LdapCoreService esistente; resolver e provisioning
  HOST separatamente opt-in, ID stabile, rilettura mapping, nessuna fusione per
  email/username, password salvata o assegnazione automatica di privilegi.
- MyMail PHP/CLI/Vue 0.1.0: SMTP Laravel privato, check sanitizzato senza rete,
  invio di prova confermato/Gate/rate limit, TLS verificato e template pubblicabile;
  notifiche verifica/reset native, requisiti Symfony con correzioni TLS dichiarati.
- Provider 0.8.0, configurazione 0.5.0, catalogo dipendenze 0.6.0,
  DependencyCatalog 0.5.0 e DiagnosticsService 0.7.0: moduli opzionali e preflight,
  nessuna dipendenza obbligatoria aggiunta alla base o installazione eseguita.
- AuthenticatedSessionController/ShareInertiaData 0.3.0, LoginCsrfProtection 0.2.0;
  definizioni Auth 0.2.0/Mail 0.1.0 e catalog.js 0.3.0. MyConfig.vue 0.3.0 e stub
  Config 0.2.0: pannello Mail autorizzato, titoli/tooltip/esempi; motore CAS invariato.
- API in AUTH_MAIL_API.md, inventari/stati, roadmap/backlog e direttive allineati.
  Sintassi/parsing e simulazioni essenziali isolate positivi; nuove funzioni
  **Da collaudare**. Nessuna modifica ad applicativi reali, Tester, Legacy o Sandbox;
  nessuna migration, installazione, build, commit, tag o pubblicazione.

### Distribuzione e primo utilizzo acquisiti — conferma utente 2026-12-06

- Prima beta v1.2.0-beta.1 pubblicata su GitHub e indicizzata da Packagist,
  aggiornamento automatico attivo; commit pubblico 1249804, storia privata separata.
  Il tag rimane immutato; le aggiunte precedenti sono successive e Unreleased.
- Prima integrazione reale HOST pilota dichiarata conclusa dall’utente: distribuzione
  pubblica, config/inertia/session/layout/theme e area dedicata; Fortify/utenti/
  gruppi/pagine/rotte/layout HOST preservati. Nessun privilegio automatico.
  Nuove verifiche non avviate; matrice funzionale residua nel BACKLOG.


### Preparazione distribuzione pubblica — 2026-12-06

- Licenza MIT predisposta in LICENSE e metadati Composer, senza versione fissa;
  keyword/readme/suggerimento Ziggy coerenti con il catalogo esistente. Nessun
  requisito compatibilità ampliato o dipendenza installata.
- README pubblico con manifesto, Native First, capacità attuali distinte dagli
  obiettivi futuri; INSTALLATION consolidato, SECURITY e attribuzione scaffold
  Laravel conservata con testo MIT. La precedente guida operativa dettagliata
  rimane nell’archivio privato; nessun registro di collaudo eliminato.
- ROADMAP/BACKLOG e direttive allineati: Package/NEW/EXISTING/LEGACY/dev acquisiti
  nel perimetro beta, futuri moduli solo pianificati, nessun vincolo automatico
  delle evoluzioni sulla stabile. MyGroups e pagine/rotte/menu da progettare insieme.
- Esclusioni difensive per Sandbox, manifest dev/snapshot, documenti interni e
  artefatti locali; baseline pubblica candidata separata, senza cronologia privata.
  Preparazione non equivale a commit, tag, repository remoto o pubblicazione.

### Note della prima beta 1.2.0-beta.1 — pubblicazione confermata dall’utente

Prima beta sperimentale: installer NEW/EXISTING, LEGACY A/B progressivo,
Development Mode RELEASE/DEVELOPMENT/SNAPSHOT, Core auth/sessioni/configurazioni,
MyLayout, MyTheme (20 temi) e componenti Vue. API e personalizzazioni HOST preservate.

Requisiti dichiarati: PHP ^8.3, Laravel ^13.0; frontend Vue ^3.4/Inertia ^3,
Tailwind ^4/Vite ^8 e Node ^20.19 o >=22.12. Nessuna compatibilità retroattiva
con altre major Laravel dedotta dalla sola presenza dei sorgenti.

Riscontri: cicli principali NEW/EXISTING manuali nei limiti del registro privato;
LEGACY e Development Mode verificati tecnicamente con fixture/simulazioni,
non su ogni HOST reale o remoto. Composer 2.9.x e ambienti di sviluppo per i cambi
modalità; HMR/Windows, build produzione, scadenza sessioni, tutti i temi e matrice
completa API amministrative restano da collaudare.

Wiki backend non disponibile. Documentazione esclusa dal profilo beta raccomandato
per rischio noto nell’aggiornamento allegati; DigitalSign non è verifica crittografica.
Isolamento MyTheme e rifiniture non bloccanti rinviati. Vedere README/SECURITY.
Nessun servizio MyUsers/MyGroups/MyRoutes/MyAdmin/MyDeveloper evoluto è incluso.

Le note diventano note di release solo dopo un tag/commit e pubblicazione autorizzati;
la parte seguente conserva la cronologia delle implementazioni e verifiche precedenti.

### Development Mode operativo — 2026-12-06

- ModeRuntime/ModeManager, ModeCommand e myvue:dev/release/snapshot 0.1.0:
  RELEASE/DEVELOPMENT/SNAPSHOT, protocollo in due passi e runner PHP autonomo fuori
  vendor, manifest Composer locali, verifica commit remoto/HEAD, symlink, backup,
  CAS, consenso con scadenza, journal/ripresa/restore e lock HOST/checkout condivisi.
- Composer 2.9.x mirato, risoluzione senza installazione e riepilogo prima del
  cambio vendor; script/plugin disattivati. Confronto dei manifest/lock HOST
  correnti con le baseline, conflitti sospesi senza perdita silenziosa.
- Provider 0.7.0, StatusCommand 0.5.0 e DiagnosticsService 0.6.0: registrazione
  comandi, modalità dichiarata/osservata, integrità e rischi di distribuzione.
  Transizioni consentite solo in local/development/testing; nessun deploy produzione.
- DEVELOPMENT_MODE aggiornato da progetto a API operativa, backlog evolutivo
  registrato senza implementazioni; LEGACY concluso per il perimetro beta,
  GitHub/Packagist prossimo macro-obiettivo. Target invariati.
- Template direttive HOST aggiornato alla disponibilità dei comandi; esclusioni
  operative tramite info/exclude o fallback .gitignore protetto da backup/CAS.
- Verifiche essenziali di sintassi/firme/protocollo con gestori simulati, incluso
  restore e blocco del runner diretto in produzione; nessuna
  installazione, migration, build, commit, tag o pubblicazione. Funzionale reale
  e compatibilità remota/HMR/Windows restano **Da collaudare**.

### LEGACY operativo e priorità beta — 2026-12-06

- LegacySourceInspector/LegacyAnalyzer 0.2.0: JSONC con commenti/virgole finali,
  alias @ automatico/manuale, overlay e ID gruppo stabili. Copie/versioni miste e
  personalizzazioni preservate; nessun sorgente privato distribuito.
- IntegrationCommand 0.6.0, install/update 0.5.0, InstallerService 0.7.0 e nuovo
  LegacyMigrationService 0.1.0: lotto B esplicito per gruppi COMPATIBLE, preparazione
  frontend/dipendenze dall’engine comune, lock/consensi/hash/backup/CAS/checkpoint,
  resume/restore e controllo dei singleton introdotti rispetto ai riferimenti residui.
  StatusCommand 0.4.0 mostra l’ultimo run. Nessuna conversione backend o DB implicita.
- Verifiche essenziali positive su fixture privata con sorgenti storici reali:
  interruzione/ripresa, idempotenza, ripristino protetto, personalizzazioni conservate,
  guardia Core e dry-run CLI. Nessuna installazione, migration o build eseguita.
  Runtime HOST reale, ogni componente/guasto e rollback gestori non certificati.
- API installer consolidate; roadmap per macro-obiettivi: LEGACY, Development Mode,
  GitHub/Packagist, beta, uso reale sul primo HOST EXISTING, correzioni, componenti/
  MyWiki/documentazione, stabile. Isolamento grafico MyTheme e rifiniture rinviati.
- Nessuna modifica ad applicativi, Legacy o Sandbox, né commit/tag/release/pubblicazioni.
  Prima beta 1.2.0-beta.1 e stabile 1.2.0 invariate.

### LEGACY lotto A — analisi e piano non modificante — 2026-12-06

- Lotto A autorizzato: IntegrationCommand 0.5.0, install/update 0.4.0 e
  InstallerService 0.6.0 espongono --scenario=legacy e legacyPlan, con uscita prima
  di stato, lock, consensi, gestori o scritture, anche senza --dry-run o con --yes.
- Nuovi LegacyAnalyzer/LegacySourceInspector 0.1.0: radici automatiche per nome/firme
  e manuali, alias letterali/espliciti, header e basi miste, import separati dagli
  esempi, grafo statico, classificazioni con evidenze/limiti, backend lessicale,
  dipendenze dal catalogo condiviso, gruppi Core e diff di token import.
- Indice legacy-signatures.json 0.1.0: 107 firme JS/Vue senza sorgenti privati,
  identificativi delle raccolte, valori o riferimenti istituzionali. Nessun adapter
  universale o singleton avviato; lotti B/C non implementati, Sandbox/Legacy non creato.
- API e procedura manuale in LEGACY_INSTALLER_API.md; aggiornata proposta, roadmap,
  inventario/stato componenti, INSTALLATION e MIGRATION. Novità **Da collaudare**;
  riscontri precedenti NEW/EXISTING conservati, isolamento grafico MyTheme rinviato.
- Controlli sintattici e puntuali in RAM/sola lettura; nessuna installazione,
  migration, build, campagna automatica, commit o tag. Target invariati.

### Consolidamento collaudi e proposta installer LEGACY — 2026-12-06

- Registrati i risultati manuali EXISTING: installazione additiva, sorgenti e funzioni
  HOST preservati, auth/login/logout/personalizzazioni, aggiunta /myvue, convivenza
  layout/sessione condivisa, protezione con MyAuth disattivato, MyConfig admin,
  diniego lettura pagina/API all’ordinario, persistenza/CLI-Web. Home 0.1.1 timer
  false→true→false e idempotenza install/update su 70 file senza differenze;
  revisione MyConfig 6 preservata.
- NEW: update Home riuscito, doctor exit 0/configured; timer dopo patch ancora aperto.
  Existing-Migration-Recheck da before-installer con SQLite proprio: migration nello
  stesso install, rivalutazione nuova app Laravel, config/theme sbloccati, migration
  HOST non autorizzate Pending, install/doctor exit 0/configured, dry-run UNCHANGED.
- Residui separati: post-migration update/NEW, migration fallita, produzione, wrapper
  personalizzati, API scrittura esaustive e messaggio post-migration obsoleto. Non
  promossi scadenza reale, temi esaustivi o backlog UX. Isolamento grafico MyTheme rinviato.
- Consolidati COLLAUDI, ROADMAP, COMPONENTS/STATUS, INSTALLATION e nota API Layout.
  Nuova LEGACY_INSTALLER_PROPOSAL.md basata su lettura dei sorgenti e inventari
  storici: 13 radici, varianti/alias/contratti, confini HOST/backend, mapping per
  hash e API, piano e consensi distinti, backup/journal/ripresa e collaudo futuro.
  Nessuna implementazione LEGACY prima dell’approvazione.
- Solo documentazione, versioni runtime invariate. Nessuna modifica applicativa,
  nuova campagna di test, migration, build, operazione Git o pubblicazione.
  Prima beta pubblica 1.2.0-beta.1 e stabile 1.2.0 invariate.

### Wrapper Home: ereditarietà del timer MyConfig — 2026-12-06

- Stub host/Home.vue 0.1.0 → 0.1.1: rimossa esclusivamente la prop
  showSessionTimeout=host.session, che imponeva true con modulo sessione attivo
  scavalcando layout.show_session_timeout=false. manageSession resta legato
  all’attivazione sessione; MyLayout.vue, MyConfig.js e useMyConfig.js invariati.
- Contratto e precedenze invariati: prop omessa eredita MyConfig, false valido,
  override espliciti/preferenze/temporanei ammessi restano prioritari.
- Aggiornamento wrapper tramite HostIntegrator/SafeFileWriter esistenti: hash,
  backup e protezione personalizzazioni HOST, senza nuove regole di sovrascrittura.
- Eseguiti myvue:update --dry-run --no-deps --no-build --no-interaction su New
  ed Existing: entrambi exit 0, unico MODIFY Home.vue, altri interventi UNCHANGED.
  Nessun piano applicato; aggiornamento effettivo e comportamento UI Da collaudare.
- Aggiornati INSTALLATION, LAYOUT_COMPONENTS_API, COMPONENTS, COMPONENTS_STATUS
  e registro Sandbox. Nessuna migration/installazione/build/Git; target invariati.

### Attivazione dopo migration contestualmente autorizzate — 2026-12-06

- Riscontro EXISTING: dipendenze e integrazione additiva riuscite; confronto
  before-installer senza modifiche inattese ai file HOST monitorati. Migration
  MyConfig Ran batch 2, storage OK; anomalia partial/exit 1 con config/theme bloccati.
- IntegrationCommand 0.4.1 → 0.4.2: dopo migration autorizzate riuscite, rivaluta
  prerequisiti e flag prima della diagnostica; sostituisce i blocchi provvisori,
  preservando fallimenti reali, lock, hash/CAS, backup e checkpoint. Nessuna migration
  implicita; fallimenti mantengono partial. Flusso comune NEW/EXISTING e install/update.
- InstallerService 0.5.2 → 0.5.3 e worker CLI interno 0.1.0: stesso pianificatore in
  una nuova applicazione Laravel, osservazioni/configurazione/schema aggiornati,
  restituzione limitata ai flag e prerequisiti, nessuna scrittura nel figlio.
- Personalizzazione dopo rivalutazione rinviata a un nuovo processo, evitando il
  MyConfig già risolto prima dello schema. Doctor conclusivo rimane in processo nuovo.
  WARNING MyTheme HOST bootstrap=no attesi, nessuna modifica automatica Blade/entry.
- Aggiornati API installer, inventario, stato componenti, roadmap e registro Sandbox;
  predisposta ripetizione manuale su copia CLI con database nuovo, senza reset o
  ripristino degli originali. Correzione Da collaudare; sintassi PHP e piano in sola
  lettura verificati. Nessuna migration/installazione/build/Git eseguita.
  Prima beta 1.2.0-beta.1 e stabile 1.2.0 invariate.

### Chiusura ciclo principale Sandbox/New e preparazione EXISTING — 2026-12-06

- Registrato il riscontro manuale positivo dell’utente per dry-run/installazione,
  dipendenze Composer/NPM e fra moduli, installazione parziale senza schema MyConfig,
  blocco propagato a MyTheme, ripresa/configured, status/doctor, login/auth/layout,
  MyConfig CLI/web e sincronizzazione bidirezionale, persistenza tema, timer,
  protezione amministrativa con diniego lettura API all’ordinario, aggiornamento
  controllato file generati e idempotenza install/update.
- Due confronti before-repeat senza differenze; diagnostica exit 0; MyConfig ready,
  revisione 7; theme.active=ocean e layout.show_session_timeout=true persistenti.
- Ciclo principale NEW concluso. Restano separati build produzione, scadenza reale
  sessione, tutti i temi e operazioni API amministrative esaustive; backlog UX
  MyConfig conservato, senza estensione della certificazione.
- Nuovi Sandbox/COLLAUDI.md e Sandbox/EXISTING_COLLAUDO.md: registro e blocchi
  progressivi per preservare auth, utenti, layout, rotte e personalizzazioni HOST.
  Aggiornati ROADMAP, COMPONENTS, COMPONENTS_STATUS, INSTALLATION, MYCONFIG_ROADMAP
  e README Sandbox.
- Solo documentazione, nessun incremento delle versioni dei sorgenti; nessuna
  modifica applicativa, collaudo EXISTING, suite, commit, tag o release.
  Prima beta pubblica 1.2.0-beta.1 e stabile 1.2.0 invariate.

### Integrazione amministrativa MyConfig nel bootstrap HOST — 2026-12-05

- Causa confermata su Sandbox/New: GET pagina e API view coincidevano in
  /myvue/config; API oscurata, adminUrl nullo ed endpoint-required prima dell’HTTP.
  Tester usa /configurazione e non presenta questa collisione.
- HostIntegrator 0.1.2 → 0.1.3 e InstallerService 0.5.1 → 0.5.2: nuovo bootstrap con
  API /myvue/api/config; adeguamento del solo vecchio prefisso nei file generati
  ancora coincidenti con hash, senza alterare altri valori HOST. Default globale
  Package e nomi/API pubbliche invariati; collisioni e personalizzazioni protette.
- Stub HOST Config.vue 0.1.0 → 0.1.1: endpoint reattivi e diagnostica esplicita
  quando manca adminUrl, mantenendo MyConfig.vue e Axios originali.
- DiagnosticsService 0.5.2 → 0.5.3: API config incluse nei controlli, rilevamento
  handler oscurati e collisione pagina/API; nessuna richiesta amministrativa.
- Aggiornati INSTALLATION, COMPONENTS, COMPONENTS_STATUS, ROADMAP e procedura Sandbox.
  Registrato il collaudo utente NEW configured/doctor exit 0, CLI/revisioni multiple,
  login/auth/redirect/layout, tema Bordeaux e timer. Correzione GUI Da collaudare.
- Analisi e piano in sola lettura, controlli sintattici puntuali; nessuna modifica
  applicativa Sandbox/Tester/Legacy, installazione, migration, build o operazione Git.
  Prima beta 1.2.0-beta.1 e target stabile 1.2.0 invariati.

### Diagnostica dopo installazione parziale NEW — 2026-12-05

- Registrato il collaudo parziale positivo utente: dipendenze automatiche e bootstrap
  generati, config/theme correttamente sospesi; /myvue guest protetto con 302 login.
- HostIntegrator 0.1.1 → 0.1.2: inizializzazione lazy della configurazione middleware
  HTTP in Artisan, mantenendo verifica di classi effettive/guard/esclusioni.
- FrontendIntegrator 0.3.0 → 0.3.1 e DiagnosticsService 0.5.1 → 0.5.2: riconosciuti
  Blade ed entry dedicati, @myvueTheme prima di @vite e import/init MyTheme;
  evidenze esplicitamente statiche, commenti/stringhe non scambiati per bootstrap.
- IntegrationCommand 0.4.0 → 0.4.1: domanda di personalizzazione soltanto con MyConfig
  pronto/non bloccato e autorizzazione console verificata; nessun consenso implicito.
- Verificate cache/jobs HOST pendenti: non prerequisiti di New con cache file,
  queue sync e cache MyConfig di default. Nessuna migration, installazione, build,
  modifica applicativa Sandbox, commit o tag; correzioni Da collaudare.


### Correzioni primo dry-run NEW e protezione HOST — 2026-12-05

- HostIntegrator 0.1.0 → 0.1.1: il return nella closure standard Laravel 13 non
  viene confuso con un return del file. Include riconosciuti per token, commenti
  e formattazione preservati, collegamento require_once additivo/idempotente;
  casi dinamici/condizionali e controlli di flusso ambigui ancora bloccati.
- DependencyCatalog 0.4.0 → 0.4.1 e InstallerService 0.5.0 → 0.5.1: cause cumulative
  per moduli già bloccati, inclusi NPM mancanti e schema MyConfig assente per
  MyTheme; ricalcolo dai blocchi diretti dopo prerequisiti tardivi.
- IntegrationState 0.2.0 → 0.2.1, StatusCommand 0.3.0 → 0.3.1 e DiagnosticsService
  0.5.0 → 0.5.1: tutte le cause rilevanti visibili e stato transitivo coerente.
- Stub HOST routes.php 0.1.0 → 0.1.1: gruppo /myvue protetto da auth Laravel
  anche senza modulo auth Package. Doctor verifica il middleware effettivo;
  rotte personalizzate non verificabili conservate e sospese per revisione.
- Nessuna modifica applicativa Sandbox, installazione, migration, build, commit
  o tag. Target 1.2.0-beta.1 e stabile 1.2.0 invariati; correzioni Da collaudare.


### Materiali autorizzati e protocollo Development Mode — 2026-12-05

- Sette icone inline 0.1.0 → 0.1.1: Heroicons 24 outline da @heroicons/vue 2.2.0,
  tracciati verificati, integrità/hash documentati, copyright e testo MIT completo.
  Wrapper/API/dimensioni/currentColor/stroke 2 preservati; nessuna dipendenza nuova.
- Creati testi originali MODAL_API.md, DOCUMENT_VIEWER_API.md, ICONS_API.md e
  nuovi esempi MyLabel. Quattro guide ritirate e conservate privatamente; nessun
  sorgente Legacy modificato. Chiuse le criticità di provenienza relative a questi
  materiali, non il gate generale di pubblicazione.
- Development Mode: dettagliati lifecycle runner, manifest/lock, dipendenze HOST,
  Vite, recupero, verifica commit SNAPSHOT e checkout condivisi. Architettura
  approvata; implementazione sospesa fino al collaudo installer.
- Sandbox New Vite HOST 0.1.0 → 0.1.1: porta 5176, perché 5174 è occupata da
  Tester; Existing 5175 libera al controllo. Nessun processo esistente modificato.
- Target 1.2.0-beta.1 e stabile 1.2.0 invariati; nessuna build, suite, esecuzione
  installer, operazione Git di modifica o cambio licenza generale.


### Sandbox installer e proposte materiali di terzi — 2026-12-05

- Predisposti nel workspace Sandbox/New e Sandbox/Existing indipendenti da
  Package/Tester/Legacy: Laravel 13, dipendenze compatibili, SQLite/cookie/porte
  Vite separati. New stock, Existing con auth/layout/personalizzazioni HOST e
  nessun MyVueFramework installato nella baseline. Legacy lasciata in attesa.
- Eseguite soltanto le migration HOST esplicitamente autorizzate nei due Sandbox;
  account/password, migration MyConfig e collaudo installer restano manuali.
  Virtual host Apache aggiuntivi predisposti senza modificare servizi o siti attivi.
- Procedura progressiva, utility manuali e snapshot privati in Sandbox; tutti i
  casi installer restano Da collaudare. Nessuna modifica funzionale Package.
- Documentate, senza applicarle, le equivalenze Heroicons 24 outline per i sette
  SVG e le guide Markdown originali proposte per sostituire i documenti storici.
- Nomi myvue:dev/myvue:release/myvue:snapshot e strategia main/branch temporanei
  confermati; dettagliato passaggio RELEASE↔DEVELOPMENT, protocollo in due passi,
  runner esterno e journal. Implementazione ancora non autorizzata.
- Target prima beta 1.2.0-beta.1 e stabile 1.2.0 invariati; nessun cambio licenza,
  commit, tag, push, pubblicazione, build o suite.


### Preparazione beta, installer NEW/EXISTING e progetto Development Mode — 2026-12-05

- DependencyCatalog 0.3.0 → 0.4.0: espansione topologica con rilevamento cicli,
  prerequisiti metadata condivisi e blocchi transitivi. InstallerService 0.4.0 →
  0.5.0 verifica MyConfig prima dei dipendenti e ricalcola i flag dopo blocchi HOST.
- IntegrationState 0.1.0 → 0.2.0, DiagnosticsService 0.4.0 → 0.5.0 e StatusCommand
  0.2.0 → 0.3.0: selezione conservata, blocchi condivisi, flag runtime osservati
  distinti dai prerequisiti utilizzabili e diagnosi dell’area HOST dedicata.
- Nuovo HostIntegrator 0.1.0 e otto stub HOST 0.1.0: entry Vue/Inertia separata,
  Blade, middleware, rotte /myvue, wrapper MyLogin/MyLayout/MyConfig e istruzioni
  AGENTS da integrare. Nessun account, Gate permissivo, DB o consenso TTL imposto.
- IntegrationCommand 0.3.0 → 0.4.0, InstallCommand/UpdateCommand 0.2.0 → 0.3.0:
  scenario NEW/EXISTING e bootstrap opt-in; hash dopo i gestori, collegamenti/flag
  sospesi su errori, personalizzazioni conservate durante ripresa e update.
- FrontendIntegrator 0.2.0 → 0.3.0 e stub Vite 0.1.0 → 0.2.0: input additivo
  solo se letterale/riconoscibile. DependencyManager 0.1.0 → 0.1.1 conserva gli
  script dev/build quando il manifest NPM è inizialmente assente.
- Catalogo requisiti 0.4.0 → 0.5.0: estensioni Laravel complete, Axios anche per
  auth/inertia e Ziggy per le integrazioni pertinenti. Nessuna dipendenza installata.
- Rafforzati .gitignore, .gitattributes e composer/archive senza escludere sorgenti,
  cataloghi, CSS o stub runtime. Guide storiche conservate, escluse dagli archivi;
  notice e provenienze ancora da chiarire registrati senza attribuzioni presunte.
- Bonificati riferimenti istituzionali non necessari e un identificativo nell’esempio
  MyLabel. Header PHP coinvolti soltanto documentalmente: versioni invariate.
- Development Mode progettato, non implementato: runner esterno e manifest
  operativi locali proposti, decisioni separate da approvare. Roadmap aggiornata
  ai quattordici passi; strategia main/branch temporanei/tag immutabili recepita.
- Target stabile 1.2.0, prima beta prevista 1.2.0-beta.1. Nessun cambio licenza,
  installazione, migration, seeder, build, suite o operazione Git di modifica.


### Priorità distribuzione beta e audit privato — 2026-12-05

- Pianificata 1.2.0-beta.1 sperimentale, mantenendo 1.2.0 come target stabile;
  ROADMAP riordinata per audit/bonifica, installer NEW/EXISTING, migrazione Legacy,
  update/ripristino, Git/Composer, eventuale distribuzione privata e beta pubblica.
- Audit statico e piano dei dieci collaudi conservati esternamente ai repository;
  nessuna pubblicazione, modifica funzionale o cambio della licenza attuale.
- COMPONENTS_STATUS registra la conferma utente del funzionamento generale di
  MySplit 0.3.0, distinguendo gli scenari avanzati non specificamente verificati;
  le altre otto unità Layout restano Da collaudare.
- Consolidamento sistematico delle categorie rimanenti temporaneamente sospeso,
  senza rimuovere codice o perdere gli stati; MyWiki/portale resta la penultima
  fase prima del collaudo generale e della stabile. Nessun motore MyDocs autonomo.
- Modello open source GitHub/Packagist pianificato; MIT e nome Composer proposti,
  preparazione operativa e pubblicazione subordinate alle prossime autorizzazioni.


### MySplit universale 0.3.0 — 2026-12-05, target framework 1.2.0

- MySplit 0.2.2 → 0.3.0: orientation auto/horizontal/vertical, resizable=false,
  firstSize/min/max indipendenti, preserveFirst/Second, resizerSize e breakpoint.
  Slot first/second, alias left/right e props Legacy preservati; percorso 0.2.2
  senza nuove funzioni mantiene dimensionamento e compressione mobile precedenti.
- Un motore dimensionale per entrambi gli assi, px/%/rem/em e vh/vw, ResizeObserver,
  memoria separata X/Y, spazio gap/barra sottratto, conflitti deterministici e residuo
  esplicito quando i massimi non riempiono l’area. Contenitori nulli senza perdita modello.
- Pointer capture locale, touch/penna/mouse e tastiera/ARIA, hit area 24px, cleanup
  su cancel/lostcapture/orientamento/disabilitazione/unmount; nessun timer globale
  o modifica permanente del documento. Token MyTheme esistenti, palette invariate.
- Eventi resize-start/resize/resize-end con snapshot px/source/limiti/issues;
  update:firstSize numerico, deduplica eco e correzione dei valori clampati.
  Nessuna persistenza automatica, collapse, chiusura o doppio click aggiunti.
- Definitions/Layout.json 0.1.0 → 0.2.0: cinque impostazioni generali condivise da
  installer, console e MyConfig.vue; nessun secondo parametro per leftWidth/breakpoint.
  Attivazione catalogo manuale documentata, nessuna migration/dipendenza o modifica motore.
- Tester: 15 scenari su DemoPlayground diretto/iframe, annidati nei due pannelli,
  v-model RAM, unità/null, stato originale degli eventi e codice aggiornato.
  Header, API, inventari, roadmap e documentazione MyConfig/Tester allineati.
- Controlli solo statici/sintattici, nessuna build/installazione/migration/seeder/suite/Git.
  Intera fase Layout e navigazione Da collaudare, nessun altro modulo Layout modificato.


### Riesame Layout dopo collaudo negativo — 2026-12-05

- Precisato il sintomo utente MySplit: manca una barra trascinabile. Le 11 copie
  Legacy sono identiche e non implementano resizer: nessuna regressione di questa
  funzione. Limite esplicito nella demo; eventuale nuova API da concordare.

- Fase espressamente aperta, nove unità Da collaudare; confronto con Legacy e
  snapshot disponibili, senza rimozione di props/eventi. Diagnosi separata Package/Tester.
- MySplit 0.2.1 → 0.2.2: il sinistro mobile shrink-0 e il destro con base 0 potevano
  azzerare il secondo pannello. Entrambi comprimibili e base auto a destra solo
  in mobile; nessuna nuova prop, quota fissa, resizer o cambio desktop.
- Tester: campione unico LayoutSample per diretto/iframe, diretto predefinito per
  sette componenti, altezza esplicita MySplit, preset sopra breakpoint e dimensioni
  reali visibili. MyLayout e guard restano isolati; CSS/bootstrap non duplicati.
- Allineati codice/slot/adapter, contesto Dropdown e handshake; diagnostica HOST
  di props ricevute, slot, pannelli, viewport e CSS. Gli altri otto moduli Package
  non ricevono modifiche funzionali. Guida, registro, inventario e roadmap aggiornati.


### Layout e navigazione — 2026-12-05, target 1.2.0

- Registrato il collaudo positivo dei sei componenti base e di DemoPlayground;
  ROADMAP e COMPONENTS_STATUS chiudono la fase precedente. Nove unità Layout
  analizzate, guida LAYOUT_COMPONENTS_API e otto demo pubbliche, guard integrato.
- MyLayout 1.5.1 → 1.6.0: manageSession=true preserva il monitor; false osserva
  senza avviare/configurare/fermare sessioni. Integrazione HOST per iframe reali,
  senza modificare servizi Core. Aria di navigazione e ritorno focus Escape;
  apertura/uscita/esterno/selezione/singolo menu e touch preservati.
- Dropdown 0.2.1 → 0.3.0: trigger riceve open, Escape restituisce focus e bordo
  usa il token semantico. ResponsiveNavLink 0.2.1 → 0.3.0: as=button produce il
  button nativo già richiesto dal logout mobile; href opzionale in questo caso.
  NavLink 0.2.1 → 0.2.2: aria-current e focus visibile.
- MyPages 2.1.0 → 2.1.1: eliminati colori fissi/opacità, coppie semantiche;
  stato attivo/scroll rispondono alla rotta Inertia e al flag MyConfig;
  navigazione da tastiera salta anche i pulsanti in loading. Loading parte in
  onStart, evitando pulsanti bloccati dopo una visita cancellata dai guard before.
- MySplit 0.2.0 → 0.2.1: gap numerico via scala CSS, fallback classi HOST,
  breakpoint reattivo e min-w/min-h-0; nessun main annidato, nessun resizer inventato.
- ApplicationLogo, DropdownLink e MyUnsavedChanges: API/header allineati, versioni
  funzionali invariate. Nessun nuovo parametro, catalogo, dipendenza o migration.
- Tester usa DemoPlayground e iframe con dati fittizi, visite/logout intercettati,
  snapshot MyConfig/MyTheme e nessun polling aggiuntivo; MyUnsavedChanges solo nel
  documento figlio MyPages. Nuove versioni/demo Da collaudare manualmente.


### Standard playground Tester — 2026-12-05

- Documentazione e COMPONENTS_STATUS allineati alle sei demo riorganizzate: controlli
  a sinistra, anteprima sticky/eventi recenti a destra, navigazione mobile e sezioni
  tecniche espandibili. API e versioni dei componenti Package invariate.
- Conservato il riscontro preliminare dell’utente sul funzionamento dei componenti;
  nuovi playground e verifiche funzionali complete restano Da collaudare.


### Componenti grafici di base — 2026-12-05, target 1.2.0

- Censite 172 unità sorgente/dati in COMPONENTS_STATUS, con 11 categorie e stati
  operativi distinti, più stub/documenti separati. Core collaudati su dichiarazione
  utente; nuovi demo/componenti restano Da collaudare. Nessuna promozione da parsing.
- Analizzati MyButton/MyBadge/MyLabel/MyCard/MyPanel e MyToolbar. Nuova guida
  BASIC_COMPONENTS_API indipendente da Tester; MyConfig e palette 20×57 invariati.
- MyButton 1.2.1 → 1.2.2: aria-busy durante loading, correzione della documentazione
  che suggeriva link inesistenti. MyBadge 1.2.1 documentato, versione invariata.
- MyLabel 1.2.1 → 1.2.2: tastiera/role/focus predefiniti e rispetto dei gestori HOST,
  senza copiare commenti VNode. MyCard 0.3.1 → 0.3.2: semantica/tastiera condizionali
  e blocco click disabled; nessun nuovo emit o stato selected interno.
- MyPanel 1.2.0 → 1.2.1: eliminato landmark main interno, classi/slot invariati.
  MyToolbar 1.1.0 → 1.1.1: surface/text/border al posto del bianco fisso.
- Tester: indice e sei pagine dedicate, playground condiviso sullo standard esistente,
  props/slot/varianti/configurazione, codice copiabile ed eventi originali filtrati.
  Registri UI isolati per componente nel logger esistente; nessun dato riservato.
- AGENTS workspace/Package/Tester richiedono API autonome e registro aggiornato per
  ogni modifica. ROADMAP mantiene MyWiki/portale penultima fase, senza motore MyDocs.
- Controlli solo statici/sintattici; nessuna build, installazione, migration, seeder,
  suite automatica, commit/tag o operazione Git eseguita.

### Revisione sistematica contrasti MyTheme — 2026-12-04

- Collaudo funzionale MyConfig/MyTheme positivo comunicato dall’utente; correzioni
  grafiche da collaudare manualmente. Target 1.2.0 invariato.
- Catalogo/CSS/ThemeCatalog 0.2.0: 57 token, quattro on-*-surface nuovi, foreground
  attenuati/muted/link rafforzati verso 7:1 e foreground on-* coerenti. Sfondi JSON
  invariati; fallback per palette HOST precedenti senza riscrivere valori espliciti.
- Corrette coppie, ereditarietà, hover/active/focus/selected/disabled e opacità in
  Badge/Button/Card/Input/Label/Alert/Modal/SessionIndicator/Layout/Login, navigazione,
  MyConfig e miniature. Nuovo surfaceForeground 0.1.0 per badgeColor semantici.
  MyPanel analizzato e invariato; API e persistenza MyConfig preservate.
- Corretti banner, badge, metadati e blocchi codice HOST che usavano primary/muted
  su primary. Versioni patch e rapporti prima/dopo in THEME_CONTRAST_AUDIT.md;
  THEME_API e COMPONENTS aggiornati. 6340 riscontri cromatici statici e
  1760 sui controlli; 26 sorgenti JS/Vue, PHP e CSS verificati sintatticamente.
- ROADMAP registra MyWiki e portale di documentazione basato su MyWiki come
  penultima fase prima di collaudo generale/release; nessun motore MyDocs indipendente.
- Nessuna build, installazione, migration, suite o operazione Git eseguita.

### Categoria Tema vuota — 2026-12-04

- MyConfig.vue 0.2.0 → 0.2.1: aggiunto il binding value alle opzioni delle categorie.
  L’etichetta italiana Tema non sostituisce più l’identificativo Theme richiesto dal
  filtro; tornano visibili MyThemeSelector e i parametri badge_color/button_variant.
- Verificati staticamente registrazione editor, condizioni readonly, import e catalogo
  dei 20 temi. Nessuna modifica a MyThemeSelector, backend MyConfigService, revisioni,
  Gate o persistenza. Target 1.2.0 invariato; COMPONENTS, CORE_API e THEME_API aggiornati.
- Controlli sintattici JS/Vue e struttura dei cataloghi; nessun collaudo browser,
  build, installazione, migration, suite o operazione Git eseguita.

### MyTheme — 2026-12-04, target 1.2.0

- Nuovi moduli 0.1.0: catalogo unico JSON (20 temi, 53 token completi), MyTheme
  singleton/useMyTheme, selettore grafico isolato, bootstrap JS e PHP/Blade,
  ThemeCatalog con validazione/collisioni/contrasti, CSS @theme inline Tailwind 4.
- theme.active globale, default classic, enum dal catalogo e nessun override
  personale; persistenza/Gate/revisioni/audit/import/export/reset originali MyConfig.
  ConfigCatalog/catalog.js e definizioni Theme 0.2.0. MyConfig.vue 0.2.0 introduce
  editor specializzati e selettore nel draft atomico senza scartare gli altri valori.
- MyConfig.js 0.2.0 riallinea il pubblico dopo letture admin, per ripristinare il
  tema verificato senza GET aggiuntivi. Anteprime amministrative locali con scope,
  cleanup, cancellazione risposte tardive e controlli permessi; nessun polling tema.
- Provider 0.6.0/config framework e dipendenze 0.4.0; FrontendIntegrator 0.2.0,
  InstallerService/DiagnosticsService 0.4.0 integrano CSS e diagnostica bootstrap,
  preservando JS/Blade HOST e indicando gli interventi manuali necessari.
- MyLayout 1.5.0, MyLogin 1.1.0, MyButton/Badge/Panel/Input/Label/Alert/SessionIndicator
  1.2.0, MyCard 0.3.0, MyModal 1.3.0, NavLink/ResponsiveNavLink/Dropdown/DropdownLink
  0.2.0 adottano token; API funzionali, props, slot e personalizzazioni HOST preservati.
- Tester: demo Core MyTheme 0.1.0, bootstrap/CSS/Blade, menu/metadati e contenitori
  dimostrativi tematici. Nessuna duplicazione del motore e autorizzazioni admin esistenti.
- THEME_API con palette corrette, API/contratto estensioni, censimento non integrati,
  limiti e procedura di attivazione catalogo/collaudo; documentazione generale aggiornata.
- Controlli statici: 1820 coppie di contrasto, 43 sorgenti JS/Vue, 12 PHP e parsing CSS.
  Nessuna nuova migration, installazione, build,
  seeder, suite, comando Artisan/installer o operazione Git eseguita.

### Usabilità configuratore Artisan MyConfig — 2026-12-04

- ConfigCommand 0.1.0 → 0.2.0: percorso --customize in italiano con descrizione,
  valori attuale/predefinito, provenienza e regole; operazioni Modifica/Ripristina/
  Annulla esplicite, booleani/enum guidati, testi e misure senza virgolette JSON.
- Scelte pendenti visibili, rimozione singola e navigazione senza perdita del draft;
  riepilogo precedente/nuovo, conferma finale esplicita anche con --yes, esito di
  salvataggio e messaggi d’errore comprensibili senza eccezioni riservate. --dry-run
  conserva il divieto di scrittura. Nessun aggiornamento automatico delle revisioni.
- Motore, transazioni, validazioni, policy TTL, consenso console e modalità CLI
  non interattive invariati. Aggiornati COMPONENTS, CORE_API, roadmap e procedura
  interattiva in Tester/DEMO_STANDARD; target 1.2.0 invariato.
- Verifica sintattica puntuale; nessun questionario o comando Artisan eseguito,
  nessuna build, suite automatica, migration, installazione, commit o tag.

### Integrazione HOST Tester MyConfig — 2026-12-04

- Predisposte nel solo HOST autorizzazioni amministrative, consenso console,
  capability TTL database/PHP-FPM, pubblicazione migration e attivazione manuale.
  Wrapper amministrativo originale, demo Core pubblica/personale e layout coerente
  con i default MyConfig. Procedura completa in Tester/DEMO_STANDARD.md.
- Nessuna modifica funzionale ai sorgenti Package o alle relative versioni;
  target 1.2.0 invariato. Migration e collaudo restano a esecuzione manuale.

Destinazione: **MyVueFramework 1.2.0 in sviluppo**, senza tag o release ufficiale.

### Implementazione Core MyConfig — target 1.2.0

- Nuovi componenti 0.1.0: catalogo modulare condiviso JSON PHP/Vue (37 parametri,
  21 preferenze individuali), MyConfigService/Repository/Context/Catalog/Exception,
  adapter HTTP/CLI, middleware pre-sessione, MyConfig.js/useMyConfig.js/MyConfig.vue.
- Unico motore per installer, Artisan e HTTP: provenienza e baseline HOST, policy,
  tipi/range, batch atomici, revisione CAS obbligatoria, reset, import/export e
  attivazione esplicita di schema aggiornato. Audit transazionale senza valori;
  cache per revisione e scope, nessuna query DB in provider/file config e nessuna
  scrittura MyConfig/cache in dry-run. Nessun modello User o ruolo imposto.
- Predisposta (non eseguita) una migration per myvue_config, myvue_config_state e
  myvue_config_audit. Pubblicazione isolata; il tag Documentazione mantiene soltanto
  le sue migration. Gate e consenso console negati per default, nessuna attivazione
  installer prima dello schema, personalizzazione opt-in delegata al comando comune.
- TTL sul solo session.lifetime prima del driver e su SessionStatus senza
  StartSession: database/file/native e lifecycle verificato HOST. Aumenti/reset
  negati salvo accettazione HOST della possibile riattivazione; nessuna revoca
  automatica o modifica .env. Guasti critici gestiti senza fallback permissivo.
- Binding retrocompatibili nelle UI, modali/notifiche e servizi: props esplicite e
  alias preservati, configurazione reattiva, preferenze allowlisted MyDataApp e
  temporanei RAM con cleanup; nessun overlay browser sulle policy di sicurezza.
  Indicatore sessione osservatore del singleton posseduto da layout/provider;
  mantenuti default 10 s layout e 30 s core/provider, senza secondo timer.
- MyAuth/useMyAuth 1.4.0, createMyAuth 0.3.0, MySession 1.3.0, useMySession 1.1.0,
  MyLayout 1.4.0, MyAlert 1.1.0 e MyModal 1.2.0; consumer Vue aggiornati di minor negli header.
  MyDataApp 1.3.0/useMyDataApp 1.1.0 aggiungono getContext readonly per impedire
  preferenze personali su namespace guest/non inizializzato, senza riscrivere storage.
- Provider 0.5.0, config framework/dependencies 0.3.0, ShareInertiaData e rotte
  Session 0.2.0; limite Documentazione centralizzato. Catalogo/diagnostica/installer
  aggiornati secondo gli header e COMPONENTS. Bootstrap pubblico anche prima del
  login, eventi minimi MyEvents e gestione di errori/conflitti senza replay HTTP.
- Aggiornati CORE_API, COMPONENTS, README, MIGRATION, design/inventario/roadmap e
  AGENTS Package con procedura di collaudo manuale. Target complessivo 1.2.0 invariato.
  Tester/Legacy e protocollo CSRF login preservati; nessuna installazione, migration,
  build, suite automatica, commit o tag eseguiti durante lo sviluppo.
- Verifiche statiche superate: sintassi di 20 PHP e parsing/import di 32 JS/Vue,
  8 gruppi JSON con key/default/dipendenze coerenti, copertura dei 37 binding e
  21 preferenze; 38 header/inventario allineati. Confronto di 50 file HOST Tester
  invariati. Nessun collaudo funzionale dichiarato.

### Progetto Core MyConfig — 2026-12-04

- Nuovi MYCONFIG_DESIGN.md, MYCONFIG_INVENTORY.md e MYCONFIG_ROADMAP.md:
  censimento statico di 554 voci (341 props/modelli Vue, 68 foglie PHP, 145 altre
  opzioni/riferimenti/gruppi tecnici); 37 candidati generali, 21 personalizzabili
  individualmente solo secondo la proposta, con fonti, default e classificazione.
- Disegnati catalogo unico modulare, MyConfigService condiviso, precedenze e lock
  HOST, override DB, CAS/audit/cache, API PHP/HTTP, comando e integrazione installer,
  servizi/componente Vue e preferenze MyDataApp. Nessuna API implementata.
- TTL legato al solo session.lifetime Laravel prima della costruzione del driver;
  documentati scadenze pregresse, GC, cache/cookie, policy di aumento/revoca,
  guasti e worker persistenti. Decisioni da approvare prima dell’implementazione.
- Target 1.2.0 e versioni dei componenti invariati; nessuna modifica a sorgenti,
  installer, Tester, Legacy o recupero CSRF. Nessuna migration, dipendenza,
  build, suite automatica, commit o tag.

### Login dopo scadenza della sessione anonima — 2026-12-04

- MyAuth/useMyAuth 1.2.0 → 1.3.0, createMyAuth 0.1.0 → 0.2.0, nuovo login 0.1.0:
  API login condivisa con lock, timeout finito ed eventi correlati; un solo replay
  dopo rifiuto CSRF confermato, credenziali e token solo in memoria, errori redatti.
  Client Axios iniettato dall’HOST: nessuna nuova dipendenza del solo logout.
- Nuovo LoginCsrfProtection 0.1.0: specializza la guardia Laravel standard senza
  cambiare la validazione e marca solo TokenMismatchException prima del controller
  login. 419 applicativi, rete e credenziali errate non autorizzano replay.
- AuthenticatedSessionController/config/myvue-framework/routes/auth 0.1.0 → 0.2.0:
  rinnovo anonimo configurabile, same-origin, web/guest, risposta senza cache;
  URL pubblicati alla pagina login, nessun rinnovo di utenti già autenticati.
  Provider 0.3.0 → 0.4.0 integra solo il verificatore standard non personalizzato.
- CORE_API e COMPONENTS aggiornati con protocollo, eventi, limiti HOST e riproduzione
  rapida senza attendere la scadenza. Tester usa la sola API Package nel wrapper
  e osserva eventi sicuri. MyLogin/MySession, logout legacy, installer e Legacy
  invariati. Nessuna installazione, migration, build, suite automatica o operazione Git.

### Consolidamento Core — target 1.2.0

- MyAuth/useMyAuth 1.1.0 → 1.2.0 e nuovo createMyAuth 0.1.0: logica condivisa,
  eventi logout-start/success/failure/complete correlati e privi di dati riservati.
  Semantica, timing e payload degli eventi before/after legacy preservati nei due
  entry point; successo canonico solo con identità guest esplicita nella risposta.
- MySession 1.1.1 → 1.2.0: 401/scadenza confermata gestiti da un percorso comune,
  autoLogout=true predefinito e rispettato anche sugli errori di autenticazione.
  419 distinto da scadenza senza prova SessionStatus; polling sospeso su CSRF,
  rete non trattata come logout. Redirect singolo, nessun POST per autologout,
  logout espliciti concorrenti deduplicati e letture pre-logout ignorate.
- Aggiunti failureReason ed eventi CSRF/esito POST minimali. Subscriber difettosi
  non bloccano le notifiche; log senza errori grezzi. Conservata la navigazione
  legacy del logout esplicito anche dopo errore, senza attestarne il successo.
- MyEvents 1.0.0 → 1.0.1: once rimosso prima del callback per garantire monouso
  anche in caso di eccezione o emissione rientrante.
- MyDataApp 1.1.1 → 1.2.0: ref riallineati al contesto app/utente senza scritture
  incrociate; remove non ricrea lo storage tramite watcher accodati. Watch deep
  sincrono, default/factory e ref conservati. Hook resetOnLogin/resetOnLogout/
  clearUser con filtro opzionale di chiavi; nessun argomento conserva l’ambito
  globale storico. Warning JSON invalido senza valore grezzo; eliminata soltanto
  la documentazione della API inesistente clearApp.
- Aggiornati COMPONENTS/MIGRATION/README e nuova CORE_API.md. Demo HOST dei quattro
  servizi uniformi, namespace isolati e documentazione in Tester. Nessuna modifica
  a MyLayout 1.3.2, Legacy, installer o dipendenze; nessuna migration/seeder/build,
  suite automatica, commit o tag. Verifica funzionale demandata al collaudo manuale.

### MyLayout 1.3.2 — navigazione desktop

- Eliminata la persistenza del sottomenu causata dal blocco fixedMenuKey e dal
  ritorno anticipato per route_name null; apertura desktop rappresentata da
  un’unica chiave, indipendente dallo stato mobile.
- Click e hover del mouse aprono una sola voce; il passaggio al pannello figlio
  rimane nella stessa area interattiva e il pointerleave dell’intera area chiude.
  Nessun ritardo necessario: pannello top-full contiguo, senza margini intermedi.
- Chiusura anche su click esterno (incluso quello da tastiera), Escape e selezione del sottomenu;
  listener globali rimossi allo smontaggio. Eventi hover limitati al mouse per
  preservare l’interazione touch e il menu mobile esistente.
- API pubbliche, grafica e transizioni conservate. NavLink/ResponsiveNavLink e
  Dropdown analizzati ma invariati; nessuna modifica a Tester, servizi o installer.
  Target complessivo 1.2.0; solo verifica statica/sintattica, senza build o suite.

### MyLayout / MySession — correzioni per le demo

- MyLayout 1.3.1: il computed interno remainingSeconds legge expiresIn, già
  esposto da useMySession. Nessun nuovo stato, alias pubblico o modifica ai servizi;
  props, eventi, slot e API del composable invariati. Target framework 1.2.0.
- MySession 1.1.1: il catch di logout non stampa più l’oggetto Axios completo
  (può includere header riservati), ma soltanto il codice HTTP numerico. POST,
  gestione degli errori e redirect invariati. Adeguamento minimo necessario alla
  demo del logout reale; nessuna nuova API o funzionalità.
- Analizzate le API di MyAuth/MySession e integrazioni backend per le demo HOST;
  differenze e limiti documentati in Tester, senza ulteriori modifiche funzionali
  a Package. Aggiornato COMPONENTS.md. Solo verifiche statiche/sintattiche, nessuna
  installazione, migration, seeder, build, suite automatica, commit o tag.

### Revisione installer — 2026-12-03

- Installer, comandi install/update/status, diagnostica, writer, inspector, DependencyCatalog e catalogo
  dipendenze aggiornati a 0.2.0; nuovi DependencyManager, IntegrationState,
  ProcessRunner e MigrationManager 0.1.0. Provider 0.3.0 invariato.
- Risolta la perdita dello stato frontend: il blocco PDF faceva saltare tutto
  integration.json dopo modifiche già applicate. Schema 2 salva selezione prima
  dei gestori e checkpoint/hash effettivi anche in caso di risultati parziali;
  ripresa automatica dei moduli selezionati, lettura compatibile dello schema 1.
- Dipendenze assenti/dichiarate/incompatibili/installate, piano autorizzato,
  Composer mirato e NPM conservativo, backup manifest/lock, verifica metadati su
  disco e arresto con riavvio richiesto se il framework cambia durante Composer.
- Opzioni yes/no-deps/no-build e autorizzazioni distinte update-deps,
  run-migrations/build; dry-run prioritario e modalità non interattiva senza
  scritture se manca yes. Nessuna autorizzazione implicita ad azioni distruttive.
- Migration pubblicate separatamente dalle letture DB e dall’esecuzione: solo
  originali framework pendenti e autorizzati, esclusi dump schema e migration HOST.
- Cache/discovery nel piano ordinario; doctor finale in un nuovo processo.
  Processi controllati senza output riservato nei log/stato. Nessun rollback
  atomico promesso per i gestori; successi parziali preservati.
- Range frontend/backend privati delle patch locali superflue; Vue ^3.4 per
  defineModel, Font Awesome 6/7; Pinia non obbligatoria perché non importata.
- Aggiornati README, INSTALLATION, COMPONENTS, MIGRATION e direttive AGENTS;
  documentati recupero della selezione frontend storica e riallineamento Tester.
- Solo verifiche statiche/sintattiche: nessuna esecuzione di myvue:*, gestori,
  migration, build, test automatici o operazioni Git; Tester/Legacy non modificati.

### Correzioni installer

- EnvironmentInspector e InstallerService 0.1.1: eliminato l’helper inesistente
  vendor_path. Il percorso del pacchetto deriva prioritariamente da
  Composer InstalledVersions, con fallback ai loader Composer, a
  COMPOSER_VENDOR_DIR/config.vendor-dir dell’host e ai sorgenti caricati.
- Conservato il riconoscimento dei symlink, anche quando i metadata riportano
  il percorso fisico; Vite e Tailwind usano lo stesso percorso risolto, incluse
  le directory vendor personalizzate.
- Correzione condivisa da status, doctor, install e update: quest’ultimo usa
  lo stesso piano InstallerService e presentava il medesimo problema.
- Verifica statica degli altri helper dell’installer sui sorgenti Laravel
  disponibili e controllo sintattico dei due servizi; nessun comando myvue:*,
  test automatico o modifica di Tester/Legacy eseguiti.

### Installer e integrazione

- Aggiunti comandi myvue:install, myvue:doctor, myvue:status e myvue:update, versione
  autonoma 0.1.0, con servizi operativi separati e stub versionati.
- Catalogo dichiarativo unico per compatibilità, requisiti NPM/Composer/PHP,
  dipendenze tra moduli, disponibilità Wiki, contratti HTTP e migration pertinenti.
- Piano senza scritture, dry-run, no-interaction conservativo, backup privati,
  controlli hash e scritture atomiche; conflitti/file personalizzati mai forzati.
- Merge delle sole dipendenze NPM mancanti, alias/helper Vite e @source Tailwind
  senza sostituzione dei file HOST; casi dinamici non integrabili lasciati manuali.
- Provider 0.3.0: comandi in console, default ricorsivi additivi e flag moduli HOST
  separati; nessuna modifica automatica di credenziali, User o bootstrap applicativo.
- Diagnostica con OK/WARNING/ERROR/NOT APPLICABLE, dipendenze dei moduli inattivi
  non considerate errori; status distingue target di sviluppo e versione Composer.
- Update adegua soltanto l’integrazione; nessun Composer/npm install, migration,
  build o comando cache eseguito automaticamente. Aggiunta INSTALLATION.md.
- Nessuna esecuzione dei comandi su Tester, nessun test/build/installazione o
  operazione Git; collaudo funzionale demandato all’utente.

### Consolidamento backend PHP

- Recuperati auth e sessioni generici, disattivabili e configurabili: contratti
  Authenticator/SessionStatus, adapter guard HOST, login u/p con esito/redirect,
  logout e reader sessioni database con payload MySession; nessun model User imposto.
- Aggiunti ShareInertiaData e AuthorizeDocumentazione: props auth/app senza dominio
  e permessi del modulo delegati ai Gate dell’host, senza ruoli storici.
- Recuperati Audit TracksUsers, LDAP base e normalizzatore Active Directory,
  DigitalSign, Documentazione (model/service/controller e tre migration doc_*).
- Estratte le operazioni generiche di storage file e i due metodi indipendenti di
  fusione/numerazione PDF; nessun report, template o model applicativi importato.
- Configurazione pubblicabile, moduli disattivati per default, rotte e alias
  configurabili, migration esclusivamente pubblicabili; nessuna esecuzione automatica.
- Provider aggiornato da 0.1.0 a 0.2.0; gli altri moduli PHP, privi di versione
  storica dichiarata, inizializzati a 0.1.0 con provenienza e header italiani.
- session_id anonimo non considerato autenticato; guard, connessione/tabella
  sessione, input auth, redirect, storage e serializzazione configurabili.
- Nuova sezione Composer suggest, senza alterare require o installare dipendenze.
  PdfMerger resta subordinato alla disponibilità FPDI/FPDF nell’host.
- Aggiornati catalogo, migrazione, README e direttive locali; Wiki PHP rinviata,
  frontend/Legacy/Tester invariati; esclusi moduli specifici delle applicazioni storiche.
- Verificati sintassi dei 30 file PHP e import; nessun collaudo funzionale,
  build, test, migration, installazione, commit, tag o release.

### Consolidamento storico

- Censiti 1.069 file in quattro copie Legacy: 112 contenuti SHA-256 distinti e
  957 duplicati. Inventario completo in `../Legacy/INVENTORY.md`.
- Recuperati 87 moduli frontend (59 Vue, 27 JavaScript, 1 CSS) e 5 documenti,
  senza directory di versione; incluse le funzionalità assenti da alcune copie.
- Due file vuoti non importati; funzionalità del layout di backup incluse nel
  layout selezionato. Nessun sorgente storico modificato o eliminato.
- MyDataApp 1.1.1: configurazione annidata e dot notation, mantenendo le
  configurazioni vuote compatibili con le implementazioni precedenti.
- MyLayout 1.3.0: sottomenu desktop/mobile e transizioni della variante completa,
  alias storico AppLogo conservato, resolver delle rotte e dropdown sostituibili.
- Auth/MyAuth.js e Auth/useMyAuth.js 1.1.0: logoutUrl, logoutRoute e routeResolver
  configurabili, preservando i due entry point e le relative API.
- MySession 1.1.0: resolver e redirect configurabili, con default storici invariati.
- MyWikiApi 1.1.0: import Axios esplicito, rimappatura delle rotte e adapter del
  backend. MyWiki e composables useMyWiki/useMyWikiLayout 1.1.0: chiavi dati configurabili.
- ApplicationLogo 0.1.0: immagine tramite props/slot, senza marchio o asset rigidi
  dell'host; aggiunti Dropdown e DropdownLink locali 0.1.0 in sostituzione di
  componenti esterni non presenti nella raccolta.
- Import interni relativi; versioni storiche mantenute quando non sono introdotte
  modifiche funzionali. Header inizializzati soltanto dove assenti.
- Catalogo `COMPONENTS.md`, resoconto `MIGRATION.md` e README aggiornato alla
  destinazione 1.2.0. Segnalate Axios e Heroicons assenti, backend richiesti e
  criticità storiche residue. Tester, manifest e lockfile invariati.
- Eseguite esclusivamente verifiche statiche; nessun collaudo funzionale,
  build, test automatico o installazione.

### Aggiunto

- Header descrittivi in italiano e versione iniziale `0.1.0` per `MyTest.vue` e
  `MyVueFrameworkServiceProvider.php`, senza modifiche al comportamento.

### Documentazione

- Direttive operative del pacchetto autonome rispetto all'AGENTS.md principale.
- Obbligo di versionamento indipendente del framework e dei componenti,
  incremento delle versioni dei componenti per modifiche funzionali e
  aggiornamento progressivo di questa sezione per ogni modifica significativa.
- Allineamento delle direttive generali e di Tester, incluse le istruzioni per
  Claude e la gestione del repository Git indipendente dell'ambiente di collaudo.
