# FirmaAgent 0.2 — Fase 1: stabilizzazione del servizio

> Resoconto storico: versioni, percorsi relativi e autorizzazioni descrivono quella fase.
> Per la collocazione ufficiale e i comandi correnti vedere [DEVELOPMENT_SETUP.md](DEVELOPMENT_SETUP.md).

Data: **2026-12-17**. Versione: **0.2.0.dev1**.
Fase 1 completata nell'ambito autorizzato; Fase 2 non avviata.

## 1. File modificati e creati

Modificati rispetto alla Fase 0:

| File | Modifica |
| --- | --- |
| AGENTS.md | Registrata approvazione Fase 0, autorizzazione/limiti Fase 1 e arresto prima della Fase 2 |
| agent/__init__.py | Versione 0.2.0.dev1 |
| agent/config.py | Host e Origin locali derivati dalla porta; origini esterne esplicite; limite coda |
| agent/main.py | Confine HTTP, autenticazione/CORS, lifecycle del worker, errori pubblici e disconnessioni |
| tests/test_baseline.py | Aspettative aggiornate per le sole modifiche autorizzate; helper HTTP estesi |
| README.md | Nuovo comportamento del servizio e limiti residui |
| CHANGELOG.md | Registro 0.2.0.dev1 |
| MFW_INTEGRATION.md | Revisione 2, configurazione/API/concorrenza/diagnostica aggiornate |

Creati:

| File | Scopo |
| --- | --- |
| agent/security.py | Validazione rigorosa Origin/Host e autenticazione prima del body |
| agent/device_worker.py | Worker unico, coda limitata e ciclo di vita dei lavori |
| tests/asgi_helpers.py | Client ASGI e dati sintetici per i test senza nuove librerie |
| tests/test_security.py | Politica Origin/Host/CORS, chiave, configurazione ed errori |
| tests/test_device_worker.py | Concorrenza, cancellazione, shutdown e percorso pyHanko |
| tests/test_http_security.py | Controlli HTTP reali sulla porta 18765 |
| docs/PHASE1.md | Resoconto tecnico della fase |

Invariati: `agent/signing.py`, `agent/token.py`, interfaccia HTML/JS/CSS,
packaging, launcher e script di avvio, tutti i manifest/lock delle dipendenze,
test PDF originale e documentazione storica della Fase 0. Nessuna modifica
ai file del progetto fuori dalla directory 0.2, inclusa la baseline 0.1.
Snapshot e script temporanei di lavorazione restano esterni ai sorgenti, in /tmp.

## 2. Soluzione Origin, Host e autenticazione

Il confine HTTP è implementato con middleware ASGI, senza nuove dipendenze.
L'ordine effettivo è:

1. Validazione Host/Origin prima di CORS, routing e lettura del body.
2. CORS selettivo: gestione dei preflight e header delle risposte consentite.
3. Autenticazione delle API protette prima del parsing JSON/multipart.
4. Endpoint applicativo.

Sono sempre incluse le origini locali `http://127.0.0.1:18765` e
`http://localhost:18765`, adattate alla porta configurata. Le origini sulla
porta 8000 non sono più autorizzate per default. `FIRMAAGENT_ORIGINS` aggiunge
soltanto origini HTTP(S) canoniche, esplicite, senza wildcard. Configurazioni
malformate impediscono l'avvio; non vengono ignorate o ampliate automaticamente.

Ogni richiesta deve avere un solo Host, corrispondente a 127.0.0.1 o localhost
e alla porta esatta del servizio. Sono respinti domini esterni, alias,
trailing dot, porte omesse/diverse e header duplicati. Fa eccezione la sola
porta HTTP 80, per cui è ammessa l'autorità standard senza porta. Nessun lookup
DNS o fiducia nei proxy header. Il launcher usa `proxy_headers=False`, un solo
processo Uvicorn e bind fisso su **127.0.0.1**.

Politica Origin: assente è consentita per client nativi locali; le API protette
richiedono comunque la chiave. Origin vuota, `null`, multipla, malformata o non
autorizzata restituisce 403, anche su status e preflight. Una whitelist esterna
non amplia gli Host autorizzati.

Token/certificati/firma richiedono una singola `X-FirmaAgent-Key`, confrontata
con `secrets.compare_digest` su bytes. Le richieste mancanti/errate sono respinte
prima di interpretare i dati ricevuti. I preflight autorizzati non richiedono
chiave, ma le chiamate successive rimangono autenticate. CORS non usa wildcard
né credenziali browser e rende leggibili anche i 401 alle origini autorizzate.

