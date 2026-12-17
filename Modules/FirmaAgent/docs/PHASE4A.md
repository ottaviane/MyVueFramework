# FirmaAgent 0.2 — resoconto definitivo Fase 4A

> Resoconto storico: versioni, percorsi relativi e autorizzazioni descrivono quella fase.
> Per la collocazione ufficiale e i comandi correnti vedere [DEVELOPMENT_SETUP.md](DEVELOPMENT_SETUP.md).

Data: **2026-12-17**. Versione applicativa mantenuta a **0.2.0.dev4**.
**Fase 4A completata**, inclusi installazione autorizzata, laboratorio reale,
regressione e documentazione. Sviluppo interrotto; **Fase 4B non avviata**.

3A approvata; 3B parziale e sospesa per indisponibilità della smart card.
La prosecuzione 4A è stata autorizzata espressamente in deroga al precedente
blocco. Il collaudo con carta fisica resta obbligatorio prima del rilascio
stabile: le prove SoftHSM2 non lo sostituiscono.

## Verbale hardware e correzioni

Creato [PHASE3_HARDWARE_REPORT.md](PHASE3_HARDWARE_REPORT.md) con i risultati
**riferiti dall'utente** sul collaudo del 17/12/2026, senza attribuirli a nuovi
test Codex: T00/T00B/T02/T06/T07A superati; T01 non completato; T03/T04/T05/
T07B/T08 sospesi; T09/T10 parziali. Riconosciuti lettore bit4id miniLector-EVO e
slot OpenSC, transizioni di rimozione/ricollegamento, ID/first_seen stabili,
almeno 422 generazioni e arresto con porta libera/SERVICE_UNAVAILABLE.
Processi figli residui e successivo riavvio del collaudo fisico non verificati.

**DEGRADED permanente:** il flag 3A trattava ogni `ok=false` come guasto, anche
per middleware mai approvati o intenzionalmente disabilitati; last_reason era
sempre NOT_UPDATED. Ora le esclusioni UNAUTHORIZED/DISABLED non provocano da
sole degrado e non caricano moduli. Provider approvati ma modificati/guasti
restano DEGRADED con causa specifica, per esempio CHANGED/INIT_ERROR/INIT_TIMEOUT.
BUSY significa DEFERRED; BACKOFF conserva il precedente guasto fino al recupero.
Nessuna voce dà NO_MIDDLEWARE; tutte escluse, NO_AUTHORIZED_MIDDLEWARE.
PC/SC abilitato ma non funzionante degrada il monitor con codice specifico,
senza interrompere HTTP/cache; se disabilitato esplicitamente non è un guasto.
Aggiunti contatori providers. Consensi e controlli di caricamento invariati.

**available incoerente:** rappresenta disponibilità operativa corrente. Alla
rimozione ora false, insieme a present=false, REMOVED, stale=false, busy=false;
ritorna true dopo osservazione positiva. Campo API conservato, ID/first_seen
stabili alla riconnessione. Entrambe le anomalie coperte da regressioni simulate;
il nuovo collaudo fisico post-correzione resta da annotare in 3B.

## Installazione effettiva autorizzata

Dopo il consenso aggiuntivo dell'utente sono stati **nuovamente verificati i
repository configurati** e simulata APT con tutte le versioni esplicite:

```bash
apt-cache policy softhsm2 libsofthsm2 softhsm2-common
apt-get --simulate install --no-install-recommends softhsm2=2.6.1-2.2ubuntu3 libsofthsm2=2.6.1-2.2ubuntu3 softhsm2-common=2.6.1-2.2ubuntu3
```

Origine verificata: Ubuntu noble/universe amd64, mirror configurato
it.archive.ubuntu.com. Simulazione: **3 nuove installazioni, zero ulteriori
dipendenze, zero aggiornamenti, zero rimozioni**. Nessun aggiornamento
generalizzato o autoremove. Esito reale coerente con la simulazione.

| Pacchetto | Versione effettiva dpkg-query | Stato |
| --- | --- | --- |
| softhsm2 | 2.6.1-2.2ubuntu3 | installed |
| libsofthsm2 | 2.6.1-2.2ubuntu3 | installed |
| softhsm2-common | 2.6.1-2.2ubuntu3 | installed |

`softhsm2-util --version`: **2.6.1**. Libreria canonica effettiva:
`/usr/lib/x86_64-linux-gnu/softhsm/libsofthsm2.so`, SHA-256:

```text
b4e608e4ff3158212e9446a2ee5b82c22d5faf15d4dcb8609635888837944ba6
```

