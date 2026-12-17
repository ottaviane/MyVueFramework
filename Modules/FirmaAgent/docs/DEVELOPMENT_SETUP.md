# Riprendere lo sviluppo di FirmaAgent da un nuovo clone

Versione 0.2.0.dev5; repository pubblico https://github.com/ottaviane/MyVueFramework.
Directory ufficiale `Modules/FirmaAgent/`, branch `main`. FirmaAgent rimane un
progetto autonomo, futuro modulo opzionale MFW; integrazione funzionale assente.
Non occorrono Laravel, Composer, Node, installer o Doctor per avviare l'agente.

## Clone o aggiornamento

Linux/macOS (esecuzione e lock collaudati soltanto su Linux x86_64):

```bash
git clone --branch main https://github.com/ottaviane/MyVueFramework.git
cd MyVueFramework/Modules/FirmaAgent
```

Per un checkout esistente, dalla sua radice:

```bash
git status --short --branch
git pull --ff-only origin main
cd Modules/FirmaAgent
```

Prima del pull gestire consapevolmente eventuali modifiche locali; non utilizzare
reset/clean/force. Tutti i comandi successivi partono dalla directory del modulo.
Il nome Package del workspace di origine non fa parte dei percorsi nel clone.

## Prerequisiti e ambiente pulito Linux

Baseline verificata: Ubuntu 24.04, CPython 3.12.3, x86_64. Controllare:

```bash
python3 --version
python3 -m venv --help
cc --version
```

Python/venv/pip sono necessari; un compilatore C è richiesto solo dalle prove
native sintetiche della suite completa. Browser per la UI. I test possono saltare
prove native quando i componenti mancano: SKIP non significa collaudo superato.
Middleware/driver/PCSC dipendono dal dispositivo e non servono alla sola diagnostica
HTTP. Verificare bitness, provenienza e licenze prima di aggiungerli. Questi comandi
non installano pacchetti OS; per farlo serve consenso separato.

```bash
python3 -m venv .venv
.venv/bin/python -m pip install -r requirements-dev.txt
.venv/bin/python -m pip check
```

requirements-dev.txt include entrambi i lock, runtime e sviluppo: 44 versioni
bloccate oltre al bootstrap pip. Per il solo runtime usare requirements.txt.
Non aggiornare automaticamente le versioni, non copiare .venv da un'altra macchina.
L'installazione richiede accesso a un indice Python attendibile con gli artefatti
bloccati disponibili; un wheelhouse verificato può sostituirlo con --no-index e
--find-links. Nessun wheelhouse locale è incluso nel repository. I lock non
contengono hash e non certificano la riproducibilità binaria o Windows.

## Avvio ordinario

```bash
.venv/bin/python run.py
```

Aprire http://127.0.0.1:18765/. Arresto con Ctrl+C. Il bind resta esclusivamente
127.0.0.1; niente reverse proxy, esposizione LAN o origini wildcard. Senza middleware
approvato il servizio diagnostico parte, ma non può firmare. La configurazione non
proviene dal server MFW: vedere README e MFW_INTEGRATION per registro, consensi,
Host/Origin/CORS e API autenticate. Non salvare chiavi API o PIN nel repository.
Per un controllo senza usare il proprio profilo, da Bash:

```bash
profile_dir=$(mktemp -d)
FIRMAAGENT_CONFIG_DIR="$profile_dir" FIRMAAGENT_PKCS11='' FIRMAAGENT_ORIGINS='' FIRMAAGENT_PCSC=0 FIRMAAGENT_DEVICE_MONITOR=0 .venv/bin/python run.py
# Dopo Ctrl+C e la chiusura del servizio, rimuovere soltanto il profilo appena creato:
rm -r -- "$profile_dir"
unset profile_dir
```

## Regressione e laboratorio opzionale

```bash
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider
```

Riferimento completo: 327 casi. Senza opt-in le due integrazioni SoftHSM sono
escluse: atteso 325 pass e 2 skip se tutti gli altri prerequisiti sono presenti.
Quattro casi confrontano il servizio reale con una fixture del contratto HTTP 0.1,
documentata in tests/fixtures/README.md; non serve un checkout storico accanto.

SoftHSM2 è **solo sviluppo/collaudo facoltativo**, mai requisito ordinario MFW o
FirmaAgent. I tre pacchetti 2.6.1-2.2ubuntu3 sono il riferimento storico Ubuntu;
prima di installarli altrove verificare repository e simulazione APT e ottenere
consenso per l'installazione OS. Il laboratorio non installa nulla da sé.

```bash
.venv/bin/python tests/lab/softhsm/lab.py check
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider --softhsm
```

Con componente presente: 327 pass, incluse due integrazioni native reali su token
software. Ogni test crea e pulisce store/profilo temporanei, verifica canary esterni,
idempotenza e percorso PKCS#11 ordinario; nessun dispositivo fisico utilizzato.
Il flag con componente assente produce SKIP, non prova reale positiva.
Per laboratorio interattivo, con soli PIN fittizi chiesti senza eco:

```bash
.venv/bin/python tests/lab/softhsm/lab.py init
.venv/bin/python tests/lab/softhsm/lab.py tokens
.venv/bin/python tests/lab/softhsm/lab.py material
.venv/bin/python tests/lab/softhsm/lab.py verify
.venv/bin/python tests/lab/softhsm/lab.py status
.venv/bin/python tests/lab/softhsm/lab.py clean
```

Il root predefinito è sotto lo stato privato utente; usare solo il proprio
laboratorio di test. Non copiare profili/token/artefatti tra postazioni. Dettagli,
root alternativi e servizio su porta distinta in [SOFTHSM_LAB.md](SOFTHSM_LAB.md).

## Windows: procedura prevista, non collaudata

PowerShell dalla directory del modulo:

```powershell
py -3.12 -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements-dev.txt
.\.venv\Scripts\python.exe -m pip check
.\.venv\Scripts\python.exe run.py
```

Il lock Linux non copre le dipendenze condizionali Windows: risolverle e bloccarle
con un intervento autorizzato prima di dichiarare riproducibilità. ACL/DLL/PCSC,
packaging PyInstaller e SoftHSM nativo Windows richiedono collaudo dedicato.
Non eseguire Composer/npm o installazioni Linux come preparazione di Windows.

## Prossimo sviluppo

Leggere AGENTS.md, README, CHANGELOG, MFW_INTEGRATION revisione 7 e PHASE4B/4C.
La Fase 3B rimane parziale e sospesa; la prova fisica è obbligatoria prima della
stabile. La Fase 5 non è iniziata: attendere autorizzazione espressa prima di
collegare selezione/contesti alla firma PAdES. Il semplice clone non autorizza
nuove fasi, installazioni OS, commit o pubblicazioni successive.
