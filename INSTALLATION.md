<!-- Generato da documentation/Wiki/manual/INSTALLATION.md; modificare la fonte, poi build-guide.py. -->
# Installazione, aggiornamento e distribuzione

Aggiornamento:2026-12-11. Versione descritta **1.2.0-beta.2**, pre-release; stabile1.2.0.
Il tag beta.1 rimane immutato. I comandi beta.2 richiedono pubblicazione del tag e
indicizzazione Packagist; non attivano automaticamente moduli o migration.
Usare Laravel/Illuminate con patch di sicurezza (Laravel>=13.46) e Guzzle>=7.17.4
se presente. Verificare il proprio lock; nessun aggiornamento HOST viene eseguito
da questa documentazione.

## Riepilogo post-migration e update — correzione mirata beta.2

IntegrationCommand **0.6.2**, InstallerService **0.8.3** e activation-worker
**0.1.1** usano nel riepilogo le istruzioni del piano ricalcolato dal processo
Laravel pulito dopo le migration. Le indicazioni iniziali su schema non pronto
restano corrette nell’anteprima; non vengono ripetute come rimedio finale se il
prerequisito è ora soddisfatto. Restano visibili i veri blocchi e i consensi HOST
ancora necessari, inclusi Gate, console, backup e lifecycle. Non è una soppressione
generale dei messaggi o una deduzione basata soltanto sulla parola configured.

Verifica isolata: baseline configured senza MyConfig, poi `myvue:update` con nuove
migration MyConfig/MyGroups/MyWiki. Dry-run senza scritture; senza consenso nessuna
applicazione; consenso ordinario pubblica ma non esegue migration (partial).
Con consenso migration distinto: tre file autorizzati eseguiti, rivalutazione,
checkpoint, ripresa configured, Doctor e Status exit 0. Migration HOST cache/jobs
rimaste Pending. Nessun database preesistente o applicativo reale modificato.

## Qualificazione del candidato beta.2

Installazione effettiva da ZIP locale in un Laravel temporaneo indipendente,
non tramite symlink al workspace. NEW ed EXISTING: dry-run, stato partial prima
dello schema, migration MyVue autorizzate nello stesso ciclo, rivalutazione e
configured/Doctor exit 0. Ripetizioni install/update senza variazioni ai sorgenti
monitorati; wrapper HOST personalizzato conservato. Errore SQLite controllato:
checkpoint partial conservato e ripresa positiva dopo la rimozione del solo guasto
sintetico. Migration e utenti di Tester/HOST pilota non coinvolti.
Le dipendenze erano già disponibili nelle versioni installate: non viene
certificato di nuovo il download automatico da Composer/NPM o un HOST arbitrario.

HostIntegrator **0.5.1** rimuove un frammento MyBusy finito per errore nel tokenizer
delle rotte PHP: il bootstrap NEW torna a pianificarsi con i controlli additivi
originari. DependencyCatalog **0.15.1**, DependencyManager **0.1.2** e
InstallerService **0.8.2** condividono la valutazione conservativa dei vincoli:
un pin numerico identico al requisito è compatibile anche per patch non zero
(esempio 3.35.1). I range complessi non dimostrati rimangono indeterminati;
nessun allentamento generale dei requisiti. StatusCommand **0.5.1** distingue il
backend Wiki JSON disponibile dal contratto storico dipendente dall’HOST.

LEGACY: import UI compatibile applicato, ripreso e ripristinato soltanto in fixture;
copia storica preservata, modifica funzionale non dimostrabile classificata UNKNOWN,
doppio Core rilevato come CORE_DUPLICATION_RISK. Non attestata una migrazione reale
né la compatibilità automatica del backend storico.

Development Mode: la collisione Symfony è corretta con `--release-version`;
aggiornare eventuali script della precedente sintassi. Leggere DEVELOPMENT_MODE
per protocollo, consensi e limiti. Questo candidato locale non è una release approvata.

