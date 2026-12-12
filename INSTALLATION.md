<!-- Generato da documentation/Wiki/manual/INSTALLATION.md; modificare la fonte, poi build-guide.py. -->
# Installazione, aggiornamento e distribuzione

Aggiornamento:2026-12-12. Versione descritta **1.2.0-beta.2**, pre-release; stabile1.2.0.
Il tag beta.1 rimane immutato. I comandi beta.2 richiedono pubblicazione del tag e
indicizzazione Packagist; non attivano automaticamente moduli o migration.
Usare Laravel/Illuminate con patch di sicurezza (Laravel>=13.46) e Guzzle>=7.17.4
se presente. Verificare il proprio lock; nessun aggiornamento HOST viene eseguito
da questa documentazione.


## Guida NEW unificata — InstallCommand 0.8.0

Dopo Composer, eseguire un solo comando nel terminale dell'applicazione Laravel:

```bash
php artisan myvue:install
```

Scegliere **2. Nuovo applicativo Laravel (guida completa)** esclusivamente per
un Laravel nuovo; la scelta predefinita resta EXISTING. `myvue:install --scenario=new`
senza altre opzioni di piano avvia direttamente la guida NEW. La guida richiede
un terminale TTY, PHP/Laravel compatibili, Composer, Node e NPM disponibili.
L'installer verifica poi i requisiti specifici dei moduli, compresa l'estensione
LDAP quando selezionata. Non installa pacchetti di sistema.

La sequenza riusa le procedure esistenti, in processi PHP distinti: preparazione
con salvataggio del profilo; piano dei moduli e dipendenze; pubblicazione ed
esecuzione delle sole migration framework con consensi separati; attivazione;
preferenze MyConfig; creazione esplicita degli account LOCAL iniziali; eventuale
transizione LDAP/HYBRID; build frontend opzionale; diagnosi finale. La build
riusa ProcessRunner e lo script HOST `npm --ignore-scripts run build`, senza
pre/post-script automatici. Nessun dato sensibile viene passato negli argomenti
o conservato negli output dei processi. La configurazione privata di LDAP e
SMTP rimane responsabilità dell'HOST.

La guida non equivale a un'unica transazione. Una rinuncia a profilo, piano,
preferenze o account termina il coordinamento con codice 130 e conserva le
operazioni precedentemente confermate. La rinuncia alla transizione LDAP/HYBRID
mantiene LOCAL; la build può essere rinviata. Un errore non avvia fasi di scrittura
successive. In caso di errore di build viene comunque eseguita la diagnosi finale
in sola lettura. Il checkpoint `configured` continua a descrivere il piano dei
moduli, non certifica creazione account, build o collaudo HTTP.

Per riprendere, rilanciare `myvue:install` e selezionare **Riprendi la guida completa**
se il checkpoint NEW con profilo è già presente. Un piano parziale viene ripreso
con le selezioni salvate e i consensi ordinari; un piano già `configured` e coerente
viene verificato da Doctor senza reinstallare dipendenze o ripetere migration.
Le preferenze già coincidenti non sono riscritte; quelle divergenti richiedono
una conferma esplicita. Il bootstrap account già eseguito non viene ripetuto e
non cambia credenziali o appartenenze. Non riattivare automaticamente una modalità
LDAP/HYBRID dopo un bootstrap precedente: usare MyConfig se necessario. Un profilo
storico senza selezione o un checkpoint incompatibile richiedono il comando
esplicito. Non vengono dedotti moduli mancanti.

`--dry-run`, i comandi con opzioni di piano esplicite, l'automazione non
interattiva, EXISTING, LEGACY e `myvue:update` mantengono il proprio flusso.
La simulazione resta quella del piano ordinario, non esegue il wizard NEW.
Le azioni dirette `myvue:setup prepare/configure/accounts` rimangono disponibili.
L'opzione interna `--installer-stage` distingue il rifiuto di un consenso dal
successo; non autorizza alcuna operazione. Nessun nuovo motore o storage.

