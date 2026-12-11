<!-- Generato da documentation/Wiki/manual/DEVELOPMENT_MODE.md; modificare la fonte, poi build-guide.py. -->
# Development Mode — API e protocollo operativo

Versione documento 0.4.0 — 2026-12-08. Prima beta **1.2.0-beta.1**, stabile **1.2.0**.
Implementazione iniziale **Da collaudare**. Nessuna tabella, servizio web o uso di
MyConfig per lo stato personale della workstation.

## Contratto CLI corretto — candidato beta.2

Il parametro RELEASE è **`--release-version`**. La precedente opzione locale
`--version` collideva con quella globale Symfony e impediva il caricamento dei
comandi. La sostituzione è una modifica del contratto CLI esplicitamente autorizzata:
nessun alias della vecchia sintassi. `php artisan --version` e `--version` sui
comandi mantengono esclusivamente il comportamento nativo Laravel/Symfony.
Aggiornare gli script che passavano `myvue:release --version=...`.

ModeCommand **1.0.0** introduce il cambio CLI autorizzato; il campo interno del
piano rimane `version`. Nessun cambio a nome/formato dei manifest, lock, journal,
runner o opzioni di ripresa/ripristino. ModeRuntime **0.1.1** aggiorna la diagnostica
e protegge la sostituzione del symlink durante il ritorno a una sorgente remota.
I runner già preparati conservano la propria copia verificata del runtime:
non vengono riscritti o aggiornati sotto un consenso esistente.

Caricamento delle definizioni e help di tutti i comandi myvue, dry-run/status dei
tre modi, consenso, preparazione Artisan, runner emesso e DEVELOPMENT con Composer
verificati in HOST temporanei. Mantengono validità le precedenti evidenze isolate
su backup, conflitti, concorrenza, ripresa e produzione: non ripetute senza motivo.
Queste evidenze non certificano un HOST reale, HMR remoto o Windows.

RELEASE e SNAPSHOT sono stati esercitati realmente contro il repository pubblico
HTTPS, usando il tag già esistente `v1.2.0-beta.1`, commit
`12498043d27ff217f5d4e1c11e17ec507d24d414`. HEAD pulito, lock e metadati installati
coincidono; dipendenze HOST invariate, status/Doctor conclusivi positivi.
Verificata anche la ripresa dopo un prerequisito frontend mancante nella fixture.
Non è una prova di distribuzione remota beta.2, che non è pubblicata. L’installazione
della beta.1 conserva il suo codice storico, inclusa la vecchia collisione CLI;
nessun tag remoto è stato corretto o sostituito. Restano HMR/Windows e collaudo HOST
reale. Le altre protezioni del motore già positive non sono state ripetute.

## Sostituzione sicura del collegamento DEVELOPMENT

Composer VCS può seguire il symlink vendor e rifiutare il checkout locale dirty
prima della sostituzione. Per RELEASE/SNAPSHOT il piano registra il link osservato;
il runner lo ricontrolla dopo backup, risoluzione e consenso alle dipendenze.
Rimuove **solo il symlink vendor**, mai la directory di destinazione o le modifiche
Git. Un link cambiato dopo il piano blocca l’operazione. Checkpoint e ripresa
rimangono attivi. Non viene eseguito alcun reset/clean o scarto delle modifiche.
Il ripristino resta condizionato ai manifest/lock; vendor non è ripristinato
atomicamente e può richiedere una nuova installazione dopo un’interruzione.

## Comandi disponibili

| Comando | Risultato |
| --- | --- |
| `myvue:dev --path=/percorso/checkout` | DEVELOPMENT: checkout Git modificabile, repository Composer path e symlink verificato |
| `myvue:dev --path=/nuova/destinazione --repository=URL --branch=main` | Crea una copia Git nuova nel secondo passo; la directory genitore deve già esistere |
| `myvue:release --release-version=v1.2.0-beta.1 --repository=URL` | RELEASE: tag remoto esatto verificato; nessun tag o pubblicazione creato |
| `myvue:snapshot --commit=SHA_COMPLETO --repository=URL` | SNAPSHOT: commit remoto esatto e metadati letti dallo stesso commit |
| `myvue:dev --status` | Sola lettura dello stato dichiarato/osservato; equivalente disponibile sugli altri due comandi |
| `myvue:dev --resume=latest` | Mostra il runner pendente; accetta anche l’ID della transizione |
| `myvue:status`, `myvue:doctor` | Modalità, incoerenze, journal pendenti, riferimenti locali e rischi di distribuzione |