Installazione tramite il solo comando autorizzato:

```bash
pkexec /usr/bin/apt-get install --no-install-recommends --yes softhsm2=2.6.1-2.2ubuntu3 libsofthsm2=2.6.1-2.2ubuntu3 softhsm2-common=2.6.1-2.2ubuntu3
```

Il tentativo sudo non interattivo nella sessione persistente richiedeva password;
è stata usata l'autenticazione nella finestra protetta PolicyKit, completata
dall'utente. Password mai ricevuta/salvata in chat, nessuna shell root permanente.
Eseguito sudo -k nella sola sessione terminale utilizzata prima di chiuderla.
Il processo privilegiato APT è terminato con exit 0. I messaggi di fallback del
frontend debconf senza TTY non hanno impedito l'installazione; tutti i pacchetti
risultano configurati. APT ha creato la propria configurazione standard
/etc/softhsm/softhsm2.conf: il laboratorio non la usa né la modifica.

**SoftHSM2 resta solo una dipendenza opzionale di sviluppo/collaudo.** Nessun
pacchetto Python introdotto, sei requirements/lock invariati, nessuna dipendenza
runtime ordinaria o sul server MFW. Escluso dal setup ordinario di produzione,
nessun fallback alla firma software quando manca il dispositivo fisico.

## Architettura e isolamento

Codice confinato in `tests/lab/softhsm/`, non importato dal runtime. `lab.py`
gestisce prerequisiti/root/profilo/consensi/lock/comandi; `_worker.py` esegue
le sole operazioni crittografiche di laboratorio in processo separato.

Dati separati dal repository e dai profili operativi:

```text
${XDG_STATE_HOME:-$HOME/.local/state}/firmaagent-softhsm-lab/
  lab.json
  softhsm2.conf
  .lock
  tokens/
  profile/
  artifacts/
```

Default effettivo: `${XDG_STATE_HOME:-$HOME/.local/state}/firmaagent-softhsm-lab`.
Directory 0700, file 0600, umask 077; rifiuto symlink/hardlink/file speciali,
marker/configurazioni incongruenti, antenati non attendibili. Non vengono
adottate directory estranee. Root alternativi controllati fuori dalla versione
o sotto `.work/` ignorata, senza derogare ai controlli degli antenati.
Windows usa LOCALAPPDATA quando disponibile: laboratorio nativo non collaudato.

Il launcher imposta solo l'ambiente figlio: SOFTHSM2_CONF privata,
FIRMAAGENT_CONFIG_DIR dedicata, importazione legacy/origini esterne vuote,
PC/SC e altri moduli disabilitati nel profilo laboratorio, porta separata 18766.
Una voce estranea abilitata impedisce l'avvio controllato. Nessuna modifica di
profilo operativo, dispositivi reali, driver, pcscd o trust store OS.

`init` riusa Registry.add/authorize con consenso locale esplicito e fingerprint;
il caricatore ordinario con sonda e rivalidazione precede gli accessi nativi.
Controllo metadati SoftHSM prima delle mutazioni: non si inizializzano altri HSM.
Le API e la CLI sono quelle protette della 3A; nessun percorso speciale che
sostituisca PKCS#11. SoftHSM è SOFTWARE_TOKEN su metadati esatti, anche +FIPS,
mai hardware. Il lock impedisce mutazioni/clean concorrenti con il servizio
controllato, lasciando disponibili le letture HTTP; non coordina strumenti
nativi avviati manualmente fuori dal launcher.

PIN esclusivamente fittizi, chiesti senza eco oppure generati casualmente in
memoria nei collaudi; pipe stdin al worker, mai file/argv/env/log. Riferimenti
rilasciati a fine comando, senza promessa di azzeramento fisico della RAM Python.
SoftHSM conserva nel proprio database il necessario ai propri meccanismi di
autenticazione, senza un file PIN creato dagli strumenti. Store e artefatti non
sono versionati; nessuna chiave privata esportata in PEM.

## Risultati reali del laboratorio

Ambiente effettivo: Linux Ubuntu 24.04 x86_64, CPython 3.12.3, SoftHSM2 2.6.1,
python-pkcs11/cryptography/asn1crypto dei lock esistenti. Operazioni native reali,
con PIN casuali usa e getta soltanto in memoria.