Session-key è limitata a Origin assente/locale e Referer assente o URL radice
locale singolo; la risposta è `Cache-Control: no-store`. Un sito esterno,
anche esplicitamente autorizzato per CORS, non può ottenere la chiave. Non sono
implementati pairing, consenso o integrazione MFW. Un processo locale ostile
rimane fuori dalle garanzie di questo bootstrap diagnostico.

## 3. Soluzione asincrona e motivazione architetturale

Nella versione installata pyHanko 0.34.1, `PdfSigner.sign_pdf()` chiama
`asyncio.run()`. Il problema era l'invocazione diretta da un endpoint async.
La Fase 1 conserva il motore sincrono ed esegue le operazioni bloccanti su un
**ThreadPoolExecutor con un solo thread dedicato**.

Questa scelta:

- lascia libero l'event loop HTTP;
- permette a pyHanko di creare/chiudere il proprio event loop nel worker;
- mantiene apertura, uso e chiusura delle sessioni nello stesso thread;
- serializza anche certificati e stato, evitando accessi PKCS#11 concorrenti;
- non richiede librerie nuove o modifiche a PAdES/selezione dei certificati.

La serializzazione è globale all'istanza: non sono ancora disponibili identità
stabili per distinguere i dispositivi. È una scelta conservativa rispetto a
creare blocchi separati basati su identificatori non ancora accertati.
Il processo ufficiale è singolo; non è implementato un lock tra istanze
indipendenti. Non avviare più agenti sullo stesso dispositivo.

La coda contiene al massimo otto lavori complessivi, incluso quello attivo.
Quando è piena l'API risponde 429 con Retry-After: 1. Stato e token usano una
osservazione nuova solo a worker libero; altrimenti rispondono subito con
l'ultima osservazione e busy=true. Prima della prima osservazione present=null
significa stato ignoto, non assenza del dispositivo.

## 4. Cancellazione, risorse ed errori

La Future visibile alla richiesta è distinta dal lavoro interno del worker.
Annullare una Future ancora in attesa impedisce la chiamata al dispositivo e
svuota i riferimenti agli argomenti del job. La coda conserva il posto fino al
passaggio del worker: richieste ripetutamente annullate non possono creare una
coda senza limiti.

Una firma già iniziata continua nel worker anche se il client si disconnette o
la task HTTP viene cancellata. Il lavoro successivo parte solo dopo il ritorno
della funzione, compresa l'uscita dal context manager della sessione PKCS#11.
Non viene rilasciato un blocco nell'endpoint mentre il dispositivo è ancora in
uso e non vengono uccisi thread nativi.

Le disconnessioni ASGI sono monitorate dopo il consumo del body. Ove sia ancora
possibile produrre una risposta viene usato 499; il client disconnesso potrebbe
non riceverla. All'arresto si rifiutano nuovi lavori, si cancellano quelli
accodati e si attende quello attivo senza bloccare il loop HTTP. Il file di
upload viene chiuso dopo la lettura; la sessione mantiene il context manager
originale del motore.

Gli errori del middleware/firma/certificati diventano messaggi generici. Lo
stato non espone eccezioni native o percorsi locali. Gli errori di validazione
422 non includono i valori di input, che potrebbero contenere il PIN. Nessun
nuovo log di PIN, chiavi o argomenti dei job.

## 5. Ambiente e dipendenze

Collaudo: Ubuntu 24.04.5 LTS, Linux x86_64, CPython 3.12.3.
FastAPI 0.143.1, pyHanko 0.34.1, python-pkcs11 0.10.0, Uvicorn 0.54.0.
Usata la venv preparata in Fase 0. **Nessuna nuova dipendenza** e nessuna
installazione di sistema. Le 44 versioni dell'ambiente di sviluppo coincidono
esattamente con i lock della Fase 0; `pip check` positivo.

## 6. Risultati dei test

Comando, dalla directory 0.2:

```bash
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider
```

Esito finale: **95 passed in 5.82s**. Nessun test saltato o atteso fallito.
`pip check`: **No broken requirements found**.

| Gruppo | Test | Natura del collaudo |
| --- | ---: | --- |
| test_basic.py + test_baseline.py | 16 | Parser PDF reale, avvio HTTP e confronto con 0.1; nessun token configurato |
| test_security.py | 61 | Middleware/API reali tramite client ASGI di test; configurazione in subprocessi; dati dispositivo simulati dove necessari |
| test_device_worker.py | 10 | Worker/thread reali, operazioni lente/sessioni/disconnessioni simulate; percorso pyHanko reale con dispositivo sostituito |
| test_http_security.py | 8 | Uvicorn e rete loopback reali su 127.0.0.1:18765, senza mock del servizio/trasporto |