Opzioni comuni: `--dry-run` (nessuna scrittura o rete), `--yes` (consenso al piano
Artisan), `--composer=/eseguibile/composer`, `--ttl=3600` (60–86400 secondi).
`--no-interaction` senza `--yes` non prepara transizioni. `--path`, `--branch`,
`--release-version`, `--commit` sono pertinenti alla rispettiva modalità. RELEASE senza
versione propone quella ufficiale precedente, se registrata; altrimenti serve
`--release-version`. Il valore deve coincidere con il tag remoto, incluso l’eventuale prefisso `v`.
Un ramo `dev-main` o un tag locale non certificano una release.

URL ammessi: HTTPS senza credenziali incorporate oppure SSH. Nessun recupero di
credenziali da file applicativi; usare i normali meccanismi sicuri Git/Composer.
Il primo tag remoto non esiste finché il progetto non viene effettivamente
pubblicato: RELEASE/SNAPSHOT non simulano pubblicazioni mancanti.

## Due passi, runner e consenso

1. Artisan verifica ambiente, manifest, checkout e modifiche HOST, mostra il piano
   e acquisisce il consenso. Copia il runtime PHP nativo fuori da vendor, con piano,
   launcher con hash incorporati e journal privati. **Termina senza Composer**.
2. L’utente esegue esattamente il comando PHP stampato. Il runner rivalida file,
   consenso, ambiente e lock; conserva backup, risolve il lock senza installare,
   mostra le variazioni dirette/transitive e chiede conferma prima di sostituire
   vendor. Non carica autoload, Laravel o Symfony dal pacchetto da sostituire.

La conferma del secondo passo può essere fornita esplicitamente con
`--accept-dependencies`; in assenza di terminale interattivo il runner sospende
con il riepilogo pronto, riprendibile con `--resume --accept-dependencies`.
La risoluzione può già aver aggiornato il lock operativo: è conservato il backup,
non equivale all’installazione. Script e plugin Composer restano disattivati.
Nessuna migration, seeder, build, installazione NPM o modifica MyConfig.

Journal: APPROVED (comprende preparazione/consenso), BACKED_UP, RESOLVING,
RESOLVED, COMPOSER_RUNNING, VERIFYING, COMPLETED; guasti FAILED,
RECOVERING, RESTORE_REQUIRED/RESTORED. Non dichiarare completato un cambio se
fallisce verifica commit, discovery o diagnostica successiva.

## Posizione, riservatezza e ciclo di vita

- Impostazioni opzionali: `$XDG_CONFIG_HOME/myvue-framework/settings.json`, fallback
  `~/.config/myvue-framework/settings.json`. Chiavi: `path`, `repository`, `composer`.
  Nessuna configurazione personale viene creata implicitamente nel repository.
- Stato: `$XDG_STATE_HOME/myvue-framework/hosts/ID/`, fallback
  `~/.local/state/myvue-framework/hosts/ID/`. ID = SHA-256 del percorso canonico HOST.
- Windows: APPDATA per config, LOCALAPPDATA per stato, fallback AppData nella home.
  ACL e symlink Windows richiedono collaudo; la garanzia POSIX 0700/0600 non equivale
  a una certificazione delle ACL Windows.
- Ogni `transitions/ID/` contiene `runner.php`, `runtime.php`, `plan.json`,
  `journal.json`, `backup/` e, a completamento, `baseline/`. Directory 0700, file
  0600 su POSIX; controllo proprietario, symlink e antenati modificabili da altri.
  Stato esterno a HOST, vendor e repository Git. Piano e baseline contengono i
  manifest necessari: sono riservati, non esportarli o allegarli ai log.
- Un dist vendor senza Git ha anche un `source-backup/` privato prima della
  sostituzione. Protegge eventuali modifiche non identificabili dall’assenza di
  metadati Git; non certifica l’integrità remota del vecchio dist.