Collaudo manuale utente del 2026-12-11: FinalTest, Laravel 13.46.0 e SQLite,
11 moduli selezionati (nessun opzionale), HYBRID, cinque migration, preferenze,
account LOCAL con username, build e accesso web riusciti con un solo comando
Artisan. Il Doctor finale originario ha restituito 1 per la directory LDAP
non ancora configurata. Il login LDAP reale non è stato collaudato.

InstallCommand 0.8.1 separa l'esito della guida NEW dalla disponibilità della
directory esterna. Doctor ordinario conserva i controlli rigorosi e restituisce
1 se LDAP non è pronto in una modalità che lo richiede. Per la sola verifica
installazione è disponibile `php artisan myvue:doctor --installation-check`:
0 senza ERROR/PENDING, 1 per errori bloccanti, 3 se l'unico impedimento è la
configurazione LDAP mancante in HYBRID (`PENDING`). La presenza di altri ERROR
prevale sempre. Un endpoint LDAP dichiarato senza TLS valido, un resolver
non funzionante, un timeout non ammesso, un modulo/estensione mancante e
LDAP esclusivo non pronto restano bloccanti. Nessun controllo di autenticazione
viene disabilitato. La guida NEW e la sua ripresa accettano 3 come esito
non bloccante del controllo, segnalano esplicitamente che LDAP non è pronto e
rimandano a Doctor ordinario. La guida restituisce 0 se gli altri passi sono
riusciti; la build rinviata resta segnalata. Nessun nuovo stato persistente,
nessuna prova di connessione LDAP, nessuna scrittura di credenziali.
I nuovi rami diagnostici restano da collaudare sull'HOST; l'esito non certifica
l'accesso reale né la prontezza alla produzione.


## Campi validati e annullamento dei wizard

Gli errori di inserimento ripropongono il campo interessato conservando gli altri
dati validi. Password non conformi o conferme differenti richiedono il reinserimento
della password; gli identificativi degli account iniziali vengono verificati prima
della scrittura. Le validazioni finali e le transazioni rimangono obbligatorie,
anche per collisioni concorrenti: la prevalidazione non riserva un’identità.

Digitare `:annulla` in un campo o in una conferma, selezionare **Annulla procedura**
nei menu oppure interrompere con Ctrl+C. `:annulla` è riservato anche nei campi
password; il codice di uscita dell’annullamento gestito è 130. Le operazioni già
confermate restano conservate: annullare non è un rollback delle fasi precedenti.
MyConfig mantiene inoltre `/annulla` per rinunciare al solo valore corrente.
Errori di storage, mapping LDAP o autorizzazione non sono errori della password
e non provocano retry automatici delle scritture o tentativi con altri provider.

Gli adapter MyUsers personalizzati che partecipano al wizard di creazione devono
esporre il metodo opzionale `validateDraft(array $data): array`, readonly, che
valida un insieme parziale di campi, restituisce i valori normalizzati e usa
`ValidationException` con chiavi di campo per gli errori correggibili. Il contratto
`UserAdministration` resta invariato; il wizard non può presumere la validità dei
campi di un adapter privo di questa integrazione. L’adapter Eloquent riutilizza le
stesse regole della creazione, comprese unicità e collisioni username/email.
I segreti restano soltanto in memoria; le regole Laravel `Password::defaults()`
restano la policy ordinaria anche per gli account iniziali. La sola eccezione
temporanea di sviluppo è descritta di seguito.

## Default e password degli account iniziali

I campi validati mostrano il default tra parentesi quadre; Invio lo acquisisce
sottoponendolo alle stesse verifiche di un valore digitato. `myvue:setup accounts`
propone nome e username `admin` / `developer` ed email `admin@local.it` /
`developer@local.it`. Le password non hanno default e restano nascoste.

