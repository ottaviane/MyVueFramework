# FirmaAgent 0.2 — resoconto Fase 3A

> Resoconto storico: versioni, percorsi relativi e autorizzazioni descrivono quella fase.
> Per la collocazione ufficiale e i comandi correnti vedere [DEVELOPMENT_SETUP.md](DEVELOPMENT_SETUP.md).

Data: 2026-12-17. Versione applicativa: **0.2.0.dev3**.
Perimetro: rilevamento, registro, classificazione, monitoraggio, API/CLI e
predisposizione del collaudo hardware. Fasi 0–2 approvate; 3A autorizzata.

**Fase 3A completata. Fase 3 non ancora conclusa:** occorrono il collaudo
hardware 3B e la relativa approvazione. Sviluppo interrotto qui; nessuna Fase 4.

## Architettura e motivazioni

- `agent/devices/` separa inventario, PC/SC, identità, registro, monitor e client
  CLI dalla UI e dal motore PDF. Tutti i middleware abilitati e autorizzati
  partecipano all'inventario; il modulo operativo di firma resta selezionato
  secondo le regole Fase 2, senza nuove scelte di certificati/chiavi.
- Il registro distingue middleware, slot PKCS#11 (anche vuoti), lettori PC/SC e
  token. Associazione lettore/slot solo con nome esatto e univoco. Uno slot non
  prova un lettore fisico; un token presente non prova capacità di firma.
- Le sonde native già isolate in Fase 2 sono estese a C_GetSlotList(false),
  C_GetSlotInfo/C_GetTokenInfo. Nessuna sessione, certificato, chiave o PIN nel
  rilevamento. Timeout/crash restano confinati al sottoprocesso e controllati.
- PC/SC opzionale via ctypes e librerie OS già presenti: elenco e stato dei
  lettori, nessun SCardConnect/APDU. ABI Linux/Windows distinte, contesto sempre
  rilasciato nel finally. Evitata una dipendenza obbligatoria da pyscard.
- Monitor asincrono, operazioni native sullo stesso worker seriale delle firme.
  Solo worker libero, un ciclo attivo, richieste coalescenti, throttle 1 secondo,
  backoff per provider/PCSC fino a 300 s. Durante firma non si accoda polling;
  i lettori segnalati occupati fanno rinviare le sonde dei middleware.
- Completamento pubblico del worker successivo al rilascio del bookkeeping:
  corretta una corsa che causava falsi BUSY tra due sonde consecutive. Il blocco
  resta mantenuto fino al ritorno della funzione nativa/cleanup anche in caso
  di cancellazione. Le sessioni di firma non vengono interrotte dal monitor.
- Snapshot datati: errore temporaneo, risposta parziale o token illeggibile danno
  stato incerto (`present=null`, `stale=true`, `UNAVAILABLE`), senza falsa
  rimozione. REMOVED richiede un'osservazione positiva che confermi l'assenza.
  La cache iniziale generation=0/updated_at=null non prova assenza di hardware.
- Identità opache per profilo: seriale dichiarato + middleware + slot +
  produttore/modello; tempi persistenti in storico privato con hash, senza
  seriali/label in chiaro. Senza seriale, ID effimero durante sola presenza
  continua. Duplicati e stesso dispositivo esposto da più middleware non vengono
  fusi; `possible_duplicates` segnala soltanto la possibilità di duplicazione.
- Categorie con evidenze esplicite: GNOME SOFTWARE_TOKEN, p11-kit Trust
  TRUST_STORE, proxy noto VIRTUAL_TOKEN; SMART_CARD per interfaccia PC/SC
  correlata. USB_TOKEN limitato a profilo dichiarato YKCS11 riconosciuto;
  trasporto fisico/autenticità non attestati. Altri casi insufficienti UNKNOWN.
  `physical_identity_confirmed=false` evita di dichiarare accertamenti assenti.

