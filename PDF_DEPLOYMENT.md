<!-- Generato da documentation/Wiki/manual/PDF_DEPLOYMENT.md; modificare la fonte, poi build-guide.py. -->
# Modello infrastrutturale PDF per HOST Laravel

Versione 0.2.0 — 2026-12-09. Linux x86_64/glibc, AppArmor 4, systemd,
Apache/PHP-FPM. Modello parametrico, non installer di sistema automatico.
Non usa setuid root, sudoers permanenti, daemon PDF o microservizi HTTP.

## Confini e autorità

| Livello | Responsabilità | Accessi |
|---|---|---|
| Runtime condiviso | WeasyPrint 70.0 e wheel già approvate | Root-managed, readonly, lock/hash e sigillo; nessun contenuto HOST |
| Identità applicativa | Utente Unix `myvue-<id>` senza login | Una per HOST; non è un utente Laravel né un nuovo ruolo |
| FPM | Master/pool e servizio systemd dedicati | Codice/config/database del proprio HOST; niente setup mount o exec bwrap |
| Worker | Queue Laravel esistente, servizio proprio | Stessa identità, profilo dedicato; nessun account bootstrap o migration |
| Entry nativa | Binario root:gruppo-HOST 0750, senza setuid | Operazioni chiuse; chiude fd e azzera ambiente prima dell'interprete |
| Launcher | Python stdlib root-owned, indirizzato per hash | Config root-owned, valida manifest, hash, budget, ownership e pathname |
| Setup Bubblewrap | Profilo indipendente, invocazione costruita dal launcher | Solo sorgenti/destinazioni ammesse; user/mount/PID/net/IPC namespace |
| Python renderer | Profilo stacked restrittivo | Solo job corrente, librerie selezionate e runtime readonly; capability zero e NNP |
| Storage | Submit/artefatti Laravel + copie private del launcher | Separati per HOST; ogni invocazione vede un solo snapshot |

Il launcher non riceve percorsi, opzioni Bubblewrap, shell, script o variabili
HOST dal chiamante. L'entry per HOST fissa app ID e script indirizzato per SHA256;
sono ammesse solo `--check`, `--render UUID`, `--cleanup`. I profili sono top-level,
non sotto `php-fpm//*`. La vecchia candidata condivisa resta ritirata.

Le credenziali appartengono al processo Laravel, mai al renderer. Lo snapshot
include soltanto input HTML, manifest validato e risorse acquisite dal consumer;
non copia receipt, APP_KEY, .env, database o sorgenti applicativi. Le autorizzazioni
documentali restano nelle Policy Laravel/MyWiki, rivalutate alle consegne. Questa
barriera non impedisce a codice server HOST compromesso di includere informazioni
che già conosce nel documento: non sostituisce la sicurezza dell'applicativo.

## Garanzie e condizioni necessarie

- Separazione tra HOST: UID/gruppi distinti, directory private e label indipendenti.
- Socket FPM: ACL per Apache e controllo dei peer AppArmor. Sul sistema di riferimento
  Apache è `unconfined` e gli altri processi applicativi www-data sono confinati.
  Il preflight rifiuta altri processi www-data non confinati che condividano quella
  label. Questa invariante va mantenuta; un HOST con interpreti www-data non confinati
  deve usare una label Apache distinta (`--apache-peer`) prima dell'attivazione.
  Non dichiarare separazione fra processi con stesso UID **e stessa label fidata**.
- L'accesso a /usr è limitato a interprete, standard library, locale e file ELF
  registrati per nome/hash (closure delle librerie native); non viene montato /usr.
- Setup: sys_admin e operazioni mount/pivot sono utilizzabili solo nel profilo
  dell'eseguibile fidato, nei namespace nuovi. Mount con sorgenti/destinazioni
  esplicite; nessun mount generico. Nessun accesso universale a proc/environ/mem.
- Runtime: nessun mount, pivot, user namespace o socket; capability effettive zero,
  NoNewPrivs=1 e label runtime enforced verificati prima di importare WeasyPrint.
- **NoNewPrivileges=no nei soli servizi applicativi dedicati** è intenzionale:
  consente le transizioni AppArmor al launcher/setup, senza attribuire privilegi
  Unix. Identità non-root, CapabilityBoundingSet vuoto, RestrictSUIDSGID e whitelist
  exec impediscono l'uso di eseguibili privilegiati. Bubblewrap impone NNP sul payload;
  il servizio di solo cleanup può usare NNP fin dall'inizio. Nessun flag globale cambiato.
- Le copie private del launcher sono fuori dai percorsi leggibili da FPM/worker:
  stessa UID non concede accesso contro AppArmor. Python vede una sola copia montata
  come /job; non la directory generale degli artefatti né copie di job concorrenti.