Nel test positivo del percorso originale di firma, pyHanko genera una firma
software con chiave e certificato sintetici creati in RAM. Solo il token e il
costruttore PKCS11Signer sono sostituiti: il motore originale, l'endpoint e il
worker vengono eseguiti. È verificata la struttura del PDF risultante, senza
affermare validazione indipendente della firma o conformità PAdES. Nel test
negativo un errore in `PdfSigner.sign_pdf()` verifica chiusura della sessione,
risposta depurata e riutilizzabilità del worker.

Il signer software esiste **solo nei test**, non è un fallback applicativo.
Nessuna chiave privata di dispositivo è stata esportata o utilizzata.

| Scenario richiesto | Esito verificato |
| --- | --- |
| Origin locale autorizzata | Accettata anche su HTTP reale, porta 18765 |
| Origin esterna non autorizzata | 403, anche con chiave valida |
| Origin assente/null/anomala | Assente ammessa con autenticazione; null/vuota/anomala/duplicata respinta |
| Host non autorizzato | 400, anche con X-Forwarded-Host apparentemente valido |
| Preflight autorizzato | 200 con header CORS espliciti, senza chiave |
| Preflight non autorizzato | 403 per Origin; 400 per metodo/header non ammessi |
| Chiave assente/errata/duplicata | 401, prima del parsing |
| Percorso asincrono di firma | pyHanko eseguito senza conflitti di event loop |
| Firma simulata prolungata | Status risponde prima dello sblocco dell'operazione |
| Firme concorrenti | Una alla volta, stesso thread; nessun overlap |
| Lettura certificati durante firma | Accodata nello stesso worker |
| Eccezione durante firma | Sessione chiusa, nessuna eco di dettagli sensibili, worker riutilizzabile |
| Annullamento task/disconnessione attiva | Nessun lavoro successivo prima della chiusura della sessione |
| Disconnessione mentre accodata | Nessuna apertura del dispositivo per il job annullato |
| Saturazione/arresto | Coda limitata, 429; shutdown attende l'attivo e cancella la coda |
| Regressione | Test PDF originale e baseline conservati con aspettative aggiornate per le sole modifiche autorizzate |

Le verifiche Host riproducono un Host estraneo su connessione loopback: non è
stato predisposto un dominio DNS malevolo reale. I test HTTP non costituiscono
un collaudo visuale nel browser o una certificazione di sicurezza completa.
I processi di collaudo vengono arrestati; nessun servizio permanente lasciato
attivo. Non sono state eseguite operazioni privilegiate o installazioni di sistema.

Le aspettative storiche cambiate intenzionalmente sono versione dev1, Origin
locale ora ammessa ed errori depurati. Una richiesta di firma malformata senza
chiave ora riceve 401 prima della validazione, anziché 422; con chiave valida
riceve ancora 422, senza eco del body. Nessuna aspettativa viene mantenuta per
conservare i due difetti espressamente autorizzati alla correzione.

## 7. Aggiornamenti del registro MFW

`MFW_INTEGRATION.md`, revisione 2, documenta:

- Host/porta e origini locali automatiche, whitelist esterna e validazione;
- autenticazione prima del body, preflight, errori e bootstrap locale;
- snapshot busy e stato iniziale ignoto;
- coda limitata, serializzazione globale, cancellazione, shutdown e limiti;
- diagnosi di 429/503 e vincolo di istanza unica per Installer/Doctor;
- problemi Origin/asincronia risolti e questioni delle fasi successive aperte.

Non sono state introdotte API o dipendenze del server MFW.

## 8. Integrità e limiti residui

Confronto completo con snapshot prima della Fase 1: **3.853 voci della 0.1
invariate**, inclusa la venv. Coincidono SHA-256 dei file, struttura, permessi,
dimensioni, mtime e destinazioni dei symlink. Manifest sorgenti già conservato
in `docs/BASELINE_01.sha256`. Digest del manifest completo normalizzato:

```text
aa5758dfe2623a45668af1a05bdf2d775a6d11e70bbb7961bfbcfb56a5b27314
```

Nessun impedimento residuo alla Fase 1. Rimangono fuori dal collaudo dispositivi
reali e Windows, selezione certificati/chiavi e profilo PAdES, verifica
indipendente delle firme, UI, installer e integrazione MFW. I lock Windows
restano da completare nella fase prevista.

La serializzazione è per singola istanza; manca coordinamento tra processi
indipendenti. Non è possibile interrompere in sicurezza una chiamata nativa
bloccata: questa può ritardare il completamento/arresto, senza che il servizio
tenti di uccidere il thread. La responsività è verificata con operazioni
simulate; quella con middleware reale richiede collaudo sul dispositivo.
Pairing e consolidamento complessivo della sicurezza,
incluse policy browser e trattamento degli upload temporanei, restano alle
fasi autorizzabili successive.

**Fase 1 conclusa. Interrompere lo sviluppo e attendere autorizzazione alla Fase 2.**
