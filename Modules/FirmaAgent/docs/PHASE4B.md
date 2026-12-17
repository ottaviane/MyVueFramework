# FirmaAgent 0.2 — resoconto definitivo Fase 4B

> Resoconto storico: versioni, percorsi relativi e autorizzazioni descrivono quella fase.
> Per la collocazione ufficiale e i comandi correnti vedere [DEVELOPMENT_SETUP.md](DEVELOPMENT_SETUP.md).

Data: **2026-12-17**. Versione **0.2.0.dev5**, MFW_INTEGRATION **revisione 6**.
**4B completata; sviluppo fermo, Fase 5 non avviata.** La 4A è approvata; il
collaudo fisico 3B resta sospeso e obbligatorio prima del rilascio stabile.

## Architettura e responsabilità

Nuovo pacchetto `agent/identities/`, indipendente dalla UI: analisi X.509,
associazione dei privati, registro in RAM con contesti, sessioni/sonda PKCS#11,
API e CLI. Usa dispositivi e middleware dei registri precedenti, worker seriale
Fase 1 e consensi/fingerprint Fase 2. Ogni richiesta sceglie un ID middleware,
dispositivo e slot: nessuna scelta del primo token o fallback nel nuovo gestore.

Accessi nativi in sottoprocesso isolato **per operazione**, eseguito dal worker
comune. Questa scelta consente più middleware senza ampliare la cache legacy
che ammette un solo modulo operativo nel processo principale; limita anche
login condivisi, durata delle sessioni e vita dei dati sensibili. Timeout/crash
non terminano il servizio; la sonda non è una sandbox contro codice nativo
ostile già autorizzato.

Registro centrale logico in RAM, suddiviso in contesti bearer casuali (massimo
128, durata 300 s), senza selezione globale. Due richieste possono selezionare
identità diverse senza sovrascriversi. Contesti rilasciabili esplicitamente,
scadenza verificata su accesso/creazione, pulizia periodica ogni 30 s e allo
shutdown: i metadati scaduti non rimangono in RAM indefinitamente se il servizio
resta inattivo. Nessun database
persistente di certificati, PIN, sessioni o selezioni.

Ogni contesto lega device/slot/observation_id e fingerprint del modulo.
`observation_id` è additivo nel registro dispositivi: cambia dopo rimozione o
interruzione osservata anche se l'ID stabile torna uguale al reinserimento.
Snapshot dispositivo oltre 60 s richiede refresh esplicito, non presenza presunta.

## Identificazione e analisi dei certificati

Enumerazione esplicita sul dispositivo scelto, pubblica senza PIN e autenticata
solo su richiesta locale. CKA_PRIVATE illeggibile non viene assunto pubblico:
access=UNKNOWN e oggetto omesso dalla vista non autenticata. complete si riferisce
agli oggetti visibili nella sessione; enumeration_scope e private_inventory_complete
esplicitano il limite. Nessun PIN/challenge nel monitor ordinario.

Identificativo applicativo opaco per esposizione, separato da handle nativi e
fingerprint DER. ID/label/esposizioni diverse conservano record distinti; più
copie indistinguibili sono aggregate con instances>1 e impediscono la selezione.
Gli ID non sono garantiti stabili dopo il riavvio del servizio. Una nuova scansione
rimpiazza l'inventario del contesto, senza riutilizzare selezioni incompatibili.

Campi previsti: middleware_id/device_id/slot_id, cka_id esadecimale, label,
subject/CN/given_name/surname, issuer, seriale X.509 in stringa, SHA-256,
not_before/not_after UTC, algoritmo e dimensione/curva, KU/EKU/Basic Constraints,
policy OID e QC Statements, categoria, validità, associazione, trust/revoca/
qualificazione, idoneità preliminare e diagnostica. DER non esposto nelle API;
nomi/label/seriali omessi dall'endpoint diagnostico minimizzato.