| Prova | Risultato reale |
| --- | --- |
| Inizializzazione profilo | Approvazione con fingerprint, solo modulo SoftHSM abilitato; ripetizione senza duplicazioni |
| Creazione token | 2 token TEST ONLY A/B; seconda esecuzione crea 0 token |
| Slot | 3 slot complessivi: 2 token inizializzati più slot SoftHSM non inizializzato; non un terzo dispositivo di test |
| Token A | 6 chiavi private: 5 RSA 2048 e 1 EC P-256; 7 certificati |
| Token B | 2 chiavi private RSA 2048; 2 certificati |
| Totale | **8 chiavi private, 7 RSA + 1 EC, 9 certificati** |
| CA | RSA interna al token A, certificato autoemesso esclusivamente TEST ONLY |
| Varianti | Validi fittizi, scaduto, futuro, 1 orfano senza chiave privata persistente, 4 certificati con label duplicate e ID distinti nei due token |
| Chiavi | SENSITIVE/LOCAL/ALWAYS_SENSITIVE/NEVER_EXTRACTABLE=true, EXTRACTABLE=false; sfide RSA/EC verificate |
| Certificati | Firme della CA di test e coerenza con le chiavi pubbliche verificate; nessuna installazione di trust |
| Materiale ripetuto | Due esecuzioni material e una verify producono lo stesso resoconto completo; nessuna duplicazione |
| CLI ordinaria | devices --offline via launcher: exit 0, due token di test, tutti SOFTWARE_TOKEN |
| API ordinarie | Servizio HTTP reale, rifiuto senza chiave, refresh/inventario autenticati con due token software; status pubblico senza dettagli hardware |
| Consenso/revoca | Revoca reale impedisce il caricamento operativo successivo |
| Reset | Nuovo namespace/profilo, zero token inizializzati, artifacts/ vuoto; canary esterno intatto |
| Clean | Root temporaneo del test rimosso; canary esterno conservato; ripetizione senza effetti estranei |
| Processi | Figli diretti della dimostrazione raccolti; processo del servizio HTTP del test atteso fino all'uscita |

Le verifiche riguardano il materiale fittizio, non firme PDF, identità reali,
certificati qualificati, revoca pubblica o applicazioni MFW. CA e soggetti
riportano TEST ONLY / NO REAL IDENTITY. Nessuna nuova gestione applicativa
certificati/chiavi/PIN o associazione operativa oltre agli oggetti del laboratorio.

**Stato finale lasciato all'utente:** root predefinito inizializzato e approvato,
store pulito dopo il reset, zero token inizializzati e artifacts/ vuoto. I PIN
casuali e il materiale privato della dimostrazione non sono conservati. Per
usare il laboratorio eseguire tokens/material scegliendo nuovi PIN fittizi.
Uno slot SoftHSM non inizializzato è normale. Nessun servizio di laboratorio
lasciato attivo.

## Anomalie emerse nel collaudo nativo e risolte

1. **Ordine PKCS#11 non garantito.** La prima prova di confronto JSON falliva per
   ordine variabile dei record, pur dopo generazione riuscita. Ordinati token,
   chiavi e certificati per ID; confronto del contenuto mantenuto integralmente,
   senza eliminare verifiche o rigenerare gli oggetti per ottenere un PASS.
2. **Profilo sotto sorgente rifiutato.** Il vecchio default sotto tests/lab/softhsm
   incontrava PATH_UNTRUSTED: Sviluppo è scrivibile da altri utenti e le directory
   successive dal gruppo. Il root parziale appena creato, senza token, è stato
   rimosso con lo strumento del laboratorio. Dati spostati sotto lo stato privato
   utente, controlli degli antenati riusati senza riduzioni; nuovo test garantisce
   il rifiuto di un antenato non sicuro senza lasciare root parziali. Nessun chmod
   su directory globali/progetto per aggirare il controllo.

Nessun impedimento residuo rilevato per il perimetro 4A. I permessi ampi del
percorso di sviluppo non sono stati alterati: non collocarvi il profilo privato.
Restano da collaudare Windows e hardware fisico 3B, oltre agli obiettivi delle
fasi future; SoftHSM non offre protezione hardware delle chiavi.

## Test automatici definitivi

Comando eseguito dalla directory 0.2, come utente ordinario:

```bash
PYTHONDONTWRITEBYTECODE=1 .venv/bin/python -m pytest -q -p no:cacheprovider --softhsm
```

**237 test superati in 26,22 secondi, nessun test escluso:**
**211 preesistenti + 25 nuovi unitari/simulati + 1 integrazione nativa SoftHSM2**.
Nei precedenti aggiornato il valore di versione attesa da dev3 a dev4.