## Requisiti e confini

PHP `^8.3`, applicazione Laravel `^13.0`; discovery del provider
`MyVueFramework\MyVueFrameworkServiceProvider`. Il requisito Composer minimo è
`illuminate/support:^13.0`; questo non dichiara supporto a un’applicazione PHP
standalone senza Laravel. Illuminate opzionali sono risolti per i moduli selezionati.
La matrice frontend e Node è nel README e in `config/myvue-dependencies.php`, unica
fonte dei requisiti installer. Nessuna installazione NPM del framework separata.

Tutti i moduli sono opt-in. Non vengono imposti User, database utenti, autenticazione,
credenziali, rotte o layout dell’applicazione. Composer installa il pacchetto;
l’installer configura solo gli interventi del piano autorizzato.

## Avvio e scenari

```bash
clear
composer require myvue/framework:1.2.0-beta.2
php artisan myvue:install --dry-run
```

Revisionare il piano prima di applicarlo. `--scenario=auto` rileva NEW solo quando
sufficientemente riconoscibile, altrimenti privilegia EXISTING. Per una nuova app:

```bash
clear
php artisan myvue:install --scenario=new --modules=auth,session,layout,theme --frontend=yes --migrations --no-build --dry-run
php artisan myvue:install --scenario=new --modules=auth,session,layout,theme --frontend=yes --migrations --no-build
```

NEW può predisporre l’area dedicata `/myvue` con entry Vue/Inertia, Blade e wrapper
MyLogin/MyLayout/MyConfig. Autenticazione Laravel e Gate restano da configurare
secondo le policy dell’applicazione; nessun account privilegiato viene creato.

Per un’applicazione già funzionante, mantenere il bootstrap HOST:

```bash
clear
php artisan myvue:install --scenario=existing --bootstrap=no --modules=config,theme --frontend=yes --migrations --no-build --dry-run
php artisan myvue:install --scenario=existing --bootstrap=no --modules=config,theme --frontend=yes --migrations --no-build
```

Con `--bootstrap=no` l’HOST integra le API pubbliche nei propri entry/layout/Blade.
Gli avvisi su `@myvueTheme` o MyTheme.init sono attesi se il bootstrap non è ancora
predisposto. Per aggiungere l’area dedicata usare successivamente `--bootstrap=yes`,
sempre dopo dry-run; non sostituisce auth, layout o rotte HOST preesistenti.
L’area riservata usa middleware auth anche con MyAuth Package disattivato.

LEGACY è integrato in install/update: rapporto in sola lettura per default, lotto B
solo con `--legacy-apply` e gruppi idonei. Nessun recupero di sorgenti privati dal
pacchetto. [Opzioni, checkpoint e ripristino LEGACY](LEGACY_INSTALLER_API.md).

## Consensi, dipendenze e migration

| Opzione | Effetto |
| --- | --- |
| `--dry-run` | Prevale sempre; nessuna scrittura, backup, installazione, migration o build |
| `--yes` | Approva il piano ordinario; non autorizza aggiornamenti incompatibili, migration o build |
| `--no-interaction` | Senza `--yes` non applica il piano |
| `--no-deps` | Non esegue Composer/NPM; i moduli con requisiti mancanti restano bloccati |
| `--update-deps` | Consenso distinto agli aggiornamenti mirati dei requisiti HOST incompatibili |
| `--migrations` | Pubblica le migration dei moduli scelti, senza eseguirle |
| `--run-migrations` | Consenso distinto alle sole migration framework elencate dal piano |
| `--no-build` | Impedisce la build, prevalendo su `--build` |
| `--build` | Consenso distinto allo script di build HOST |
| `--vite=...`, `--css=...` | Percorsi relativi HOST quando il rilevamento non è sufficiente |