La configurazione HOST `myvue-framework.administration.bootstrap_passwords`
contiene `min_length` (default `null`: conserva `Password::defaults()` Laravel;
se intero positivo aggiunge il minimo specificato alla policy ordinaria) e
`development_min_length` (default `4`). Non si applica ai normali utenti,
al reset password o alla registrazione Fortify e non cambia le regole globali.

Solo il bootstrap console autorizzato dell’adapter Eloquent standard in ambienti
Laravel `local` o `development` può accettare una password temporanea che non
soddisfa la policy ordinaria, purché rispetti il minimo di sviluppo e l’utente
confermi esplicitamente, per ciascuna password:

```text
ATTENZIONE: la password inserita è poco sicura.

Utilizzare comunque questa password temporanea? [s/N]:
```

Con NO si ripete la password conservando i campi validi. La conferma della
password rimane obbligatoria; se diversa, si ripetono password e conferma.
In produzione o ambienti non riconosciuti la deroga è rifiutata anche dal controllo
finale: le regole Laravel e il minimo ordinario configurato restano obbligatori.
La stessa configurazione viene verificata nella transazione di creazione;
hashing e assegnazioni di gruppo sono invariati, senza segreti nello storage
operativo del wizard. Sostituire le password temporanee prima dell’uso reale.
Gli adapter HOST personalizzati conservano le proprie regole e non ricevono
implicitamente la deroga Eloquent.

## Conferme interattive dei comandi Artisan

Il centro `myvue:setup` e il configuratore `myvue:config --customize` condividono
menu numerati e presentazione del trait ConfirmsInItalian 0.3.1. In questi menu
`0` torna indietro/esce; la risposta non valida viene riproposta senza perdita
dei dati. Le altre procedure conservano il parser, i default e le conferme già
previsti. I comandi da copiare possono superare la larghezza del terminale per
rimanere eseguibili integri. Il centro non avvia automaticamente installazioni,
non acquisisce password nei parametri CLI e non modifica i profili esistenti.

Le domande SI/NO di tutti i comandi MyVueFramework, compreso `myvue:setup`,
usano `[S/n]` quando il default è SI e `[s/N]` quando è NO. Invio adotta il
valore predefinito originale. Sono accettati `s`, `si`, `sì`, `n`, `no`, anche
in maiuscolo e con spazi esterni; `y` e `yes` restano compatibili. Una risposta
non valida mostra «Risposta non valida. Digitare S oppure N.» e ripropone la
domanda. Nessun cambiamento ai consensi, alle opzioni o alla non interattività.
La presentazione dedicata di `myvue:install` è conservata. Gli sviluppatori
riutilizzano il trait `MyVueFramework\Console\Concerns\ConfirmsInItalian`;
il parsing e il retry Symfony sono unici, anche per prompt formattati.

## Presentazione guidata myvue:install — InstallCommand 0.6.0

Interfaccia successiva alla beta.2 pubblicata, **Da collaudare**. IntegrationCommand
**0.6.4** espone soltanto agganci di presentazione; InstallCommand **0.6.0** compone
intestazione, **1. VERIFICA DEI REQUISITI**, **2. MODULI SELEZIONATI**,
**3. DIPENDENZE SOFTWARE**, **4. DATABASE** e **RIEPILOGO DELL'INSTALLAZIONE**.
myvue:update conserva presentazione e comportamento precedenti; anche LEGACY,
compreso il rapporto JSON, mantiene il proprio formato.

Prima dell’intestazione sono raccolte le sole scelte mancanti necessarie a definire
scenario e moduli, riutilizzando le domande esistenti: anche area dedicata e frontend
concorrono a determinare l’inclusione di MyInertia. Le risposte esplicite tramite CLI
non sono richieste nuovamente. Nel solo install la domanda di pubblicazione è
collocata nella sezione Database, dopo l’illustrazione delle dipendenze e il loro
consenso distinto. Il piano operativo, i default e gli effetti dei consensi restano
invariati; non vengono dedotte autorizzazioni dalla presentazione.