Categorie SIGNING/AUTHENTICATION/ENCRYPTION/CA/MULTIPURPOSE/UNKNOWN derivate dalle
estensioni effettive. Tempo, uso, disponibilità/prova della chiave e trust sono
indipendenti. CA, malformati, scaduti/futuri, KU assente o incongruente, EKU
ristretto senza policy consolidata, estensioni critiche sconosciute e algoritmi
non supportati sono negati. Policy preliminare conservativa, non attestazione
normativa dell'idoneità documentale.

**trust_status=NOT_VERIFIED, revocation_status=NOT_CHECKED e
qualification_status=NOT_VERIFIED**. Policy/QC sono dichiarazioni; non sono
implementate catene complete, OCSP, CRL o verifica qualificata. Anche un esito
tecnico positivo rimane PRELIMINARY_ELIGIBLE con production_ready=false.

## Associazione certificato/chiave

Letti CKA_ID, LABEL, CLASS, KEY_TYPE, SIGN, PRIVATE, SENSITIVE, EXTRACTABLE;
attributi assenti/sensibili/non supportati espliciti, senza valori favorevoli
inventati. Richiesti privato del tipo corretto, SIGN/PRIVATE/SENSITIVE=true,
EXTRACTABLE=false. Nessuna lettura/esportazione del valore della chiave privata.

CKA_ID uguale è solo un criterio di ricerca; label non è prova. Più chiavi con
stesso ID o oggetti indistinguibili danno AMBIGUOUS. Un ID coincidente con
pubblico incongruente fallisce senza ripiegare su un'altra chiave. In assenza
di candidati per ID, un unico pubblico letto **direttamente dal privato** può
provare il legame anche con ID differenti. Un oggetto pubblico separato con ID
uguale non è considerato prova definitiva del legame al privato.

Stati distinti: NOT_VERIFIABLE, AUTH_REQUIRED, NOT_FOUND, AMBIGUOUS,
INCOMPATIBLE, UNUSABLE, FOUND, VERIFIED_PUBLIC_ATTRIBUTES,
VERIFIED_CHALLENGE, FAILED. FOUND non abilita la selezione. RSA può esporre
modulo/esponente sul privato; EC senza EC_POINT leggibile resta FOUND finché
una prova esplicita verifica la corrispondenza.

Challenge soltanto con purpose=VERIFY_KEY_ASSOCIATION: prefisso riconoscibile
più 32 byte casuali del servizio, mai dati arbitrari del client. RSA
PKCS#1 v1.5/SHA-256 o ECDSA/SHA-256, verificati con il pubblico del certificato.
Nessuna challenge automatica in enumerazione/login/monitor/selezione; nessuna
firma PDF, CAdES o consenso documentale prodotto da questi componenti.

## Selezioni, PIN e sessioni

Selezione esplicita di certificate_id e key_id nel contesto già legato al
middleware/dispositivo. Blocco se tempo/usi/algoritmo/associazione non idonei,
inventario parziale, modulo revocato/modificato, dispositivo assente/stale o
nuova observation_id. Ogni contesto mantiene il proprio ID di selezione.
Rivalidazione nuova e completa prima dell'uso futuro; la selezione non è una
capability di firma. validate termina la sessione prima della risposta: in
Fase 5 occorrerà verificare ancora **nella sessione che effettuerà la firma**.
Per una nuova challenge in validate serve autorizzazione esplicita; una prova
EC precedente non sostituisce una verifica nella sessione corrente.

Autenticazione solo locale con chiave API. PIN da getpass in terminale oppure
SecretStr nel modello HTTP, mai file/log/argv/env o inoltro a MFW. Pipe stdin
al worker nativo, risultato in file privato limitato/rimosso, stdout/stderr del
modulo soppressi. Il runtime Python/ASGI può mantenere copie fino al rilascio/GC:
nessuna promessa di cancellazione fisica non dimostrata.

