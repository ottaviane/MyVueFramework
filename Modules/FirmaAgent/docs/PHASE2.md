# FirmaAgent 0.2 — Fase 2: gestione middleware PKCS#11

> Resoconto storico: versioni, percorsi relativi e autorizzazioni descrivono quella fase.
> Per la collocazione ufficiale e i comandi correnti vedere [DEVELOPMENT_SETUP.md](DEVELOPMENT_SETUP.md).

Data: **2026-12-17**. Versione: **0.2.0.dev2**.
Fase 2 completata. Nessuna fase successiva avviata.

## 1. File modificati e creati

Modificati rispetto alla Fase 1:

| File | Modifica |
| --- | --- |
| AGENTS.md | Perimetro Fase 2 e arresto prima delle fasi successive |
| agent/__init__.py | Versione dev2 |
| agent/token.py | Caricamento tramite registro centralizzato |
| agent/signing.py | Solo caricamento della libreria; firma/selezione/PAdES invariati |
| agent/main.py | Messaggio generico che contempla il registro senza variabile legacy |
| tests/test_baseline.py | Versione corrente e profilo temporaneo isolato nei test HTTP |
| tests/test_device_worker.py | Confine loader esplicitamente sostituito nei test con token simulato |
| README.md | Registro, CLI, persistenza, consensi, limiti e avvio |
| CHANGELOG.md | Registro 0.2.0.dev2 |
| MFW_INTEGRATION.md | Revisione 3 |

Creati:

| File | Scopo |
| --- | --- |
| agent/middleware/__init__.py | Package indipendente da UI/MFW |
| agent/middleware/catalog.json | Nomi e posizioni candidati separati dalla logica |
| agent/middleware/__main__.py | CLI locale JSON |
| agent/middleware/registry.py | Registro, deduplicazione, selezione e consensi |
| agent/middleware/storage.py | Schema, persistenza privata, lock e scrittura atomica |
| agent/middleware/inspection.py | Percorsi canonici, impronte, analisi ELF/PE |
| agent/middleware/platforms.py | Directory Windows OS, ACL, ricerca DLL e permessi Linux |
| agent/middleware/diagnostics.py | Codici stabili separati dai messaggi |
| agent/middleware/probe.py | Sonde native separate con timeout e protocollo limitato |
| agent/middleware/runtime.py | Caricamento operativo approvato e verificato |
| tests/test_middleware_registry.py | Registro, configurazione, sostituzioni e formati |
| tests/test_middleware_probe.py | Sonde reali/sintetiche e compatibilità con servizio/worker |
| tests/test_middleware_runtime.py | Consensi e caricamento operativo simulato |
| tests/test_middleware_cli.py | Persistenza tra processi CLI e profili non regolari |
| docs/PHASE2.md | Questo resoconto |

Invariati confine HTTP/CORS/Host, configurazione del servizio, worker della
Fase 1, UI, packaging, launcher/script, manifest/lock delle dipendenze e test
PDF originale. Nessun nuovo endpoint HTTP.

## 2. Architettura e configurazione

Il catalogo limita la scoperta a nomi e directory noti Linux/Windows. Su Linux
si interpretano anche registrazioni p11-kit di sistema, senza eseguire macro
né scandire ricorsivamente il filesystem, PATH o profili browser. Scoperta e
ispezione non eseguono le librerie. I candidati non attendibili sono esclusi
e riportati separatamente in rejected_candidates.

Il registro espone ID stabile per piattaforma/percorso canonico, nome,
produttore/versione, percorso e alias, origine, stato/priorità, disponibilità,
architettura/compatibilità, consenso e diagnostica. Symlink e hardlink della
stessa immagine sono deduplicati; copie fisiche distinte non sono accorpate
solo per hash uguale. Produttore e versione sono indicativi da catalogo o
riportati dalla libreria, non attestazioni firmate del produttore.

CLI locale: `python -m agent.middleware`. Comandi list/add/remove,
enable/disable, priority, authorize/revoke, import-env e verify. Output JSON,
nessuna opzione PIN e nessuna gestione di percorsi/consensi tramite API web.

Il profilo middleware.json, schema 1, risiede di default in:

- Linux: `${XDG_CONFIG_HOME:-~/.config}/firmaagent/`.
- Windows: `%LOCALAPPDATA%/FirmaAgent/`.
- Override: FIRMAAGENT_CONFIG_DIR o --config-dir della CLI.

L'aggiunta non carica né autorizza il modulo. Il consenso è legato a SHA-256,
dimensione, device/inode e mtime dell'immagine, mediante
`authorize ID --sha256 HASH`. Anche i moduli automatici sono non autorizzati
per default. Priorità minore prima: manuale 10, famiglia nota 100,
registrazione generica 1000. FIRMAAGENT_PKCS11 seleziona esattamente il modulo
legacy: il consenso esplicito iniziale viene importato/fissato una volta, non
rinnovato dopo sostituzioni o cambio di target di symlink.