Le dipendenze autorizzate vengono installate miratamente, senza update globale.
Un framework sostituito durante Composer impone un nuovo processo PHP, evitando
l’uso di classi già caricate. Se autorizzate nello stesso ciclo, le migration sono
seguite da nuova verifica Laravel in processo separato, ricalcolo transitivo e
attivazione dei moduli utilizzabili. Un guasto mantiene checkpoint e stato partial.
Non vengono eseguite implicitamente migration HOST come cache/jobs.

Per la sola pubblicazione manuale MyConfig:

```bash
clear
php artisan vendor:publish --tag=myvue-framework-config-migrations
```

Revisionare il file pubblicato e il database di destinazione. Eseguire esclusivamente
la migration autorizzata, indicando **il percorso effettivamente pubblicato**:

```bash
clear
php artisan migrate --path=database/migrations/2026_12_04_000001_create_myvue_config_tables.php
php artisan myvue:install --no-build --dry-run
php artisan myvue:install --no-build
```

Non usare `migrate:fresh`, reset o rollback per riprendere l’installer.
Il piano MyConfig bloccato per schema assente blocca anche MyTheme, oltre alle
altre cause (per esempio dipendenze NPM mancanti). Non confondere pubblicazione,
selezione, attivazione e utilizzabilità.

## MyConfig, MyTheme e responsabilità HOST

MyConfig richiede schema pronto e consenso HOST `config.console_writes` per la
console. Le abilità configurate `view/manage/export/import` devono essere Gate
esplicitamente definiti dall’HOST. Senza autorizzazione l’amministrazione è negata.
Nessun ruolo o database utenti universale è introdotto.

Il wrapper amministrativo passa endpoint e client HTTP alle API di MyConfig.vue;
non replica catalogo, validazione o revisioni. Le scritture passano tutte da
MyConfigService con revisione attesa, transazioni e controllo dei conflitti.

```bash
clear
php artisan myvue:config --list
php artisan myvue:config --customize
```

Attivazioni di cataloghi aggiornati, import/export e mutazioni dirette sono descritte
in [CORE_API](CORE_API.md); verificare revisione e anteprima prima delle scritture.
Le impostazioni infrastrutturali, Gate e segreti non sono parametri pubblici.

MyTheme dipende da MyConfig. Importare `resources/css/mytheme.css`, usare
`@myvueTheme` prima di `@vite`, inizializzare MyTheme nel bootstrap frontend e
includere i sorgenti nei percorsi di scansione Tailwind. Esempi e contratti in
[THEME_API](THEME_API.md). Omettere una prop per ereditare la configurazione:
`false` esplicito è un valore valido e mantiene la propria precedenza.

## Stato, ripresa e aggiornamento

```bash
clear
php artisan myvue:status
php artisan myvue:doctor
php artisan myvue:update --dry-run
```

Status e doctor leggono lo stesso profilo; non riparano i file né attestano un
collaudo funzionale. In modalità partial ripetere install/update dopo aver risolto
il prerequisito. Un nuovo processo diagnostico controlla l’integrazione conclusiva.

Per una futura versione effettivamente pubblicata, prima aggiornare miratamente
`myvue/framework` con Composer alla versione desiderata, quindi in un nuovo processo:

```bash
clear
php artisan myvue:update --dry-run
php artisan myvue:update --no-build
```

`myvue:update` aggiorna l’integrazione, non sceglie una nuova versione del framework.
Gli hash identificano i file generati non personalizzati; backup prima delle
modifiche, sospensione dei file HOST cambiati o non riconosciuti. Non forzare
l’aggiornamento di wrapper personalizzati: confrontare e integrare manualmente.
Backup installer in `storage/app/myvue-framework/installer/backups`, da mantenere
privati e fuori dal web. Non sono un backup completo dell’applicativo/database.
Il ritorno a una vecchia release non annulla migration né configurazioni persistenti.