Login al più una volta per richiesta e solo quando necessario, nessun retry su
PIN errato. PIN bloccato/ultimo tentativo segnalato impediscono il tentativo;
allow_final_try richiede booleano esplicito, non stringhe. Non si prova il PIN
su altri token. Sessioni aperte/usate/chiuse nel job; nessuna sessione trattenuta
nei contesti. Stato condiviso UserAlreadyLoggedIn non riconosciuto è rifiutato,
non acquisito come login proprio. Interferenze di applicazioni esterne e driver
con semantiche globali rimangono da collaudare sull'hardware reale.

Protected authentication path predisposto con PROTECTED_AUTH soltanto se il
token dichiara la capacità e senza PIN software concomitante; **pinpad simulato,
non collaudato realmente**. Cancellazione HTTP invalida il contesto e conserva
il worker finché il job/processo termina e rilascia risorse. Watchdog 30 s,
processo raccolto dopo timeout; limite 256 oggetti per classe, DER 128 KiB,
risultato 4 MiB. Inventario incompleto non autorizza selezioni.

Tutti i nuovi endpoint sono locali, comprese le letture di contesti, con Host/
Origin/API key precedenti. Origini esterne anche in whitelist e loro preflight
rifiutati prima del body; Referer esterno e Sec-Fetch-Site cross-site rifiutati.
Native senza Origin ammesse con chiave, senza pretendere di autenticare processi
locali ostili: resta il limite del bootstrap Fase 1.

## API e CLI

