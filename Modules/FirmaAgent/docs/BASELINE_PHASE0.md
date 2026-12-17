# FirmaAgent 0.2 — resoconto della Fase 0

> Resoconto storico: versioni, percorsi relativi e autorizzazioni descrivono quella fase.
> Per la collocazione ufficiale e i comandi correnti vedere [DEVELOPMENT_SETUP.md](DEVELOPMENT_SETUP.md).

Data: **2026-12-17**. Versione applicativa: **0.2.0.dev0**.
Fase 0 completata. Nessuna fase successiva avviata.

## 1. Perimetro e conservazione della baseline

Creata `0.2/` a partire dai 13 file del progetto `0.1/`, escludendo venv, cache,
temporanei e artefatti. La `.venv` della 0.2 è stata creata da zero, non copiata.
Non sono stati corretti Origin, asincronia, PAdES o selezione dei dispositivi.
Nessuna integrazione MFW o installazione di sistema eseguita.

Le direttive permanenti sono nella radice di FirmaAgent e nella 0.2. Quelle
della radice si applicano anche alle future versioni; ogni nuova versione deve
conservarne una propria copia. La 0.1 è esplicitamente protetta da modifiche.

## 2. Struttura risultante

Le directory tecniche preesistenti dell'ambiente Codex sono omesse.

```text
FirmaAgent/
├── AGENTS.md
├── 0.1/                         # invariata, inclusa la sua .venv
└── 0.2/
    ├── .gitignore
    ├── .venv/                   # nuova, locale, esclusa dalla distribuzione
    ├── AGENTS.md
    ├── CHANGELOG.md
    ├── MFW_INTEGRATION.md
    ├── README.md
    ├── requirements.in
    ├── requirements.lock
    ├── requirements.txt
    ├── requirements-dev.in
    ├── requirements-dev.lock
    ├── requirements-dev.txt
    ├── run.py
    ├── start_linux.sh
    ├── start_windows.bat
    ├── agent/
    │   ├── __init__.py
    │   ├── config.py
    │   ├── main.py
    │   ├── signing.py
    │   └── token.py
    ├── docs/
    │   ├── BASELINE_01.sha256
    │   └── BASELINE_PHASE0.md
    ├── packaging/
    │   └── build_windows.bat
    ├── tests/
    │   ├── test_basic.py
    │   └── test_baseline.py
    └── web/
        └── index.html
```

## 3. File creati e modificati

Ogni file della 0.2 è nuovo rispetto al filesystem iniziale. La distinzione
seguente indica le differenze rispetto alla copia dei sorgenti 0.1.

Nuovi nella radice: `AGENTS.md`.

Nuovi nella 0.2:

- `.gitignore`, `AGENTS.md`, `CHANGELOG.md`, `MFW_INTEGRATION.md`.
- `requirements.in`, `requirements.lock`, `requirements-dev.in`,
  `requirements-dev.lock`, `requirements-dev.txt`.
- `tests/test_baseline.py`.
- `docs/BASELINE_PHASE0.md`, `docs/BASELINE_01.sha256`.
- `.venv/`, ambiente locale generato, non sorgente distribuibile.

Modificati rispetto ai file copiati:

| File | Modifica |
| --- | --- |
| README.md | Stato effettivo, architettura, installazione, limiti e roadmap |
| requirements.txt | Include il lock runtime anziché intervalli aperti |
| agent/__init__.py | Identificativo unico 0.2.0.dev0 |
| agent/main.py | Usa l'identificativo unico nei metadati API e nello stato |
| web/index.html | Solo titolo versione 0.2 sviluppo |
| packaging/build_windows.bat | Installa il file di sviluppo bloccato anziché PyInstaller senza vincoli |

Copiati identici byte per byte: `run.py`, `start_linux.sh`, `start_windows.bat`,
`agent/config.py`, `agent/signing.py`, `agent/token.py`, `tests/test_basic.py`.
Il confronto AST di `agent/main.py`, normalizzata la sola identificazione della
versione, coincide con la 0.1. Nessuna modifica funzionale agli endpoint.

## 4. Ambiente e dipendenze