Dettagli contrattuali, fonti ABI e criteri di classificazione in
[MFW_INTEGRATION.md §19](../MFW_INTEGRATION.md#19-inventario-e-monitoraggio--fase-3a).

## API, CLI e configurazione

API nuove protette da X-FirmaAgent-Key, Host/Origin/CORS Fase 1:

| Metodo | Percorso | Funzione |
| --- | --- | --- |
| GET | /api/middleware/slots | Middleware, lettori e slot da cache |
| GET | /api/devices | Token/dispositivi da cache, compresi storici |
| GET | /api/devices/{device_id} | Singolo record, 404 se inesistente |
| GET | /api/device-monitor | Stato/configurazione/contatori del monitor |
| POST | /api/device-monitor/refresh | 202, accepted/reason immediati; nessuna attesa nativa |
| GET | /api/device-monitor/diagnostics | Diagnostica controllata dei provider |

Le GET sono letture dello snapshot. Nessuna scrittura di percorsi/consensi nativi
via HTTP. Lo stato pubblico conserva token.present/error/busy, ma tokens=[];
seriali, label e ID persistenti richiedono autenticazione. Dati hardware e
diagnostica autenticati con Cache-Control no-store.

CLI JSON `python -m agent.middleware` con sottocomandi `slots`, `devices`,
`device ID`, `monitor`, `refresh [--wait --timeout 30]`, `diagnostics`.
Normalmente client del servizio, con bootstrap chiave solo locale e senza proxy;
non stampa/salva la chiave e non avvia un secondo scanner. URL solo HTTP
127.0.0.1/localhost con porta esplicita, senza credenziali/path/query.
Solo a servizio fermo `slots/devices/diagnostics --offline` ammettono una
scansione locale isolata; profilo globale `--config-dir` prima del sottocomando.
Non esiste fallback automatico da HTTP a offline.

Configurazione all'avvio: FIRMAAGENT_DEVICE_MONITOR=1, DEVICE_INTERVAL=5 s
(1–3600), DEVICE_TIMEOUT=5 s per sonda (0.1–60), FIRMAAGENT_PCSC=1; per le due
variabili abbreviate usare il prefisso completo FIRMAAGENT_. Switch solo 0/1,
valori numerici finiti e nel range, altrimenti avvio rifiutato. Il primo ciclo
attende un intervallo. Con monitor automatico disabilitato il refresh manuale
resta disponibile. Arresto: timer/ciclo cancellati, poi attesa worker fuori dal
loop HTTP; una sonda in corso termina o raggiunge il timeout prima dell'uscita.

## Rilevamento reale Linux

Ambiente effettivo: Ubuntu 24.04.5 x86_64, CPython 3.12.3, librerie Python dei
lock Fase 0/2. Profilo temporaneo separato con i tre moduli già autorizzati per
il collaudo Fase 2; nessuna modifica al profilo operativo dell'utente.

Osservazione del 2026-12-17, circa 10:26 UTC:

| Componente | Esito reale |
| --- | --- |
| PC/SC | PCSC_READY, lettore `bit4id miniLector-EVO 00 00`, disponibile, non occupato, carta assente |
| OpenSC Project 0.25 | NO_DEVICES; **1 slot vuoto** corrispondente al nome del lettore, vendor slot BIT4ID |
| GNOME Keyring 1.1 | INITIALIZED; 4 slot/token, tutti SOFTWARE_TOKEN |
| PKCS#11 Kit 0.25 | INITIALIZED; 1 slot/token System Trust, TRUST_STORE |
| Totale inventario | 3 middleware, 1 lettore PC/SC, 6 slot (1 vuoto), 5 token software/trust; nessun token fisico presente osservato |
| CLI offline effettiva | Exit 0, generation 1, cinque token con le stesse categorie; nessun conflitto di event loop |

Pacchetti presenti già prima della fase: opensc/opensc-pkcs11
0.25.0~rc1-1ubuntu0.2; pcscd 2.0.3-1build1; libccid 1.5.5-1;
p11-kit/p11-kit-modules/libp11-kit0 0.25.3-4ubuntu2.2;
gnome-keyring-pkcs11 46.1-2ubuntu0.2. Le versioni delle librerie PKCS#11 sopra
sono quelle dichiarate da C_GetInfo, distinte dalle versioni dei pacchetti.

**Non eseguiti realmente:** inserimento/estrazione carta, rimozione/ricollegamento
lettore, token USB, più lettori contemporanei, firma con carta, Windows nativo.
La lettura di un lettore vuoto non sostituisce queste prove. Nessun dispositivo
è stato scollegato o modificato da Codex durante il lavoro.

## Test automatici

Comando finale eseguito dalla directory 0.2, come utente ordinario:

```bash
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider
```

Il launcher degli strumenti richiede accesso fuori sandbox per socket loopback,
IPC desktop e metadati dei file di sistema: non è un'esecuzione con sudo.
Il sandbox rimappa altrimenti gli UID dei percorsi di sistema; non sono stati
indeboliti i controlli dei percorsi per aggirarlo.

Esito finale riportato dopo la verifica: **211 test superati**, inclusi i **146
preesistenti** e **65 nuovi**. Conservati i casi precedenti; aggiornati versione,
contratto OpenAPI e vincolo di assenza di configurazione nativa HTTP, che ora
ammette esclusivamente la nuova consultazione GET /api/middleware/slots.
Il socket di prova usa SO_REUSEADDR per evitare collisioni con TIME_WAIT tra
esecuzioni consecutive sulla porta obbligatoria 18765.

| Tipo di collaudo | Ambito e valore del risultato |
| --- | --- |
| Registro e dispositivi simulati | Nessun middleware/lettore, lettore vuoto, carta inserita/estratta, token USB dichiarato, scollegamento/ricollegamento, più slot/provider, duplicati fra middleware, seriali mancanti/duplicati, recupero, cache incerta |
| Concorrenza reale con backend simulato | Worker/thread/event loop reali; polling durante firma prolungata, 100 refresh senza coda, coalescenza, throttle, backoff, errore di un provider indipendente dall'altro, rimozione durante firma simulata, cancellazione e shutdown senza rilascio anticipato |
| API/CLI effettive con dati simulati o vuoti | Autenticazione su tutte le API, protezioni Host/Origin, privacy stato pubblico, contratti singolo record/cache/refresh, JSON da processi CLI distinti e URL locali rigorosi |
| PC/SC simulato | ABI Linux/Windows, elenco vuoto/pieno, stato carta, rilascio contesto anche in eccezione; non dimostra funzionamento nativo Windows |
| Sonde native effettive su librerie C sintetiche | Crash/timeout eseguiti realmente e confinati, inclusa nuova modalità inventario; nessun hardware reale coinvolto |
| Storage e consenso | Storico privato/riavvio, nessun seriale in chiaro, rifiuto FIFO/symlink/schema/permessi errati, moduli disabilitati/non approvati e revoca durante la scansione |
| Verifiche OpenSC reali preesistenti | Inizializzazione senza login e uso nel worker; non costituiscono firma hardware |
| Rilevamento reale manuale automatizzato | Tre moduli OS, lettore vuoto e CLI offline come nella tabella precedente |

Le prove simulate non sono spacciate per prove hardware. Non aggiunti test di
firma crittografica reale, selezione certificati o PAdES. UI invariata: nessuna
compilazione frontend pertinente a questa fase.

## Verifiche di sicurezza e dipendenze

- Bind esclusivamente 127.0.0.1, porta predefinita 18765; Host e Origin rigorosi,
  rifiuto null/anomalie e wildcard, preflight selettivo e chiave API conservati.
- Anche ID inesistenti richiedono chiave. Nessun percorso di configurazione o
  libreria nativa nelle nuove API; descrizioni slot/token restano dati del
  middleware esclusivamente autenticati e possono contenere nomi di archivi.
- Sonde solo per moduli abilitati e approvati con impronta; ricontrollo consenso
  e impronta prima/dopo inventario; nessun consenso ottenibile dalle API web.
- Diagnostica controllata senza messaggi di eccezioni/driver, PIN o segreti;
  storico con hash e tempi e permessi privati; limiti di messaggi e protocolli.
- Isolamento dei crash/timeout confermato, worker seriale e niente polling in
  coda dietro la firma; cancellazione non libera un dispositivo ancora in uso.
- La sonda rimane isolamento di stabilità, **non sandbox di codice nativo**.
  Un modulo autorizzato mantiene i permessi utente. Nessun processo locale
  ostile viene autenticato dal bootstrap locale; pairing esterno resta futuro.

**Dipendenze introdotte: nessuna.** ctypes/asyncio/urllib/uuid appartengono alla
standard library. Nessuna installazione di sistema o modifica a servizi/driver.
I sei file requirements/lock sono invariati; ambiente con 44 distribuzioni senza
pip (35 runtime e 9 sviluppo aggiuntive, come in Fase 2).
PC/SC è dipendenza OS opzionale per i lettori, ma può essere richiesto dal
middleware scelto per l'accesso alla carta. Dettagli Linux/Windows, driver e
permessi in MFW_INTEGRATION revisione 4, §19.2.

## File creati e modificati

Tutti relativi a `0.2/`. **16 creati, 16 modificati, nessuna eliminazione.**

Creati:

```text
agent/devices/__init__.py
agent/devices/backend.py
agent/devices/cli.py
agent/devices/diagnostics.py
agent/devices/history.py
agent/devices/inventory.py
agent/devices/model.py
agent/devices/monitor.py
agent/devices/pcsc.py
docs/PHASE3.md
docs/PHASE3_HARDWARE_TEST.md
tests/test_devices_api_cli.py
tests/test_devices_history_backend.py
tests/test_devices_model.py
tests/test_devices_monitor.py
tests/test_devices_pcsc_probe.py
```

Modificati:

```text
AGENTS.md
CHANGELOG.md
MFW_INTEGRATION.md
README.md
agent/__init__.py
agent/config.py
agent/device_worker.py
agent/main.py
agent/middleware/__main__.py
agent/middleware/catalog.json
agent/middleware/probe.py
agent/middleware/registry.py
agent/middleware/storage.py
agent/security.py
tests/test_baseline.py
tests/test_middleware_registry.py
```

Nessuna modifica a signing.py, token.py, pagina web, launcher, packaging o
requirements. MFW_INTEGRATION aggiornato alla **revisione 4**: architettura,
contratti e privacy dello stato pubblico corretti; §19 documenta modello,
classificazione/identità, PC/SC e pacchetti OS, driver/permessi, monitor e
concorrenza, API/CLI/codici, procedure e requisiti futuri Installer/Doctor,
distinguendo server MFW e postazione. Nessuna integrazione MFW effettiva.

## Limiti residui e collaudo 3B

La procedura [PHASE3_HARDWARE_TEST.md](PHASE3_HARDWARE_TEST.md) contiene comandi
Linux eseguibili e risultati attesi per tutti i dieci punti richiesti: avvio
senza dispositivi, collegamento lettore, inserimento carta, consultazione,
estrazione, scollegamento, riconnessione senza riavvio, eventuale secondo
dispositivo/token USB, diagnostica e arresto. Include profilo separato,
consenso locale mirato e modello di verbale; nessuna installazione autorizzata.

Restano da verificare hardware 3B e Windows reale, middleware proprietari non
presenti e compatibilità di specifiche carte/token. PC/SC può esporre lettori
virtuali e non fornisce qui topologia USB né seriale fisico affidabile. I profili
USB sono limitati; UNKNOWN è una risposta corretta. Identità limitata dai dati
del modulo, dalla permanenza dello slot e dello storico; nessuna fusione fisica.

Polling osserva cambiamenti tra campioni, non eventi garantiti: inserimenti
brevissimi possono sfuggire, con firma attiva si conserva la cache; errori
prolungano la rilevazione per backoff. Limiti: 256 slot/provider, 256 lettori,
2048 record dispositivi nell'API con flag truncated, 4096 identità recenti nello
storico. Il ciclo può durare la somma dei timeout dei provider; HTTP e GET cache
restano disponibili. PC/SC segnala occupazione ma non è un lock contro altri
processi: non eseguire altri agenti/sonde offline o applicazioni sulla carta
durante una firma. Il percorso legacy di firma nel processo principale mantiene
i limiti dei driver bloccati della Fase 1.

Nessuna capacità nuova di autenticazione PIN, selezione certificati/chiavi,
PAdES, GUI, installer definitivo o integrazione esterna. Firma reale e verifica
indipendente restano fuori dal collaudo svolto. Nessun impedimento software
residuo rilevato per il perimetro 3A; accettazione hardware ancora pendente.

## Integrità della versione 0.1

Confrontata fotografia completa prima/dopo: **3.853 voci identiche** per percorso,
tipo, permessi, dimensione, mtime_ns, target dei symlink e SHA-256 dei file,
compreso l'ambiente virtuale e le cache esistenti. Nessuna aggiunta o rimozione.
Le prove sulla baseline storica disabilitano la scrittura del bytecode.

Impronta canonica del manifesto ordinato per percorso, JSON a chiavi ordinate
senza spazi, uguale prima e dopo:

```text
aa5758dfe2623a45668af1a05bdf2d775a6d11e70bbb7961bfbcfb56a5b27314
```

Confermata l'integrità della 0.1. Fase 3A conclusa; attendere collaudo e
approvazione 3B. Nessuno sviluppo della Fase 4 eseguito.