Contratti completi: [MFW_INTEGRATION.md §21](../MFW_INTEGRATION.md#21-identità-digitali--fase-4b).
Risposte no-store; errori code/message stabili senza segreti o messaggi nativi.

| Metodo/percorso | Funzione |
| --- | --- |
| GET /api/devices/{device_id}/certificates | Inventario pubblico e nuovo contesto |
| POST /api/identity-contexts | device_id esplicito, equivalente creazione |
| GET /api/identity-contexts/{context_id} | Stato/validità/selezione del solo contesto |
| GET .../{context_id}/certificates/{certificate_id} | Certificato singolo |
| POST .../{context_id}/authenticate | Login locale e inventario autenticato, poi chiusura |
| POST .../{context_id}/verify-key | Challenge esplicita su certificato/chiave scelti |
| POST .../{context_id}/select | Selezione specifica per contesto |
| POST .../{context_id}/validate | Rivalidazione, senza firma documentale |
| POST .../{context_id}/close | Rilascio contesto, idempotente |
| GET .../{context_id}/diagnostics | Diagnostica con dati personali ridotti |

CLI `python -m agent.middleware`: identities DEVICE_ID; identity CONTEXT_ID
CERTIFICATE_ID; identity-state; identity-auth; identity-verify CONTEXT_ID
CERTIFICATE_ID KEY_ID; identity-select con gli stessi ID; identity-validate;
identity-diagnostics; identity-close. I comandi per contesto richiedono il suo
ID; --url solo localhost/127.0.0.1 con porta esplicita. --protected-path e
--allow-final-try sulle operazioni autenticate, --challenge su validate. Nessun
--pin o offline per selezioni che vivono nel servizio. `lab.py run --` inoltra
la stessa CLI al servizio laboratorio sulla porta 18766, senza API speciali.

**Compatibilità e confine Fase 5:** il vecchio /api/certificates restituisce
SELECTION_REQUIRED senza tentare lo stesso PIN su più token. Usare il nuovo
flusso per dispositivo. UI invariata. Il motore/prototipo legacy /api/sign è
rimasto separato e invariato: non consuma le selezioni 4B e non è il nuovo
percorso di firma consolidato. La Fase 5 dovrà collegare/sostituire quel percorso
con l'identità esplicita e rivalidata, eliminando le scelte implicite ereditate.
Questa limitazione non è mascherata come integrazione PAdES completata; nessun
nuovo percorso documentale è stato realizzato nella 4B.

## Verifiche reali SoftHSM2

Usati i pacchetti già installati 2.6.1-2.2ubuntu3 e i lock Python esistenti, con
root temporaneo separato, PIN casuali in RAM e pulizia finale. Il token A è
ampliato soltanto mediante comando esplicito identity-fixtures; base 4A e token
B non modificati dal comando aggiuntivo. Ripetizione fixture idempotente.

Esito aggregato effettivo: **A: 17 oggetti certificato, 18 chiavi private;
B: 2 certificati, 2 privati**. A espone **15 record pubblici e 16 autenticati**:
una copia indistinguibile viene aggregata, il certificato 90 è privato.
Nessuna fixture esclusa: `skipped=[]`, compreso il DER malformato accettato da
SoftHSM2 e correttamente diagnosticato dal gestore.

| Scenario | Risultato reale |
| --- | --- |
| RSA valido ID 10/11 | RSA 2048, pubblico del privato verificato, label duplicate senza scelta arbitraria |
| EC ID 20 | P-256, FOUND senza pubblico diretto; challenge esplicita positiva → VERIFIED_CHALLENGE, selezione/rivalidazione riuscite |
| Token A/B | Identità e selezioni concorrenti separate, nessuna selezione globale |
| Scaduto ID 12 / futuro ID 13 | Associazione possibile ma firma preliminare negata per tempo |
| Orfano ID 30 | NOT_FOUND dopo autenticazione |
| CKA_ID 40 duplicato | AMBIGUOUS, selezione negata |
| Chiave 50 / certificato 51 | VERIFIED_PUBLIC_ATTRIBUTES nonostante ID differenti |
| Certificato 60 / chiave 60 incongruente | FAILED, nessun fallback alla chiave 61 che corrisponde al pubblico |
| CKA_SIGN=false ID 70 | UNUSABLE, utilizzo negato |
| DER malformato ID 80 | Malformato, selezione/idoneità negate |
| Certificato privato ID 90 | Presente solo nell'inventario autenticato; nuovo contesto pubblico non lo vede dopo chiusura/login |
| Copie ID 91 | instances=2, AMBIGUOUS |
| Certificato EC / privato RSA ID 93 | INCOMPATIBLE |
| EC ID 96 con pubblico di 97 | FOUND prima della challenge; firma della challenge verificata con pubblico errato fallisce MATCH_FAILED |
| PIN corretto/errato | Login riuscito oppure PIN_INCORRECT; nessun retry, contesto fallito invalidato; nuovo contesto corretto funziona |
| Chiavi private | Attributi sensibili/non esportabili preservati, nessuna esportazione privata |
| Revoca del modulo | Selezione rifiutata, contesto invalidato |
| Chiusura/cleanup | Servizio atteso fino all'uscita, root test eliminato, canary esterno intatto |

Non si è mai provocato il blocco di carte reali. Multi-middleware, rimozione
fisica, sessione condivisa, PIN bloccato/ultimo tentativo e pinpad sono testati
con simulazioni dove non disponibili; non spacciati per collaudo fisico.

## Test automatici definitivi

Dalla directory 0.2, come utente ordinario:

```bash
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider --softhsm
```

**327 superati in 37,80 secondi, nessun test escluso**: **237 precedenti**,
**89 nuovi unitari/simulati**, **1 nuova integrazione nativa 4B**. La suite
comprende anche l'integrazione reale 4A preesistente. Conservati tutti i casi
precedenti; aggiornati soltanto versione attesa e contratto OpenAPI aggiuntivo.

Copertura aggiuntiva: policy X.509 e trust/QC non verificati, algoritmi/usi,
attributi assenti, ID/label ambigui e diversi, cache e invalidazioni/limiti/tempo,
contesti multipli e middleware indipendenti simulati, getpass senza segreti
in output/env, blocco origini esterne/preflight, autenticazione prima del body,
errori senza eco PIN, cancellazione e responsività HTTP con worker ancora
occupato fino al cleanup. Diagnostica priva dei campi personali non necessari.

Test SoftHSM opt-in come prima: senza --softhsm esclusione esplicita; con flag
e modulo assente SKIP motivato, mai dichiarato PASS. Il risultato sopra deriva
dall'esecuzione effettiva con modulo disponibile. Nessun nuovo test di firma
PDF, trust completo, hardware o pinpad reale. UI invariata: build frontend non
pertinente. Gli strumenti escono dal sandbox per metadati OS/socket/IPC senza
eseguire i test come root o indebolire i controlli di trust.

## File creati e modificati

Tutti relativi a 0.2/: **14 creati, 14 modificati, nessuna eliminazione**.

Creati:

```text
agent/identities/__init__.py
agent/identities/api.py
agent/identities/association.py
agent/identities/cli.py
agent/identities/diagnostics.py
agent/identities/manager.py
agent/identities/native.py
agent/identities/probe.py
agent/identities/x509.py
docs/PHASE4B.md
tests/lab/softhsm/_identity_fixtures.py
tests/test_identities.py
tests/test_identities_api.py
tests/test_identities_softhsm.py
```

Modificati:

```text
AGENTS.md
CHANGELOG.md
MFW_INTEGRATION.md
README.md
agent/__init__.py
agent/devices/model.py
agent/main.py
agent/middleware/__main__.py
agent/security.py
agent/token.py
docs/SOFTHSM_LAB.md
tests/lab/softhsm/_worker.py
tests/lab/softhsm/lab.py
tests/test_baseline.py
```

## Dipendenze, MFW e limiti residui

**Nessuna nuova dipendenza o installazione di sistema**. Riutilizzate standard
library, python-pkcs11, cryptography e asn1crypto già nei lock. I sei file
requirements sono invariati; SoftHSM2 rimane solo opzionale di sviluppo/collaudo.

MFW_INTEGRATION revisione 6 aggiorna modello, API/CLI, selezioni e sessioni,
acquisizione PIN locale, privacy, algoritmi/codici, requisiti Installer/Doctor,
separazione produzione/test e limiti dei middleware. Nessun nuovo pairing,
autenticazione esterna o integrazione MFW effettiva; SoftHSM escluso dal setup
ordinario di produzione.

Limiti espliciti: cache/ID solo di processo e TTL; dati senza seriale o sostituzioni
identiche non osservate non attestano identità fisica. Sessioni chiuse richiedono
nuova autenticazione per operazione; una prova precedente non autorizza future
firme. Attributi privati non disponibili possono impedire l'uso finché il modulo
non fornisce evidenze sufficienti; nessun rilassamento automatico. Attestazione
hardware, Windows nativo, moduli proprietari e pinpad non collaudati. Trust,
revoca e qualificazione non verificati. Collegamento del motore legacy alle
identità esplicite riservato alla Fase 5, non completato qui.

Stato finale del laboratorio predefinito verificato senza PIN:
`${XDG_STATE_HOME:-$HOME/.local/state}/firmaagent-softhsm-lab`, profilo inizializzato,
**zero token inizializzati, zero artefatti e store tokens vuoto**. I casi 4B sono
stati creati solo nel root temporaneo e rimossi dal collaudo; nessun PIN conservato.
Per le prove manuali usare il manuale e nuovi PIN fittizi, poi reset/clean.

## Integrità 0.1 e arresto

Confrontata fotografia completa prima/dopo: **3.853 voci identiche** per percorso,
tipo, permessi, dimensione, mtime_ns, target dei symlink e SHA-256 dei file,
compresi ambiente virtuale e cache esistenti. Nessuna aggiunta o rimozione.
Impronta canonica del manifesto ordinato per percorso, uguale prima e dopo:

```text
aa5758dfe2623a45668af1a05bdf2d775a6d11e70bbb7961bfbcfb56a5b27314
```

**0.1 integra, 4B conclusa, sviluppo interrotto. Nessuna Fase 5 avviata.**