Il riepilogo distingue richieste/attivazioni conservate e moduli aggiunti dalla
risoluzione corrente. I conteggi software si riferiscono ai requisiti diretti
interessati dagli argv effettivamente pianificati, non a una previsione delle
future dipendenze transitive: nuove dichiarazioni, dipendenze già dichiarate non
installate e aggiornamenti autorizzati sono separati. --no-deps e l’assenza di
operazioni Composer eseguibili non sono rappresentati come installazioni previste.
Le incompatibilità sono mostrate prima della domanda di aggiornamento; le semplici
dipendenze da installare non sono errori. Le estensioni PHP soddisfatte sono
raggruppate; quelle mancanti restano distinguibili.

La pubblicazione mantiene default NO, file protetti e consensi conservati.
La domanda ordinaria è «Pubblicare le migration?»; con --dry-run è «Includere la
pubblicazione delle migration nel piano simulato?». Nessuna domanda senza file
pubblicabili. L’esecuzione resta separata: mostra moduli interessati, effetto sul
database, necessità del backup e possibilità di rinvio. Nel dry-run entrambe le
risposte definiscono soltanto il piano simulato, senza scritture.

Output ordinario entro 80 colonne, ridotto alla larghezza disponibile e senza
tabelle tecniche estese. Colori semantici: ciano titoli/domande, verde verifiche e
operazioni completate, giallo attenzione e passi da completare, rosso errori reali;
--no-ansi resta leggibile. I dettagli sono disponibili con la verbosity nativa:

- **-v**: dipendenze, versioni richieste/installate/dichiarate e interventi previsti.
- **-vv**: anche file, percorsi, motivazioni e argv dei gestori.
- **-vvv**: anche tabelle e output tecnico dei processi già disponibili.

La verbosity non autorizza operazioni aggiuntive. Nell’esecuzione reale il riepilogo
iniziale precede il consenso finale; l’esito conclusivo distingue interventi
riusciti, invariati, bloccati, processi falliti e passi non eseguiti. Solo lo stato
configured consente «INSTALLAZIONE COMPLETATA»; non equivale a collaudo funzionale.
Nessun frontend, HOST, database, manifest o lock viene modificato da questo intervento.

Collaudo manuale dalla radice dell’applicativo di sviluppo Autorimessa che utilizza
questi sorgenti aggiornati (il tag beta.2 già pubblicato non contiene la modifica):

```bash
clear
php artisan myvue:install --scenario=existing --bootstrap=yes --modules=inertia,theme,layout,heroicons --frontend=yes --no-build --dry-run
```

Non eseguire un’installazione effettiva per provare la sola presentazione. Aggiungere
-v, -vv o -vvv per confrontare i livelli, oppure --no-ansi per verificare la versione
senza colori. Se le migration sono già presenti, la domanda sarà correttamente
omessa. Non cancellare file o modificare database per forzarne la comparsa.
Il collaudo funzionale è riservato all’utente; sono stati eseguiti soltanto controlli
sintattici e revisione statica dei due comandi autorizzati.

## Pubblicazione migration: domanda guidata — IntegrationCommand 0.6.3

La presentazione di myvue:install/myvue:update usa un’anteprima in sola lettura del
pianificatore esistente con pubblicazione proposta. Mostra soltanto migration dei
moduli effettivi del piano (incluse dipendenze/attivazioni conservate), descrizione
dal catalogo e stato dei file: mancanti, identici già pubblicati o protetti/da verificare.
Questa lettura dei file non certifica l’esecuzione o lo stato delle tabelle.

