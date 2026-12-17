# Laboratorio SoftHSM2 — solo sviluppo e collaudo

FirmaAgent 0.2.0.dev5: base Fase 4A e successiva estensione Fase 4B. SoftHSM2 è un **componente opzionale di test**;
non è dipendenza runtime ordinaria, non sostituisce una smart card assente e
non sarà incluso nel setup ordinario di produzione MFW. Non modifica il trust
store OS. Il laboratorio non implementa firma PDF, gestione applicativa del PIN,
selezione certificati o associazione operativa certificato/chiave (Fase 4B).

## Prerequisiti e installazione separata

Ambiente di riferimento: Linux Ubuntu 24.04, Python 3.12.3 e `.venv` del modulo.
Nessuna nuova libreria Python: riuso di python-pkcs11, cryptography e asn1crypto
presenti nei lock. Non usare l'ambiente 0.1. Da terminale:

```bash
cd /percorso/del/clone/MyVueFramework/Modules/FirmaAgent
export PYTHONDONTWRITEBYTECODE=1
.venv/bin/python tests/lab/softhsm/lab.py check
```

Il controllo non installa nulla. `SOFTHSM_MISSING`/exit 2 è diagnostica controllata
quando manca il componente, non superamento dell'integrazione reale.

Al controllo iniziale SoftHSM2 non era installato. Dopo autorizzazione espressa
sono stati verificati nuovamente i repository e simulata APT; installati solo:

| Pacchetto | Versione effettivamente installata | Funzione |
| --- | --- | --- |
| libsofthsm2 | 2.6.1-2.2ubuntu3 | Libreria PKCS#11 software |
| softhsm2-common | 2.6.1-2.2ubuntu3 | File comuni del pacchetto |
| softhsm2 | 2.6.1-2.2ubuntu3 | Strumento nativo softhsm2-util, utile alla diagnostica |

Installazione completata il 17/12/2026, con specifica autorizzazione dell'utente,
mediante APT e autenticazione PolicyKit (nessuna password in chat):

```bash
sudo apt-get install --no-install-recommends softhsm2=2.6.1-2.2ubuntu3 libsofthsm2=2.6.1-2.2ubuntu3 softhsm2-common=2.6.1-2.2ubuntu3
```

La simulazione e l’installazione hanno modificato solo i tre pacchetti:
zero aggiornamenti/rimozioni o ulteriori dipendenze. Non eseguire apt upgrade,
autoremove, installazioni di driver o modifiche a pcscd/trust store. I pacchetti
sono installati su questa postazione; i comandi del laboratorio non eseguono
installazioni automatiche. APT ha creato il proprio file standard
/etc/softhsm/softhsm2.conf: il laboratorio non lo usa né lo modifica.
L’esito completo è in [PHASE4A.md](PHASE4A.md).
Windows: laboratorio nativo non collaudato, nessun pacchetto Linux richiesto;
`--module` permette un percorso DLL esplicito ma ACL, ABI e procedure richiedono
collaudo dedicato. L'architettura Linux/Windows del servizio resta preservata.

## Isolamento e struttura

Codice versionabile: `tests/lab/softhsm/lab.py`, `_worker.py`.
Dati privati fuori dal repository: `${XDG_STATE_HOME:-$HOME/.local/state}/firmaagent-softhsm-lab`.
Default portabile Linux: `${XDG_STATE_HOME:-$HOME/.local/state}/firmaagent-softhsm-lab`.

```text
~/.local/state/firmaagent-softhsm-lab/
  lab.json             # marker di proprietà, UUID, data e fingerprint; nessun PIN
  softhsm2.conf         # configurazione esclusivamente del laboratorio
  .lock                # lock cooperativo di strumenti e servizio del laboratorio
  tokens/              # database SoftHSM2, contiene le chiavi: non condividere
  profile/             # registro middleware/history FirmaAgent separati
  artifacts/           # solo certificati pubblici CA/personali di TEST
```

Directory 0700, file 0600, umask 077; symlink, hardlink, file speciali, permessi
non privati e marker/configurazione incongruenti rifiutati. Anche gli antenati
sono controllati dalla policy dello storage ordinario. Non vengono adottate
directory preesistenti. --root accetta un percorso assoluto dedicato fuori dalla
versione, oppure sotto `tests/lab/softhsm/.work/` (ignorata); non in 0.1 o in altre
parti del sorgente 0.2. Il genitore deve già esistere e rispettare i controlli di trust. Usare il
default privato; non mettere dati estranei nelle directory generate.

