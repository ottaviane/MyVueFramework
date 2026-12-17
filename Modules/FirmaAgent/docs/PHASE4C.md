# FirmaAgent — resoconto Fase 4C

Data: 2026-12-17. Versione applicativa **0.2.0.dev5 invariata**.
Ambito: conservazione, collocazione, portabilità e pubblicazione; nessuna nuova
funzione applicativa. Fase 4B approvata; **Fase 5 non iniziata**.

## Destinazione e decisione architetturale

Repository ufficiale: https://github.com/ottaviane/MyVueFramework, verificato
**pubblico**, branch principale/di sviluppo **main**, remoto **origin**.
Il repository Git effettivo del workspace MFW è Package/; la directory superiore
non è un repository. HEAD iniziale e origin/main coincidevano con
3a2a574203446de036ab7f7ae331248709fcdfbc (beta.3).

Collocazione ufficiale nel Git: **Modules/FirmaAgent/**. Le capacità opzionali
MFW esistenti sono interne a src/resources/config, senza struttura dedicata a
progetti autonomi. La cartella proposta dalla richiesta mantiene qui insieme
motore Python, pagina web, test, laboratorio e documentazione; evita duplicazioni
in Tester, vendor o nelle directory numerate storiche. Nessun Git annidato.

La pubblicazione espressa dell'utente autorizza il commit/push di questo solo
progetto anche sul repository pubblico già esistente; non autorizza altre
pubblicazioni o cambi di visibilità. Le direttive MFW storiche contrarie alle
pubblicazioni automatiche restano valide per il restante lavoro.

Il modulo resta autonomo e sarà installabile opzionalmente in futuro.
**Integrazione funzionale MFW ancora assente**: nessun cambiamento a installer,
Doctor, Composer, provider, rotte, Vue, Vite, autenticazione, cataloghi o runtime.
Non occorrono dipendenze del framework per eseguire FirmaAgent.

## Completezza e revisione della pubblicazione

Trasferiti tutti gli **85 file** del progetto sorgente distribuibile, inclusi
documentazione tecnica completa, resoconti 0–4B, verbale hardware parziale,
AGENTS, pagina web, script, packaging, lock e laboratorio. Aggiunti **6 file**:
licenza MIT del repository, guida DEVELOPMENT_SETUP, questo report, manifesto
completo, fixture HTTP storica JSON e relativo README: **91 file pubblicati**.
Elenco esaustivo e differenze rispetto alla sorgente in
[PUBLICATION_MANIFEST.md](PUBLICATION_MANIFEST.md).

Revisione del contenuto di tutti i file UTF-8, documentazione storica inclusa,
scansione di pattern di segreti/percorsi personali, AST Python e confronto con
l'inventario iniziale. Nessun file binario o risorsa terza incorporata nel modulo.
Rimossi i percorsi della home personale e sostituiti i comandi operativi con
percorsi di clone/stato utente; i report storici sono esplicitamente marcati come
tali, senza trasformare collaudi passati in nuove prove. Non pubblicati attachment,
documenti interni MFW, preferenze personali Codex o cronologia privata.

Esclusi .venv, cache, temporanei, build/dist, log, profili/config personali,
chiavi API, PIN reali, chiavi private, store/token e certificati generati.
Le stringhe PIN riconoscibili nei test sono input sintetici, non credenziali;
la fixture HTTP contiene soltanto risposte anonime con middleware assente.
I nomi commerciali del lettore nel verbale sono conservati come contesto del
collaudo, senza seriali o identificativi personali del dispositivo.

Il codice originale e la documentazione del progetto sono distribuiti sotto la
MIT già stabilita dalle direttive e dalla LICENSE del repository; copia identica
della licenza in LICENSE del modulo. Nessun codice di dipendenze, middleware,
driver o libreria SoftHSM è incluso. Le dipendenze mantengono le proprie licenze
e vengono installate separatamente; non si attribuiscono loro diritti ulteriori.

.gitignore locale compatibile con quello MFW: verificati concretamente i match
per venv, cache, .env, token .work, chiavi, PEM e log. AGENTS, test e lock del
modulo non sono esclusi dagli attributi export-ignore della radice.
I controlli non costituiscono una certificazione generale di sicurezza.

## Portabilità e materiali modificati

Tutti i file agent/, la UI, i launcher, lo script di packaging e i sei file
requirements sono identici byte per byte alla sorgente 4B. Configurazioni e
risorse operative sono già risolte rispetto ai file, al profilo OS e alle
variabili esplicite; nessun percorso operativo alla precedente collocazione.
I percorsi assoluti OS legittimi del catalogo PKCS#11 sono conservati.

Il solo adattamento Python riguarda tests/test_baseline.py: i quattro confronti
storici caricavano una directory 0.1 sorella, assente in un nuovo clone. Ora usano
una fixture pubblica delle **quattro risposte HTTP realmente catturate dalla 0.1**
durante questa fase, senza middleware e con scrittura bytecode disabilitata.
Le stesse aspettative vengono confrontate con il servizio candidato reale;
il riferimento storico è statico, non una seconda esecuzione HTTP nella suite.
Nessun caso eliminato e nessun nuovo skip: totale ancora 327.

AGENTS è ora autonomo, descrive il perimetro 4C e richiede arresto prima della 5.
README/CHANGELOG/roadmap aggiornati; MFW_INTEGRATION **revisione 7**, §22 e storico
revisioni: collocazione, clone/venv/lock, produzione/test, Host/Origin/API/worker
immutati, esclusioni e futura installazione opzionale. Manuale SoftHSM aggiornato.
I report storici conservano i risultati e indicano la guida corrente.

## Ambiente ricostruito e collaudi effettivi

Nuova .venv creata da zero nella directory del modulo con python3 -m venv:
non copiata, non riutilizzata. Ambiente verificato: Linux x86_64, CPython 3.12.3.
Installazione offline dai due lock tramite wheelhouse locale già disponibile
dalla Fase 0, esterno al repository; log di lavorazione solo temporaneo.
Una nuova postazione usa normalmente l'indice Python, come in DEVELOPMENT_SETUP;
il wheelhouse non è un prerequisito o contenuto del clone.

| Verifica | Esito effettivo |
| --- | --- |
| Distribuzioni installate rispetto ai lock | Esattamente 44 versioni corrispondenti, oltre al bootstrap pip |
| pip check | No broken requirements found |
| Avvio HTTP nella nuova collocazione | Uvicorn reale, home/status/OpenAPI e versione; verificata anche 127.0.0.1:18765 |
| Suite completa con --softhsm | **327 passed in 37.63s**, nessuno skip/xfail |
| SoftHSM lab.py check | OK; libreria canonica di sistema già installata |
| Pacchetti SoftHSM | softhsm2, libsofthsm2, softhsm2-common tutti **2.6.1-2.2ubuntu3** |
| Nuove dipendenze/installazioni OS | **Nessuna**; lock e dipendenze MFW invariati |
| Frontend | Pagina copiata identica; nessuna modifica o compilazione Vue/MFW pertinente |

Comando della suite, dalla directory del modulo:

```bash
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider --softhsm
```

**Reali:** due integrazioni native 4A/4B su token software SoftHSM2; due token,
RSA/EC, certificati fittizi validi/scaduti/futuri e oggetti problematici, PKCS#11
attraverso il registro ordinario, API/CLI HTTP, consensi/revoca, login/logout,
challenge positive/negative, contesti concorrenti e idempotenza. Fixture 4B
skipped=[]; al termine entrambi i root lab dei test sono rimossi, canary esterni
KEEP, nessun servizio persistente lasciato dalle prove. Nessuna modifica al
laboratorio predefinito o ai profili operativi.

**Simulati/sintetici:** hardware assente, hotplug/rimozione, pinpad e varianti PIN,
alcuni provider/registro e operazioni lente; filesystem/worker/event loop HTTP
sono reali dove indicato nei test. Le librerie C sintetiche esercitano realmente
crash/timeout. Il percorso pyHanko usa chiave/certificato di test in memoria.
Queste prove non equivalgono a firma con smart card o validazione PAdES.

Regressioni di sicurezza positive: Host estraneo respinto, Origin esterna/null/
anomala respinta, CORS/preflight selettivo, chiave richiesta prima del body,
API identità solo locali, segreti assenti dagli errori, consensi/fingerprint,
serializzazione, responsività e cancellazione senza liberare presto il dispositivo.

## Integrità e limiti

Confronto integrale prima/dopo di percorso, tipo, SHA-256, permessi, dimensione,
mtime_ns e target symlink: **0.1: 3.853 voci identiche; 0.2: 8.412 voci identiche**,
ambienti virtuali e cache originali compresi. Nessuna aggiunta o rimozione.
Digest canonici dei manifest, ordinati per percorso:

```text
0.1 aa5758dfe2623a45668af1a05bdf2d775a6d11e70bbb7961bfbcfb56a5b27314
0.2 0d875d4a474bb882fff0b9e5aad31b9470da264fdccb77b273ef1f40fb327157
```

I **788 file MFW preesistenti** conservano contenuti, permessi e mtime; nessun
file aggiunto fuori dal modulo. L'indice iniziale era vuoto; tutte le numerose
modifiche locali MFW preesistenti vengono conservate ed escluse dal commit.
L'indice del candidato contiene esclusivamente i 91 file Modules/FirmaAgent.

Nessun impedimento tecnico residuo al trasferimento. Restano i limiti già
dichiarati: 3B fisica parziale e sospesa, Windows/driver proprietari/pinpad non
collaudati, lock Windows incompleto, packaging sperimentale, pairing e integrazione
MFW assenti; motore legacy non ancora collegato ai contesti 4B. SoftHSM2 resta
solo sviluppo/collaudo, nessun requisito ordinario di produzione.

## Commit e verifica remota

Pubblicazione autorizzata con commit dedicato sul branch main:
`Add FirmaAgent 0.2.0.dev5 as standalone optional module`, push normale su origin,
senza force, tag, release, cancellazioni o riscrittura della cronologia.
Il commit è quello che introduce questo documento; il suo hash si ricava senza
inserire un riferimento circolare nel contenuto versionato:

```bash
git log -1 --format='%H %s' -- Modules/FirmaAgent
git ls-remote origin refs/heads/main
```

Confrontare l'hash del commit locale con quello del remoto alla pubblicazione;
il resoconto finale dell'operazione riporta hash effettivo ed esito del push.
Per un nuovo clone e tutti i comandi esatti vedere DEVELOPMENT_SETUP.md.
La copia pubblicata diventa il riferimento ufficiale delle successive attività.
**Sviluppo fermo al termine della 4C. Attendere autorizzazione alla Fase 5.**