- Nessun output arbitrario di Git/Composer/Artisan è scritto nei journal o mostrato:
  solo nomi/versioni delle variazioni e diagnostica controllata. Gli errori esterni
  riportano quale processo è fallito, senza riversarne possibili segreti.
- I runner restano disponibili dopo la sostituzione del pacchetto e dopo errori.
  Nessuna pulizia automatica. Conservare checkpoint pendenti e baseline dell’ultima
  modalità; cancellazione manuale solo dopo recupero/verifica e a processo fermo.

Il launcher verifica gli hash immutabili di piano/runtime; il runtime verifica
launcher, permessi, scadenza, file HOST e checkout. La protezione non pretende di
resistere a un attaccante che controlla lo stesso account utente o root.

## Composer, manifest e conservazione HOST

Compatibilità iniziale: **Composer 2.9.x**, PHP supportato dal Package, HOST con
`composer.lock` e installazione Composer disponibili, Git per i sorgenti framework. Altre versioni
Composer vengono bloccate in questa prima implementazione. Nessuna installazione
forzata o bypass dei requisiti. Il runner usa argv nativi con timeout e limiti di
output; non usa shell, configurazioni globali Composer o `-W`/update globale.

La coppia ordinaria `composer.json`/`composer.lock` rimane il riferimento RELEASE.
DEVELOPMENT e SNAPSHOT usano alla radice HOST:

- `.myvue-development.composer.json` / `.myvue-development.composer.lock`
- `.myvue-snapshot.composer.json` / `.myvue-snapshot.composer.lock`

Il manifest alternativo nella stessa directory conserva il significato dei percorsi
relativi. `COMPOSER` seleziona il manifest e `COMPOSER_VENDOR_DIR` il vendor effettivo
HOST, anche personalizzato. Non condividere vendor fra HOST; un vendor symlink è
rifiutato. Le copie operative sono private e vengono escluse additivamente tramite
`.git/info/exclude`, anche nei worktree. Senza repository Git HOST autonomo, vengono
aggiunte al `.gitignore` HOST con backup/CAS, preservandone le regole esistenti.
Le esclusioni restano dopo RELEASE; info/exclude resta anche dopo restore. Non vengono cancellati i manifest locali,
che possono contenere aggiunte HOST da recuperare. Una coppia inattiva preesistente
è riutilizzata solo se coincide con una baseline completata nota; modifiche o file
non riconosciuti sospendono il piano, invece di essere sovrascritti.

DEVELOPMENT aggiunge un path prioritario con symlink obbligatorio e versione locale
`dev-myvue-development`; nessun abbassamento globale di minimum-stability.
SNAPSHOT usa `dev-myvue-snapshot-SHA12` e un repository Composer `package` con
metadati JSON letti dal commit remoto, source URL/reference espliciti, nessun dist.
RELEASE usa il tag remoto verificato e lo stesso meccanismo di metadati immutabili;
nel manifest ordinario rimane soltanto un repository remoto distribuibile, senza
versioni locali o vendor-dir assoluto aggiunto dal runner. Un path preesistente
che espone precisamente myvue/framework viene rimosso dal manifest RELEASE,
con backup; altri repository HOST non vengono eliminati.

Il runner aggiorna miratamente framework e nuove dipendenze HOST riconciliate, con
le sole dipendenze ammesse da `--with-dependencies`. Prima risolve `--no-install`,
poi installa il lock dopo il riepilogo. La scelta di VERSIONE non autorizza update
incompatibili degli altri requisiti root: Composer sospende se non risolvibili.

Le baseline consentono il confronto a tre vie fra manifest/lock ordinari correnti
e operativi. Nuove dipendenze HOST aggiunte solo nella coppia operativa vengono
conservate e riconciliate; fino a RELEASE restano operative, senza alterare la
coppia ordinaria. Al ritorno RELEASE vengono riportate nel piano ordinario.
Modifiche incompatibili allo stesso campo/pacchetto fermano il piano: riconciliazione
manuale, nessuna preferenza silenziosa e nessun ripristino di vecchi manifest completi.
Liste come repository e autoload.files vengono trattate conservativamente nei conflitti.

