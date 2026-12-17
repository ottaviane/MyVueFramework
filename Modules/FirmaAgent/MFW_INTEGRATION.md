# FirmaAgent — registro tecnico per la futura integrazione MFW

Revisione **7**, 2026-12-17. FirmaAgent **0.2.0.dev5**, Fase 4C.
Conservare il documento nelle versioni successive e aggiornarlo obbligatoriamente
quando cambia integrazione, installazione, configurazione o distribuzione.

Stati: **verificato** = riscontrato in codice o collaudo locale;
**previsto** = obiettivo autorizzato; **da accertare** = non verificato o decisione
aperta. Gli obiettivi non sono funzionalità già disponibili.

## 1. Autonomia e architettura

FirmaAgent è un agente Python autonomo sulla postazione utente. Il browser
comunica con un servizio HTTP loopback; il servizio usa un middleware PKCS#11
per raggiungere il dispositivo. Non ci sono codice, API o dipendenze MFW.
L'integrazione futura deve essere un modulo opzionale installabile anche dopo
MFW; il meccanismo di installazione e pairing non è ancora deciso.

| Responsabilità | Implementazione | Limite attuale |
| --- | --- | --- |
| Dispositivi/certificati | `agent/token.py` | Nessuna scelta completa dispositivo/chiave |
| Motore PDF/firma | `agent/signing.py` | PAdES e firma reale non consolidati |
| API e servizio | `agent/main.py`, `run.py` | Pairing esterno assente |
| Configurazione | `agent/config.py` | Variabili lette all'importazione |
| Confine HTTP | `agent/security.py` | Host/Origin espliciti, nessuna fiducia nei proxy |
| Accesso seriale al dispositivo | `agent/device_worker.py` | Un thread e coda limitata per istanza |
| UI | `web/index.html` | Diagnostica nel browser |
| Registro middleware | `agent/middleware/` | CLI/configurazione/sonde indipendenti dalla UI |
| Inventario e monitor | `agent/devices/` | Snapshot e sonde isolate; collaudo hardware completo 3B pendente |
| Identità e autenticazione | `agent/identities/` | Contesti e sessioni per operazione, nessuna nuova firma documentale |
| Versione | `agent/__init__.py` | `0.2.0.dev5` |

La separazione dei moduli esiste; il motore richiama ancora direttamente
PKCS#11 e configurazione. Una separazione mediante interfacce stabili tra
motore e dispositivi è futura, non completata nelle Fasi 0–2; il caricamento nativo è ora centralizzato nel registro.

## 2. Categorie e collocazione delle dipendenze

| Categoria | Collocazione | Obbligatorietà e stato |
| --- | --- | --- |
| Server applicativo MFW | Server | Nessuna dipendenza introdotta; futuro contratto da definire |
| Runtime FirmaAgent | Postazione utente | Python e dipendenze runtime obbligatori per avvio da sorgente |
| Middleware/driver | Postazione utente | Necessari per il dispositivo scelto, non per diagnostica HTTP |
| Browser | Postazione utente | Necessario per la UI attuale; matrice browser da verificare |
| Test e packaging | Postazione di sviluppo/build | Dipendenze di sviluppo, escluse dall'installazione runtime |
| Eventuale UI desktop | Postazione utente | Opzionale futura; pywebview ereditato ma inutilizzato |
| Dipendenze OS | Postazione utente | Specifiche di OS/middleware, da accertare dove indicato |

Nessun requisito di Python, driver o PKCS#11 sul server MFW è giustificato
dall'architettura attuale. Non trasferire al server i requisiti della postazione.

## 3. Dipendenze Python e versioni

Python dichiarato dal prototipo: 3.11+. Baseline locale verificata:
CPython **3.12.3**, Linux **x86_64**. Non certificati altri Python/OS.

| Diretta ereditata | Vincolo in requirements.in | Versione runtime bloccata |
| --- | --- | --- |
| FastAPI | `>=0.115,<1` | 0.143.1 |
| Uvicorn | `>=0.30,<1` | 0.54.0 |
| python-multipart | `>=0.0.18` | 0.0.32 |
| cryptography | `>=44,<47` | 46.0.7 |
| pypdf | `>=5,<7` | 6.20.1 |
| pyHanko | `>=0.25,<1` | 0.34.1 |
| python-pkcs11 | `>=0.7.0,<1` | 0.10.0 |
| pywebview | `>=5,<7` | 6.2.1 |
| Pydantic | `==2.14.1` | 2.14.1 |

Le prime sette sono utilizzate dal servizio; pywebview è conservato tra le
dipendenze ereditate per non cambiare la baseline, ma il servizio non lo importa.
La sua eventuale separazione in un extra desktop è da autorizzare.
Pydantic era già installato tramite FastAPI e importato direttamente dalle API:
viene dichiarato esplicitamente senza cambiarne la versione.

Versioni esatte anche delle transitive: `requirements.lock`; installazione:
`requirements.txt`. Dipendenze dirette di sviluppo in `requirements-dev.in`:
pytest **9.2.0** per i test e PyInstaller **6.22.3** per packaging sperimentale.
Versioni esatte delle aggiunte di sviluppo: `requirements-dev.lock`.

I lock sono verificati su Linux/Python 3.12.3; non costituiscono un lock Windows
completo. Le dipendenze condizionali vanno risolte e registrate su ciascuna
piattaforma prima di dichiararne la riproducibilità. I lock non includono hash
degli archivi né un wheelhouse; non garantiscono riproducibilità binaria dei build.

## 4. Dipendenze di sistema Linux

Per avvio da sorgente: Python compatibile, supporto venv/pip e browser per la UI.
Nessun pacchetto di sistema installato durante le Fasi 0–3A.

Per firma reale: modulo PKCS#11 `.so` funzionante e dipendenze native del
produttore. Pacchetti esatti, lettori supportati, permessi USB, eventuali regole
udev e servizi PC/SC sono **da accertare sul dispositivo reale**. Non assumere
che pcscd, una specifica distribuzione o privilegi amministrativi siano sempre
necessari. Non modificare automaticamente regole, gruppi o servizi.

Le wheel native sono state verificate soltanto nell'ambiente indicato nel
resoconto. Toolchain per installazioni da sorgente e altre architetture sono
da accertare; non costituiscono requisiti approvati di installazione di sistema.

## 5. Dipendenze di sistema Windows

Previsti Python e modulo PKCS#11 `.dll` con architettura compatibile, browser e
driver/middleware del produttore. Primo test a 64 bit raccomandato dal prototipo;
Windows 32 bit non implementato né verificato.

Servizio Smart Card, dipendenze native e procedure del produttore sono da
accertare; nessun servizio configurato. La metadata di pywebview richiede
pythonnet su Windows e quella di tzlocal richiede tzdata: queste dipendenze
condizionali non sono state installate o bloccate su Windows. Eventuali requisiti
WebView2/.NET per una futura UI desktop sono **da accertare**, non requisiti
verificati dell'attuale UI browser.
Per lo sviluppo Windows, la metadata installata indica inoltre colorama per
pytest, pefile e pywin32-ctypes per PyInstaller: versioni e collaudo da accertare.

## 6. Middleware PKCS#11 — Fase 2

Il package `agent/middleware/` implementa registro, configurazione, caricamento
e diagnostica senza dipendenze da UI/MFW. I nomi e percorsi candidati sono dati
in `catalog.json`, separati dalla logica. **Riconoscimento, compatibilità di
architettura, autorizzazione e inizializzazione sono stati distinti.**

### 6.1 Catalogo e rilevamento mirato

| Famiglia riconosciuta | Linux | Windows | Stato del collaudo |
| --- | --- | --- | --- |
| OpenSC | opensc-pkcs11.so, onepin-opensc-pkcs11.so | opensc-pkcs11.dll, onepin-opensc-pkcs11.dll | Linux verificato; Windows non eseguito |
| Bit4id, anche distribuito con Aruba/InfoCert | libbit4xpki.so, libbit4ipki.so, libbit4opki.so | bit4xpki.dll, bit4ipki.dll, bit4opki.dll | Nomi riconosciuti; varianti proprietarie non collaudate |
| InfoCert ST/SafeDive | Posizione/nome specifico da accertare; configurazione manuale disponibile | stPKCS11.dll | Catalogato, non collaudato |
| InfoCert Touch&Sign | Posizione/nome specifico da accertare; configurazione manuale disponibile | inp11lib.dll | Catalogato, non collaudato |
| Altri moduli PKCS#11 | Registrazioni p11-kit di sistema o configurazione manuale | Configurazione manuale | GNOME Keyring e p11-kit trust verificati su Linux |

Il marchio del distributore non prova il produttore della libreria. Prima della
sonda il produttore è un'indicazione di catalogo, se nota; dopo è auto-dichiarato
con C_GetInfo, non attestato da firma del produttore. Le versioni native possono
differire dalle versioni dei pacchetti OS. L'inizializzazione non certifica
compatibilità con uno specifico token, algoritmo o firma qualificata.

Directory Linux del catalogo, senza scansione ricorsiva:

```text
/usr/lib/{multiarch}             /usr/lib/{multiarch}/pkcs11
/usr/lib64                      /usr/lib64/pkcs11
/usr/lib                        /usr/lib/pkcs11
/usr/local/lib                  /usr/local/lib/pkcs11
/usr/lib/bit4id                  /usr/local/lib/bit4id
```

`{multiarch}` è ottenuto dal Python installato. Sono letti soltanto i nomi
candidati. Inoltre vengono interpretati al massimo 128 file *.module per ciascuna
directory `/usr/share/p11-kit/modules` e `/etc/pkcs11/modules`, di massimo 64 KiB:
solo la dichiarazione module con percorso assoluto o basename .so cercato nelle
directory note. Nessuna esecuzione di macro, comandi, ricerche in PATH, profili
browser o home. I candidati con permessi non attestabili vengono esclusi e
segnalati in rejected_candidates, senza caricamento.

Directory Windows del catalogo: directory Program Files/Program Files (x86)
ottenute da SHGetKnownFolderPath, sottodirectory `OpenSC Project/OpenSC/pkcs11`
e `Bit4Id/Universal MW/etc`, e directory di sistema ottenuta da
GetSystemDirectoryW. Sono cercati esclusivamente i nomi catalogati, senza
assumere C: o affidarsi a PATH. Le posizioni delle altre distribuzioni possono
variare: usare configurazione manuale, non inventare percorsi d'installazione.
Non sono esplorati supporti rimovibili, directory temporanee o profili browser.

Fonti dei nomi/posizioni, consultate il 2026-12-17:

- [OpenSC: Windows Quick Start](https://github.com/OpenSC/OpenSC/wiki/Windows-Quick-Start).
- [Bit4id: struttura del middleware Windows](https://cdn.bit4id.com/es/middleware/Windows/Windows.html).
- [Aruba: importazione del certificato con Aruba Sign](https://guide.aruba.it/trust-services/firma/firma-digitale/as-windows-mac/installazione-certificati-windows/importa-verifica-certificato-win).
- [InfoCert: configurazione dei moduli Firefox](https://help.infocert.it/home/guida/guida-alla-configurazione-di-mozilla-firefox-per-l-accesso-sicuro-ai-siti-web?lang=it).

I nomi legacy non sono una garanzia che ogni versione del prodotto li installi.
I percorsi Linux di OpenSC sono stati verificati con dpkg-query sulla macchina;
per gli altri produttori le combinazioni effettive restano da accertare.

### 6.2 Registro e configurazione persistente

Il comando locale è `python -m agent.middleware`. L'output è JSON, senza PIN.
`list` è di sola lettura; non inizializza librerie. Comandi di gestione:
add, remove, enable, disable, priority, authorize, revoke, import-env, verify.
La sintassi completa è disponibile con --help e nel README.

Ubicazione default:

- Linux: `${XDG_CONFIG_HOME:-~/.config}/firmaagent/middleware.json`.
- Windows: `%LOCALAPPDATA%/FirmaAgent/middleware.json`.
- Override locale: FIRMAAGENT_CONFIG_DIR; CLI: --config-dir.

Il profilo è per utente/postazione; non copiarlo tra OS o macchine per evitare
nuove autorizzazioni. Formato JSON, schema 1:

```json
{"schema": 1, "entries": [], "ignored": [], "legacy": {}}
```

| Campo persistente per modulo | Significato |
| --- | --- |
| id | UUID deterministico di piattaforma e percorso canonico |
| name, vendor, version | Nome, produttore indicativo/riportato e ultima versione rilevata |
| path, aliases | Percorso canonico e alias riconosciuti |
| platform, source, family | linux/windows, manual/automatic e famiglia se nota |
| enabled, priority | Stato e priorità; numero inferiore precede gli altri |
| approval | SHA-256, dimensione, device/inode e mtime dell'immagine approvata; null senza consenso |
| last_check | Codice/messaggio/ok/data UTC, fingerprint verificata e metadati della sonda |

Disponibilità, architettura ELF/PE, compatibilità, autorizzazione corrente e
ultimo esito vengono esposti da list dopo nuova ispezione; non si presume valida
una verifica passata se l'immagine è cambiata. Alias e hardlink della stessa
libreria sono deduplicati, non file distinti con solo contenuto uguale.

Le scritture usano lock locale (flock su Linux, msvcrt su Windows), file temporaneo
privato, fsync e replace atomico. Su Linux directory 0700, file/lock 0600;
owner/permessi e symlink sono verificati. Su Windows sono verificati owner e
ACL tramite API native con criterio conservativo; tale ramo non è stato
collaudato su Windows. JSON non valido o permessi non attestabili bloccano l'uso,
senza ricreare silenziosamente consensi. Limiti: 1 MiB, 256 configurazioni.

Aggiungere un percorso non lo autorizza. `authorize ID --sha256 HASH` richiede
l'impronta mostrata da list e approva solo l'immagine corrente, in un percorso
attendibile. Le librerie automatiche sono anch'esse non autorizzate per default.
Priorità default: manuale 10, famiglia nota 100, registrazione generica 1000.
I moduli di trust/portachiavi software non sono automaticamente provider di firma:
abilitare/prioritizzare solo quelli destinati all'uso operativo.

FIRMAAGENT_PKCS11 è mantenuta: il primo uso di un percorso assoluto attendibile
costituisce il consenso esplicito legacy, importato una volta e fissato nel
profilo. `import-env` permette tale operazione dalla CLI. Non rinfrescare il
consenso dopo una sostituzione; anche il cambio del target di un symlink richiede
intervento. Un modulo rimosso/disabilitato non è riabilitato dall'import legacy.

### 6.3 Diagnostica e isolamento

Codici stabili, separati dai messaggi italiani:

| Codice | Significato |
| --- | --- |
| NOT_INSTALLED | Nessun modulo individuato nelle fonti previste |
| LIBRARY_NOT_FOUND | Immagine configurata non presente |
| PATH_INVALID / PATH_UNTRUSTED | Percorso/file non valido o permessi non attestabili |
| UNAUTHORIZED / DISABLED | Nessun consenso valido o modulo disabilitato |
| INVALID_BINARY / ARCH_INCOMPATIBLE | Formato, OS, CPU o bitness non compatibili |
| DEPENDENCY_MISSING / NATIVE_LOAD_ERROR | Dipendenza mancante o altro rifiuto del caricatore |
| NOT_PKCS11 | Interfaccia richiesta dal backend non esposta; non è una certificazione dello standard completo |
| INIT_ERROR | Errore di inizializzazione/interrogazione/finalizzazione |
| INIT_TIMEOUT | Tempo massimo della sonda superato |
| PROBE_CRASH / PROBE_PROTOCOL_ERROR | Processo terminato anormalmente o risultato non valido |
| INITIALIZED / NO_DEVICES | Inizializzazione riuscita, rispettivamente con/senza slot con token |
| CHANGED / RESTART_REQUIRED | Immagine mutata o cambio di modulo già caricato |
| CONFIG_INVALID / CONFIG_LOCKED | Profilo non valido o modifica concorrente da riprovare |
| UNSUPPORTED_PLATFORM / NOT_CHECKED | Piattaforma non supportata o sonda non eseguita |

INITIALIZED e NO_DEVICES hanno ok=true. UNAUTHORIZED/NOT_CHECKED non significano
che la libreria sia guasta. `token_slots` conta slot con token esposti dal modulo:
possono essere software e non attestano una smart card fisica.

La sonda riceve percorso e fingerprint, ricontrolla immagine/architettura, verifica
C_GetFunctionList, inizializza, legge metadati/conteggio e finalizza. Non apre
sessioni autenticate o certificati. Processo Python -I, directory temporanea
privata, stdout/stderr nativi scartati e protocollo JSON su file privato limitato.
Il timeout default è 5 secondi, configurabile fra 0.1 e 60; copre l'intera sonda.
Il processo scaduto viene terminato e atteso; su Linux anche il suo gruppo.
I core dump Linux della sonda sono disabilitati. Gli errori native non vengono
esposti integralmente; su Linux LC_ALL=C rende distinguibili gli errori dlopen.

**Non è una sandbox di sicurezza.** Il codice nativo mantiene i permessi utente;
può creare effetti esterni. SHA-256 e permessi difendono da sostituzioni
involontarie/di altri utenti non autorizzati, non da un account locale già
compromesso o dal proprietario che altera codice/configurazione. Non sono
attestate firma del produttore o tutte le dipendenze transitive native.

### 6.4 Caricamento operativo e worker

Il motore e token.py usano soltanto runtime.load_library. Il caricamento richiede
modulo abilitato, consenso corrente, path/architettura validi, prima sonda positiva
e nuova validazione dopo la sonda. Il primo modulo approvato secondo priorità è
selezionato, oppure esattamente il modulo legacy esplicito; non si cambia
middleware dopo un errore e non si tentano PIN su provider diversi.

Tutti questi passaggi sono eseguiti nel worker seriale della Fase 1. Il mapping
nativo rimane nel processo; non si scarica/cambia a caldo un modulo. Revoca e
disabilitazione impediscono il prossimo uso, senza interrompere una sessione
attiva; selezione diversa o nuova immagine già mappata richiedono riavvio.
Le verifiche CLI sono autonome: eseguirle come manutenzione con agente fermo o
senza operazioni concorrenti sul dispositivo, non presumere un lock interprocesso.

L'inventario lettori/token è introdotto in 3A (§19); resta assente la selezione di token,
certificato/chiave: resta il comportamento della fase precedente. Nessuna
modifica PAdES. Il servizio non ha API per inserire percorsi, modificare il
registro o concedere consensi; la futura integrazione web rimane da progettare.

### 6.5 Requisiti accertati e installazione guidata futura

Sulla macchina sono già presenti: opensc/opensc-pkcs11
0.25.0~rc1-1ubuntu0.2, pcscd 2.0.3-1build1, libccid 1.5.5-1,
p11-kit/p11-kit-modules/libp11-kit0 0.25.3-4ubuntu2.2 e
gnome-keyring-pkcs11 46.1-2ubuntu0.2. Nessun pacchetto è stato installato.
Le versioni delle librerie C_GetInfo sono registrate separatamente nel resoconto.
PC/SC e CCID non sono requisiti universali per ogni tipo di dispositivo.

NEEDED accertati con readelf su OpenSC: libopensc.so.11, libeac.so.3,
libcrypto.so.3 e libc.so.6; libopensc aggiunge fra le dipendenze dirette libz.so.1,
libgio-2.0.so.0 e libgobject-2.0.so.0. Non è un elenco completo di ogni libreria
transitiva o caricata dinamicamente. Driver, servizi, lettori e licenze dei
middleware proprietari restano da verificare sui prodotti reali.

Una futura installazione guidata dovrà identificare OS/bitness/dispositivo,
consultare fonti ufficiali e licenze, proporre solo i pacchetti pertinenti,
ottenere autorizzazione prima di driver/servizi/operazioni amministrative,
arrestare l'agente prima di aggiornare immagini native, registrare il percorso,
richiedere consenso sulla nuova impronta e ripetere verifica/riavvio. Nessuno di
questi passaggi di installazione è automatizzato nella Fase 2. Non ridistribuire
librerie proprietarie per ipotesi e non usare DLL scaricate da siti generici.

## 7. Configurazioni, porte e protocolli

| Parametro | Default | Note |
| --- | --- | --- |
| Host | `127.0.0.1` | Fisso nel codice, nessuna variabile host |
| FIRMAAGENT_PORT | `18765` | Convertito a intero all'importazione |
| FIRMAAGENT_PKCS11 | Stringa vuota | Percorso legacy assoluto, importazione con consenso fissato |
| FIRMAAGENT_CONFIG_DIR | Directory privata OS | Profilo del registro; non è un parametro HTTP |
| FIRMAAGENT_ORIGINS | Vuota: nessuna origine esterna | Aggiunte esplicite alle origini locali, separate da virgole |
| Origin locali | `http://127.0.0.1:18765`, `http://localhost:18765` | Derivate dalla porta; sempre incluse |
| Host autorizzati | `127.0.0.1:18765`, `localhost:18765` | Porta esatta, un solo header, nessun dominio esterno |
| Lavori dispositivo | Massimo 8, incluso quello attivo | Costante MAX_DEVICE_JOBS, un solo thread |
| Dimensione PDF | 30 MiB | Costante, non variabile ambiente |
| Protocollo | HTTP loopback | TLS e discovery automatico assenti |
| Chiave API | Casuale in memoria all'avvio | Header `X-FirmaAgent-Key`, non persistente |

Le variabili del servizio sono lette all'importazione: modificarle richiede il riavvio.
Il registro è ricontrollato prima degli usi; un modulo già mappato non viene
cambiato a caldo e richiede riavvio per selezione/immagine differente.
Non esistono servizio di sistema, avvio al login, registrazione sul server o
negoziazione delle porte. Diagnosticare i conflitti di porta senza cambiare
configurazioni automaticamente. Non esporre sulla LAN.

FIRMAAGENT_ORIGINS accetta solo origini canoniche HTTP(S) ASCII, ad esempio
`https://mfw.example`: schema/host minuscoli, niente wildcard, credenziali,
path (nemmeno slash finale), query o frammenti; porte predefinite omesse,
porte esplicite non predefinite comprese fra 1 e 65535. Valori non validi
impediscono l’avvio. Le vecchie origini sulla porta 8000 non sono più default.
Non sono eseguiti lookup DNS per validare Host o Origin.

Host viene controllato su tutte le richieste prima di CORS e routing. Si accettano
solo IPv4 loopback o localhost, sulla porta configurata; niente wildcard,
trailing dot, header multipli, porte omesse/diverse o alias esterni. Sulla sola
porta HTTP 80 è accettata anche l’autorità senza porta. Il confronto del nome
Host è case-insensitive. X-Forwarded-Host non concede autorizzazioni e Uvicorn
è avviato con proxy_headers=False. Non è previsto uso dietro reverse proxy.

Origin assente consente client locali, mantenendo la chiave sulle API protette.
Origin vuota, null, duplicata, malformata o estranea alla lista viene rifiutata
su tutti i percorsi, inclusi status e preflight. Una whitelist esterna non
allarga gli Host e non implementa consenso, pairing o integrazione MFW.

## 8. Contratti API attuali

Contratti del prototipo, **non API stabili per MFW**. Schema generato:
`GET /openapi.json`; documentazione FastAPI `/docs` e `/redoc`.

| Metodo e percorso | Ingresso/protezione | Uscita |
| --- | --- | --- |
| GET / | Nessuna chiave | Pagina HTML locale |
| GET /api/status | Nessuna chiave | installed, version, token con present/error/busy e tokens=[]; nessun dettaglio hardware |
| GET /api/token | Chiave e controllo Origin | present, tokens, eventuale error/busy |
| POST /api/certificates | Legacy, solo locale e chiave | Dal dev5: SELECTION_REQUIRED, nessun tentativo PIN su più token; usare §21 |
| POST /api/sign | Multipart pdf, pin, page=1, x/y/width/height opzionali; chiave e Origin | PDF attachment firmato.pdf; Cache-Control: no-store |
| GET /api/session-key | Origin assente/locale; Referer assente o singolo URL radice locale | Oggetto key; Cache-Control: no-store |

Solo /api/token autenticata espone token: label, serial, manufacturer. Certificati: subject, common_name,
serial_number, fingerprint_sha256, not_after. Non è esposta selezione persistente
del certificato. `installed=true` è statico: non certifica installazione o
middleware funzionante.

Errori: 400 Host non consentito o errore generico di operazione sul dispositivo;
401 chiave errata/assente/duplicata; 403 Origin/accesso alla chiave non consentito;
413 limite PDF; 422 richiesta non valida senza eco dei valori di input;
429 coda piena, con Retry-After: 1; 503 servizio in arresto. Per disconnessione
rilevata prima della risposta viene prodotto 499 (la connessione può essere già
chiusa e non riceverlo). I messaggi delle eccezioni native non sono restituiti. La diagnostica dettagliata
dei middleware è nella CLI locale, non una nuova superficie di configurazione HTTP.

CORS consente GET/POST e Content-Type/X-FirmaAgent-Key solo sulle origini
esplicite. Un preflight autorizzato non richiede chiave; metodo/header non
ammesso dà 400, Origin non autorizzata dà 403. La richiesta successiva richiede
comunque la chiave. Anche i 401 rivolti a un’Origin ammessa hanno header CORS
corretti. Nessuna wildcard o abilitazione di credenziali browser.

Le origini esterne eventualmente configurate non possono ottenere session-key.
Il bootstrap locale resta disponibile ai client nativi senza Origin/Referer,
con Host valido; non autentica un’applicazione esterna e non difende da un
processo locale ostile. La chiave viene rigenerata a ogni processo.

Status/token possono restituire un errore in HTTP 200. Durante lavoro attivo o
accodato restituiscono l’ultima osservazione con busy=true senza nuovo accesso
al middleware; prima di una prima osservazione present=null indica stato ignoto.
Coordinate in punti PDF, origine basso-sinistra, pagina 1-based; coordinate
incomplete ricadono ancora nel percorso di firma invisibile.

### Gestione concorrente e ciclo di vita

Un unico ThreadPoolExecutor con un worker esegue **tutti** gli accessi PKCS#11:
lettura stato, certificati, firma e sonde di rilevamento. La serializzazione globale è conservativa,
perché la selezione univoca dei dispositivi non è ancora implementata. Le sessioni
vengono aperte/usate/chiuse nello stesso thread. Il wrapper sincrono di pyHanko
può creare il proprio event loop senza collidere con quello del servizio.

La coda è limitata a otto lavori complessivi, incluso quello attivo. Cancellare
una richiesta ancora in coda rimuove i riferimenti ai suoi argomenti; il posto
resta occupato fino al passaggio del worker, per evitare una coda illimitata di
lavori annullati. Il dispositivo non viene aperto per tali lavori. Una richiesta
già iniziata non può interrompere in sicurezza una chiamata nativa: continua
fino alla chiusura della sessione e il risultato non viene consegnato al client
annullato. Il lavoro successivo parte solo dopo il ritorno/cleanup del precedente.

Le disconnessioni ASGI vengono monitorate dopo il consumo del body. L’arresto
rifiuta nuovi lavori, cancella quelli in attesa e attende quelli attivi fuori
dal loop HTTP. Nessun thread nativo viene ucciso e non è imposto un timeout
forzato al middleware: un driver bloccato può ritardare il completamento/arresto.

Il launcher prevede un solo processo/worker Uvicorn. Non è implementato un lock
tra processi o istanze indipendenti; non avviare più agenti sullo stesso dispositivo.
Questa limitazione deve essere rispettata dal futuro setup e Doctor.

## 9. Requisiti di sicurezza

Non persistere/loggare PIN, password o segreti; non esportare chiavi private;
nessun fallback che riduca le garanzie; niente privilegi senza autorizzazione.

Presenti: bind loopback, Host e Origin rigorosi, chiave casuale di processo
verificata prima del body, CORS selettivo, serializzazione/coda limitata, errori
pubblici depurati, limite dimensione/controlli PDF e access log Uvicorn
disabilitato. Non equivalgono
a una certificazione di sicurezza. La session-key locale non è pairing sicuro
per siti esterni. I dati del certificato non autenticano un login CNS: manca
challenge-response con verifica server-side.

Da progettare/collaudare prima dell'integrazione: consenso, pairing,
autorizzazioni applicative, CSRF e policy browser localhost; consolidare gestione
PIN, timeout nativi e sicurezza complessiva. Host/DNS rebinding, isolamento del
lavoro bloccante e cancellazione HTTP sono trattati nella Fase 1, con i limiti
di istanza singola e impossibilità di interrompere in sicurezza un driver bloccato.
Il PIN resta nel campo della UI
finché l'utente non lo rimuove o chiude la pagina. L'upload multipart può usare
spool temporanei del framework: trattamento/rimozione dei PDF temporanei
richiedono verifica nella fase di sicurezza. Non aggirare protezioni del sistema.

## 10. Permessi e configurazioni di sistema

Eseguire l'agente come utente ordinario. La porta 18765 non richiede privilegi
amministrativi; nessuna apertura firewall di rete prevista per il bind loopback.
Modifiche a driver, servizi, lettori o distribuzione richiedono accertamento e
autorizzazione prima dell'operazione. Nessuna modifica a firewall, registro,
udev, gruppi o avvio automatico è realizzata nelle Fasi 0–2.

## 11. Installazione, aggiornamento e disinstallazione

Installazione attuale: directory autonoma, nuova `.venv`, `pip install -r
requirements.txt`, percorso middleware e avvio `run.py`. Procedure Linux/Windows
nel README. Gli script di avvio verificano/installano dipendenze a ogni lancio.
Prima installazione con accesso all'indice, salvo wheelhouse separato.

Aggiornamento: arrestare il processo controllato dall'utente, conservare la
versione precedente, creare directory/versione e venv nuove, applicare il lock
approvato e ripetere i collaudi. Non sovrascrivere 0.1. Rollback: tornare alla
precedente directory/configurazione, previa verifica di compatibilità.
Aggiornamento automatico assente.

Disinstallazione: arrestare l'agente e rimuovere soltanto directory e venv della
versione interessata. Non rimuovere middleware, driver o componenti condivisi;
eventuali disinstallazioni del produttore richiedono autorizzazione.
Il codice attuale non crea servizi o dati applicativi persistenti; cache,
artefatti e possibili file temporanei vanno verificati.

## 12. Diagnostica attuale

1. Verificare Python, architettura e venv (`python --version`, `pip check`).
2. Confrontare versioni installate con il lock della piattaforma.
3. Avviare il processo e leggere `/api/status` e `/openapi.json`.
4. Controllare percorso/modulo PKCS#11 e token.error; distinguere errore del
   middleware da assenza fisica del dispositivo.
5. Verificare porta, Host, Origin, preflight, busy e saturazione della coda senza
   stampare chiavi o PIN. Usare un’unica istanza sullo stesso dispositivo.
6. Eseguire i test di sviluppo: simulazioni e sonde native sintetiche; alcune verifiche OpenSC reali senza login, separate dal collaudo hardware 3B.

Collaudo con PIN reale separato e non eseguito nelle Fasi 0–2. Nessun segreto nei
risultati diagnostici.

## 13. Requisiti per il futuro Installer MFW

Obiettivi, non componenti implementati:

- Modulo opzionale, installabile anche dopo MFW.
- Distinguere setup server e setup della postazione con dispositivo.
- Rilevare OS/architettura e selezionare pacchetto/lock collaudato.
- Usare il catalogo/registro e lo schema 1; consenso locale sulle impronte,
  controlli di bitness e nessuna importazione di percorsi/consensi dal server web.
- Verificare istanza unica, Host/porta e whitelist Origin esplicita, senza
  tentare di ottenere chiavi dal server MFW o disabilitare i controlli HTTP.
- Verificare runtime, middleware/driver e servizi effettivamente richiesti,
  licenze e permessi; non redistribuirli per ipotesi.
- Gestire versioni, upgrade, rollback e disinstallazione preservando componenti
  condivisi, segreti e baseline storiche.
- Ottenere consenso per modifiche privilegiate e installazioni di sistema.
- Configurare il collegamento soltanto dopo definizione del pairing sicuro.
- Usare contratti API versionati e collaudi approvati in questo registro.

Non decisi formato pacchetto, API del setup MFW, discovery, avvio automatico o
gestione centralizzata delle postazioni.

## 14. Requisiti per il futuro Doctor MFW

Diagnostica non distruttiva di versione, ambiente, dipendenze, raggiungibilità
loopback, conflitti di porta, configurazione PKCS#11, architettura e middleware.
Distinguere agente assente, fermo, middleware non configurato, errore di libreria
e token assente. Considerare snapshot busy/stato ignoto e risposte 429/503;
non trattare uno snapshot occupato come assenza del dispositivo. Per middleware,
leggere list senza caricarli; verify è un’azione esplicita che esegue codice
nativo e non deve installare o approvare automaticamente. Interpretare i codici
per modulo, non scambiare NO_DEVICES o slot software per errore/hardware fisico. Non richiedere PIN, esportare chiavi, stampare segreti o
modificare il sistema per una diagnosi. Test di firma e interventi correttivi
richiedono flussi separati autorizzati. Nessun Doctor implementato.

## 15. Packaging e distribuzione

Distribuzione attuale da sorgente; venv e cache non sono artefatti pubblici.
Lo scheletro Windows usa PyInstaller --onedir e raccoglie pagina web, pyHanko
e pkcs11. Non è stato eseguito né certificato su Windows pulito. Non include
middleware proprietario o garanzia di portabilità senza driver. Packaging Linux,
firma pacchetti, aggiornamenti, archivi offline e verifica crittografica degli
artefatti sono da definire. Tool di build nel lock di sviluppo, separati dal
runtime; nessun packaging di produzione eseguito nelle Fasi 0–2. Il nuovo
catalog.json dovrà essere incluso/verificato nel futuro bundle; lo scheletro
PyInstaller non è stato modificato né collaudato in questa fase.

## 16. Compatibilità e collaudi

Risultati storici in `docs/BASELINE_PHASE0.md`; Fase 1 in `docs/PHASE1.md`.
La Fase 2 è documentata in `docs/PHASE2.md`. La Fase 0 verifica installazione
pulita Linux, dipendenze, import, test e HTTP senza hardware. Non dimostra firma
valida, conformità PAdES, compatibilità Windows o funzionamento di un installer.

Registrare in futuro OS/versione/architettura, Python, middleware, lettore,
token, algoritmi, browser, formato e verifica indipendente della firma, PDF già
firmati, errori PIN, disconnessione e concorrenza. Escludere segreti dai risultati.

## 17. Problematiche aperte e fasi

| Problema | Stato | Fase |
| --- | --- | --- |
| Origin della UI esclusa dai default | Risolto: locali incluse, esterne opt-in | 1 |
| asyncio.run nel percorso asincrono | Risolto: operazioni sincrone su thread dedicato | 1 |
| Gestione esplicita middleware | Registro/CLI/sonde implementati; Linux verificato, proprietari/Windows da collaudare | 2 |
| Inventario lettori/dispositivi | 3A approvata; 3B parziale: lettore scollegato/ricollegato, carta sospesa | 3 |
| Laboratorio virtuale | 4A completata: SoftHSM2 reale, 237 test; dettagli in docs/PHASE4A.md | 4A |
| Scelta token/certificato/chiave | 4B implementata con contesti e prove RSA/EC; collegamento PAdES futuro | 4B/5 |
| Profilo PAdES e firma hardware | Non consolidati | 5 |
| Verifica indipendente firma | Assente | 6 |
| Pairing e sicurezza | Host/Origin/concorrenza stabilizzati; pairing e hardening restanti | 7 |
| Collaudo Linux con hardware | Non eseguito | 8 |
| Collaudo Windows | Non eseguito | 9 |
| Installer e distribuzione consolidata | Assenti | 10 |

MFW opzionale resta un obiettivo futuro, senza implementazione prematura.
La Fase 3A è approvata; 3B è parziale e sospesa per indisponibilità della carta.
La 4A è espressamente autorizzata in deroga al blocco 3B. Fermarsi al termine
della 4A; la successiva autorizzazione 4B è attuata nel §21. Fermarsi prima della 5;
hardware obbligatorio prima del rilascio.

## 18. Storico revisioni

| Revisione | Data | Versione | Modifica |
| --- | --- | --- | --- |
| 1 | 2026-12-17 | 0.2.0.dev0 | Registro Fase 0: baseline, dipendenze, contratti, requisiti futuri e questioni aperte |
| 2 | 2026-12-17 | 0.2.0.dev1 | Host/Origin/CORS e autenticazione, bootstrap locale, worker seriale/coda/cancellazione, errori, diagnostica e requisiti setup aggiornati; nessuna integrazione MFW |
| 3 | 2026-12-17 | 0.2.0.dev2 | Catalogo e registro, configurazione/consensi persistenti, sonde isolate e codici, caricatore, prove Linux, requisiti Installer/Doctor e installazione guidata; nessuna integrazione MFW |
| 4 | 2026-12-17 | 0.2.0.dev3 | Modello dispositivi/PCSC, monitor e concorrenza, API/CLI protette, identità e privacy, diagnostica e collaudo 3B; requisiti Installer/Doctor aggiornati |
| 5 | 2026-12-17 | 0.2.0.dev4 | Verbale 3B, correzioni monitor/available, laboratorio SoftHSM opzionale isolato, test nativi opt-in, esclusione dal setup MFW ordinario |
| 6 | 2026-12-17 | 0.2.0.dev5 | Identità X.509, associazioni RSA/EC, contesti, autenticazione solo locale, API/CLI, fixture/test SoftHSM2 4B, sessioni e privacy; nessun nuovo PAdES |

| 7 | 2026-12-17 | 0.2.0.dev5 | Migrazione in Modules/FirmaAgent nel repository MFW pubblico, autonomia, guida clone/venv/lock/test, esclusioni, fixture baseline portabile e verifiche di pubblicazione; nessuna integrazione funzionale |

## 19. Inventario e monitoraggio — Fase 3A

Questa sezione aggiorna e integra i contratti delle sezioni precedenti.
Implementazione verificata in `agent/devices/`; risultati in `docs/PHASE3.md`,
collaudo Linux da eseguire in `docs/PHASE3_HARDWARE_TEST.md`.

### 19.1 Modello, identità e classificazione

Il registro è centrale per istanza, indipendente dalla UI. Le entità sono:

| Entità | Significato e campi |
| --- | --- |
| Middleware | Riferimento al registro Fase 2, nome/vendor/versione, enabled/authorized/state/diagnostic; nessun percorso nativo nelle nuove risposte HTTP |
| Slot | ID opaco, middleware_id, slot_id PKCS#11, description/manufacturer/flags, reader_id se correlabile, token_present, device_id, state/stale, first_seen/last_seen/diagnostic |
| Lettore | Nome PC/SC, ID opaco, kind=PCSC_READER, present/card_present/busy/available, state/stale, first_seen/last_seen/diagnostic |
| Dispositivo/token | ID opaco, middleware_id/slot_id, reader/reader_id se disponibili, token_label/manufacturer/model/serial/serial_encoding, category/classification_evidence, present/state/stale, first_seen/last_seen/last_updated, identity_quality, possible_duplicates e diagnostics |

Uno slot non è un lettore. Un nome PC/SC non dimostra l'identità di un oggetto
fisico: sono possibili lettori virtuali; `physical_identity_confirmed=false`
è esplicito. La correlazione usa soltanto una corrispondenza **esatta e univoca**
tra descrizione slot e nome del lettore, mai sottostringhe/indici presunti.
Non vengono inviati comandi APDU, aperte sessioni PKCS#11, enumerati certificati
o richiesti PIN durante il rilevamento.

| Categoria | Evidenza attuale |
| --- | --- |
| SOFTWARE_TOKEN | Vendor/descrizione esatti GNOME Keyring oppure SoftHSM (Implementation of PKCS11, anche variante FIPS); mai classificati hardware |
| TRUST_STORE | Vendor e descrizione esatti p11-kit Trust |
| VIRTUAL_TOKEN | Vendor e descrizione esatti p11-kit Proxy: categoria dell'esposizione, non del supporto sottostante |
| USB_TOKEN | Profilo YKCS11 dichiarato: vendor e descrizione libreria esatti, produttore token corrispondente e modelli YubiKey NEO/YK4/YK5, con lettore PC/SC corrispondente e carta presente |
| SMART_CARD | Interfaccia carta attestata da lettore PC/SC corrispondente, disponibile e card_present=true; formato fisico/trasporto non attestati |
| UNKNOWN | Evidenze insufficienti: include token USB non riconosciuti, senza forzare deduzioni dalla parola USB nel nome |

Il profilo YKCS11 usa i modelli dichiarati dal
[sorgente ufficiale Yubico token.c](https://github.com/Yubico/yubico-piv-tool/blob/master/ykcs11/token.c)
e i metadati della [libreria YKCS11](https://github.com/Yubico/yubico-piv-tool/blob/master/ykcs11/ykcs11.c).
È riconoscimento del profilo dichiarato da un modulo già approvato, non una
prova indipendente del trasporto USB o dell'autenticità del dispositivo.
GNOME Keyring e p11-kit Trust non diventano dispositivi fisici di firma anche
in presenza di nomi coincidenti. Nessuna categoria dimostra firma disponibile,
firma qualificata o validità del certificato. Nessun fallback al software per
sostituire il dispositivo operativo configurato.

Gli ID derivano da UUID con namespace casuale privato per profilo. Con seriale,
identità limitata a middleware + slot + produttore/modello/seriale dichiarati;
la label non fa parte dell'identità. Primo/ultimo avvistamento persistono in
`device-history.json` schema 1 (hash e tempi, senza label/seriali in chiaro).
Permessi, scritture atomiche e lock indipendente `device-history.lock`
riusano lo storage Fase 2. Il file ha limite 1 MiB e 4096 identità recenti.
Su Linux directory 0700 e file 0600; su Windows controlli ACL ereditati della
Fase 2, ancora da verificare nativamente.

La stabilità non vale dopo cambio slot/profilo, cancellazione/pruning dello
storico, seriali modificati o duplicati indistinguibili nello stesso slot.
Senza seriale l'ID è effimero: resta solo durante presenza continua osservata;
una rimozione, interruzione incerta, variazione metadati o riavvio può generare
un nuovo ID. Stesso seriale in slot/middleware diversi produce record separati
con `possible_duplicates` e `DUPLICATE_SERIAL`, mai fusione automatica.

### 19.2 PC/SC, sistema operativo e permessi

**Nessuna nuova dipendenza Python.** L'adattatore opzionale usa `ctypes` standard
library in sottoprocesso isolato. Carica solo librerie OS in percorsi mirati,
con verifica architettura e attendibilità; nessuna ricerca su PATH/CWD.
Le uniche chiamate sono SCardEstablishContext(scope USER), SCardListReaders,
SCardGetStatusChange(timeout 0), SCardReleaseContext (finally). Nessun
SCardConnect, accesso esclusivo, autenticazione, ATR o seriale del lettore salvato.

ABI distinte: pcsc-lite Linux DWORD unsigned long/LONG long, ATR[33]; WinSCard
Windows DWORD32/LONG32, contesto della larghezza del puntatore, funzioni W,
ATR[36]. Riferimenti verificati:
[tipi pcsc-lite](https://pcsclite.apdu.fr/api/wintypes_8h_source.html),
[stati pcsc-lite](https://pcsclite.apdu.fr/api/pcsclite_8h_source.html),
[SCARD_READERSTATEW](https://learn.microsoft.com/en-us/windows/win32/api/winscard/ns-winscard-scard_readerstatew).

| Componente | Postazione Linux | Postazione Windows | Obbligatorietà |
| --- | --- | --- | --- |
| PKCS#11 | Modulo approvato del produttore/OpenSC compatibile | DLL approvata con architettura Python coerente | Per inventario token e firma sul dispositivo scelto |
| PC/SC runtime | libpcsclite.so.1 (Ubuntu libpcsclite1), pcscd/pcscd.socket | winscard.dll di sistema, servizio Smart Card/SCardSvr | Opzionale per elenco/correlazione lettori; dipendenza indiretta se richiesta dal middleware |
| Driver lettore | libccid per lettori supportati oppure driver vendor | Driver CCID OS o vendor per il lettore | Dipende dall'hardware |
| Tool diagnostici | pcsc_scan, opensc-tool/pkcs11-tool solo se già disponibili | Tool OS/vendor | Opzionali, non introdotti o invocati automaticamente |

Nessuno di questi componenti è richiesto sul **server MFW** da questa fase.
Non installare pacchetti o avviare/abilitare servizi privilegiati senza consenso.
Usare l'utente desktop ordinario, senza sudo nell'agente. I permessi del socket
PC/SC, le policy polkit/udev e i driver dipendono dalla distribuzione: non
imporre chmod universali o gruppi non accertati. PC/SC disabilitato/assente non
impedisce il servizio HTTP o gli slot PKCS#11; il monitor espone il limite nella
diagnostica. Se il middleware dipende da PC/SC, resta necessaria la sua
infrastruttura per raggiungere la carta.

Verifica effettiva Ubuntu 24.04.5 x86_64/Python 3.12.3: OpenSC 0.25,
GNOME Keyring 1.1 e p11-kit 0.25 inizializzati da un profilo temporaneo di prova;
lettore bit4id miniLector-EVO vuoto visibile sia PC/SC sia nello slot OpenSC.
Nessuna installazione o modifica del profilo operativo. Windows: compatibilità
architetturale e simulazione ABI, funzionamento nativo **da collaudare**.

### 19.3 Configurazione e concorrenza

| Variabile | Default | Contratto |
| --- | --- | --- |
| FIRMAAGENT_DEVICE_MONITOR | 1 | 0/1; disabilita solo polling automatico, refresh manuale disponibile |
| FIRMAAGENT_DEVICE_INTERVAL | 5 | Secondi finiti nell'intervallo 1–3600 |
| FIRMAAGENT_DEVICE_TIMEOUT | 5 | Timeout di ogni sonda isolata, 0.1–60 secondi |
| FIRMAAGENT_PCSC | 1 | 0/1; raccolta PC/SC opzionale |

Valori invalidi impediscono l'avvio; lettura all'import, cambi richiedono riavvio.
Il primo ciclo automatico parte dopo un intervallo; frequenza nominale, non
scadenza garantita: il ciclo include le durate delle sonde dei vari middleware.
Solo il worker libero accetta una sonda (`idle_only`); mai accodamento dietro
firme. Un ciclo alla volta, richieste contemporanee coalescenti, almeno 1 secondo
fra avvii. Le GET non provocano accessi nativi. Durante firma, BUSY e vecchio
snapshot datato; non confondere l'osservazione passata con la presenza corrente.
Un lettore PC/SC segnalato occupato rinvia le sonde dei middleware. PC/SC non è
un lock tra processi: un'applicazione esterna può cambiare stato dopo la lettura.

Ogni errore di provider/PCSC provoca backoff esponenziale (base intervallo,
fino a 300 s); il recupero azzera il contatore. Il refresh manuale rispetta il
backoff. Enumerazione limitata a 256 slot/provider e 256 lettori; incompleta
se troncata. API dispositivi limitata a 2048 record, con `truncated=true`;
i record correnti nel registro interno restano distinti. Storico tempi limitato
4096 identità; considerare questi limiti nelle future postazioni con molti slot.

Una scansione fallita non conferma rimozioni: dispositivo `present=null`,
`stale=true`, `UNAVAILABLE`, ultimo `last_seen` conservato; lettore precedente
incerto allo stesso modo. Una risposta completa positiva senza token/slot/lettore
conferma REMOVED. Slot illeggibile o risposta troncata dà stato incerto.
La rimozione mentre una firma è attiva viene osservata dopo il rilascio del
worker: nessun probe concorrente; il percorso di firma conserva gestione errori
e finally già esistenti. La cancellazione HTTP del refresh non cancella il ciclo. Correzioni semantiche
4A: vedi §20 per esclusioni, guasti e last_reason, e available=false alla rimozione.

Arresto: cancella timer e ciclo, non avvia più sonde, quindi chiude il worker
fuori dall'event loop aspettando la sonda attiva (limitata dal timeout). Risorse
native della sonda sono finalizzate su uscita normale/eccezione; un processo
bloccato viene terminato e raccolto, risorse OS rilasciate. Non si finalizza
prematuramente una firma attiva. Le chiamate legacy nel processo principale
conservano i limiti di blocco già descritti in §8.

### 19.4 Contratti API e CLI

Host/Origin rigorosi, bind IPv4 loopback, chiave `X-FirmaAgent-Key` e CORS della
Fase 1 valgono su tutte le API seguenti, anche per gli ID inesistenti.

| Metodo/percorso | Uscita |
| --- | --- |
| GET /api/middleware/slots | generation, updated_at, monitor_state, middlewares/readers/slots, truncated; niente path della configurazione/libreria |
| GET /api/devices | generation, updated_at, monitor_state, devices, truncated |
| GET /api/devices/{device_id} | Singolo record del registro, anche storico; 404 se non presente |
| GET /api/device-monitor | enabled/state/updating/interval/timeout/pcsc_enabled/generation/updated_at/last_reason/stats |
| POST /api/device-monitor/refresh | 202 con accepted/reason e stato, immediato; reason STARTED/COALESCED/BUSY/THROTTLED/STOPPED |
| GET /api/device-monitor/diagnostics | monitor e diagnostics.pcsc/middlewares, solo codici/messaggi controllati |

Nessun body o parametro per percorsi nativi, consensi, PIN o scelta del token.
GET dati hardware e diagnostica hanno Cache-Control no-store. Lo snapshot
iniziale è vuoto con generation=0/updated_at=null: non significa assenza accertata.
Le categorie e diagnostiche non sono una raccomandazione a firmare.
Le descrizioni dei token/slot possono contenere dati forniti dal middleware
(anche un path per trust store): rimangono esclusivamente dietro autenticazione.
Il pubblico /api/status restituisce tokens=[] e stato aggregato depurato;
nessun identificativo hardware persistente senza chiave.

CLI JSON, servizio già avviato:

```bash
.venv/bin/python -m agent.middleware slots
.venv/bin/python -m agent.middleware devices
.venv/bin/python -m agent.middleware device ID_DISPOSITIVO
.venv/bin/python -m agent.middleware monitor
.venv/bin/python -m agent.middleware refresh --wait --timeout 30
.venv/bin/python -m agent.middleware diagnostics
```

Aggiungere --url http://127.0.0.1:PORTA oppure http://localhost:PORTA ai nuovi
sottocomandi per porta diversa; altri host/schemi, credenziali/path/query rifiutati.
La CLI ottiene la chiave localmente senza stamparla o salvarla e disabilita proxy.
Exit 0 consultazione riuscita; 1 refresh rifiutato, non aggiornato entro timeout
o ciclo degradato; 2 configurazione/servizio non disponibile. Un risultato
DEGRADED può includere inventario utile insieme alla diagnostica.
--wait osserva solo il ciclo già avviato/coalescente e non mette in coda altri
refresh. Timeout CLI non interrompe la scansione del servizio.

Solo con servizio fermo: `slots --offline`, `devices --offline`,
`diagnostics --offline`, eventualmente con `--config-dir /profilo/privato`
**prima** del sottocomando. Un ciclo isolato, nessun polling; non ricade in
questa modalità se l'HTTP fallisce. monitor/device/refresh non hanno variante
offline. La scelta del profilo non configura un servizio già avviato. Gli
strumenti Fase 2 verify e le scansioni offline non coordinano processi distinti:
non usarli mentre FirmaAgent firma o altre applicazioni usano la carta.

### 19.5 Diagnostica, Installer e Doctor futuri

| Codici | Significato operativo |
| --- | --- |
| OK, PCSC_READY, NO_READERS | Osservazione riuscita, anche senza lettori |
| NO_MIDDLEWARE | Nessuna voce configurata/disponibile nel piano |
| PCSC_DISABLED | Esclusione esplicita, non errore fatale |
| PCSC_UNAVAILABLE, PCSC_SERVICE_UNAVAILABLE, PCSC_QUERY_ERROR | Libreria, servizio oppure interrogazione PC/SC non disponibili |
| TOKEN_UNREADABLE, TRUNCATED | Singolo token non leggibile oppure inventario parziale; non dedurre rimozioni |
| IDENTITY_EPHEMERAL, DUPLICATE_SERIAL | Limiti dell'identità, mantenere esposizioni separate |
| UNKNOWN_CATEGORY, READER_UNCONFIRMED | Evidenze insufficienti; non inventare trasporto/lettore |
| BUSY, BACKOFF, NOT_UPDATED | Rilevamento differito o dati passati |
| NOT_CONFIGURED, MONITOR_ERROR | Provider rimosso dalla configurazione o ciclo non completato |
| Codici Fase 2 | UNAUTHORIZED/DISABLED/CHANGED, INIT_TIMEOUT/PROBE_CRASH/PROBE_PROTOCOL_ERROR ecc., invariati |

I messaggi arbitrari del driver non passano nelle API; codici e campi sono
validati nel processo principale. La CLI di configurazione Fase 2 conserva
la diagnostica locale dei percorsi, separata dall'inventario HTTP.

**Installer futuro:** includere il catalogo dati e il modulo devices, conservare
profili e history in aggiornamento, non copiare namespace/consensi tra utenti;
verificare bitness Python/DLL e pacchetti/servizi PC/SC pertinenti alla postazione;
trattare PC/SC come opzionale dell'inventario ma rispettare le dipendenze del
middleware. Non installare driver generici per tentativi o librerie del profilo
utente sul server MFW. Gestire una sola istanza e chiudere quella attiva prima
di test offline, cambio driver o revoca. Richiedere consensi mirati per azioni
amministrative; nessun installer realizzato in 3A.

**Doctor futuro:** leggere /api/device-monitor e diagnostics, distinguere cache
iniziale, BUSY, backoff, dati incerti e rimozione confermata; verificare separatamente
middleware approvato/architettura, servizio PC/SC, lettore vuoto, token presente e
categoria, senza PIN. Non equiparare trust/software a smart card pronta per
firma. Non loggare seriali/label/chiavi per default; esportazione diagnostica
redatta e autorizzata, non implementata in questa fase. Proporre la procedura
3B e raccogliere OS/driver/modulo/esiti con dati personali minimizzati.

La 3A è approvata e la 3B resta sospesa/parziale. La successiva autorizzazione
4A consente il laboratorio virtuale (§20), senza sostituire il collaudo fisico
prima del rilascio. Nessuna integrazione MFW o selezione applicativa certificati/PIN/PAdES/UI.
La successiva autorizzazione della Fase 4B è attuata nel §21; la Fase 5 non è autorizzata.

## 20. Laboratorio crittografico opzionale — Fase 4A

Revisione 5, applicazione 0.2.0.dev4. La 3A è approvata; il collaudo 3B è
parziale e sospeso per assenza della smart card. La prosecuzione 4A è autorizzata
espressamente in deroga al precedente blocco. Verbale riferito dall'utente:
`docs/PHASE3_HARDWARE_REPORT.md`. Non si attestano carta/firma fisica tramite
SoftHSM2; il collaudo fisico resta obbligatorio prima del rilascio stabile.

### 20.1 Anomalie del monitor e contratti aggiornati

Il ramo 3A sommava ogni `ok=false`, comprese esclusioni intenzionali, nel flag
di degrado e usava il generico NOT_UPDATED. La 4A distingue:

| Caso | Stato middleware | Effetto sul monitor |
| --- | --- | --- |
| Rilevato senza consenso, enabled=true | UNAUTHORIZED; nessun caricamento | Escluso dai guasti, conteggio unauthorized |
| enabled=false | DISABLED; nessun caricamento | Escluso dai guasti, conteggio disabled |
| Approvato, invariato, sonda positiva completa | AVAILABLE | operational |
| Approvato ma modificato/incompatibile/non disponibile o sonda fallita | UNAVAILABLE | failed, DEGRADED, last_reason specifico (es. CHANGED/INIT_ERROR/INIT_TIMEOUT) |
| Sonda parziale o token illeggibile | PARTIAL/UNAVAILABLE pertinente | DEGRADED, TRUNCATED/TOKEN_UNREADABLE |
| Worker/lettore occupato | Osservazione differita, dati eventualmente stale | DEFERRED, last_reason=BUSY; non una prova di guasto |
| Provider precedentemente guasto in backoff | UNAVAILABLE con BACKOFF | DEGRADED finché non viene verificato il recupero |

Nessuna autorizzazione implicita o caricamento di middleware esclusi. La revoca
impedisce il caricamento anche nel laboratorio. Se non esistono voci,
NO_MIDDLEWARE; se tutte sono escluse, NO_AUTHORIZED_MIDDLEWARE. Non significa
che il servizio HTTP sia guasto, né che un token sia pronto per firmare.
PC/SC abilitato ma non funzionante degrada il **monitor**, con codice PCSC
specifico; HTTP e letture cache restano disponibili. PC/SC disabilitato
esplicitamente non è un errore.

GET /api/device-monitor conserva i campi precedenti e aggiunge `providers`:
detected, eligible, operational, disabled, unauthorized, failed, deferred.
`state=DEFERRED` è un valore aggiunto: client futuri devono gestirlo insieme a
WAITING/DISABLED/UPDATING/IDLE/DEGRADED/STOPPED. `last_reason` ora riporta la
prima causa effettiva del ciclo, non NOT_UPDATED per qualunque esclusione.
La CLI refresh --wait accetta come esito normale anche NO_AUTHORIZED_MIDDLEWARE,
lasciando esplicita l'assenza di provider idonei.

Nel record lettore `available` significa **operatività corrente osservata**:
REMOVED/present=false implica available=false, busy=false; ritorna true solo
con una nuova osservazione positiva disponibile. Errore PC/SC dà available=false
e stato incerto/stale. Nessuna rinomina o rimozione del campo, ID e first_seen
conservati nella riconnessione per nome. Test di regressione dedicati senza carta.

### 20.2 Dipendenze e separazione degli ambienti

| Collocazione | SoftHSM2 | Requisiti |
| --- | --- | --- |
| Server MFW | Non richiesto | Nessuna libreria PKCS#11/test CA/store aggiunti |
| Postazione FirmaAgent ordinaria | Non richiesto | Driver/middleware del dispositivo reale secondo le fasi precedenti |
| Sviluppo/collaudo virtuale | Opzionale, scelto esplicitamente | Libreria SoftHSM2 e configurazione privata; Python/runtime esistenti |
| Setup ordinario di produzione MFW | **Escluso** | Non installare SoftHSM2 automaticamente; nessun fallback software |

Nessuna nuova dipendenza Python, nessuna modifica dei sei requirements/lock.
Su Ubuntu 24.04, dopo autorizzazione espressa dell’utente e nuova verifica dei
repository/simulazione APT, **installati** softhsm2, libsofthsm2 e softhsm2-common
**2.6.1-2.2ubuntu3**: libreria, file comuni e utility. Nessuna ulteriore dipendenza,
zero aggiornamenti/rimozioni. Autenticazione PolicyKit per il solo comando APT;
nessuna password ricevuta in chat o shell root permanente. Ulteriori installazioni
richiedono nuovo consenso; nessuna installazione automatica nel setup ordinario.
Comandi e risultati in docs/SOFTHSM_LAB.md e docs/PHASE4A.md.
Non installare driver, servizi PC/SC o tool supplementari per il laboratorio.
`pkcs11-tool` OpenSC è già presente ma non necessario alle procedure Python;
softhsm2-util è diagnostico, non viene invocato passando PIN negli argv.

Percorsi mirati Linux: `/usr/lib/<multiarch>/softhsm/libsofthsm2.so`,
`/usr/lib/softhsm/libsofthsm2.so`, `/usr/local/lib/softhsm/libsofthsm2.so`;
canonicalizzazione/bitness/permessi/fingerprint Fase 2. Il percorso effettivo
è verificato da `lab.py check`. Windows richiede DLL esplicita attendibile e
collaudo dedicato; non dichiarato verificato né incluso nei lock Linux.

### 20.3 Configurazione e sicurezza del laboratorio

Codice fuori dal runtime: `tests/lab/softhsm/lab.py` e `_worker.py`.
Root dati predefinito fuori dal repository:
`${XDG_STATE_HOME:-$HOME/.local/state}/firmaagent-softhsm-lab` su Linux,
LOCALAPPDATA/firmaagent-softhsm-lab su Windows se disponibile (non collaudato).
Store tokens/, profilo FirmaAgent profile/, certificati pubblici artifacts/,
marker privato lab.json e configurazione softhsm2.conf. Root nuovo, riservato
al laboratorio, directory 0700/file 0600; rifiuto di symlink/hardlink/file
speciali, permessi non privati o marker/configurazione incongruenti.
Nessuna adozione di profili estranei, nessuna scrittura nella versione 0.1.
Anche gli antenati sono validati dalla stessa policy dello storage: il default
sotto il sorgente è stato sostituito dopo un effettivo PATH_UNTRUSTED, perché
Sviluppo è scrivibile da altri utenti e i successivi percorsi dal gruppo. Nessuna
riduzione dei controlli, nessuna modifica dei permessi globali. Root rifiutati
prima di creare marker/token non lasciano directory parziali.
Root alternativi sotto `.work/` ignorata o fuori dalla versione, non in altre
parti del sorgente 0.2. Non depositare dati personali nelle cartelle generate.

L'ambiente viene applicato solo al processo figlio:

| Variabile | Valore del laboratorio |
| --- | --- |
| SOFTHSM2_CONF | Percorso assoluto della sola configurazione privata |
| FIRMAAGENT_CONFIG_DIR | Profilo privato nel root del laboratorio |
| FIRMAAGENT_PKCS11 | Vuoto: nessuna importazione legacy del modulo operativo |
| FIRMAAGENT_PCSC | 0: nessuna interrogazione del lettore fisico dal laboratorio |
| FIRMAAGENT_ORIGINS | Vuoto: nessuna applicazione esterna autorizzata |
| FIRMAAGENT_PORT | 18766, configurabile: separata dal servizio operativo 18765 |
| PYTHONDONTWRITEBYTECODE | 1 |

La configurazione SoftHSM2 punta esclusivamente a tokens/, backend file,
log ERROR e slot non rimovibili. Il pacchetto APT crea la propria configurazione
standard in /etc/softhsm; gli strumenti di laboratorio non la usano/modificano.
Nessuna modifica di store operativi, shell persistente o certificati attendibili. Gli altri
middleware nel profilo laboratorio sono disabilitati; una voce estranea
abilitata impedisce l'avvio controllato. SoftHSM viene classificato SOFTWARE_TOKEN
solo su metadati esatti del modulo (SoftHSM / Implementation of PKCS11, anche
+FIPS), secondo il [sorgente ufficiale 2.6.1](https://github.com/softhsm/SoftHSMv2/blob/2.6.1/src/lib/SoftHSM.cpp).
Non prova la presenza di un dispositivo fisico o l'idoneità a firma qualificata.

`init` è consenso locale esplicito al modulo di laboratorio: Registry.add e
authorize vincolato alla fingerprint; chiamate native successive tramite il
caricatore ordinario con sonda e rivalidazione. Modulo cambiato/revocato non
viene riapprovato da un semplice init ripetuto. `_worker.py` controlla anche
metadati SoftHSM prima di C_InitToken e altre mutazioni: non inizializza smart
card o altri HSM. Nessuna modifica alle API di certificati/firma per favorire i test.

I PIN sono fittizi, chiesti senza eco, validati, mai salvati, stampati, inclusi
in argv/env. Pipe stdin privata al sottoprocesso e riferimenti rilasciati alla
fine; non è promessa una cancellazione fisica delle stringhe dalla RAM Python.
Chiavi generate nel token, SENSITIVE=true/EXTRACTABLE=false/PRIVATE=true;
verificati realmente anche LOCAL/ALWAYS_SENSITIVE/NEVER_EXTRACTABLE=true.
Nessuna esportazione privata in file. Lo store SoftHSM contiene materiale
sensibile di test: resta escluso dal repository e non rappresenta una protezione
hardware da processi/amministratori della postazione.

### 20.4 Procedure, oggetti e prove

Manuale completo: docs/SOFTHSM_LAB.md. Dal progetto 0.2:

```bash
.venv/bin/python tests/lab/softhsm/lab.py check
.venv/bin/python tests/lab/softhsm/lab.py init
.venv/bin/python tests/lab/softhsm/lab.py tokens
.venv/bin/python tests/lab/softhsm/lab.py material
.venv/bin/python tests/lab/softhsm/lab.py verify
.venv/bin/python tests/lab/softhsm/lab.py status
.venv/bin/python tests/lab/softhsm/lab.py agent
```

Da un secondo terminale, `lab.py run -- devices`, slots, monitor,
refresh --wait o diagnostics richiamano la CLI/API ordinaria su 18766,
con chiave e confine Host/Origin invariati. Dopo Ctrl+C e chiusura del servizio,
clean elimina solo il root riconosciuto, reset lo ricrea vuoto con nuovo UUID.
Lock cooperativo mantenuto per servizio/mutazioni: niente pulizia o generazione
mentre il servizio controllato è attivo. Client HTTP non richiedono lock nativo.
Non avviare altri strumenti nativi manualmente sul medesimo store.

Due token test A/B, CA esclusivamente di test, più chiavi RSA 2048 e certificati
fittizi, EC P-256 ove dichiarato supportato, certificati scaduti/futuri e senza
chiave privata persistente, label duplicate e ID distinti. CA privata nel token
A non esportabile; chiave del certificato orfano solo di sessione. Certificati
publici PEM in artifacts/, nessuna installazione di trust CA. Uno slot SoftHSM
non inizializzato aggiuntivo non è un terzo token di test.

Verifica preliminare confinata agli oggetti fittizi: attributi delle chiavi,
sfide crittografiche RSA/EC, firme CA e coerenza degli oggetti. Non verifica
firme PDF né implementa associazione operativa certificato/chiave nell'app.
`ec_supported=false` rende esplicita la prova EC non disponibile.

Test unitari/simulati separati dalla prova `@pytest.mark.softhsm`.
`pytest` esclude esplicitamente quest'ultima; `pytest --softhsm` la abilita,
con SKIP se componente assente. **Nessun SKIP viene dichiarato superamento.**
La prova reale è stata eseguita: due token, CLI/API ordinarie protette,
consenso/revoca, idempotenza e canary esterno alla pulizia. **237 test superati
con --softhsm, nessun test escluso**: 211 precedenti, 25 nuovi unitari/simulati
e 1 integrazione nativa. La dimostrazione ha prodotto 7 RSA + 1 EC P-256,
9 certificati (inclusa CA test, scaduto, futuro, orfano), tutti verificati.
PKCS#11 enumera gli oggetti in ordine non garantito: report ordinato per token/ID
per confrontare realmente lo stesso materiale tra esecuzioni. Non viene
indebolito il confronto dei contenuti. La prova non attesta carta o firma reale.

Al termine sul root predefinito restano configurazione/profilo inizializzati e
store pulito, zero token inizializzati e artifacts/ vuoto. I PIN casuali e il
materiale della dimostrazione non sono conservati. L’utente crea il proprio
materiale fittizio tramite tokens/material scegliendo PIN nuovi. Nessun servizio
del laboratorio lasciato attivo; reset ha cambiato namespace, rimosso gli
oggetti e conservato il canary esterno. Dettagli nel resoconto definitivo 4A.

Codici aggiuntivi controllati: SOFTHSM_MISSING, LAB_UNSAFE,
LAB_NOT_INITIALIZED, LAB_CHANGED, LAB_BUSY, LAB_PIN_INVALID, LAB_UNAUTHORIZED,
LAB_NATIVE_ERROR, LAB_TIMEOUT. Nessun messaggio arbitrario del driver o segreto
nelle risposte. Exit 0 successo, 2 errore del laboratorio; i comandi run/agent
mantengono l'exit del processo ordinario richiamato.

### 20.5 Installer/Doctor e roadmap

**Installer futuro:** escludere SoftHSM2/store/test CA dal setup ordinario di
produzione, runtime e server MFW. Eventuale profilo sviluppatore solo opzionale,
con consenso separato sui pacchetti e directory per utente, senza credenziali
predefinite. Conservare segregazione degli ambienti, non trasformare la rilevazione
di SoftHSM in selezione automatica quando manca una smart card. Nessun installer
implementato nella 4A.

**Doctor futuro:** distinguere laboratorio e profilo operativo; diagnosticare
componente mancante, path/architettura/fingerprint/consenso, configurazione
SOFTHSM2_CONF, permessi, slot inizializzato/non inizializzato e categoria software;
non richiedere PIN per l'inventario. Separare esclusioni intenzionali, guasti e
rilevamenti rinviati. Non esportare store, PIN, chiavi o CA privata nei report;
non modificare trust/driver/profili per tentativi. I test di integrazione esclusi
restano non eseguiti. Verifica fisica 3B prima del rilascio stabile.

Roadmap: **4A laboratorio virtuale**, **4B gestione applicativa certificati e
chiavi da autorizzare**, poi fasi PAdES/verifica PDF come da roadmap precedente.
Nessuna integrazione MFW effettiva; **4A approvata; 4B autorizzata e completata nel §21**, senza avviare la 5.

Revisione aggiunta allo storico: **5 — 2026-12-17 — 0.2.0.dev4**: verbale 3B,
semantica monitor/available, laboratorio opzionale isolato e dipendenze/ambiente,
contratti operativi, test separati, esclusione dal setup MFW ordinario.

## 21. Identità digitali — Fase 4B

Revisione 6, applicazione 0.2.0.dev5. 4A approvata; 4B autorizzata e completata.
Hardware 3B sospeso. Questa sezione aggiorna i contratti precedenti. Nessuna
nuova firma documentale, UI, installazione o integrazione MFW. Fermarsi prima
della Fase 5. Resoconto e file: `docs/PHASE4B.md`.

### 21.1 Modello, analisi e conservazione

Implementazione indipendente dalla UI in `agent/identities/`: analisi X.509,
associazione, gestore dei contesti, sonda/sessione nativa, API e CLI. Il contesto
lega un middleware approvato e la sua fingerprint a device_id, slot_id e
observation_id della presenza continua. L'inventario dei dispositivi non apre
sessioni autenticate né esegue challenge. L'enumerazione dei certificati è
richiesta esplicitamente sul dispositivo scelto.

| Campo del certificato | Contratto |
| --- | --- |
| id | Identificatore opaco dell'esposizione nel processo, non handle nativo |
| middleware_id/device_id/slot_id | Riferimenti al registro dei dispositivi |
| cka_id/label/object_class | ID PKCS#11 in esadecimale se disponibile, label e classe |
| subject/common_name/given_name/surname/issuer/serial_number | Analisi X.509; nomi assenti null; seriale come stringa per evitare perdita di precisione JSON |
| fingerprint_sha256 | SHA-256 DER; non equivale a verifica della catena |
| not_before/not_after/temporal_validity | Date UTC e VALID/EXPIRED/NOT_YET_VALID/UNKNOWN |
| public_key_algorithm/key_size/curve | RSA o EC, dimensioni/curva; altri algoritmi non abilitati |
| key_usage/extended_key_usage/basic_constraints | Usi e vincoli dichiarati, separati dal tempo e dal trust |
| certificate_policies/qc_statements | OID dichiarati; qualified_verified=false, non attestazione qualificata |
| category | SIGNING/AUTHENTICATION/ENCRYPTION/CA/MULTIPURPOSE/UNKNOWN |
| access | PUBLIC/AUTHENTICATED/UNKNOWN in base a CKA_PRIVATE; attributo non leggibile mai assunto pubblico |
| instances | Numero di oggetti indistinguibili con stessi ID/label/DER; più copie impediscono la selezione |
| key_association | Stato, candidati opachi, attributi disponibili/non disponibili e diagnostica |
| trust_status/revocation_status/qualification_status | NOT_VERIFIED/NOT_CHECKED/NOT_VERIFIED: nessuna catena/OCSP/CRL o qualificazione validata |
| signing_eligibility | technical, status PRELIMINARY_ELIGIBLE o DENIED, reasons; production_ready=false sempre |

Stesso DER con CKA_ID/label/esposizione differenti resta distinto; copie
indistinguibili sono aggregate con instances>1, mai risolte scegliendo un handle.
ID applicativi stabili nel processo per dispositivo/osservazione/oggetto,
non garantiti dopo riavvio. Nessun handle o DER privato nel contratto HTTP.

Categorie derivate da Key Usage/EKU/Basic Constraints. CA non selezionabile per
firma documentale; KU assente, certificati malformati, algoritmi non supportati,
usi incongruenti o EKU ristretto senza policy documentale consolidata sono negati.
Policy conservativa: RSA 2048–8192, EC secp256r1/secp384r1/secp521r1;
operazioni di prova RSA PKCS#1 v1.5/SHA-256 ed ECDSA/SHA-256. Verificato realmente
RSA 2048/EC P-256; altre dimensioni/curve previste ma non collaudate come hardware.
EKU assente o anyExtendedKeyUsage ammesso con KU di firma; non è una validazione
normativa dell'idoneità documentale. Estensioni critiche sconosciute negano l'uso.

Solo RAM: massimo 128 contesti, TTL 300 secondi, chiusura esplicita possibile.
Eliminazione su accesso/nuovi contesti, pulizia periodica ogni 30 s e allo shutdown; nessun database
personale persistente o endpoint che elenchi contesti di altri client. Gli ID
contesto sono bearer casuali da proteggere insieme alla chiave API. Anche se
condividono lo stesso certificato, due contesti conservano selezioni indipendenti.
La diagnostica riduce i dati: omette subject, nomi, label, seriali e candidati
privati, restituendo stati/codici e riferimenti opachi.

### 21.2 Associazione e selezione

Enumerati i privati visibili nella sessione e letti CKA_ID/LABEL/CLASS/KEY_TYPE/
SIGN/PRIVATE/SENSITIVE/EXTRACTABLE. Attributi assenti, sensibili o non supportati
restano espliciti, senza assumere valori favorevoli. Chiave utilizzabile solo
con classe privata, tipo coerente, SIGN/PRIVATE/SENSITIVE=true, EXTRACTABLE=false.
Nessun valore di chiave privata viene letto/esportato.

CKA_ID uguale è un criterio di ricerca, non prova definitiva. Label è solo
metadato. Più chiavi con lo stesso ID o copie indistinguibili danno AMBIGUOUS;
nessuna scelta della prima. Una chiave con ID coincidente ma pubblico
incongruente dà FAILED, senza fallback a un altro ID. Se non c'è corrispondenza
per ID, un'unica corrispondenza **diretta** tra attributi pubblici del privato e
SPKI del certificato può associare ID differenti. Il solo oggetto pubblico con
ID uguale non prova il legame al privato.

Stati: NOT_VERIFIABLE, AUTH_REQUIRED, NOT_FOUND, AMBIGUOUS, INCOMPATIBLE,
UNUSABLE, FOUND (chiave individuata ma prova ancora assente),
VERIFIED_PUBLIC_ATTRIBUTES, VERIFIED_CHALLENGE, FAILED. FOUND non abilita la
selezione. ECDSA senza EC_POINT leggibile sul privato richiede normalmente prova
esplicita. Chiavi con attributi necessari sconosciuti restano non utilizzabili.

La challenge è autorizzata con purpose=VERIFY_KEY_ASSOCIATION, testo fisso
riconoscibile più 32 byte casuali generati dal servizio, mai dati arbitrari del
client. RSA/ECDSA verificano con il pubblico del certificato. Non è firma di
PDF, CAdES, consenso documentale o token di autenticazione esterno. Non avviene
automaticamente all'enumerazione/autenticazione/monitoraggio/selezione.

Selezione esplicita di certificate_id e key_id all'interno di un contesto già
legato a middleware/dispositivo; idoneità temporale/usi/associazione richiesti,
inventario completo e autorizzazione del modulo verificati. Ogni selezione ha
ID proprio, requires_revalidation=true e document_signing_implemented=false.
Nessuna selezione globale. La revoca/cambio fingerprint, rimozione/sostituzione,
nuova observation_id dopo interruzione, scadenza, ID sconosciuti e ambiguità
impediscono l'uso. Letture da snapshot datato oltre 60 s richiedono refresh
esplicito dei dispositivi: non si forza una presenza non accertata.

validate ricontrolla modulo, token, certificato, privato e tempo con sessione
nuova; se manca il pubblico diretto la nuova challenge richiede purpose esplicito
(o --challenge CLI). Sessione chiusa prima della risposta: anche un validate
riuscito non autorizza una firma in una sessione futura. In Fase 5 la stessa
rivalidazione deve precedere la firma **nella sessione che userà la chiave**.

Il prototipo legacy /api/sign resta separato e invariato nel motore: non consuma
le selezioni 4B e non è il nuovo percorso documentale consolidato. La Fase 5
dovrà sostituire/collegare il percorso ereditato alle identità rivalidate, senza
prima chiave o fallback. Nessuna nuova firma PDF viene eseguita dai componenti
4B. Il vecchio POST /api/certificates ora rifiuta con SELECTION_REQUIRED senza
provare lo stesso PIN su più token: usare il nuovo contesto per dispositivo.

### 21.3 Sessioni, PIN e sicurezza HTTP

Worker unico Fase 1 per tutti gli accessi, compreso il sottoprocesso identità;
un singolo modulo/slot/sessione per operazione. Registro/fingerprint prima e
dopo, verifica del token per slot e metadati, nessun fallback fra middleware.
Il sottoprocesso usa l'ID esplicito del modulo: non è vincolato alla cache del
caricatore legacy che ammette un solo modulo operativo per processo.

PIN dal canale locale, in SecretStr per i modelli HTTP e getpass nella CLI;
mai file, log, argv o ambiente. Trasporto interno solo stdin pipe; risultati
in file temporaneo privato, regolare, limitato a 4 MiB e rimosso; stdout/stderr
nativi soppressi, errori ridotti a codici stabili. Nessuna persistenza o cache
del PIN; Python/ASGI possono conservarne copie fino al rilascio/GC: nessuna
promessa di azzeramento fisico. Il PIN non viene inoltrato a MFW/web esterne.

Ogni richiesta autenticata tenta il login una volta e chiude/logout/finalizza
alla fine; nessun retry su errore. PIN_LOCKED e PIN_LAST_TRY dichiarati dal token
impediscono il tentativo; l'ultimo tentativo necessita allow_final_try esplicito.
Non vengono provati PIN su altri slot. UserAlreadyLoggedIn/stato condiviso non
riconosciuto dà SESSION_INVALID: niente riuso di login altrui o retry implicito.
La serializzazione vale per l'istanza; applicazioni esterne e particolarità dei
driver richiedono collaudo hardware e coordinamento operativo, non qui garantito.

Percorso protetto previsto con protected_path=true e PROTECTED_AUTH soltanto se
il token dichiara PROTECTED_AUTHENTICATION_PATH; nessun PIN software concomitante.
**Pinpad e rimozione fisica simulati**, non certificati da SoftHSM2.
Riferimento API per flag PIN e PROTECTED_AUTH:
[python-pkcs11](https://python-pkcs11.readthedocs.io/en/latest/api.html).

Timeout per operazione 30 s, watchdog su processo, raccolta dopo terminazione;
256 oggetti per classe, DER 128 KiB, inventario parziale impedisce selezione.
Cancellazione HTTP: niente nuovo lavoro/commit utile al client, worker occupato
fino alla fine/cleanup del processo. Sessioni non trattenute nei contesti.
Durante un'operazione session_open=null indica dato non osservato direttamente;
session_retained=false, operation_in_progress=true. Dopo risposta nativa chiusa,
session_open=false. Errore/rimozione invalida il contesto, mai il PIN in diagnostica.
L'isolamento è di stabilità, non sandbox contro una libreria autorizzata ostile.

Bind loopback e controlli Host/Origin/key Fase 1 conservati. **Tutti i nuovi
endpoint sono solo locali**, incluse le consultazioni dei contesti; anche origini
esterne in whitelist e relativi preflight sono rifiutati prima del body.
Origin assente consentita ai client nativi con chiave e senza segnali web esterni;
Referer esterno e Sec-Fetch-Site cross-site rifiutati. Anche le vecchie operazioni
PIN /api/certificates e /api/sign sono locali. Nessun pairing MFW o autenticazione
di processi locali ostili: il limite del bootstrap locale Fase 1 resta esplicito.

### 21.4 API e CLI

Tutte le risposte identità hanno Cache-Control no-store; API key obbligatoria
anche per contesti/ID inesistenti. Errori operativi HTTP 400 con code/message,
GET di contesto/certificato inesistente 404, validazione body 422 senza eco input;
Host/Origin/key 400/403/401 e saturazione worker 429 come prima.

| Metodo/percorso | Contratto |
| --- | --- |
| GET /api/devices/{device_id}/certificates | Enumera pubblicamente il dispositivo e crea contesto, senza PIN |
| POST /api/identity-contexts | JSON device_id; equivalente creazione esplicita |
| GET /api/identity-contexts/{context_id} | Snapshot del contesto, validità ricalcolata e selezione propria |
| GET /api/identity-contexts/{context_id}/certificates/{certificate_id} | Record singolo |
| POST .../{context_id}/authenticate | pin oppure protected_path, allow_final_try opzionale; sessione chiusa e inventario autenticato |
| POST .../{context_id}/verify-key | certificate_id, key_id, credenziali locali, purpose=VERIFY_KEY_ASSOCIATION obbligatorio |
| POST .../{context_id}/select | certificate_id/key_id espliciti; selezione nel solo contesto |
| POST .../{context_id}/validate | Credenziali locali; purpose opzionale solo per nuova challenge esplicita; non firma documenti |
| POST .../{context_id}/close | Rilascia contesto/selezione, idempotente |
| GET .../{context_id}/diagnostics | Stati e diagnostica minimizzati, senza nomi/label/seriali |

Snapshot: context_id, device_id/middleware_id, expires_in, complete, enumeration_scope,
authenticated_observation, private_inventory_complete, login_required,
protected_authentication_path, pin_count_low, observed_at, certificates,
selection, session_open/session_retained/operation_in_progress, diagnostics.
Lo scope effettivo è enumeration_scope=PUBLIC/AUTHENTICATED: complete riguarda
l'inventario visibile nella sessione, non promette certificati privati senza login.

CLI JSON, servizio in esecuzione:

```bash
.venv/bin/python -m agent.middleware identities DEVICE_ID
.venv/bin/python -m agent.middleware identity CONTEXT_ID CERTIFICATE_ID
.venv/bin/python -m agent.middleware identity-state CONTEXT_ID
.venv/bin/python -m agent.middleware identity-auth CONTEXT_ID
.venv/bin/python -m agent.middleware identity-verify CONTEXT_ID CERTIFICATE_ID KEY_ID
.venv/bin/python -m agent.middleware identity-select CONTEXT_ID CERTIFICATE_ID KEY_ID
.venv/bin/python -m agent.middleware identity-validate CONTEXT_ID
.venv/bin/python -m agent.middleware identity-diagnostics CONTEXT_ID
.venv/bin/python -m agent.middleware identity-close CONTEXT_ID
```

--url solo HTTP localhost/127.0.0.1 con porta esplicita, senza proxy, come 3A.
--protected-path e --allow-final-try disponibili sulle operazioni autenticate;
--challenge su identity-validate autorizza esplicitamente una nuova prova.
Nessun --pin, file credenziali, argv/env PIN o fallback offline dei contesti.
getpass soltanto da terminale interattivo quando login_required; nessun retry.
Exit 0 successo, 2 errore con JSON controllato. `lab.py run --` inoltra gli stessi
comandi al servizio laboratorio sulla porta 18766, senza API speciali.

Codici stabili principali: DEVICE_UNAVAILABLE/DEVICE_REMOVED,
CERTIFICATE_NOT_FOUND/CERTIFICATE_MALFORMED/CERTIFICATE_EXPIRED/
CERTIFICATE_NOT_YET_VALID/USAGE_INCOMPATIBLE, AUTH_REQUIRED,
PIN_INCORRECT/PIN_LOCKED/PIN_LAST_TRY/PIN_CHANGE_REQUIRED, SESSION_INVALID,
PRIVATE_KEY_NOT_FOUND/ASSOCIATION_AMBIGUOUS/KEY_UNUSABLE/KEY_INCOMPATIBLE,
MATCH_NOT_VERIFIED/MATCH_FAILED/UNSUPPORTED_ALGORITHM, ATTRIBUTE_UNAVAILABLE,
INVENTORY_TRUNCATED, CONTEXT_INVALID/CONTEXT_LIMIT/SELECTION_REQUIRED,
MIDDLEWARE_UNAUTHORIZED/MIDDLEWARE_CHANGED, PROTECTED_PATH_UNAVAILABLE,
NATIVE_TIMEOUT/NATIVE_ERROR/INVALID_REQUEST. Messaggi in diagnostics.py.

### 21.5 Collaudi, dipendenze e Installer/Doctor futuri

Nessuna nuova dipendenza Python o installazione di sistema; riuso dei lock.
SoftHSM2 resta esclusivamente opzionale sviluppo/collaudo. Fixture aggiuntive
`lab.py identity-fixtures` solo dopo tokens/material, mai su dispositivi reali;
producono deliberatamente oggetti problematici, rimossi con reset/clean.

Verifica reale: due token, RSA/EC, certificati privati/malformati/copiati,
CKA_ID duplicati/differenti, chiavi senza SIGN o incongruenti, challenge EC
positiva e fallita, PIN corretto/errato senza retry, sessione chiusa, selezioni
concorrenti, revoca e pulizia con canary intatto. Multi-middleware, rimozione
fisica, PIN bloccato/ultimo tentativo e pinpad coperti in simulazione dove
non riproducibili fisicamente. Non viene provocato il blocco di carte reali.
Esito finale: **327 test superati, nessuno escluso**: 237 precedenti, 89 nuovi
unitari/simulati e 1 integrazione nativa 4B. Pulizia periodica dei metadati
scaduti verificata anche senza nuove richieste.
Test e limiti definitivi in docs/PHASE4B.md; 3B fisica e Windows non eseguiti.

**Installer futuro:** distribuire il codice identities senza store/PIN/selezioni
persistenti, conservare requisiti OS/driver delle fasi precedenti, rispettare
loopback/utente ordinario/una istanza e directory private. Non installare SoftHSM
nel setup di produzione, non copiare namespace/consensi di test in produzione.
Nessun installer implementato nella 4B.

**Doctor futuro:** leggere diagnostica minimizzata e distinguere stato temporale,
uso, trust non verificato, autenticazione, ambiguità e prova della chiave. Non
chiedere PIN al monitor, non eseguire challenge per diagnosi automatica o tentare
ripetizioni dopo PIN errato; segnalare ultimo tentativo senza consumarlo.
Non raccogliere subject/seriali/PIN nei log; nessuna esportazione privata.
Non suggerire una prima identità alternativa quando selezione fallisce.
La Fase 5 deve integrare il solo contesto esplicito rivalidato nella sessione
della firma e mantenere separate le future verifiche di trust/revoca/qualificazione.

**4B conclusa, sviluppo fermo; Fase 5 richiede autorizzazione espressa.**


## 22. Collocazione ufficiale e sviluppo distribuito — Fase 4C

Repository ufficiale pubblico: https://github.com/ottaviane/MyVueFramework,
branch di sviluppo `main`; il checkout locale effettivo è `Package/` nel workspace
MFW. FirmaAgent è in `Modules/FirmaAgent/`, senza directory numerate o repository
Git annidato. Non esisteva una struttura dedicata ad agenti autonomi: le funzionalità
opzionali MFW esistenti sono interne a src/resources/config e non sono una sede
appropriata per un servizio Python indipendente con propri test e laboratorio.

La presenza nello stesso Git non costituisce integrazione: nessuna registrazione
nel catalogo dei moduli, installazione Composer, provider/rotta Laravel, modifica
Vue/Vite/auth, installer o Doctor. Python e i lock servono soltanto sulla postazione
che esegue FirmaAgent. SoftHSM2 resta facoltativo per sviluppo/collaudo e non entra
nei requisiti ordinari di produzione FirmaAgent o MFW.

Procedura riproducibile e comandi Linux/Windows in
[docs/DEVELOPMENT_SETUP.md](docs/DEVELOPMENT_SETUP.md). Ogni clone ricrea la venv;
non trasferire ambienti, profili, consensi, chiavi API, PIN, token o certificati
generati. I lock conservano esattamente le versioni 4B (Linux/Python 3.12.3);
Windows e altre piattaforme restano da collaudare. I profili operativi e i dati
SoftHSM rimangono in directory private esterne al clone con i controlli precedenti.

Configurazione loopback/Host/Origin, API key, preflight e worker seriale conservati
integralmente: nessuna origine MFW aggiunta automaticamente e nessun pairing.
Una whitelist esterna non autorizza il bootstrap o le API di identità locali.
Il confronto dei quattro casi HTTP 0.1 usa ora una cattura pubblica statica:
il candidato rimane un processo HTTP reale, senza dipendere da ../0.1 nel clone.
Tutti gli altri test e le due integrazioni native SoftHSM restano invariati.

Inventario ed esclusioni in docs/PUBLICATION_MANIFEST.md; controlli effettivi,
pubblicazione e limiti in docs/PHASE4C.md. Codice originale MIT come il repository;
nessuna dipendenza o risorsa proprietaria redistribuita. Nessuna cronologia privata
MFW o modifica estranea entra nel commit dedicato.

La copia nel repository diventa il riferimento ufficiale dopo la pubblicazione.
Copie originali 0.1 e 0.2 preservate integralmente. 3B fisica sospesa e obbligatoria
prima della stabile; 4B approvata; **Fase 5 non iniziata**, serve autorizzazione.
