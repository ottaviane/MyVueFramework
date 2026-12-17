# Registro delle modifiche

## 0.2.0.dev5 — 2026-12-17 — Fase 4C

- Conservato tutto il progetto di sviluppo in Modules/FirmaAgent nel repository
  MFW: 85 file sorgente, documentazione storica e verbale hardware inclusi.
- Ricreata la venv dai lock invariati; ambienti, cache e materiale crittografico
  generato esclusi dal versionamento. Nessuna nuova dipendenza o pacchetto OS.
- Ripuliti i riferimenti personali nei documenti; comandi indipendenti dalla
  directory storica e confronto HTTP 0.1 tramite fixture pubblica documentata.
- Guida DEVELOPMENT_SETUP, manifesto di pubblicazione, report PHASE4C, licenza
  MIT del repository e MFW_INTEGRATION revisione 7. Versione dev5 invariata.
- Nessuna integrazione funzionale o modifica runtime MFW. 3B sospesa;
  Fase 5 non iniziata e subordinata ad autorizzazione espressa.

## 0.2.0.dev5 — 2026-12-17 — Fase 4B

- Registro identità X.509 in RAM per contesti isolati, enumerazione pubblica e
  autenticata, identificativi opachi senza handle, duplicati/malformati e limiti
  di conservazione. Analisi di nomi, algoritmi, estensioni, policy e QC Statements.
- Classificazione distinta da validità, uso, trust/revoca/qualificazione: nessuna
  catena o natura qualificata dichiarata verificata senza verifica effettiva.
- Associazione rigorosa ai privati: ID/label non bastano; attributi pubblici o
  challenge esplicita RSA/EC, blocco delle ambiguità/incompatibilità e nessun fallback.
- Autenticazione solo locale nel worker seriale, sessioni isolate e chiuse per
  operazione, PIN in memoria/pipe e nessun retry; supporto architetturale pinpad
  collaudato soltanto in simulazione. Tutte le nuove API protette e locali.
- Selezioni specifiche per contesto, scadenza e invalidazione su cambi del token;
  observation_id additivo distingue reinserimenti mantenendo gli ID dispositivo.
- CLI JSON con getpass, diagnostica ridotta nei dati personali, cancellazione e
  timeout senza rilascio anticipato del worker. Vecchio /api/certificates rifiuta
  richieste prive di contesto senza provare il PIN su più token.
- Fixture SoftHSM2 4B per certificati privati/malformati, ID duplicati/differenti,
  chiavi incongruenti e senza CKA_SIGN, copie di certificati e challenge negativa.
- Esito finale: 327 test superati, inclusi i 237 precedenti, 89 unitari/simulati
  nuovi e 1 integrazione reale 4B; metadati personali scaduti eliminati ogni 30 s.
- README, direttive, manuale laboratorio, MFW_INTEGRATION revisione 6 e resoconto
  docs/PHASE4B.md. Nessuna nuova dipendenza/installazione, nessun nuovo PAdES,
  trust completo, UI o integrazione MFW. Fermarsi prima della Fase 5.

## 0.2.0.dev4 — 2026-12-17 — Fase 4A completata

- Verbalizzato il collaudo hardware parziale 3B riferito dall'utente, con prove
  sospese e obbligo di collaudo fisico prima del rilascio stabile; deroga 4A esplicita.
- Corretto DEGRADED permanente: esclusioni non approvate/disabilitate separate
  da guasti di moduli approvati, stato DEFERRED per BUSY, last_reason specifico
  e contatori providers. Consensi e controlli di caricamento invariati.
- Corretto available=false alla rimozione del lettore, preservando il contratto.
- Laboratorio SoftHSM2 opzionale isolato in tests/lab/softhsm: strumenti locali,
  profilo/store privati, due token, CA/certificati e chiavi non esportabili di
  test, varianti di validità/label/ID, verifica preliminare e pulizia circoscritta.
- Classificazione dichiarata SoftHSM come SOFTWARE_TOKEN senza eccezioni ai
  percorsi PKCS#11; nessun fallback hardware/software o nuovo endpoint.
- Test unitari/simulati e integrazione nativa opt-in --softhsm: gli esiti esclusi
  o bloccati per componente assente sono dichiarati, non certificati come PASS.
- README, AGENTS, roadmap 4A/4B e MFW_INTEGRATION revisione 5; nessuna nuova
  dipendenza Python. Esiti effettivi/installazioni in docs/PHASE4A.md.
- Completamento autorizzato: installati soltanto softhsm2/libsofthsm2/softhsm2-common
  2.6.1-2.2ubuntu3, dopo verifica repository e simulazione APT; nessun upgrade/rimozione.
- Collaudo nativo positivo: due token, 7 RSA/1 EC, 9 certificati, attributi di
  generazione interna/non esportabilità, CLI/API ordinarie, idempotenza, revoca,
  reset e pulizia; 237 test totali superati con integrazione reale abilitata.
- Ordinati i resoconti per ID perché l'enumerazione PKCS#11 non ha ordine garantito.
- Default dati sotto lo stato privato utente (XDG_STATE_HOME/.local/state o
  LOCALAPPDATA), con policy sugli antenati riusata senza riduzioni; evitato il
  percorso di sviluppo scrivibile da altri utenti e i root parziali in caso di rifiuto.
- Al termine rimane un profilo di laboratorio inizializzato e store pulito,
  senza PIN persistiti o servizio attivo. Versione dev4 invariata; 4B non avviata.

## 0.2.0.dev3 — 2026-12-17 — Fase 3A

- Registro centrale indipendente dalla UI: middleware, slot vuoti/occupati,
  lettori PC/SC e token distinti; categorie con evidenze, dati incerti e duplicati.
