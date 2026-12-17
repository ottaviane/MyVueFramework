# FirmaAgent 0.2 — sviluppo, Fase 4C

## Collocazione ufficiale — Fase 4C

FirmaAgent **0.2.0.dev5** risiede in `Modules/FirmaAgent/` del repository
[MyVueFramework](https://github.com/ottaviane/MyVueFramework), branch `main`.
Questa copia è il riferimento ufficiale per lo sviluppo successivo; le copie
storiche restano preservate. Il progetto rimane autonomo: nessuna integrazione
funzionale con MFW e nessuna dipendenza obbligatoria del framework.
Il modulo sarà installabile opzionalmente in futuro. SoftHSM2 è soltanto una
dipendenza opzionale di sviluppo/collaudo. La 3B è sospesa; la 5 non è iniziata.

Guida per un nuovo clone: [docs/DEVELOPMENT_SETUP.md](docs/DEVELOPMENT_SETUP.md).
Trasferimento, verifiche e pubblicazione: [docs/PHASE4C.md](docs/PHASE4C.md).
Inventario completo: [docs/PUBLICATION_MANIFEST.md](docs/PUBLICATION_MANIFEST.md).
Codice originale sotto [licenza MIT](LICENSE), coerente con la licenza MFW;
dipendenze esterne non incluse, con licenze proprie. Middleware proprietari e
SoftHSM2 non sono redistribuiti nel repository.

Versione applicativa: **0.2.0.dev5**. Prototipo sperimentale di agente locale
Python per dispositivi PKCS#11 e firma PDF. La Fase 4B introduce un gestore
centralizzato delle identità X.509, associazione delle chiavi e autenticazione
locale per operazioni esplicite; conserva laboratorio SoftHSM2 opzionale,
inventario e protezioni delle fasi precedenti. La versione 0.1
rimane invariata; il percorso documentale legacy non usa ancora le selezioni 4B
e il profilo PAdES non è consolidato.

**Non pronto per la produzione.** Una API implementata non equivale a una firma
collaudata. Verificato su Linux un lettore senza carta; collaudo smart card/token USB
e Windows ancora da eseguire.

## Architettura e funzionalità

FirmaAgent è autonomo: non richiede MFW, Laravel o altri framework applicativi.
Il servizio FastAPI/Uvicorn ascolta esclusivamente su `127.0.0.1`, porta
predefinita `18765`; una pagina HTML/CSS/JavaScript offre una UI diagnostica.

| Responsabilità | File attuali |
| --- | --- |
| Versione applicativa | `agent/__init__.py` |
| Configurazione servizio | `agent/config.py` |
| Registro e configurazione middleware | `agent/middleware/` |
| Confine Host/Origin e autenticazione | `agent/security.py` |
| Esecuzione seriale delle operazioni PKCS#11 | `agent/device_worker.py` |
| Inventario e monitoraggio | `agent/devices/` |
| Stato legacy token | `agent/token.py` |
| Identità/certificati, contesti e sessioni isolate | `agent/identities/` |
| Validazione PDF e percorso di firma | `agent/signing.py` |
| API e avvio servizio | `agent/main.py`, `run.py` |
| Interfaccia browser | `web/index.html` |

Sono presenti stato del servizio, enumerazione dei token, lettura dei certificati
mediante PIN, caricamento PDF fino a 30 MiB, controllo del formato e rifiuto dei
PDF cifrati, percorso di firma con coordinate manuali o firma invisibile e
restituzione del PDF al browser. Le API sensibili controllano chiave di sessione
e Origin. Non esiste un'applicazione desktop: `pywebview` è una dipendenza
ereditata, non utilizzata dal codice.

## Stabilizzazione del servizio — Fase 1

Sono accettate automaticamente le origini locali `http://127.0.0.1:18765` e
`http://localhost:18765` (adattate alla porta configurata). Non sono autorizzate
origini esterne per impostazione predefinita. `FIRMAAGENT_ORIGINS` consente di
aggiungere origini HTTP(S) esplicite, canoniche e separate da virgole, ad esempio
`https://mfw.example`: è una predisposizione di configurazione, non un pairing
con MFW. Non usare wildcard, `null`, credenziali, path, query o frammenti.
Una configurazione non valida impedisce l’avvio.

Ogni richiesta deve avere un solo Host, `127.0.0.1:18765` o `localhost:18765`,
con la porta configurata. Non sono accettati domini esterni, alias, porte diverse
oppure header duplicati. I proxy header non sono fidati. Il bind resta IPv4
loopback; il servizio non è pubblicato sulla LAN.

Origin assente è consentita per client locali, mantenendo la chiave sulle API
protette; Origin vuota, `null`, duplicata, anomala o non autorizzata è rifiutata.
Le API token/certificati/firma richiedono `X-FirmaAgent-Key`; il controllo precede
il parsing del body. I preflight CORS autorizzati non richiedono la chiave, ma non
sostituiscono l’autenticazione. La chiave di sessione può essere ottenuta solo dal
contesto locale, anche con Origin locale; la risposta ha `Cache-Control: no-store`.
Un’origine esterna esplicitamente autorizzata non può ottenere la chiave.

Le operazioni bloccanti su dispositivi, certificati e firma passano attraverso
un solo thread dedicato per istanza. La coda ammette al massimo otto lavori,
compreso quello attivo; ulteriori richieste ricevono 429 con `Retry-After`.
Il metodo sincrono di pyHanko può così usare il proprio event loop senza bloccare
quello HTTP. Usare l’avvio previsto `run.py`, con un solo processo; non è
implementato un coordinamento tra istanze indipendenti.

Durante un’operazione, stato e token restituiscono l’ultima osservazione con
`busy=true`, senza accedere contemporaneamente al middleware. Prima della prima
osservazione, `present=null` indica stato non ancora noto. Una richiesta
annullata/disconnessa cancella un lavoro ancora in coda; una firma già iniziata
continua fino alla chiusura sicura della sessione. Non vengono interrotti thread
nativi. Anche l’arresto del servizio attende il lavoro attivo. Gli errori pubblici
non riportano messaggi del middleware, percorsi locali o valori di input.

## Middleware PKCS#11 — Fase 2

Il registro è indipendente dalla UI e dal produttore. Cerca nomi noti OpenSC e
Bit4id (anche distribuiti con Aruba/InfoCert) in directory mirate; su Linux legge
anche registrazioni di sistema p11-kit. Le regole sono in
`agent/middleware/catalog.json`: nessuna scansione ricorsiva, PATH o profilo del
browser. Su Windows usa directory OS ottenute dalle API, con controlli ACL;
il funzionamento nativo Windows resta da collaudare.

**Rilevato non significa autorizzato o collaudato.** Ogni modulo richiede consenso
locale con SHA-256 prima del caricamento. La sonda inizializza/finalizza in un
processo separato, con timeout predefinito 5 secondi, e non inserisce PIN.
`NO_DEVICES` è un esito positivo. Gli slot esposti possono essere software:
un modulo di trust o portachiavi inizializzato non dimostra la presenza di
una smart card o la capacità di firma qualificata.

La gestione è da terminale, non via API web:

```bash
.venv/bin/python -m agent.middleware list
.venv/bin/python -m agent.middleware add '/percorso/attendibile/modulo.so' --name 'Modulo locale' --priority 10
.venv/bin/python -m agent.middleware authorize ID --sha256 IMPRONTA_SHA256_MOSTRATA_DA_LIST
.venv/bin/python -m agent.middleware verify ID --timeout 5
.venv/bin/python -m agent.middleware priority ID 5
.venv/bin/python -m agent.middleware disable ID
.venv/bin/python -m agent.middleware enable ID
.venv/bin/python -m agent.middleware revoke ID
.venv/bin/python -m agent.middleware remove ID
```

Sostituire ID e impronta con i valori effettivi. Su Windows usare
`.\.venv\Scripts\python.exe`. Tutti i risultati CLI sono JSON. Una priorità
numericamente minore precede le altre: default manuale 10, catalogo noto 100,
registrazioni generiche di sistema 1000. Disabilitare i moduli non destinati
all'uso operativo; non vengono tentati PIN su più middleware come fallback.

Le configurazioni persistono in `middleware.json`, schema 1: Linux
`${XDG_CONFIG_HOME:-~/.config}/firmaagent/`, Windows `%LOCALAPPDATA%/FirmaAgent/`.
`FIRMAAGENT_CONFIG_DIR` o `--config-dir` (CLI) permettono una directory privata
alternativa. Non modificare a mano il consenso: utilizzare authorize/revoke.

`FIRMAAGENT_PKCS11` resta compatibile: impostarla è il consenso esplicito legacy,
importato e fissato una sola volta nel registro, anche tramite il comando
`import-env`. Un aggiornamento/sostituzione della libreria richiede nuova
approvazione; il cambio di una libreria già caricata richiede il riavvio del
processo. Nessun aggiornamento automatico delle impronte e nessun caricamento
di una libreria alternativa dopo errore. Senza variabile legacy viene scelto
il primo modulo approvato e abilitato secondo priorità.

Permessi e percorso canonico vengono verificati, con deduplicazione di alias e
hardlink. Le directory temporanee sono escluse dalla scoperta automatica.
Le verifiche native precedono il caricamento operativo, sempre dal worker
seriale della Fase 1. **Il sottoprocesso non è una sandbox di sicurezza**:
una libreria autorizzata esegue codice con i permessi dell'utente.

Codici, formato, percorsi e risultati reali sono descritti in
[docs/PHASE2.md](docs/PHASE2.md) e nel registro MFW revisione 7.

## Lettori, slot e dispositivi — Fase 3A

Il monitor enumera tutti gli slot, vuoti e occupati, di ogni middleware abilitato
e autorizzato. PC/SC opzionale identifica i nomi dei lettori senza connessioni
alla carta, APDU o PIN. Uno slot non prova la presenza di un lettore fisico;
la presenza di un token non prova capacità di firma. Le categorie sono
`SMART_CARD`, `USB_TOKEN`, `SOFTWARE_TOKEN`, `TRUST_STORE`, `VIRTUAL_TOKEN`,
`UNKNOWN`, con evidenze esplicite e identità fisica non attestata. GNOME Keyring
e p11-kit Trust sono rispettivamente software e trust store. I profili USB
riconosciuti sono limitati: dispositivi con evidenze insufficienti restano UNKNOWN.

L'inventario è uno snapshot datato. Un errore temporaneo imposta `present=null`,
`stale=true`, `UNAVAILABLE`; una rimozione è confermata solo da una scansione
positiva completa. Con seriale, gli ID opachi per profilo sono stabili entro
middleware e slot; senza seriale, valgono solo per la presenza continua osservata.
Seriali duplicati o esposizioni attraverso più middleware restano separati,
con `possible_duplicates`. Lo storico privato salva hash e tempi, mai seriali
in chiaro. Cambiare profilo/storico o slot può cambiare ID.

Configurazione letta all'avvio:

| Variabile | Default | Valori |
| --- | --- | --- |
| FIRMAAGENT_DEVICE_MONITOR | 1 | 0/1: polling automatico |
| FIRMAAGENT_DEVICE_INTERVAL | 5 | Secondi, 1–3600 |
| FIRMAAGENT_DEVICE_TIMEOUT | 5 | Timeout di ciascuna sonda, 0.1–60 secondi |
| FIRMAAGENT_PCSC | 1 | 0/1: lettori PC/SC opzionali |

Il primo polling avviene dopo un intervallo. Il monitor usa il worker soltanto
libero, un ciclo attivo alla volta e almeno un secondo tra refresh; non accoda
sonde dietro alle firme. Errori dei provider hanno backoff esponenziale fino a
300 secondi. Firma già attiva e lettore segnalato occupato rinviano le sonde.
Le GET nuove consultano la cache senza contattare il dispositivo.

Con il servizio in esecuzione:

```bash
.venv/bin/python -m agent.middleware slots
.venv/bin/python -m agent.middleware devices
.venv/bin/python -m agent.middleware device ID_DISPOSITIVO
.venv/bin/python -m agent.middleware monitor
.venv/bin/python -m agent.middleware refresh --wait --timeout 30
.venv/bin/python -m agent.middleware diagnostics
```

Output JSON. Per una porta diversa aggiungere `--url http://127.0.0.1:PORTA` a
ciascun comando. Nessuna chiave viene stampata o persistita dalla CLI. Solo con
servizio fermo, `slots`, `devices`, `diagnostics` ammettono `--offline` e la
precedente opzione globale `--config-dir /directory/privata`; nessun fallback
automatico offline. Non lanciare sonde/verify da un altro processo durante una firma.

API tutte protette da `X-FirmaAgent-Key`: GET `/api/middleware/slots`,
`/api/devices`, `/api/devices/{device_id}`, `/api/device-monitor`,
`/api/device-monitor/diagnostics`; POST `/api/device-monitor/refresh` risponde
202 e indica `accepted` e `reason`, senza attendere le sonde. Restano Host,
Origin e CORS della Fase 1. Lo stato pubblico `/api/status` conserva la forma
`token`, ma `tokens=[]`: dettagli hardware solo negli endpoint autenticati.

**Verifica Linux effettiva:** bit4id miniLector-EVO senza carta via PC/SC e
slot OpenSC vuoto; quattro token GNOME software e un p11-kit Trust.
Nessun pacchetto installato; PC/SC usa ctypes e librerie OS già disponibili.
Windows ha adattamento ABI e test simulati, nessun collaudo nativo.

Resoconto: [docs/PHASE3.md](docs/PHASE3.md). Procedura Linux direttamente
eseguibile: [docs/PHASE3_HARDWARE_TEST.md](docs/PHASE3_HARDWARE_TEST.md).
**3A approvata; 3B parziale e sospesa per indisponibilità della smart card.**
L’utente ha autorizzato la 4A in deroga al precedente blocco; il collaudo fisico
resta obbligatorio prima del rilascio stabile.
Verbale riferito dall’utente: [PHASE3_HARDWARE_REPORT.md](docs/PHASE3_HARDWARE_REPORT.md).

## Laboratorio virtuale e anomalie — Fase 4A

Corrette le anomalie riferite nel collaudo 3B: middleware rilevati ma non
approvati e middleware disabilitati restano esclusi dal caricamento e non
provocano da soli DEGRADED. Guasti dei provider approvati e problemi PC/SC
restano espliciti in last_reason; BUSY è uno stato DEFERRED. Lo stato del
monitor riporta anche contatori `providers`. Un lettore rimosso ora ha
`available=false`, coerente con la sua disponibilità operativa corrente.

Gli strumenti opzionali in `tests/lab/softhsm/` usano SoftHSM2 attraverso il
registro e PKCS#11 ordinari: due token software, CA TEST ONLY, chiavi RSA ed EC
se supportate generate dentro il token e non esportabili, certificati validi,
scaduti/futuri, orfani e label duplicate con ID distinti. Profilo e token store
privati e separati; niente PIN su disco/argv/env, niente driver fisici o trust
store OS. Non introduce selezione applicativa certificati, PIN o firma PDF.

```bash
.venv/bin/python tests/lab/softhsm/lab.py check
.venv/bin/python tests/lab/softhsm/lab.py init
.venv/bin/python tests/lab/softhsm/lab.py tokens
.venv/bin/python tests/lab/softhsm/lab.py material
.venv/bin/python tests/lab/softhsm/lab.py verify
.venv/bin/python tests/lab/softhsm/lab.py status
# Terminale A: servizio isolato sulla porta 18766
.venv/bin/python tests/lab/softhsm/lab.py agent
# Terminale B: API/CLI ordinarie protette, senza accessi nativi aggiuntivi
.venv/bin/python tests/lab/softhsm/lab.py run -- devices
# Solo dopo arresto del servizio del laboratorio
.venv/bin/python tests/lab/softhsm/lab.py clean
```

Installati con autorizzazione separata i soli softhsm2/libsofthsm2/softhsm2-common
2.6.1-2.2ubuntu3; nessun aggiornamento/rimozione o installazione automatica.
Laboratorio reale verificato: 2 token, 8 chiavi (7 RSA, 1 EC) e 9 certificati;
**237 test superati con --softhsm**. Dati privati fuori dal sorgente in
`${XDG_STATE_HOME:-$HOME/.local/state}/firmaagent-softhsm-lab`, con controlli
sugli antenati invariati. Dopo la dimostrazione il profilo resta inizializzato
e lo store pulito: scegliere nuovi PIN fittizi tramite tokens/material.
SoftHSM2 resta solo per sviluppo/collaudo, senza fallback a token software. Nessuna nuova dipendenza Python nei lock. La suite ordinaria
esclude esplicitamente le prove native; `pytest --softhsm` le abilita se il
componente è disponibile. SKIP non significa prova superata.

Comandi completi, prerequisiti e confini di pulizia:
[SOFTHSM_LAB.md](docs/SOFTHSM_LAB.md). Esiti effettivi e stato della 4A:
[PHASE4A.md](docs/PHASE4A.md). **4A approvata; 4B autorizzata e completata**
come descritto di seguito. La 3B fisica resta sospesa.

## Identità X.509, chiavi e autenticazione — Fase 4B

Il nuovo gestore `agent/identities/` enumera i certificati del dispositivo scelto,
analizza X.509 e distingue categoria, tempo, utilizzi, associazione privata,
trust/revoca/qualificazione. Catene, OCSP e CRL restano **non verificati**;
QC Statements e policy sono dichiarazioni, non prove di qualificazione.
Idoneità tecnica preliminare non significa firma pronta per la produzione.

Contesti espliciti in RAM (massimo 128, durata 300 s), selezioni separate per
middleware/dispositivo/certificato/chiave. Nessun handle nativo persistente, PIN
salvato, login mantenuto o prima chiave arbitraria nel nuovo percorso.
Rimozione/sostituzione, nuova osservazione dopo un'interruzione, revoca/cambio
modulo, scadenza e associazioni ambigue impediscono l'uso. Prima dell'uso futuro
serve sempre rivalidazione nella sessione della firma, prevista dalla Fase 5.

Le operazioni passano dal worker seriale e da processi isolati con sessione
singola; PIN solo locale, senza retry automatici. La challenge è esplicita con
scopo VERIFY_KEY_ASSOCIATION e non firma dati/documenti scelti dal client.
I nuovi endpoint sono tutti locali con chiave API; anche un'origine esterna
in whitelist è esclusa, compresi preflight. Il monitor non chiede PIN.

Con servizio avviato (oppure tramite `lab.py run --` sulla porta del laboratorio):

```bash
.venv/bin/python -m agent.middleware refresh --wait
.venv/bin/python -m agent.middleware identities DEVICE_ID
.venv/bin/python -m agent.middleware identity-auth CONTEXT_ID
.venv/bin/python -m agent.middleware identity CONTEXT_ID CERTIFICATE_ID
.venv/bin/python -m agent.middleware identity-verify CONTEXT_ID CERTIFICATE_ID KEY_ID
.venv/bin/python -m agent.middleware identity-select CONTEXT_ID CERTIFICATE_ID KEY_ID
.venv/bin/python -m agent.middleware identity-validate CONTEXT_ID
.venv/bin/python -m agent.middleware identity-diagnostics CONTEXT_ID
.venv/bin/python -m agent.middleware identity-close CONTEXT_ID
```

Gli ID provengono dal JSON precedente. PIN acquisito con getpass in terminale
interattivo, mai come parametro. --protected-path predispone lettori con pinpad
solo se il token dichiara tale capacità: **hardware non collaudato**. Un'eventuale
rivalidazione con nuova challenge richiede --challenge esplicito; non viene
eseguita automaticamente per chiavi EC prive di attributi pubblici leggibili.
Nessuna modalità offline per contesti che devono vivere nel servizio.

Il vecchio POST /api/certificates restituisce SELECTION_REQUIRED senza provare
il PIN su tutti i token. Usare il nuovo flusso per dispositivo. La UI non è
stata modificata. Il prototipo ereditato /api/sign resta separato, non consuma le
selezioni 4B e non è il nuovo motore PAdES: il suo consolidamento e collegamento
alle identità rivalidate appartengono alla Fase 5. Non usarlo per inferire
l'idoneità di un'identità selezionata; nessuna firma documentale aggiunta in 4B.

Esito definitivo: **327 test superati**, inclusi i 237 precedenti e il nuovo
collaudo reale SoftHSM2 delle identità; nessun test escluso.
Test e limiti: [PHASE4B.md](docs/PHASE4B.md). Contratti completi e codici:
[MFW_INTEGRATION.md §21](MFW_INTEGRATION.md#21-identità-digitali--fase-4b).
**4B completata; sviluppo fermo in attesa di autorizzazione alla Fase 5.**

## Limitazioni residue

1. Profilo PAdES non selezionato esplicitamente; non dichiarare PAdES verificato.
2. Primo token selezionato senza scelta esplicita di certificato e chiave.
3. Collaudato il rilevamento di un lettore vuoto; hotplug/carta/firma reali pendenti in 3B. I test di firma usano simulazioni.
4. Compatibilità Windows non verificata.

Mancano installer definitivo, installazione guidata dei driver, anteprima
PDF, selezione grafica della firma, batch/multifirma, login CNS, verifica
indipendente delle firme, LTV, pairing sicuro con applicazioni esterne e
autoaggiornamento. I controlli delle coordinate e la gestione degli errori
richiedono consolidamento. La lettura del nome di un certificato non autentica
l'utente.

## Installazione e avvio

Python **3.11+** è il requisito dichiarato ereditato. La baseline verificata in
questa fase è **CPython 3.12.3, Linux x86_64**; usare questa combinazione per
riprodurre l'ambiente. Windows e altre versioni Python richiedono un collaudo
separato. Non riutilizzare `.venv` tra sistemi operativi o tra versioni del progetto.

Su Linux, dalla directory `Modules/FirmaAgent/` del clone MFW:

```bash
python3 -m venv .venv
.venv/bin/python -m pip install -r requirements.txt
.venv/bin/python -m pip check
export FIRMAAGENT_PKCS11='/percorso/verificato/modulo.so'
.venv/bin/python run.py
```

Aprire `http://127.0.0.1:18765/`. Il servizio può avviarsi senza middleware
autorizzato per la diagnostica; in quel caso segnala la configurazione mancante
e non può firmare. La variabile PKCS#11 è opzionale se il registro contiene
già un modulo approvato e abilitato.
Lo script `bash start_linux.sh` crea la venv se manca, installa le dipendenze
bloccate e avvia il servizio. Non avvia automaticamente il browser.

Procedura Windows prevista, **non collaudata**, in PowerShell:

```powershell
py -3.12 -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe -m pip check
$env:FIRMAAGENT_PKCS11='C:\percorso\verificato\modulo.dll'
.\.venv\Scripts\python.exe run.py
```

È conservato `start_windows.bat`. Il lock è una fotografia Linux: eventuali
dipendenze condizionali Windows devono ancora essere risolte e bloccate su
Windows. Il middleware deve essere effettivamente installato e compatibile con
l'architettura di Python e del dispositivo. Nessun driver o pacchetto di sistema
viene installato da queste istruzioni.

## Dipendenze e riproducibilità

- `requirements.in`: otto dipendenze dirette ereditate, con i vincoli originari,
  più Pydantic esplicitato perché importato direttamente dalle API; la sua
  versione rimane quella già installata nella 0.1.
- `requirements.lock`: versioni esatte di tutte le dipendenze runtime della
  baseline Linux/Python 3.12.3; `requirements.txt` lo include.
- `requirements-dev.in`: strumenti diretti di test e packaging, separati dal
  runtime.
- `requirements-dev.lock`: versioni esatte delle dipendenze aggiuntive di
  sviluppo; `requirements-dev.txt` include runtime e sviluppo.

Per installazione di sviluppo e test:

```bash
.venv/bin/python -m pip install -r requirements-dev.txt
.venv/bin/python -m pip check
.venv/bin/python -m pytest -q
```

Non rigenerare un lock installando indiscriminatamente versioni nuove. Per una
modifica autorizzata usare una venv pulita della piattaforma interessata,
conservare i vincoli già approvati, risolvere la sola modifica necessaria,
registrare con `python -m pip freeze` le versioni dirette e transitive e
ricontrollare installazione pulita, `pip check`, import, API e test. Separare le
aggiunte di sviluppo dal lock runtime. Aggiornare insieme lock, changelog,
registro MFW e risultati di collaudo. Un lock Linux non certifica Windows.
I lock fissano le versioni, non sono un archivio offline né una garanzia di
identità binaria degli artefatti.

## Sicurezza e distribuzione

Non esporre il servizio sulla LAN. Non memorizzare PIN o altri segreti, non
registrarli nei log e non esportare chiavi private dai dispositivi. La chiave
di sessione locale non è un pairing sicuro per applicazioni web esterne.
Il consolidamento di sicurezza è una fase successiva.

`packaging/build_windows.bat` resta uno scheletro PyInstaller da verificare:
non è un installer e non include middleware proprietario. La licenza e le
dipendenze del middleware vanno accertate prima di qualsiasi distribuzione.
I requisiti del futuro setup sono in [MFW_INTEGRATION.md](MFW_INTEGRATION.md).

## Roadmap autorizzabile per fasi

| Fase | Obiettivo |
| --- | --- |
| 0 | Predisposizione del progetto e collaudo baseline |
| 1 | Correzione Origin e conflitto asincrono |
| 2 | Gestione middleware PKCS#11 |
| 3 | Rilevamento lettori e dispositivi |
| 4A | Laboratorio crittografico virtuale opzionale e correzioni anomalie 3B |
| 4B | Identità, associazione delle chiavi, contesti e autenticazione locale: completata |
| 4C | Migrazione e pubblicazione del progetto autonomo nel repository MFW |
| 5 | Implementazione e consolidamento PAdES — non iniziata, autorizzazione necessaria |
| 6 | Verifica indipendente delle firme |
| 7 | Consolidamento della sicurezza |
| 8 | Collaudo Linux |
| 9 | Collaudo Windows |
| 10 | Consolidamento e rilascio |

Ogni fase successiva richiede espressa autorizzazione. L'integrazione con MFW
sarà opzionale e installabile anche successivamente al framework; non è
implementata e non costituisce una dipendenza del progetto.

Direttive: [AGENTS.md](AGENTS.md). Registro: [CHANGELOG.md](CHANGELOG.md).
Baseline storica: [docs/BASELINE_PHASE0.md](docs/BASELINE_PHASE0.md).
Esiti e limiti della Fase 1: [docs/PHASE1.md](docs/PHASE1.md).

Esiti e limiti della Fase 2: [docs/PHASE2.md](docs/PHASE2.md).


## Verifica della migrazione 4C

Nuova venv Linux/Python 3.12.3 ricostruita dai lock: 44 versioni esatte, pip check
positivo. **327 test superati in 37,63 s con --softhsm**, senza esclusioni;
due integrazioni native reali su token software, con store temporanei puliti.
I quattro confronti HTTP storici usano ora una fixture statica 0.1 documentata;
il candidato viene avviato realmente. Nessun test con smart card o Windows.
Codice operativo, UI, launcher, packaging e lock identici alla sorgente 4B.
Nessuna nuova dipendenza o installazione OS; nessuna modifica funzionale MFW.
