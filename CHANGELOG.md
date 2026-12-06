# Changelog

Le versioni ufficiali del framework seguono Semantic Versioning e sono distribuite
tramite tag Git e Composer. Le versioni negli header dei componenti sono indipendenti.
Registrare in `Unreleased` ogni modifica significativa fino a una release autorizzata.

## Unreleased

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

### Note candidate 1.2.0-beta.1 — non pubblicata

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