Il caricamento operativo richiede consenso corrente, path/architettura validi,
prima sonda positiva e ricontrollo dopo la sonda. È eseguito dal worker seriale
della Fase 1. Dopo errore non si prova un altro provider e non si ripete un PIN
su middleware differenti. Revoca/disabilitazione impediscono il prossimo uso,
senza interrompere la sessione attiva; cambio di una libreria già mappata o
della sua immagine richiede riavvio. Non si scarica/cambia codice nativo a caldo.

Il profilo ha lock multipiattaforma, replace atomico, fsync e permessi privati.
Formato validato prima del commit: transazioni invalide non sostituiscono il
file precedente. Limiti: 1 MiB e 256 moduli. Diagnostiche obsolete non possono
ripristinare consensi revocati o configurazioni rimosse da un'altra operazione.
I file FIFO/non regolari sono rifiutati senza attese indefinite.

Linux controlla owner e assenza di scrittura di gruppo/altri lungo i percorsi;
Windows usa owner/ACL nativi e directory DLL esplicite. Path assoluti, file
regolari, ELF/PE, OS/CPU/bitness e impronta vengono verificati. Le directory
temporanee sono escluse dalla scoperta automatica. Nel sandbox Codex gli owner
di sistema sono rimappati: le verifiche reali sono state eseguite nel normale
contesto utente, riscontrando owner root, senza privilegi amministrativi e
senza allargare la fiducia a owner non attestabili.

## 3. Diagnostica e isolamento

Codici e formato sono documentati integralmente nella sezione 6 di
MFW_INTEGRATION.md. Si distinguono assenza/non reperibilità, path non fidato,
consenso, disabilitazione, architettura, dipendenze, interfaccia PKCS#11,
inizializzazione, timeout, crash, protocollo, sostituzione e riavvio necessario.
INITIALIZED e NO_DEVICES hanno entrambi ok=true. UNAUTHORIZED e NOT_CHECKED
non dimostrano un malfunzionamento della libreria.

La sonda usa Python -I, directory temporanea privata, input con path/impronta,
stdout/stderr nativi scartati e risultato JSON di massimo 16 KiB, letto da
file descriptor regolare senza seguire symlink o bloccare su FIFO. Verifica
C_GetFunctionList, inizializza, legge metadati/conteggia gli slot con token e
finalizza. Non effettua login, lettura certificati o firma. Timeout default
5 secondi, configurabile fra 0.1 e 60: il processo scaduto viene terminato e
atteso, gruppo incluso su Linux. Core dump Linux della sonda disabilitati.

**Non è una sandbox di sicurezza**: il codice nativo mantiene i permessi utente.
Non sono attestate firma del produttore o tutte le dipendenze native. Un
account locale compromesso o un proprietario che altera codice/configurazione
non rientrano nelle garanzie di questi controlli. Aggiornare le immagini native
con agente arrestato e ripetere approvazione/verifica/riavvio.

## 4. Middleware realmente rilevati e verificati

Ambiente: Ubuntu 24.04.5 LTS, Linux x86_64, CPython 3.12.3.
Profilo di collaudo separato in /tmp: non è stata modificata la configurazione
operativa dell'utente né attivato un modulo nel suo profilo default.

| Libreria canonica | Produttore / versione nativa | Esito | token_slots |
| --- | --- | --- | ---: |
| /usr/lib/x86_64-linux-gnu/opensc-pkcs11.so | OpenSC Project / 0.25 | NO_DEVICES, ok=true | 0 |
| /usr/lib/x86_64-linux-gnu/pkcs11/gnome-keyring-pkcs11.so | GNOME Keyring / 1.1 | INITIALIZED, ok=true | 4 |
| /usr/lib/x86_64-linux-gnu/pkcs11/p11-kit-trust.so | PKCS#11 Kit / 0.25 | INITIALIZED, ok=true | 1 |

OpenSC è una sola registrazione con quattro alias, compresi onepin e varianti
nella sottodirectory pkcs11. NO_DEVICES è un esito sano. Gli slot software di
GNOME Keyring/p11-kit Trust non attestano smart card fisiche o idoneità alla firma.
OpenSC è stato provato anche nel caricamento operativo nel worker della Fase 1,
in un processo di collaudo con configurazione legacy separata: nessun errore.
Nessun PIN reale, chiave privata, certificato personale o firma hardware usato.

Bit4id, distribuzioni Aruba e InfoCert non sono state individuate nei percorsi
previsti. Le famiglie sono riconosciute dal catalogo, non collaudate. Altre
posizioni possono essere registrate manualmente. Nessuna verifica Windows reale.