Il precedente default sotto il sorgente è stato sostituito: su questa macchina
il percorso di sviluppo storico era scrivibile da altri utenti e le directory successive
dal gruppo. Il registro rifiutava PATH_UNTRUSTED. Non sono stati ridotti i
controlli né cambiati permessi globali; i dati sono stati spostati sotto lo stato
privato dell’utente. Un root alternativo con antenati non attendibili viene
rifiutato prima di creare marker/token, senza lasciare un root parziale. Le
esclusioni .state/.work in .gitignore restano per artefatti di sviluppo pregressi.
Su Windows il default usa LOCALAPPDATA, se presente; nessun collaudo Windows eseguito.

Il token store e il profilo operativo dell'utente non sono letti/modificati.
Gli altri middleware rilevati nel profilo laboratorio sono **disabilitati**;
una nuova voce abilitata estranea fa rifiutare l'avvio controllato del laboratorio.
PC/SC è disabilitato nel laboratorio, evitando interrogazioni del lettore fisico.
La libreria deve identificarsi esattamente come SoftHSM prima delle mutazioni.

## Inizializzazione e consenso

Dalla directory Modules/FirmaAgent del clone, una sola volta (ripetibile senza duplicazioni):

```bash
.venv/bin/python tests/lab/softhsm/lab.py init
```

Se necessario, specificare la libreria come scelta locale esplicita:

```bash
.venv/bin/python tests/lab/softhsm/lab.py init --module /usr/lib/softhsm/libsofthsm2.so
```

La scoperta usa percorsi mirati Linux, fra cui
`/usr/lib/<multiarch>/softhsm/libsofthsm2.so` e `/usr/lib/softhsm/libsofthsm2.so`,
mai PATH/CWD per il caricamento nativo. Il percorso canonico effettivo e la
fingerprint sono nel risultato `check`. Windows richiede percorso esplicito
attendibile. Le due forme non sono due middleware: eventuali symlink risolvono
allo stesso file.

`init` rappresenta consenso locale esplicito al modulo di laboratorio rilevato:
riusa Registry.add/authorize con SHA-256 e controlli Fase 2; mai un'autorizzazione
via HTTP. Una ripetizione confronta marker/fingerprint/consenso, senza
riapprovare moduli cambiati o revocati. Dopo aggiornamento del pacchetto serve
nuova verifica e consenso locale con gli strumenti Fase 2, oppure ricreazione
esplicita del laboratorio. Nessun fallback al profilo operativo.

## Token e materiale di test

In un terminale interattivo, scegliere **PIN fittizi nuovi**, senza usare PIN di
carte reali. Lo stesso PIN utente di test vale per i due token; il PIN SO deve
essere distinto. Da 8 a 64 caratteri ASCII. Non inserirli in comandi, cronologia,
file, log o variabili d'ambiente. Verranno richiesti senza eco:

```bash
.venv/bin/python tests/lab/softhsm/lab.py tokens
.venv/bin/python tests/lab/softhsm/lab.py material
.venv/bin/python tests/lab/softhsm/lab.py verify
.venv/bin/python tests/lab/softhsm/lab.py status
```

`tokens` chiede PIN utente e SO e crea esattamente due token con prefisso
FIRMAAGENT TEST, UUID breve e suffissi A/B. Una ripetizione verifica i token
esistenti senza reinizializzarli. Se il PIN viene dimenticato, usare reset: gli
strumenti non lo recuperano o persistono. `material`/`verify` chiedono solo il
PIN utente. `status` non chiede PIN e legge slot/token senza oggetti privati.

Le credenziali transitano solo nella memoria del comando e nella pipe stdin del
sottoprocesso, non negli argv o nell'ambiente. La UI/applicazione FirmaAgent non
riceve alcuna nuova gestione PIN. Non è promessa la cancellazione fisica delle
stringhe Python dalla memoria; i riferimenti vengono rilasciati e il processo
nativo termina. I test automatizzati generano PIN usa e getta soltanto in memoria.

Materiale predisposto:

| Token | ID PKCS#11 hex | Oggetti |
| --- | --- | --- |
| A | 01 | CA TEST ONLY, coppia RSA 2048 nel token e certificato CA autoemesso |
| A | 10, 11 | Due coppie RSA 2048 e certificati validi fittizi, con label duplicate ma ID distinti |
| A | 12 | RSA e certificato scaduto rispetto alla creazione del laboratorio |
| A | 13 | RSA e certificato non ancora valido rispetto alla creazione |
| A | 20 | Coppia EC P-256 e certificato, se il modulo dichiara EC_KEY_PAIR_GEN |
| A | 30 | Certificato orfano: chiave generata come oggetto di sessione, assente dal token dopo chiusura |
| B | 10, 11 | Due ulteriori coppie RSA e certificati con label duplicate; token separato |

