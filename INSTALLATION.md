# Installazione, aggiornamento e distribuzione

Aggiornamento: 2026-12-06. Prima beta **1.2.0-beta.1**, stabile **1.2.0**.
La beta è in preparazione: i comandi Composer per il tag funzioneranno solo dopo
pubblicazione e indicizzazione. Nessuno dei comandi modificanti sotto è stato
eseguito durante la preparazione alla distribuzione.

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
composer require myvue/framework:1.2.0-beta.1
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

## Preparazione e pubblicazione per il maintainer

**Le operazioni modificanti di questa sezione richiedono autorizzazione esplicita.**
Questa guida non la sostituisce. Pubblicare solo una baseline pulita selezionata dal
Package corrente; non fare push del repository/cronologia privati del workspace.
La copia candidata è un artefatto di revisione, non una seconda fonte di sviluppo.

Prima del primo push: nome/permessi GitHub e Packagist confermati, LICENSE MIT e
attribuzioni presenti, nessun segreto/DB/HOST/audit o sorgente storico privato,
archivio confrontato con il manifesto dei file approvati. Conservare separatamente
la cronologia privata, senza riscriverla o cancellarla. La prima esposizione
pubblica avviene già con il push di main, non soltanto con la release.

Dalla **copia candidata pulita**, solo dopo autorizzazione, sostituendo i segnaposto:

```bash
clear
cd /percorso/baseline-pubblica
composer --no-plugins --no-scripts validate --strict
git init -b main
git add -- .
git diff --cached --stat
git diff --cached --check
git status --short
```

Controllare l’indice e i file rispetto al manifesto approvato. Poi, con nome/email
Git già configurati dall’utente:

```bash
clear
git commit -m "Prepare MyVueFramework 1.2.0-beta.1 public baseline"
git log -1 --oneline
```

Creare su GitHub un repository pubblico vuoto con owner/nome confermati, senza
README/LICENSE aggiuntivi. Non collegare il remoto al repository privato:

```bash
clear
git remote add origin https://github.com/OWNER/REPOSITORY.git
git push -u origin main
```

Abilitare le segnalazioni riservate in GitHub Security, come da SECURITY.md.
Accedere a Packagist con l’account autorizzato al vendor e inviare l’URL HTTPS del
repository nella pagina [Submit](https://packagist.org/packages/submit).
Il nome `myvue/framework` non viene prenotato dalle verifiche preliminari.
Configurare l’aggiornamento automatico attraverso l’integrazione GitHub proposta
da Packagist, concedendo accesso soltanto al repository necessario; conservare
credenziali/token fuori da sorgenti e guide. La disponibilità dipende dai permessi
reali e va verificata al momento della registrazione.

Dopo il controllo del commit approvato, creare il tag immutabile:

```bash
clear
git tag -a v1.2.0-beta.1 -m "MyVueFramework 1.2.0-beta.1"
git push origin refs/tags/v1.2.0-beta.1
```

Su GitHub creare una release da quel tag, marcarla **pre-release** e utilizzare le
note candidate in CHANGELOG.md, senza promuoverla a stabile. Packagist ricava la
versione dal tag: non aggiungere `version` fisso a composer.json. Verificare che
1.2.0-beta.1 sia indicizzata e collegata al commit del tag prima di usare il comando
`composer require` sul primo applicativo reale autorizzato. Non è stato eseguito qui.

Aggiornamenti successivi: main e branch temporanei, revisione del diff, nuovo tag
beta anziché spostare quello pubblicato. Mai force-push o riscrittura della cronologia
privata. Documentare come riallineare il checkout di sviluppo ufficiale alla nuova
baseline pubblica prima dei futuri push: l’artefatto candidato non va usato come
seconda copia da modificare indipendentemente da Package.

Fonti operative: [Composer schema](https://getcomposer.org/doc/04-schema.md),
[Packagist](https://packagist.org/about), [creazione repository GitHub](https://docs.github.com/en/repositories/creating-and-managing-repositories/creating-a-new-repository).