Rotte, layout, autenticazione, backend, database e altri sorgenti HOST non rientrano
nei file modificati. Se Composer ordinario sostituisce vendor durante DEVELOPMENT,
status/doctor segnalano l’incoerenza e non ripristinano automaticamente il collegamento.

## Integrità, Git e checkout condivisi

Il runner non modifica checkout Git esistenti: niente checkout/reset/clean,
commit, merge, pull, push, tag o branch automatici. Per una destinazione nuova e
vuota è ammesso il clone del ramo richiesto. Supportati worktree (`.git` file).
Il checkout deve essere esterno all’HOST/vendor; i sorgenti dirty e non tracciati
sono osservati e preservati. HEAD, stato, contenuto tracciato/non ignorato e manifest
sono congelati fra piano e avvio. Upstream, ahead/behind e commit senza remoto noto
sono informazioni basate sui riferimenti locali, non una prova di sincronizzazione.
Nessun fetch automatico dei checkout utente.

I sorgenti Git modificati direttamente nel vendor o con commit non pubblicati
bloccano la sostituzione. Spostarli esplicitamente in un checkout esterno prima di
procedere. Il dist preesistente viene conservato nel backup sorgenti privato.

SNAPSHOT verifica disponibilità del commit pieno sul remoto autorizzato mediante
un repository Git bare privato della transizione; RELEASE risolve il tag, compresi
i tag annotati. Nessun metadato viene preso dalla HEAD di un altro ramo. Commit,
lock, installed.json, HEAD e stato pulito del pacchetto installato devono coincidere.
È richiesta installazione source; un dist non verificabile non viene attestato e,
se già presente alla stessa versione, viene reinstallato da Composer prefer-source.
Il ritorno RELEASE non cancella la copia di sviluppo, anche dirty.

Lock immediati e ordinati per HOST e checkout, ereditati dai processi figli del
runner; un’altra transizione non parte mentre il gestore precedente è in esecuzione.
Registro per utente: segnala gli altri HOST registrati sul medesimo checkout e
impedisce vendor condivisi noti. Non coordina account o computer diversi.
Modificare il checkout condiviso cambia tutti gli HOST collegati; per prove
incompatibili usare copie/worktree distinti. Un cambio dipendenze richiede nuova
risoluzione Composer su ciascun HOST, non basta il symlink.

## Produzione, diagnostica e distribuzione

Questa prima beta consente transizioni **solo in local/development/testing**, sia
nel pianificatore sia nel runner. Preparare RELEASE su una copia prima del deploy;
non è un comando di aggiornamento della produzione. Il controllo usa app.env,
APP_ENV e hash di `.env`/cache config, senza copiarne i contenuti. APP_DEBUG non basta.
Consenso scaduto o ambiente modificato richiedono un nuovo piano.

Status distingue modalità dichiarata, osservata e reference. Assenza di registro:
NON DETERMINABILE, con avviso per installazioni locali preesistenti; non si inventa
una RELEASE dal solo SemVer. In DEVELOPMENT vengono mostrati anche checkout, HEAD
attuale e modifiche locali; un cambio composer.json sorgente invita a rivalutare
le dipendenze per ogni HOST. Una incoerenza è ERROR, non una riattivazione implicita.
Doctor segnala journal pendenti, collegamenti locali in produzione, path/file nel
manifest/lock ordinario, versioni operative e artefatti locali da escludere.

Dopo Composer il runner esegue **nuovi processi** `package:discover`, `myvue:doctor`
e `myvue:status`. Solo la diagnostica interna durante VERIFYING riconosce il journal
corrente già verificato dal runtime. Nessun container precedente viene riutilizzato.
La versione scelta deve contenere i comandi diagnostici: versioni troppo vecchie
restano in FAILED invece di ottenere una falsa attestazione.

Per distribuire: RELEASE verificata, nessun errore doctor, manifest/lock privi di
path/file/versioni locali, nessun symlink esterno, escludere tutte le coppie operative.
Gli avvisi su file locali conservati richiedono verifica dell’artefatto esportato.
Il framework non può impedire deploy esterni che saltano questi controlli; questa
fase non implementa pipeline o pubblicazioni GitHub/Packagist.