Development Mode: `myvue:dev`, `myvue:release`, `myvue:snapshot`, con piano Artisan e
runner PHP esterno separato, backup/CAS, journal e ripresa. Composer 2.9.x; cambi
solo in local/development/testing. [Protocollo completo](DEVELOPMENT_MODE.md).

## Pubblicazione per il maintainer

Il repository pubblico e Packagist esistono già. Preparare una distribuzione
selezionata dal Package, revisionare diff/inventario/checksum rispetto alla beta.1
ed eseguire le verifiche di installabilità. Usare il repository pubblico con la sua
cronologia esistente: mai inizializzarlo di nuovo o importarvi quella privata.

Commit, tag v1.2.0-beta.2, push e pubblicazione richiedono l’autorizzazione finale
del maintainer. Non spostare la beta.1 o riscrivere la cronologia. Creare la release
GitHub come pre-release; Packagist ricava la versione dal nuovo tag e va verificato
il riferimento al commit approvato. Non aggiungere version fissa a composer.json.
I comandi operativi e le note di rilascio devono riferirsi all’artefatto definitivo.


## Modulo MyGroups — Unreleased

Modulo `groups` nel catalogo esistente, dipendente da MyConfig; Inertia si seleziona
per l’interfaccia HOST. Nessuna attivazione prima di schema/UUID riservati/adapter
compatibili. Pubblicazione separata `myvue-groups-migrations`, wrapper
`myvue-groups-page`; nessuna prima assegnazione implicita o generazione sorgenti
nell’installer. Status/doctor verificano gruppi e segnalano bootstrap/enum pendenti.
Storage HOST custom esclude la migration Package e richiede predisposizione esplicita.
[Procedura completa e consensi](GROUPS_API.md#predisposizione-e-collaudo-manuale).
Non usare i nuovi comandi sul tag pubblico 1.2.0-beta.1, che rimane immutato.


## Infrastruttura amministrativa — aggiornamento 2026-12-06

MyUsers, bootstrap guidato e dashboard modulari MyAdmin/MyDeveloper sono implementati
inizialmente in Unreleased, **Da collaudare**. Contratti, migration separata,
configurazione HOST, procedure console, transizione LDAP e limiti in
[ADMINISTRATION_API.md](ADMINISTRATION_API.md). Nessun cambiamento alla beta pubblica
1.2.0-beta.1 o ad applicativi reali; target stabile 1.2.0. MyGroups rimane l’autorità
per le prerogative, MyConfig l’unico motore delle configurazioni.


### Coesistenza amministrativa LOCAL/LDAP — 2026-12-06

Decisione definitiva implementata: in LDAP sono ammessi anche ADMIN/DEVELOPER
LOCAL espliciti, compresi i bootstrap. Unico MyLogin con selezione backend trasparente e precedenza delle identità LOCAL,
nessun fallback automatico o associazione per email. Origini immutabili, funzioni
LOCAL per origine e revoca delle sessioni dopo perdita delle prerogative.
Migration incrementale auth_origin da pubblicare/eseguire con consenso distinto;
attivazione esplicita del nuovo catalogo MyConfig. API e procedura manuale in
[AUTH_MAIL_API.md](AUTH_MAIL_API.md). Nessuna nuova pubblicazione; nuovi flussi
Da collaudare su HOST reali. MyRoutes è implementato; restano i collaudi HOST dei flussi configurati.

## Centro Admin nativo e aggiornamento — 2026-12-07

Home.vue.stub 0.3.0 elimina i vecchi link manuali MyAdmin/MyDeveloper: MyLayout 1.8.0
mostra Admin automaticamente quando administration/groups/inertia sono attivi e
l’utente è autorizzato. showAdmin=true non viene forzato dal wrapper, quindi MyConfig
e props HOST esplicite conservano la precedenza. Nessuna voce Menus.js generata.
L’installer/update conserva il writer esistente: confronto hash, backup, CAS dei file
e conservazione delle personalizzazioni. Un Home modificato dall’HOST rimane protetto.

I nuovi parametri/deleghe richiedono attivazione del catalogo MyConfig aggiornato
con la revisione corrente, non una nuova migration per le prerogative. Pubblicazione
ed esecuzione delle migration MyGroups/ciclo account restano operazioni distinte
con consenso. Dopo schema e attivazione usare l’installer esistente con bootstrap=no
per un HOST già integrato; pubblicare il wrapper amministrativo se assente.
Se myvue-modules.php è personalizzato, il blocco del writer è intenzionale:
integrare esplicitamente solo i flag dei moduli con prerequisiti pronti, senza
falsificare gli hash o sovrascrivere configurazioni. Nessuna installazione di Fortify
è necessaria per l’autenticazione LOCAL semplice già operativa in Tester.

Per la preparazione amministrativa e i comandi consultare ADMINISTRATION_API.md. Password soltanto nell’input protetto di
myvue:setup accounts/credentials, mai negli script dell’installer.

## Identificativo MyAuth — 2026-12-07

Default auth.login_identifier=both; gli stub MyLogin non forzano più il placeholder
Email. I wrapper generati si aggiornano con il writer hash/backup esistente; wrapper
HOST personalizzati restano da integrare esplicitamente. LDAP/Fortify non vengono
attivati per aggiungere il supporto username al login LOCAL semplice.

La migration username si pubblica soltanto con myvue-users-username-migration e
richiede users.username_migration=true, backup e consenso separato. Non è inclusa
nelle migration automatiche dei moduli users; nessuna trasformazione delle tabelle
utenti EXISTING/LEGACY. Doctor distingue campo disponibile/indice univoco e supporto
email conservato in both su HOST senza username. API dettagliate in AUTH_MAIL_API.md.

## MyBusy — modulo frontend opt-in

Il catalogo riconosce busy (busy.enabled); nessuno schema o servizio backend
aggiuntivo. Se selezionato e utilizzabile, il template dell’area dedicata inizializza
MyBusy dopo createInertiaApp e gli concede esplicitamente il progress nativo.
HostIntegrator 0.3.0/stub entry 0.2.0 mantengono hash, backup e protezione HOST.
Non vengono riscritti bootstrap/client proprietari EXISTING o LEGACY. Il flag da
solo non può alterare un’entry personalizzata: integrazione manuale controllata
come in BUSY_API.md. Nessun comando installer eseguito per sviluppare il modulo.

## Bootstrap MyBusy anticipato — 2026-12-07

HostIntegrator 0.4.0 e stub host/app.js 0.3.0 registrano MyBusy con Axios/router
all’inizio del setup Vue quando busy è selezionato e consentito; collegano il
progress nativo soltanto dopo createInertiaApp. Nessuna attivazione implicita dei
moduli HOST. Il nuovo token BUSY_EARLY_INIT è risolto dal planner esistente.
Hash, backup, consenso all’aggiornamento e protezioni dei file personalizzati
rimangono invariati: nessuno stub è stato applicato agli applicativi durante questo
intervento. Ripetizione install/update e HOST personalizzati restano Da collaudare.

## MyTheme circoscritto — 2026-12-07

Le nuove configurazioni HOST generate impostano theme.target=document in NEW e
scoped in EXISTING. @myvueTheme legge questo valore e comunica il target al bootstrap
JS; nessun target forzato nei wrapper. Configurazioni preesistenti conservate: se la
chiave manca resta document per retrocompatibilità. Per LEGACY raccomandare scoped
con scelta esplicita HOST, senza riscrivere automaticamente il bootstrap. Hash, backup
e protezione dei file personalizzati restano invariati. Nuove chiavi MyConfig
theme.profile e theme.personal_enabled richiedono attivazione del catalogo mediante
il comando ufficiale con revisione/consenso, non migration. Nessuna attivazione
automatica effettuata. Contratti e procedura in THEME_API.md. Da collaudare installer.

## Wiki JSON — attivazione opzionale Unreleased

Il modulo `wiki` comprende il nuovo backend, distinto dal frontend storico
`wiki_frontend`. Richiede MyConfig e MyGroups utilizzabili. Nessuna nuova gestione
autenticazione imposta. Il Gate HOST `myvue.wiki.create` deve essere esplicito;
ADMIN/DEVELOPER non ottengono implicitamente accesso alle opere private.

Prima esaminare il piano dell’installer selezionando `wiki`, verificare backup,
DB, disco privato e dipendenze opzionali. Per un HOST esistente preservare il
bootstrap proprio; richiedere separatamente il wrapper dedicato se desiderato.
La migration pubblicabile è **solo**
`2026_12_07_000006_create_myvue_wiki_tables.php`, tag `myvue-wiki-migrations`.
Pubblicazione ed esecuzione sono operazioni diverse: non eseguire un migrate
generale per attivare Wiki. Esecuzione su DB esistente richiede consenso e backup.

Dopo lo schema, abilitare Wiki tramite il ciclo installer e attivare il catalogo
MyConfig aggiornato con il comando ufficiale: il catalogo opzionale entra soltanto
quando `wiki.enabled` è true. Status/Doctor rilevano schema/catalogo/dipendenze.
Il wrapper generato `MyVue/Wiki` usa il componente originale con
`contract="library-json-v1"` e l’endpoint fornito dal backend. URL predefinita:
`/myvue/wiki/manage`, autenticata. Home presenta il collegamento soltanto quando
il modulo e la rotta sono disponibili. Update conserva hash/backup e personalizzazioni.

Comandi non mutanti di consultazione, eseguibili nella radice HOST:

```bash
clear
php artisan myvue:wiki --guide-check
php artisan myvue:status
php artisan myvue:doctor
```

La guida distribuita `documentation/Wiki/guide.json` è leggibile senza DB tramite
un wrapper MyWiki con prop `guide`; non richiede migration/import. L’importazione
in biblioteca crea una copia personale indipendente previa conferma. Non
sovrascrive il bundle o le opere già presenti. API/limiti in WIKI_API.md.


## Preparazione del candidato beta successivo

La beta pubblica v1.2.0-beta.2 rimane immutata; 1.2.0-beta.2 è la pre-release qui descritta,
non una release già disponibile. Il catalogo comune resta l’unica autorità delle
dipendenze e delle migration. `ext-zip` è necessaria alla portabilità archivi Wiki,
non agli altri moduli; il relativo suggerimento Composer non installa estensioni.

Le verifiche tecniche isolate del writer coprono pianificazione senza scritture,
CREATE/UNCHANGED, aggiornamento gestito, backup privato verificato, file HOST
personalizzati, hash concorrenti, traversal e symlink. Non sostituiscono il
collaudo di un ciclo completo install/update o il recupero dopo un crash reale.
I riscontri manuali NEW/EXISTING precedenti conservano il proprio perimetro;
nuovi moduli, storage remoti, LEGACY reale e transizioni remote del Development
Mode restano verifiche esplicite. Non eseguire migration implicite né usare gli
ambienti applicativi esistenti come fixture.


## Generazione PDF opzionale

Modulo pdf_render separato da pdf/FPDI. Configurazione e istruzioni in [PDF_API.md](PDF_API.md); runtime/font/sandbox richiedono predisposizione HOST esplicita, nessuna installazione di sistema o migration automatica. Doctor/Status sono statici; myvue:pdf check --render verifica una generazione sintetica effettiva.


## PDF nella beta.2

PdfService0.2.1 richiede il lanciatore fidato: nessun percorso diretto o fallback.
Il modulo resta opzionale e disattivato per default; nessuna installazione di
Python/Bubblewrap/font o modifica OS viene eseguita da install/update/doctor.
Il deployment per-HOST è sperimentale e non applicato: [PDF_DEPLOYMENT](PDF_DEPLOYMENT.md).