Se ci sono file mancanti, spiega SÌ/NO, rinvio tramite --migrations, conseguenze e
scelta consigliata per NEW/EXISTING; la risposta predefinita resta NO. SÌ include
la pubblicazione nel piano ordinario, ancora soggetto al consenso finale: non crea
tabelle. L’esecuzione richiede sempre il distinto consenso già previsto e il backup DB.
I file HOST differenti non sono sovrascritti. Nessuna migration/dependency è cambiata.
Se l’anteprima non è verificabile viene segnalato il limite, senza cambiare la scelta
preesistente né sopprimere i controlli del piano ordinario.

Nessuna domanda se tutti i file sono già identici, se nessun modulo del piano ha
migration da pubblicare o se restano soltanto file protetti: viene spiegato lo stato
e l’eventuale intervento manuale. Un’opzione esplicita o il consenso di pubblicazione
conservato restano efficaci senza chiedere nuovamente; nessun consenso è dedotto dal
semplice messaggio informativo. Gli adapter gruppi senza migration proprie rispettano
il catalogo effettivo, non una lista di moduli duplicata nell’interfaccia.

In myvue:update, con --dry-run il banner iniziale precede le domande ordinarie.
In myvue:install l’intestazione guidata segue le scelte preliminari: in entrambi i
casi nessun file modificato, dipendenza installata, migration/build eseguita o database modificato. La domanda
distingue il piano simulato; anche le risposte alle domande successive non eseguono
operazioni. Il ramo LEGACY e il relativo formato JSON restano invariati.

Collaudo manuale nel solo ambiente di sviluppo che usa il Package corrente:

```bash
clear
php artisan myvue:install --scenario=existing --bootstrap=no --frontend=no --modules=config --no-deps --no-build --dry-run
```

Se i file sono già pubblicati sarà mostrato il caso già soddisfatto, non una nuova
domanda. Per il caso SÌ/NO usare un HOST di collaudo con migration mancanti; non
cancellare migration esistenti per forzarlo. La correzione è successiva alla beta.2:
nessun aggiornamento automatico degli HOST o modifica al tag pubblicato.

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

NEW può predisporre l'area dedicata `/myvue` con entry Vue/Inertia e root view
Blade `myvue.blade.php`. Con MyLayout e MyAuth selezionati, il nuovo standard
HOST (HostIntegrator 0.8.0) genera:

```text
resources/js/
├── Layout/
│   ├── AppLayout.vue
│   ├── appLayout.config.js
│   ├── GuestLayout.vue
│   └── guestLayout.config.js
├── Pages/
│   ├── Hello/Hello.vue
│   └── MyVue/...
└── myvue.js
```

La rotta GET `/` standard Laravel NEW diventa `myvue.host.hello`, pubblica,
renderizzata da Inertia come `Hello/Hello` con GuestLayout. Nome HOST, versioni
reali Laravel/Vue/Composer e target framework, crediti MIT, GitHub e documentazione
sono mostrati nel contenuto. Hello e login condividono la navbar MyLayout:
Accedi sulla homepage, Torna alla Home sul login, Area riservata sulla homepage
con sessione attiva. MyTheme governa anche la parte pubblica. **Serve la build
frontend oppure Vite attivo**, anche per `/`. La root view Blade Inertia resta
indispensabile; non è una pagina di benvenuto autonoma.

AppLayout riusa MyLayout/MyMenu/MyGroups/MyInertia/MyConfig: la voce Admin è
nativa e autorizzata, non presente nel JSON HOST. Le pagine generate Home,
Config, Administration e Wiki adottano il layout persistente AppLayout;
Login e Hello dichiarano GuestLayout. MyAuth gestito condivide un wrapper:
login, registrazione, recupero e challenge 2FA usano GuestLayout; verifica
email, conferma password e sicurezza account usano AppLayout. Nessun layout
completo o contenitore globale duplicato nelle pagine generate. Per le nuove
pagine HOST dichiarare `defineOptions({ layout: AppLayout })` (o GuestLayout);
non imponiamo un default del resolver a pagine personalizzate già esistenti.