Pacchetti già presenti, verificati con dpkg-query:

| Pacchetto | Versione |
| --- | --- |
| opensc / opensc-pkcs11 | 0.25.0~rc1-1ubuntu0.2 |
| pcscd | 2.0.3-1build1 |
| libccid | 1.5.5-1 |
| p11-kit / p11-kit-modules / libp11-kit0 | 0.25.3-4ubuntu2.2 |
| gnome-keyring-pkcs11 | 46.1-2ubuntu0.2 |

Le versioni C_GetInfo e dei pacchetti OS sono informazioni distinte. Le
dipendenze native dirette riscontrate su OpenSC sono nel registro MFW; non
sono requisiti universali di ogni modulo. Driver/servizi/licenze proprietari
restano da accertare.

## 5. Risultati dei test

Comando, dalla directory 0.2:

```bash
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider
```

**146 passed in 11.79s**, senza skip o xfail: **95 test precedenti e 51 nuovi**.
`pip check`: No broken requirements found. Le 44 versioni dell'ambiente di
sviluppo restano quelle dei lock approvati.

Verificati rilevamento/assenza, percorsi validi e mancanti, consensi,
abilitazione/priorità/rimozione, duplicati, moduli indipendenti, architetture,
sostituzioni prima/dopo sonda, assenza di token, compatibilità legacy,
persistenza dopo riavvii CLI, modifiche concorrenti, timeout/crash/dipendenze,
interfaccia non PKCS#11, errori di inizializzazione, protocollo/configurazione
FIFO e regressioni HTTP/Auth/Origin/Host/CORS, PDF e concorrenza della Fase 1.

- **Reali:** tre moduli di sistema, OpenSC operativo nel worker, HTTP loopback,
  persistenza tra processi e fixture C native che vanno in crash/timeout o
  mancano di dipendenze. Sono compilate in /tmp con il compilatore già presente,
  non distribuite o usate come fallback applicativo.
- **Simulati:** trust/consensi delle fixture temporanee nei test di registro,
  alcuni backend, sostituzioni e concorrenza. Nei test HTTP con crash/timeout
  nativi il registro è simulato, mentre sonda C, worker e API sono reali.
  PE e catalogo Windows sono verificati con dati sintetici.
- **Non eseguiti:** DLL/ACL/loader Windows reali, middleware proprietari, lettori
  e smart card reali, login/firma hardware e verifica indipendente/PAdES.

Le prove non sono una certificazione completa di sicurezza o dello standard.
I processi di collaudo sono arrestati; nessun servizio permanente lasciato attivo.

## 6. Dipendenze e integrazione MFW

**Nessuna nuova dipendenza Python o installazione di sistema.** Usati stdlib e
python-pkcs11 già presenti. Un compilatore C è solo un requisito opzionale dei
test sintetici, non del servizio o dell'installazione utente.

MFW_INTEGRATION.md revisione 3 documenta catalogo/percorsi per OS, stato dei
produttori, schema/ubicazione del profilo, consensi, codici, verifiche, limiti,
pacchetti accertati e requisiti per Installer/Doctor e installazione guidata.
Il server MFW non riceve dipendenze o capacità di configurare librerie native.
Le fonti ufficiali dei nomi/percorsi sono collegate nel registro.

La guida futura deve richiedere consenso per middleware/driver/servizi,
distinguere postazione da server, controllare bitness/licenze, arrestare
l'agente prima degli aggiornamenti e ripetere approvazione/verifica. Non sono
implementati installer, pairing o integrazione MFW.

## 7. Integrità e limiti residui

**3.853 voci della 0.1 invariate**, inclusa la venv: confronto con snapshot prima
della Fase 2 di SHA-256, struttura, permessi, dimensioni, mtime e symlink.
Manifest sorgenti in docs/BASELINE_01.sha256. Digest normalizzato completo:

```text
aa5758dfe2623a45668af1a05bdf2d775a6d11e70bbb7961bfbcfb56a5b27314
```

Nessun impedimento residuo alla Fase 2. Windows/prodotti proprietari, dispositivi
fisici e selezione/firma/verifica restano alle fasi previste. Le ricerche sono
limitate: posizioni non note richiedono configurazione manuale. Un esito nativo
positivo non attesta capacità di firma o conformità completa dello standard.

Il catalogo JSON dovrà essere incluso/verificato nel futuro packaging; lo
scheletro di build non è stato modificato. La sonda non protegge da codice
ostile con gli stessi permessi e il caricamento operativo resta nel processo
del worker dopo i controlli: successivi errori nativi fuori dalla sonda non
sono confinati. Resta il vincolo di singola istanza, senza lock dei dispositivi
tra processi indipendenti.

**Fase 2 conclusa. Interrompere lo sviluppo e attendere autorizzazione alla fase successiva.**