Tutte le chiavi persistenti, inclusa la CA, sono generate dentro SoftHSM2,
SENSITIVE=true, EXTRACTABLE=false, PRIVATE=true. La verifica reale ha confermato
anche LOCAL=true, ALWAYS_SENSITIVE=true e NEVER_EXTRACTABLE=true. Nessuna chiave privata viene
esportata in PEM. Il certificato orfano usa una chiave solo di sessione, anch'essa
non esportabile, eliminata con la sessione. CA e soggetti contengono TEST ONLY /
NO REAL IDENTITY; non installarli nel trust store OS/browser/MFW.

Su questa macchina la prova reale ha confermato EC P-256, 8 chiavi private
persistenti (7 RSA e 1 EC) e 9 certificati totali;
senza EC, una coppia/certificato in meno. La verifica riporta `ec_supported`:
false non è una prova EC superata. SoftHSM2 può esporre inoltre uno slot/token
non inizializzato: non è un terzo token di test, né un dispositivo fisico.

`material` è ripetibile: ricerca per classe/ID/token, nessuna duplicazione;
label duplicate sono deliberate. Un insieme incompleto/incoerente di chiavi
viene rifiutato, non sostituito tacitamente. I certificati hanno validità relativa
alla data del marker e seriali determinati dal laboratorio; le chiavi sono casuali.
La procedura è riproducibile, non promette identiche chiavi dopo reset. Il JSON
di verifica è ordinato per token e ID, perché PKCS#11 non garantisce l’ordine
di enumerazione: la ripetizione confronta tutto il contenuto senza dipendere
dall’ordine restituito dal modulo.

`verify` controlla attributi non esportabili, firme di sfide RSA/EC, firme dei
certificati tramite la CA test e coerenza degli oggetti di test. Non valida firme
PDF, identità reali, certificati qualificati, revoca o trust pubblico. La generazione
e verifica sono confinate al laboratorio, non nuove funzionalità applicative.

## Uso con le API e la CLI ordinarie

Nel terminale A avviare **il servizio del laboratorio**, su porta separata:

```bash
.venv/bin/python tests/lab/softhsm/lab.py agent --port 18766
```

Nel terminale B:

```bash
.venv/bin/python tests/lab/softhsm/lab.py run -- refresh --wait --timeout 30
.venv/bin/python tests/lab/softhsm/lab.py run -- slots
.venv/bin/python tests/lab/softhsm/lab.py run -- devices
.venv/bin/python tests/lab/softhsm/lab.py run -- monitor
.venv/bin/python tests/lab/softhsm/lab.py run -- diagnostics
```

Il launcher imposta solo l’ambiente del processo figlio e richiama `run.py`
o `python -m agent.middleware`. Nessuna API speciale, token simulato nel runtime
o aggiramento del consenso. Per porta diversa aggiungere `--port PORTA` **prima**
di `--` ai comandi run. La chiave viene acquisita tramite il normale bootstrap
locale, mai stampata o salvata. Restano bind loopback, Host/Origin/CORS e chiave
sulle API. L'inventario è `/api/middleware/slots`, `/api/devices`, monitor e
diagnostica protetti della 3A. I token SoftHSM sono SOFTWARE_TOKEN, sulla base di
vendor/descrizione del modulo, mai hardware: reader=null e identità fisica non
attestata. Non scegliere SoftHSM come fallback alla firma operativa.

Con il servizio **fermo** sono disponibili anche:

```bash
.venv/bin/python tests/lab/softhsm/lab.py status
.venv/bin/python tests/lab/softhsm/lab.py run -- slots --offline
.venv/bin/python tests/lab/softhsm/lab.py run -- devices --offline
.venv/bin/python tests/lab/softhsm/lab.py run -- list
```

Il launcher detiene il lock durante servizio e mutazioni/scansioni native:
material/tokens/verify/clean/reset concorrenti sono rifiutati con LAB_BUSY.
Le consultazioni HTTP restano disponibili. Non avviare manualmente un secondo
agente/strumento nativo sul medesimo store: il lock è cooperativo tra strumenti
del laboratorio. Il servizio normale sulla porta 18765 può essere fermato o
lasciato distinto; il laboratorio non lo arresta né ne modifica la configurazione.

## Arresto, ripristino e rimozione

Nel terminale A premere Ctrl+C e attendere la chiusura. Poi:

```bash
.venv/bin/python tests/lab/softhsm/lab.py reset
.venv/bin/python tests/lab/softhsm/lab.py tokens
.venv/bin/python tests/lab/softhsm/lab.py material
```

`reset` distrugge **solo lo store del laboratorio** e lo ricrea vuoto con nuovo
UUID/profilo: non è recupero del PIN. Rifiuta una libreria cambiata. Per rimuovere:

```bash
.venv/bin/python tests/lab/softhsm/lab.py clean
```

`clean` controlla marker proprietario, path, tipo/permessi e albero; non segue
symlink, non adotta directory esterne, non disinstalla pacchetti, non tocca
`/etc/softhsm`, `/var/lib/softhsm`, `.config/firmaagent` o trust store. Se il root
non esiste è idempotente. Se trova file estranei al livello principale o risorse
non sicure si ferma, senza cancellazioni alla cieca. Le sottodirectory generate
sono riservate al laboratorio: non depositarvi file personali. La cancellazione
ordinaria non è una cancellazione sicura dei blocchi del disco; solo materiale
fittizio. Non cambiare permessi di archivi estranei per aggirare un rifiuto.

## Test automatici ed esiti

```bash
# Unità/simulazioni/regressioni; l'integrazione reale è esplicitamente esclusa.
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider
# Integrazione reale opzionale, solo con componente già installato e autorizzato.
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider --softhsm
```

Esito finale 4A: **237 test superati con --softhsm, nessun test escluso**.
Include tutti i 211 test precedenti, 25 unitari/simulati aggiunti e 1
integrazione reale. La prova reale usa un root temporaneo dedicato, PIN generati
in memoria e pulizia finale; verifica token multipli, generazione/idempotenza/materiale, CLI/API
protette, classificazione, revoca e canary esterno intatto. Non usa smart card.
Un componente assente causa SKIP dichiarato, non PASS. Per eseguire solo la prova
nativa: aggiungere `tests/test_softhsm_lab.py -m softhsm --softhsm`.

La dimostrazione sul root predefinito ha generato/verificato due token e tutti
gli oggetti, ripetuto i comandi e provato il reset. **Stato finale lasciato:**
profilo inizializzato e autorizzato, store senza token inizializzati e artifacts/
vuoto. I PIN casuali e il materiale privato della dimostrazione sono stati
rilasciati/rimossi; per lavorare interattivamente eseguire `tokens`, `material`,
`verify` scegliendo nuovi PIN fittizi. `status` può mostrare il solo slot SoftHSM
non inizializzato: è normale. Nessun servizio di laboratorio è lasciato attivo.