| Elemento | Riscontro |
| --- | --- |
| Sistema di collaudo | Ubuntu 24.04.5 LTS, Linux x86_64 |
| Python | CPython 3.12.3 |
| libc | glibc 2.39 |
| pip nuova venv | 24.0, bootstrap di venv |
| Runtime | 35 pacchetti: 9 diretti dichiarati, 26 transitivi |
| Sviluppo aggiuntivo | 9 pacchetti: 2 diretti, 7 transitivi |
| Totale ambiente sviluppo | 44 pacchetti oltre al bootstrap pip |

Tutte le 35 versioni runtime coincidono con quelle già installate nella venv
0.1; nessun aggiornamento runtime. Pydantic è reso esplicito tra le dirette:
era già importato dalle API e installato tramite FastAPI. pywebview resta
installato per conservare la baseline, pur non essendo utilizzato dal servizio.
La sua separazione in una dipendenza desktop opzionale non viene anticipata.

| Dipendenza diretta | Categoria | Versione effettiva |
| --- | --- | --- |
| fastapi | Runtime | 0.143.1 |
| uvicorn | Runtime | 0.54.0 |
| python-multipart | Runtime | 0.0.32 |
| cryptography | Runtime | 46.0.7 |
| pypdf | Runtime | 6.20.1 |
| pyHanko | Runtime | 0.34.1 |
| python-pkcs11 | Runtime | 0.10.0 |
| pywebview | Runtime ereditato, inutilizzato | 6.2.1 |
| pydantic | Runtime, dichiarata esplicitamente | 2.14.1 |
| pytest | Sviluppo/test | 9.2.0 |
| PyInstaller | Sviluppo/packaging sperimentale | 6.22.3 |

Versioni esatte di tutte le transitive nei due lock allegati. I file `.in`
identificano le dipendenze dirette; i lock separano dirette e transitive.
`requirements.txt` installa solo il runtime; `requirements-dev.txt` aggiunge
test e packaging. pip è uno strumento di bootstrap, non una dipendenza runtime
dell'applicazione; la venv originale contiene pip 26.2.1 e non è stata modificata.

## 5. Installabilità e riproducibilità

1. Creata `.venv` nuova nella 0.2 con `python3 -m venv .venv`.
2. Installate dall'indice le versioni runtime già presenti nella baseline e
   risolti separatamente gli strumenti di sviluppo entro i vincoli dichiarati.
3. Generati lock esatti e verificati i vincoli delle dipendenze dirette.
4. Preparato in `/tmp/firmaagent-phase0-wheelhouse` un wheelhouse di collaudo
   dei soli pacchetti bloccati, esterno ai sorgenti.
5. Creata una seconda venv pulita in `/tmp/firmaagent-phase0-reproduction`.
6. Installato offline il solo runtime: esattamente i 35 pacchetti del lock,
   senza pytest/PyInstaller. `pip check` e import runtime positivi.
7. Aggiunto offline lo sviluppo dal lock: esattamente 44 versioni, identiche
   alla venv 0.2, oltre a pip. Ripetuti `pip check` e test con esito positivo.

Comandi usati per la ricostruzione offline, dalla 0.2:

```bash
python3 -m venv /tmp/firmaagent-phase0-reproduction
/tmp/firmaagent-phase0-reproduction/bin/python -m pip install \
  --no-index --find-links /tmp/firmaagent-phase0-wheelhouse -r requirements.txt
/tmp/firmaagent-phase0-reproduction/bin/python -m pip check
/tmp/firmaagent-phase0-reproduction/bin/python -m pip install \
  --no-index --find-links /tmp/firmaagent-phase0-wheelhouse -r requirements-dev.txt
```

Wheelhouse e venv temporanea sono materiale di collaudo locale, non un pacchetto
pubblico né un'installazione di sistema. La riproducibilità verificata riguarda
versioni e comportamento baseline su Linux/Python 3.12.3, non l'identità binaria
dei build. Windows ha dipendenze condizionali ancora da risolvere/bloccare.

## 6. Risultati dei controlli