I due `.config.js` esportano oggetti compatibili JSON: proprietà MyLayout,
menu, sidebar e menu utente; GuestLayout contiene anche le azioni pubbliche.
Impostazioni dinamiche (tema, timer, `layout.show_admin`) sono ereditate da
MyConfig salvo opt-out pubblico. Il menu usa le regole MyMenu (`AUTH`,
`ADMIN`, `DEVELOPER`, `GROUP_ANY` ecc.); queste non sostituiscono middleware
Laravel e Gate. Il campo HOST `optional: true` sulle voci principali omette
una rotta opzionale non registrata. MySession usa il contesto MyInertia se
presente e la rotta di stato configurata anche quando la prop opzionale non
è stata richiesta. Nessun provider opzionale viene caricato solo per il layout.

La rotta `/myvue` conserva la protezione auth. L'anteprima elenca tutti i file
HOST, con backup e hash. In NEW si può aggiornare il precedente redirect verso
`/myvue` o la homepage Blade della patch 06 solo quando forma esatta e hash del
checkpoint NEW coincidono. Le rotte personalizzate restano intatte; la scelta
EXISTING/LEGACY non introduce lo standard in un HOST che non lo possiede già.
I quattro file di layout e i wrapper personalizzati vengono conservati secondo
le regole esistenti del writer. Nessuna assegnazione implicita di layout a
pagine HOST personalizzate. `myvue::welcome` resta solo per compatibilità con
HOST precedenti non migrati o installazioni minime senza MyLayout; non è
più il benvenuto di un NEW completo. Se la homepage HOST non è Inertia,
GuestLayout usa il link nativo di ritorno. Nessuna modifica ai redirect di
login/logout, policy, account o migration.

Collaudo: applicare il piano NEW con `--bootstrap=yes --frontend=yes --no-deps
--no-build` dopo il dry-run, compilare gli asset HOST e verificare `/`, link
Accedi/ritorno, login LOCAL, navigazione AppLayout e accesso Admin per le sole
identità autorizzate. Verificare anche logout, timer, schermi mobili e assenza
di layout duplicati. Da collaudare in Laravel e browser.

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

Se MyGroups e MyAuth Managed sono selezionati insieme, l'installer sospende una
nuova attivazione Managed finché Groups non soddisfa i prerequisiti. L'uso di
Managed senza Groups resta possibile. Per recuperare un'installazione incrementale
con Managed già attivo, il planner verifica la base Eloquent nativa registrata
prima dei decoratori, la corrispondenza delle definizioni runtime, il modello
condiviso, l'assenza di collisioni e la configurazione non in cache. Il successivo
bootstrap registra Groups prima di Managed e applica le normali guardie. La
verifica di Doctor resta riferita alla protezione effettiva, non a quella prevista.
Provider personalizzati o prove non verificabili richiedono l'integrazione HOST
esplicita; non forzare flag o `protected_writes_integrated`. Nessuna modifica
a password, database o configurazione HOST per questa correzione del planner.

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

Nel NEW nativo con MyUsers selezionato e senza una configurazione PHP HOST già
pubblicata, il piano include la migration username originale e abilita
`users.username_migration` nella sola configurazione iniziale generata. Il mapping
nativo usa `App\Models\User`, tabella `users`, connessione predefinita e colonne
distinte `username`/`email`. La pubblicazione e l'esecuzione rimangono due consensi
separati; il wizard account usa lo username realmente disponibile, senza backfill.
Un HOST già configurato (anche se originariamente NEW) non viene convertito
implicitamente: se lo username è assente, adottare la procedura esplicita con
`myvue-users-username-migration`, `users.username_migration=true` e backup.
EXISTING/LEGACY non includono questa migration nel piano ordinario. Doctor
distingue campo/indice univoco e supporto email in both. API in AUTH_MAIL_API.md.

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