Riferimenti tecnici: [SoftHSM ufficiale](https://www.opendnssec.org/en/latest/softhsm/),
[configurazione 2.6.1](https://github.com/softhsm/SoftHSMv2/blob/2.6.1/src/lib/common/softhsm2.conf.in),
[metadati dichiarati 2.6.1](https://github.com/softhsm/SoftHSMv2/blob/2.6.1/src/lib/SoftHSM.cpp),
[API python-pkcs11](https://python-pkcs11.readthedocs.io/en/latest/api.html).

## Estensione 4B — identità e oggetti problematici

Applicazione **0.2.0.dev5**, MFW revisione 6. Nessuna nuova installazione o
dipendenza. Il materiale base 4A rimane invariato; i casi aggiuntivi sono espliciti:

```bash
.venv/bin/python tests/lab/softhsm/lab.py tokens
.venv/bin/python tests/lab/softhsm/lab.py material
.venv/bin/python tests/lab/softhsm/lab.py identity-fixtures
```

Tutti i PIN sono fittizi, acquisiti interattivamente, nessuno salvato. Il comando
aggiuntivo opera solo sul token A del laboratorio riconosciuto, riusa la CA test
ed è idempotente. Il token B resta separato. Aggiunge:

| ID hex | Caso |
| --- | --- |
| 40 | Due chiavi private con stesso CKA_ID, certificato ambiguo |
| 50/51 | Chiave ID 50 e certificato ID 51 con lo stesso pubblico |
| 60/61 | Certificato ID 60 con pubblico della chiave 61, incongruente rispetto al privato 60 |
| 70 | Chiave con CKA_SIGN=false e certificato corrispondente |
| 80 | Oggetto certificato DER malformato, se ammesso dal modulo; ammesso nel collaudo reale locale |
| 90 | Certificato CKA_PRIVATE=true, invisibile dopo logout nella sessione pubblica |
| 91 | Due copie indistinguibili dello stesso certificato: instances=2 |
| 92/93 | Certificato EC ID 93 a fronte di privato RSA ID 93 |
| 96/97 | Certificato EC ID 96 con pubblico della chiave 97: challenge sul privato 96 fallisce |

Nel collaudo effettivo A contiene **17 oggetti certificato e 18 chiavi private**;
B mantiene i 2 certificati/2 privati base. Nel registro 4B A produce 15 record
pubblici e 16 autenticati, poiché le due copie ID 91 sono aggregate e il
certificato 90 è privato. Tutte le chiavi restano non esportabili. Eventuale
rifiuto del certificato malformato dal modulo è segnalato come caso non creato,
non come test superato; qui `skipped=[]`.

Dopo le fixture negative il vecchio comando verify del materiale base può
rifiutare i certificati deliberatamente malformati/incongruenti: usare la
**diagnostica delle identità**, che deve riconoscerli e impedirne l'uso. Non
ripetere material come riparazione automatica; reset/clean rimuovono i casi e
consentono una nuova base pulita.

Avviare il servizio con `lab.py agent`; da un secondo terminale:

```bash
.venv/bin/python tests/lab/softhsm/lab.py run -- refresh --wait
.venv/bin/python tests/lab/softhsm/lab.py run -- devices
.venv/bin/python tests/lab/softhsm/lab.py run -- identities DEVICE_ID
.venv/bin/python tests/lab/softhsm/lab.py run -- identity-auth CONTEXT_ID
.venv/bin/python tests/lab/softhsm/lab.py run -- identity CONTEXT_ID CERTIFICATE_ID
.venv/bin/python tests/lab/softhsm/lab.py run -- identity-verify CONTEXT_ID CERTIFICATE_ID KEY_ID
.venv/bin/python tests/lab/softhsm/lab.py run -- identity-select CONTEXT_ID CERTIFICATE_ID KEY_ID
.venv/bin/python tests/lab/softhsm/lab.py run -- identity-validate CONTEXT_ID --challenge
.venv/bin/python tests/lab/softhsm/lab.py run -- identity-diagnostics CONTEXT_ID
.venv/bin/python tests/lab/softhsm/lab.py run -- identity-close CONTEXT_ID
```

Gli ID derivano dai risultati JSON precedenti. L'enumerazione è pubblica senza
PIN; identity-auth chiude il login prima di rispondere. La challenge è
esplicitamente autorizzata e distinta da firme documentali: non automatizzarla
nel monitor. RSA può risultare VERIFIED_PUBLIC_ATTRIBUTES; EC in SoftHSM resta
FOUND finché la challenge prova il legame. Per una nuova rivalidazione EC serve
un'altra challenge esplicita nella nuova sessione, con nuovo PIN locale.
Usi/tempo/copie/ambiguità continuano a negare la selezione anche se il pubblico
è noto; trust, revoca e qualificazione restano non verificati.

Esito definitivo 4B: **327 test superati con --softhsm**, inclusi i 237
precedenti; nessun test escluso.
Le prove automatiche 4B usano un root temporaneo, token/PIN nuovi e pulizia
finale; non alterano il root predefinito né lo store operativo. Pinpad, blocco
PIN e rimozione fisica sono simulati; nessuna prova con smart card. Dopo il
collaudo 4B il laboratorio predefinito rimane nello stato riportato in
[PHASE4B.md](PHASE4B.md). La Fase 5 non viene avviata.


## Collocazione e verifica 4C

Codice ora in Modules/FirmaAgent del repository MFW; [DEVELOPMENT_SETUP.md](DEVELOPMENT_SETUP.md)
descrive clone e nuova venv. Profili, token e artefatti rimangono fuori dal clone,
senza riutilizzare dati della postazione precedente. Questo componente resta
esclusivamente opzionale di sviluppo/collaudo; nessuna dipendenza ordinaria MFW.

Nella nuova collocazione: lab.py check OK, pacchetti già installati
softhsm2/libsofthsm2/softhsm2-common 2.6.1-2.2ubuntu3, nessuna nuova installazione.
Regressione completa **327 pass in 37,63 s**, nessuno skip: entrambe le integrazioni
native 4A/4B hanno verificato PKCS#11 ordinario, HTTP/CLI, RSA/EC, idempotenza,
revoca e pulizia. Dopo le due prove i rispettivi root lab non esistono più e
i canary esterni restano KEEP; nessuna fixture 4B esclusa. Gli eventuali root
residui dei test di rifiuto/pulizia simulata non sono store crittografici nativi.
Nessun intervento sul laboratorio predefinito o sui dispositivi fisici.
MFW_INTEGRATION corrente: revisione 7. La Fase 5 non è iniziata.