| Controllo | Esito |
| --- | --- |
| Installazione nuova venv da pacchetti scaricati | Positivo |
| pip check: ambiente 0.2 | Nessun requisito incompatibile |
| Import delle 8 librerie ereditate, Pydantic e strumenti dev | Positivo |
| Import di agent/config/token/signing/main | Positivo |
| Vincoli diretti dei due file .in | Soddisfatti |
| Test originale nella 0.1 con il suo interprete | 1 test eseguito direttamente, positivo |
| Suite 0.2, nuova venv | 16 passed in 1.53s |
| Suite 0.2, venv ricostruita dai lock | 16 passed in 1.64s |
| Confronto insiemi/versioni dei due ambienti sviluppo | 44 versioni identiche |
| Secondo ambiente solo runtime | 35 versioni identiche, strumenti dev assenti |
| Motore, dispositivi e configurazione rispetto alla copia 0.1 | Identici byte per byte |
| Logica API rispetto alla 0.1 | AST identico escluso versioning |

La suite comprende il test PDF originale, rifiuto di file non PDF e cifrati,
avvio HTTP, UI/versione, contratto OpenAPI, chiave di sessione, controlli delle
origini e confronto di quattro risposte HTTP tra 0.1 e 0.2. Il confronto esclude
la differenza di versione prevista in `/api/status`. Il test dell'Origin locale
si aspetta ancora 403: documenta un'anomalia, non una correzione.

Comando principale:

```bash
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider
```

I subprocessi di confronto disabilitano bytecode e middleware PKCS#11. Nessun
PIN reale, dispositivo o certificato personale è stato utilizzato. Un risultato
positivo non certifica la firma hardware o la sicurezza del prototipo.

## 7. Avvio effettivo del servizio

Eseguito `run.py` con il secondo ambiente runtime puro, sulla porta predefinita
**127.0.0.1:18765**, senza middleware. Risposte verificate:

- `/`, `/api/status`, `/openapi.json`, `/docs`, `/redoc`: HTTP 200.
- Versione nello stato: `0.2.0.dev0`.
- Stato token: `present=false`, con errore di configurazione
  `FIRMAAGENT_PKCS11` previsto.

I processi di collaudo sono stati arrestati; non è stato lasciato un servizio
permanente. Non è stato avviato un browser né eseguito un collaudo visuale.

Frontend: modificato soltanto il titolo HTML. **Compilazione di produzione non
eseguita: non esistono package.json, script di build o toolchain frontend nel
progetto.** È stata verificata l'erogazione HTTP della pagina statica.
Nessun packaging PyInstaller è stato eseguito; lo script Windows non è collaudato.

## 8. Anomalie conservate e limiti

1. Origin predefinite incompatibili con la UI locale: confermato il rifiuto 403.
2. Conflitto asincrono nel percorso di firma: invariato nel codice e nelle
   dipendenze; nessuna firma reale eseguita in questa fase.
3. PAdES non selezionato esplicitamente: invariato, conformità non dimostrata.
4. Selezione token/certificato/chiave incompleta: invariata.
5. Collaudo con dispositivi reali assente; modulo PKCS#11 non configurato.
6. Windows non collaudato; lock delle sue dipendenze condizionali non completato.

Nessun impedimento residuo alla predisposizione della Fase 0. Le limitazioni
hardware e Windows impediscono di dichiarare la firma o il prodotto collaudati,
non l'avvio della baseline diagnostica. Le questioni sono registrate anche in
`MFW_INTEGRATION.md`; non sono state aggirate con fallback.

## 9. Verifica di integrità della 0.1

Snapshot prima e confronto dopo il lavoro su **3.853 voci**, inclusa la venv:
contenuti SHA-256 dei file, struttura, permessi, dimensioni, mtime e destinazioni
dei symlink coincidono. Nessun file aggiunto, rimosso o modificato nella 0.1.

Digest SHA-256 del manifest completo normalizzato (JSON con chiavi ordinate,
separatori compatti, voci ordinate per percorso):

```text
aa5758dfe2623a45668af1a05bdf2d775a6d11e70bbb7961bfbcfb56a5b27314
```

Le impronte dei 13 file del progetto storico sono conservate in
`docs/BASELINE_01.sha256`, senza copiare la venv nella nuova versione.
Verifica dalla directory `0.1/`:

```bash
sha256sum -c ../0.2/docs/BASELINE_01.sha256
```

## 10. Stato finale

Predisposti **AGENTS.md**, **MFW_INTEGRATION.md** e **CHANGELOG.md**.
Fase 0 conclusa; la Fase 1 non è stata avviata e richiede espressa autorizzazione.