## Ripresa e ripristino

Usare lo stesso runner, disponibile anche se il pacchetto è parzialmente sostituito:

```bash
clear
php '/percorso/privato/stampato/runner.php' --resume
```

Il runner controlla nuovamente file, ambiente, lock e backup; non modifica nuovi
file HOST per far combaciare i checkpoint. Se un’interruzione ha lasciato il lock
Composer diverso dal checkpoint, verificare prima il lock corrente; solo dopo
questa verifica autorizzare l’acquisizione esplicita, con conservazione privata
della copia interrotta e nuova risoluzione/riepilogo:

```bash
clear
php '/percorso/privato/stampato/runner.php' --resume --adopt-lock
```

`--adopt-lock` vale solo per il lock attivo dopo un’interruzione del gestore, non
per manifest o altre modifiche HOST. Non equivale a fidarsi della sua risoluzione:
Composer la ricalcola. Il lock impedisce la ripresa mentre il figlio Composer
precedente è ancora in esecuzione. Un comando Composer eseguito manualmente fuori
dal protocollo non partecipa ai lock MyVue: non lanciarlo contemporaneamente.

```bash
clear
php '/percorso/privato/stampato/runner.php' --restore
```

Il restore precontrolla tutti i file e i backup, ripristina esclusivamente i
manifest/lock ancora coerenti con gli hash, rimuove soltanto quelli originariamente
assenti e libera il checkpoint per un nuovo piano. Nuove modifiche HOST bloccano
il restore. **Vendor, checkout, DB e MyConfig non vengono ripristinati**: dopo un
fallimento del gestore serve un nuovo piano/diagnostica, non si promette atomicità.
Le esclusioni info/exclude vengono conservate; un eventuale .gitignore modificato
partecipa al backup/restore e non viene sovrascritto se personalizzato successivamente. Dopo COMPLETED il runner non
ripete la transizione; usare un nuovo comando per un nuovo cambio.

## Vite e collaudo essenziale manuale

Nessuna modifica automatica a Vite, input, alias, dedupe, preserveSymlinks o fs.allow.
Riavviare Vite dopo ogni cambio: watcher/cache possono riferirsi al vecchio realpath.
Conservare gli alias dell’integrazione esistente; eventuali restrizioni HOST a sorgenti
esterni vanno adeguate consapevolmente, senza accesso indiscriminato al filesystem.
Nessuna build o pulizia node_modules viene eseguita.

Su un HOST di sviluppo autorizzato (mai produzione), dopo pubblicazione del remoto:

```bash
clear
php artisan myvue:dev --path=/percorso/checkout --dry-run
php artisan myvue:dev --path=/percorso/checkout
```

Eseguire il runner esatto stampato, confermare i cambi, riavviare Vite e verificare
una modifica innocua del framework. Poi:

```bash
clear
php artisan myvue:status
php artisan myvue:doctor
php artisan myvue:snapshot --repository=https://HOST/OWNER/REPOSITORY.git --commit=SHA_COMPLETO
```

Eseguire il nuovo runner, verificare HEAD/reference e poi:

```bash
clear
php artisan myvue:release --repository=https://HOST/OWNER/REPOSITORY.git --release-version=v1.2.0-beta.1
```

Eseguire il nuovo runner; controllare conservazione delle personalizzazioni HOST e
del checkout, integrità e diagnostica. URL, SHA e percorso sono esplicitamente
segnaposto: usare quelli effettivi dopo l’autorizzazione alla pubblicazione.

Verifiche tecniche eseguite: sintassi PHP e simulazione nativa circoscritta del
protocollo con gestori sostitutivi privati, inclusi riferimento/HEAD SNAPSHOT e
RELEASE, CAS, conflitti, consenso separato alla risoluzione, restore e blocco
produzione del runner diretto; verificata anche la predisposizione su HOST senza Git
(nessuna installazione o verifica di remoto reale). Non
certificano Composer remoto, HMR, Windows, produzione, ogni guasto/driver/plugin,
multipli utenti o tutte le combinazioni dei lock. Collaudo funzionale reale
RELEASE↔DEVELOPMENT↔SNAPSHOT e vendor personalizzati ancora da effettuare.