| Ambito | Natura dell'evidenza |
| --- | --- |
| Esclusioni/guasti/last_reason, available/ID/first_seen | Monitor/worker/registro reali con provider simulati; nessun nuovo hotplug fisico |
| Isolamento, storage, lock, rifiuto symlink/root estranei/antenati non sicuri | Prove filesystem e registro reali, con libreria ELF fittizia mai caricata nei casi unitari |
| Certificati validi/scaduti/futuri senza modulo | Crittografia RSA effettiva in memoria, adattatore PKCS#11 simulato |
| Integrazione SoftHSM2 opt-in | **Eseguita realmente**: due token, generazione, attributi, idempotenza, CLI/API, consenso/revoca e pulizia |
| Dimostrazione sul root predefinito | Eseguita realmente, poi reset e profilo pulito; nessun PIN conservato |
| Regressioni precedenti | HTTP, Host/Origin/CORS/API key, worker/event loop, crash/timeout nativi sintetici, registry/runtime e baseline |

La suite senza --softhsm esclude esplicitamente la sola integrazione nativa;
con flag ma componente mancante restituisce SKIP motivato. La precedente
esclusione per assenza del pacchetto è storica e non viene trasformata in PASS:
il risultato definitivo deriva dall'esecuzione nativa dopo installazione.
Gli strumenti sono usciti dal sandbox per metadati OS/socket/IPC senza eseguire
i test come root e senza indebolire i controlli di trust. UI invariata, nessuna
compilazione frontend pertinente.

## Comandi operativi

Manuale aggiornato: [SOFTHSM_LAB.md](SOFTHSM_LAB.md). Dalla 0.2:

```bash
.venv/bin/python tests/lab/softhsm/lab.py check
.venv/bin/python tests/lab/softhsm/lab.py init
.venv/bin/python tests/lab/softhsm/lab.py tokens
.venv/bin/python tests/lab/softhsm/lab.py material
.venv/bin/python tests/lab/softhsm/lab.py verify
.venv/bin/python tests/lab/softhsm/lab.py status
.venv/bin/python tests/lab/softhsm/lab.py agent
```

Da un secondo terminale: `lab.py run -- devices`, slots, monitor,
refresh --wait o diagnostics; porta predefinita 18766. Poi Ctrl+C e attesa,
clean per rimuovere soltanto il laboratorio o reset per ricrearlo vuoto.
Non inserire PIN reali e non avviare altri strumenti nativi sullo stesso store.

## File creati e modificati

Rispetto alla fotografia pre-4A: **8 creati, 12 modificati, nessuna eliminazione**.
Tutti relativi a 0.2/; i dati generati sono fuori dal sorgente.

Creati:

```text
docs/PHASE3_HARDWARE_REPORT.md
docs/PHASE4A.md
docs/SOFTHSM_LAB.md
tests/conftest.py
tests/lab/softhsm/_worker.py
tests/lab/softhsm/lab.py
tests/test_phase4_monitor.py
tests/test_softhsm_lab.py
```

Modificati:

```text
.gitignore
AGENTS.md
CHANGELOG.md
MFW_INTEGRATION.md
README.md
agent/__init__.py
agent/devices/cli.py
agent/devices/diagnostics.py
agent/devices/model.py
agent/devices/monitor.py
docs/PHASE3_HARDWARE_TEST.md
tests/test_baseline.py
```

Aggiornati MFW_INTEGRATION **revisione 5**, README, CHANGELOG, direttive e roadmap
4A/4B: dipendenze/packaging opzionali, percorsi/ambiente e loro attendibilità,
consenso e inizializzazione, diagnostica/contratti monitor, risultati reali,
requisiti futuri Installer/Doctor, esclusione dal setup MFW ordinario.
Nessuna integrazione MFW effettiva; motore firma, accesso legacy token/certificati,
confine HTTP, UI, launcher ordinari, packaging e requirements non modificati.

## Integrità 0.1 e arresto della fase

Confronti integrali prima/dopo l'intera 4A e il suo completamento:
**3.853 voci identiche** per percorso, SHA-256, tipo, permessi, dimensione,
mtime_ns e target dei symlink, compresi ambiente virtuale e cache preesistenti.
Nessuna aggiunta o rimozione. Impronta canonica del manifesto ordinato per
percorso, uguale prima e dopo:

```text
aa5758dfe2623a45668af1a05bdf2d775a6d11e70bbb7961bfbcfb56a5b27314
```

Versione **0.2.0.dev4** invariata; **4A conclusa, sviluppo fermo**.
La **4B richiede autorizzazione espressa**. La 3B resta sospesa e il collaudo
con smart card fisica obbligatorio prima del rilascio stabile.