- Identità opache per profilo; seriali mancanti non producono identità persistenti
  arbitrarie. Storico privato con hash e tempi, mai PIN o seriali in chiaro.
- Sonde di inventario isolate e PC/SC opzionale via ctypes, ABI Linux/Windows;
  nessuna nuova dipendenza Python o installazione di sistema.
- Monitor configurabile: worker libero, coalescenza, throttle, backoff,
  snapshot datati, errore temporaneo distinto dalla rimozione e arresto sicuro.
- Corretto il completamento pubblico del worker dopo il rilascio del bookkeeping,
  evitando falsi BUSY tra due sonde consecutive senza liberare operazioni attive.
- API protette e CLI JSON per slots/devices/device/monitor/refresh/diagnostics;
  lo stato pubblico non espone più dettagli dei token.
- Prove reali Linux su lettore bit4id vuoto, OpenSC, GNOME Keyring e p11-kit;
  test automatici e procedura manuale 3B. MFW_INTEGRATION revisione 4.
- Sviluppo limitato alla Fase 3A; 3B e approvazione richieste per chiudere la Fase 3.
  Versione 0.1 preservata; nessun avvio della Fase 4.

## 0.2.0.dev2 — 2026-12-17 — Fase 2

- Introdotto registro middleware indipendente dalla UI, catalogo Linux/Windows
  e scoperta limitata anche alle registrazioni p11-kit di sistema.
- CLI locale JSON per aggiunta/rimozione, abilitazione, priorità, consenso con
  impronta, revoca e verifica; nessuna gestione di percorsi nativi via HTTP.
- Persistenza privata schema 1 con lock, scrittura atomica, validazione e
  deduplicazione di percorsi canonici/alias/hardlink.
- Compatibilità FIRMAAGENT_PKCS11 tramite importazione con impronta fissata;
  sostituzioni richiedono nuovo consenso, cambi di modulo caricato un riavvio.
- Analisi ELF/PE e controlli di permessi/provenienza prima del caricamento.
- Sonde native in processi separati: timeout, crash, dipendenze mancanti,
  interfaccia non compatibile, inizializzazione e assenza token distinti.
- Caricamento operativo centralizzato, previa verifica e senza fallback;
  integrazione nel worker seriale esistente senza cambiare selezione o PAdES.
- Aggiornati test, direttive di fase, README e MFW_INTEGRATION.md revisione 3.
  Esiti reali/simulati e limiti in docs/PHASE2.md. Nessuna nuova dipendenza Python,
  nessuna installazione di sistema e versione 0.1 preservata.

## 0.2.0.dev1 — 2026-12-17 — Fase 1

- Incluse automaticamente le origini della UI locale sulla porta configurata;
  origini esterne solo su whitelist esplicita, validata all’avvio senza wildcard.
- Validazione Host su tutti i percorsi, rigetto di Origin null/vuote/anomale o
  duplicate; proxy header non fidati e bind sempre su 127.0.0.1.
- Autenticazione delle API prima del parsing, confronto costante della chiave,
  preflight selettivi e CORS anche per i rifiuti di autenticazione.
- Session-key limitata al contesto locale e risposta non memorizzabile in cache.
- Operazioni PKCS#11 in un solo thread dedicato con coda limitata; risolto il
  conflitto asyncio.run di pyHanko. Certificati/stato condividono il worker.
- Stato responsivo tramite snapshot busy; cancellazione e disconnessione non
  liberano il dispositivo prima del cleanup. Lavori annullati in attesa saltati,
  shutdown con drenaggio sicuro, saturazione segnalata con 429.
- Messaggi di errore pubblici generici, senza input/PIN o dettagli del middleware.
- Aggiornati test e direttive di fase, README e MFW_INTEGRATION.md revisione 2.
  Esiti e limiti in docs/PHASE1.md; nessuna nuova dipendenza.
- Nessuna modifica a selezione certificati/chiavi, PAdES, UI, packaging, installer
  o integrazione MFW; versione 0.1 preservata. Fase 2 non avviata.

## 0.2.0.dev0 — 2026-12-17 — Fase 0

- Creata la versione 0.2 dalla baseline 0.1, escludendo ambiente virtuale, cache,
  temporanei e artefatti generati. La versione 0.1 rimane invariata.
- Predisposte direttive permanenti nella radice del progetto e nella 0.2.
- Centralizzata la sola identificazione della versione in `agent/__init__.py`;
  allineati metadati API, risposta di stato e titolo della UI.
- Documentati architettura, funzionalità presenti, limitazioni, installazione,
  roadmap e futura integrazione opzionale MFW.
- Creato `MFW_INTEGRATION.md` come registro tecnico permanente di integrazione.
- Separati input delle dipendenze dirette, lock runtime e lock di sviluppo;
  mantenute le versioni runtime già installate nella baseline.
  Pydantic, già presente tramite FastAPI, è dichiarato tra le dipendenze dirette.
- Lo scheletro di build Windows usa il file di sviluppo bloccato anziché
  installare PyInstaller senza vincoli; il build Windows resta da collaudare.
- Predisposta una nuova venv e il collaudo della baseline; risultati effettivi
  registrati in `docs/BASELINE_PHASE0.md`.
- Nessuna correzione funzionale: conservate le anomalie Origin, asincronia,
  PAdES e selezione di token/certificato/chiave. Nessuna integrazione MFW.

## 0.1.0 — baseline precedente

Prototipo con API locali, enumerazione PKCS#11, lettura certificati, percorso di
firma PDF e pagina diagnostica. Data di rilascio e collaudi hardware non
documentati; non dedotti dalle date dei file.