- Input tramite descriptor pinning/O_NOFOLLOW, file regolari senza hardlink,
  O_NONBLOCK per rifiutare FIFO, hash/byte/budget e sole risorse registrate.
- Timeout con terminazione del gruppo e die-with-parent; cleanup fd-safe, lock
  per UUID, rispetto dei job attivi e timer limitato ai derivati propri scaduti.

Le condizioni dipendono da kernel/LSM/systemd effettivi e da un amministratore
fidato: Q/sintassi e prove non privilegiate non certificano la policy caricata.
L'attivazione deve fallire se le label, i permessi o il runtime non sono corretti.

## Prerequisito di sicurezza Bubblewrap

Il modello richiede Bubblewrap upstream **almeno 0.12.0**, root-managed, senza
setuid/setgid; versione e SHA256 sono fissati nel bundle e ricontrollati dal
launcher. Versioni inferiori sono rifiutate: non si presume l’esistenza di un
backport dalla sola versione del pacchetto della distribuzione. L’eventuale
adozione di un backport richiede una verifica amministrativa distinta.

La vulnerabilità di setup [CVE-2026-87766](https://github.com/containers/bubblewrap/security/advisories/GHSA-pxhw-h44j-8pfx)
riguarda la risoluzione di symlink verso il filesystem esterno prima dell’esecuzione
del payload; il namespace Python da solo non la risolve. Questo modello limita
anche gli input del setup a runtime fidato e snapshot privati senza symlink,
ma non usa questa mitigazione come sostituto dell’aggiornamento del prerequisito.
Non installa né aggiorna Bubblewrap: il preflight si arresta prima delle scritture.

## Deployment in tre fasi, separato da PdfService

Gli strumenti restano `resources/pdf/deployment/prepare.py` e `admin.py`;
`shared.py` è il backend della fase runtime, non un secondo installer Laravel.
PdfService conserva le sue API e non configura il sistema. Le fasi sono:

1. **Runtime condiviso**: Bubblewrap indipendente versionato, WeasyPrint e font.
2. **Registrazione HOST**: identità, pool, policy, launcher, storage e overlay.
3. **Verifica e attivazione**: applicazione amministrativa, controlli reali, apertura HOST.

Il runtime condiviso non cambia /usr/bin/bwrap, PATH, APT, Python di sistema,
Flatpak o policy condivise. La scelta del binario è sempre esplicita, senza fallback.
È ammesso anche un binario della distribuzione conforme alla qualificazione;
una versione inferiore al minimo richiede un distinto riesame del backport,
non un flag per aggirare i controlli.

### Fase 1: build e predisposizione del runtime

Bubblewrap 0.13.1 è il riferimento stabile verificato per questa preparazione.
Archivio ufficiale SHA256:
`0e85c8702248b8dd64144f594147553650cdd0e4c951690345faace79c217c4d`.
Tag firmato `v0.13.1`, fingerprint maintainer
`252C6FEA78A69D3BC0AD458A616C5BDC0C29AB04`.
Fonte: [release ufficiale](https://github.com/containers/bubblewrap/releases/tag/v0.13.1).
La firma autentica il tag/commit; il checksum dell’asset viene anche confrontato
con la release e i sorgenti tracciati con l’albero Git autenticato. Non descrivere
il checksum pubblicato via HTTPS come firma separata dell’archivio.

`build-bubblewrap.py` usa solo tool esistenti: GCC, Meson>=0.49, Ninja,
pkg-config/libcap development e GPG. SELinux/man/completamenti/test upstream sono
disabilitati esplicitamente; non servono nuovi pacchetti opzionali per costruire
il solo binario. Non viene creata una modalità setuid. Il build recipe verifica
l’archivio fissato, firma/fingerprint e prove sorgenti, riestrae l’archivio e compila
due volte in directory differenti, con SOURCE_DATE_EPOCH e path normalizzati.
Produce qualification.json soltanto se i due SHA coincidono. Non certifica la
riproducibilità fra toolchain o architetture diverse.

Nell’ambiente di riferimento mancano **Meson e libcap development**. La compilazione
si arresta prima di iniziare; nessuna installazione di tool è implicita. Occorre
mettere a disposizione questi prerequisiti con una procedura separatamente approvata
oppure produrre il bundle su un builder compatibile. Le librerie runtime libcap
esistenti non equivalgono agli header richiesti per compilare.

Dopo la disponibilità dei prerequisiti e delle evidenze sorgenti autenticate:

```bash
clear
python3 resources/pdf/deployment/build-bubblewrap.py --evidence /percorso/evidenze-autenticate --output /percorso/nuovo-build
python3 resources/pdf/deployment/prepare.py runtime --bubblewrap-build /percorso/nuovo-build --fonts /percorso/font-approvati --wheelhouse /percorso/wheelhouse-approvata --output /percorso/nuovo-runtime-bundle
python3 /percorso/nuovo-runtime-bundle/admin.py dry-run --phase runtime --bundle /percorso/nuovo-runtime-bundle
```

Il bundle contiene il solo binario qualificato, licenza LGPL2.1, archivio sorgente corrispondente/hash, attestazione,
font/licenza e lock/wheel WeasyPrint già approvate. Nessun binario compilato entra
nei sorgenti Package. L’amministratore ispeziona il bundle e poi, manualmente:

```bash
clear
sudo python3 /percorso/nuovo-runtime-bundle/admin.py preflight --phase runtime --bundle /percorso/nuovo-runtime-bundle
sudo python3 /percorso/nuovo-runtime-bundle/admin.py apply --phase runtime --bundle /percorso/nuovo-runtime-bundle
sudo python3 /percorso/nuovo-runtime-bundle/admin.py verify --phase runtime --bundle /percorso/nuovo-runtime-bundle
python3 /percorso/nuovo-runtime-bundle/admin.py status --phase runtime --bundle /percorso/nuovo-runtime-bundle
```

Destinazioni root-managed readonly: `/opt/myvue/pdf/bubblewrap/0.13.1/bin/bwrap`,
`/opt/myvue/pdf/weasyprint-70.0`, `/opt/myvue/pdf/fonts`. Apply crea il venv con
--copies e installa solo wheel offline/hash; nessuna dipendenza di sistema cambia.
File preesistenti diversi o runtime senza sigillo sono rifiutati, mai sovrascritti.
Il journal precede le scritture; un’interruzione richiede rollback prima del retry.
La verifica runtime controlla integrità/versione/import, non l’isolamento FPM.

### Fase 2: registrazione di un HOST

Dalla radice HOST, un esempio sincrono senza worker:

```bash
clear
python3 vendor/myvue/framework/resources/pdf/deployment/prepare.py --bubblewrap /opt/myvue/pdf/bubblewrap/0.13.1/bin/bwrap --output /percorso/nuovo-host-bundle
python3 /percorso/nuovo-host-bundle/admin.py dry-run --bundle /percorso/nuovo-host-bundle
sudo python3 /percorso/nuovo-host-bundle/admin.py preflight --bundle /percorso/nuovo-host-bundle
```

HOST=cwd, Package=posizione dello script, app ID=nome directory normalizzato;
il vhost viene scelto solo se univoco fra quelli con DocumentRoot HOST/public.
In caso di ambiguità usare `--host-root`, `--package-root`, `--app`, `--vhost`.
La versione PHP resta esplicita/default8.3, modificabile con --php-version.
Nessun autoregistro di hostname, porta o credenziali viene inventato.

`--bubblewrap` è obbligatorio e assoluto; la preparazione acquisisce versione e
SHA256 dal binario esistente. Preflight e launcher verificano percorso canonico,
root ownership di tutti gli antenati, assenza di scritture gruppo/altri,
setuid/setgid e security.capability; confrontano hash/versione. Qualsiasi errore
blocca, senza tornare a /usr/bin/bwrap. Le policy usano lo stesso percorso;
la closure ELF include anche le librerie del Bubblewrap selezionato (libcap).

Per la Queue nativa aggiungere `--worker --queue-connection NOME --queue-name NOME`.
Senza --worker non viene creata/avviata alcuna unità worker né richiesta una
connessione Queue dal verifier. Il dominio worker può restare come contesto CLI.
Con worker predisporre prima schema/connessione nativi e retry_after>120: nessuna
migration viene pubblicata/eseguita implicitamente. Nessun HOST è obbligato a
usare queue/database per il solo PdfService sincrono.

La registrazione non installa più runtime/font/wheel: li verifica come prerequisiti.
Lo script Package può essere eseguito dal builder fidato; il bundle host compilato
è specifico di HOST/macchina. Contiene entry C, launcher/renderer per hash, policy,
unità e candidate config/vhost, mai password o contenuti documentali.

### Fase 3: applicazione e verifica prima della riapertura

Dedicare una finestra di manutenzione al solo HOST, senza job in corso. Controllare
prima l’assenza di worker HOST preesistenti concorrenti. Comandi amministrativi
manuali, non eseguiti da MyVueFramework o Doctor:

```bash
clear
php artisan down
sudo python3 /percorso/nuovo-host-bundle/admin.py apply --bundle /percorso/nuovo-host-bundle
sudo python3 /percorso/nuovo-host-bundle/admin.py verify --bundle /percorso/nuovo-host-bundle
python3 /percorso/nuovo-host-bundle/admin.py status --bundle /percorso/nuovo-host-bundle
php artisan up
```

Aprire l’HOST solo dopo verifiche positive. Apply conserva SQLite consistente,
originali vhost/config, ACL/ownership e journal. Per altri DB il backup dati è una
responsabilità HOST esplicita; nessun dump implicito. Nessuna migration/APP_KEY o
modifica a dati/utenti Laravel. Configurazioni Laravel in cache bloccano preflight.
L’overlay PDF è composto con l’array HOST preservando gli altri valori/callback;
config root-managed con ACL read-only per lo sviluppatore fidato.

Vengono caricati soltanto i nuovi domini, testato il pool dedicato, ricaricato
Apache dopo configtest e avviate le sole unità previste. Nessun restart del FPM
condiviso. Il verifier usa canary sintetici, FastCGI locale con probe root-owned
fuori DocumentRoot e, se abilitato, Queue Laravel. Nessuna rotta pubblica aggiunta,
login artificiale, opera personale o credenziale. Verifica cross-HOST, argomenti,
rete, job concorrenti, timeout, cleanup e PDF effettivo sotto FPM/worker.
Sintassi AppArmor positiva non prova queste condizioni kernel.

### Rollback indipendenti

```bash
clear
sudo python3 /percorso/nuovo-host-bundle/admin.py rollback --bundle /percorso/nuovo-host-bundle
```

Ripristina solo i file/metadata HOST gestiti, ferma solo le unità presenti nel
proprio journal, rimuove solo le proprie label, configtest/reload Apache. Non
ripristina database e non rimuove il runtime condiviso. Personalizzazioni successive
bloccano la sovrascrittura. L’identità Unix resta per evitare riuso UID.

```bash
clear
sudo python3 /percorso/nuovo-runtime-bundle/admin.py rollback --phase runtime --bundle /percorso/nuovo-runtime-bundle
```

Il rollback runtime rifiuta qualsiasi riferimento in /etc/myvue/pdf/*.json:
prima rollback degli HOST interessati. Conserva nel backup solo i file/runtime
creati dal proprio journal, senza cancellare o sovrascrivere preesistenti. Non
rimuove /usr/bin/bwrap o componenti di Flatpak. Rollback privilegiati e avvio dei
servizi restano da verificare amministrativamente nel sistema reale.

## Laravel e diagnosi

`myvue-pdf.launcher` seleziona il lanciatore; assenza, permessi errati, sorgenti
installate obsolete o --check fallito interrompono il percorso configurato, senza
fallback diretto. `PdfService`, myvue:status e myvue:doctor distinguono verifica
statica, contesto del lanciatore e self-check di rendering. Non installano identità,
servizi, runtime, policy o dipendenze di sistema. Il percorso diretto delle prove storiche non è esposto dalla beta.2: anche CLI
richiede il lanciatore fidato. Senza deployment qualificato la generazione è rifiutata.

Le verifiche vanno eseguite nel contesto del servizio, non con l'UID sviluppatore.
Il worker va configurato sulla connessione/coda native già predisposte; non sono
pubblicate o eseguite migration jobs implicitamente. La dimostrazione di un worker
non attesta tutta la matrice funzionale MyWiki, profili, condivisioni o LDAP.

## Parametri dell’esempio completo

La procedura completa include il worker richiesto da Tester. Negli altri HOST
predisporre prima la connessione/coda nativa scelta (database o Redis), schema
già disponibile e retry_after maggiore di 120 secondi; non vengono creati
automaticamente schema o connessioni. Per un HOST che utilizza soltanto generazione
sincrona è possibile usare i file FPM/launcher senza attivare il servizio worker:
PdfService rimane indipendente da database e autenticazione. Il modello non
autorizza automaticamente le configurazioni esterne di nuovi HOST.

L’overlay HOST `myvue-pdf-deployment.php` è separato dai valori originari: il
file principale viene composto con array_replace_recursive, preservando gli
altri contratti/callback. Timeout renderer 85 s, PHP 90 s, worker 120 s; il
consumer continua a validare input e autorizzazioni prima/dopo il processo.
I percorsi privati PDF non ricevono ACL per www-data o per l’UID sviluppatore;
le operazioni PDF CLI usano il contesto dedicato. Il resto dei percorsi runtime
Tester conserva l’accesso esplicito dello sviluppatore fidato, senza privilegi web.


### Consolidamento beta.2 — 2026-12-11

PdfService0.2.1 richiede sempre il lanciatore fidato: assenza/null/stringa vuota
rifiutate prima di avviare processi o creare job. Non esiste un fallback diretto.
Le prove storiche del renderer restano evidenze isolate; non qualificano il deployment
Linux per-HOST ancora da applicare. Nessun runtime viene incluso nel Package.
