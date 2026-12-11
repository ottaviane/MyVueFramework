<!-- Generato da documentation/Wiki/manual/LEGACY_INSTALLER_API.md; modificare la fonte, poi build-guide.py. -->
# LEGACY — analisi e migrazione operativa

Aggiornamento: 2026-12-06. Prima beta **1.2.0-beta.1**, stabile **1.2.0**.
Lotti A/B implementati; conversioni backend non dimostrate compatibili **manuali**.
Applicativi senza MyFramework storico appartengono allo scenario EXISTING.
Isolamento grafico MyTheme rinviato.

## Flusso e comandi

Install/update condividono il medesimo flusso LEGACY e i servizi installer esistenti.
Senza --legacy-apply si produce solo un piano; --yes da solo non abilita riscritture.
--dry-run prevale sempre, anche su apply/resume/restore. Non vengono creati journal,
backup o lock nell’anteprima. Le interrogazioni dei prerequisiti possono usare --version,
mai avviare installazioni. L’applicazione beta è ammessa solo in local/testing/development.

Dalla directory della copia HOST autorizzata, con Package già disponibile:

```sh
clear
php artisan myvue:install --scenario=legacy --dry-run
```

Il piano mostra gruppi idonei/manuali, diff dei soli import, preparazione frontend e
requisiti. Senza selezione esplicita propone tutti i gruppi idonei; un gruppo manuale
non viene convertito forzatamente. Usare gli ID stabili G-… stampati dal piano:

```sh
clear
php artisan myvue:install --scenario=legacy --legacy-group=G-ID_DAL_PIANO --legacy-apply --yes --no-build
```

--legacy-apply è il consenso distinto alla conversione; --yes oppure la conferma
interattiva autorizza il piano ordinario concreto. Per JSON modificante occorre --yes,
preceduto dalla revisione del dry-run. Nessun adapter universale o wrapper HOST creato.

| Opzione | Comportamento |
| --- | --- |
| --legacy-root=DIR | Radici relative ripetibili, aggiunte al rilevamento automatico |
| --legacy-alias=ALIAS=DIR | Mapping di analisi ripetibile, incluso @=resources/js |
| --legacy-format=text/json | Rapporto su stdout, nessun file rapporto automatico |
| --legacy-group=ID | Selezione progressiva di gruppi coerenti, ripetibile |
| --legacy-apply | Abilita il lotto B, solo dopo consenso al piano |
| --legacy-resume=RUN | Riprende checkpoint preparati, senza sovrascrivere lavori HOST |
| --legacy-restore=RUN | Ripristino esplicito dei sorgenti dal backup, protetto da hash |
| --no-deps | Non avvia Composer/NPM; import sospesi se requisiti mancanti |
| --update-deps | Consenso distinto per i soli aggiornamenti mirati gestiti dall’engine comune |
| --no-build / --build | Nessuna build salvo consenso esplicito; no-build prevale |
| --migrations / --run-migrations | Non eseguite nel flusso LEGACY: backend/schema rimangono manuali |

Apply/resume/restore sono mutuamente esclusivi. --legacy-* richiede scenario legacy.
Exit 0: analisi senza blocchi oppure operazione selezionata completata/unchanged/restored;
non certifica tutto l’HOST. Exit 1: blocchi, prerequisiti mancanti o esecuzione partial;
exit 2: input non valido. migration_state distingue configured da partial per i
riferimenti storici ancora osservati; un run completed può lasciare gruppi manuali.

## Riconoscimento e criteri di conversione

Ambito: resources, app, routes, config, bootstrap, database/migrations e configurazioni
Vite note. Nessun .env, database o file runtime; niente esecuzione dei sorgenti HOST.
Symlink di destinazione e uscita dalle radici sono rifiutati. Limiti di analisi:
10000 sorgenti, 256 KiB/file, 8 MiB complessivi, 20000 token JS/file; configurazioni
Vite di radice fino a 1 MiB. Esclusioni/costrutti dinamici sono segnalati.

Rilevamento MyFramework per nome/versione e radici candidate rinominate con almeno
due firme coerenti. Header, percorso e candidati delle firme restano distinti;
versioni miste supportate. L’indice distribuito 0.1.0 contiene 107 firme e soli nomi
pubblici di contratto, senza sorgenti privati, valori o identificativi delle raccolte.

JSONC supportato per tsconfig/jsconfig: commenti e virgole finali, stringhe/URL
preservati, nessuna valutazione di JavaScript. Alias @ riconosciuto nei mapping e
accettato anche manualmente. Configurazioni extends/dinamiche non risolte restano manuali.
Commenti, esempi e testo template non diventano import. Si tratta di analisi statica,
non di prova dell’uso runtime: un glob indica candidati caricabili, non pagine visitate.

| Classificazione | Significato operativo |
| --- | --- |
| COMPATIBLE | Firma nota, target presente, nomi letterali export/props/emits/slot verificati. Idoneità statica; comportamento/default/callback da collaudare nella beta |
| ADAPTER_REQUIRED | Differenze di contratto rilevate: conversione manuale, nessun adapter generato |
| CUSTOMIZED | Variante accertata rispetto a una firma; token script uguali non dimostrano equivalenza markup/stili o antenato. Non sovrascritta |
| UNKNOWN | Base/contratto incompleti: esclusa dalla conversione automatica |
| HOST_DEPENDENT | Auth/Session/Data/Layout/Wiki e integrazioni PHP da verificare; non convertiti automaticamente |
| UNAVAILABLE | Nessuna implementazione Package disponibile per la base riconosciuta |
| UNUSED | Nessun riferimento statico solo nell’ambito analizzato e senza lacune di copertura; non inutilizzo globale |
| MIGRATED | Riferimento all’alias Package riconosciuto, non attestazione del bundle o dell’intera applicazione |
| BLOCKED | Conflitto/requisito/rischio di singleton: nessuna forzatura mediante --yes |

Il lotto B seleziona solo gruppi interamente COMPATIBLE e import HOST letterali.
Conserva i sorgenti storici e tutti i byte HOST tranne gli intervalli dei token approvati.
Glob e conversioni ambigue restano manuali. ID gruppo derivati dai membri, non dalla
posizione nella lista; un gruppo già completato non seleziona accidentalmente un altro.

Prima di scrivere simula il risultato in memoria e percorre le dipendenze del target
Package. Impedisce l’introduzione di nuove famiglie di singleton mentre restano
riferimenti storici alle stesse famiglie (Core, Alert/Modal/DocumentViewer compresi).
Richiede quindi una selezione coerente, oppure l’adattamento manuale dei gruppi HOST.
I riferimenti non risolti raggiungibili bloccano la conversione; una copia storica non
referenziata non impone di migrare tutto l’archivio. Nessun singleton viene avviato dall’analisi.

## Preparazione, protezioni e recupero

La preparazione alias/helper Vite, scansione CSS e dipendenze riusa planFrontend e
DependencyManager. La chiusura degli import del target rileva anche requisiti NPM
transitivi/opzionali dal catalogo condiviso, senza attivare i relativi moduli backend. Conserva entry, plugin, script, alias e personalizzazioni HOST;
non crea /myvue, non modifica User/auth/backend, non attiva flag o migration.
I gruppi non riconosciuti rimangono manuali. Gli aggiornamenti incompatibili dello
stack HOST non vengono aggirati. Il collaudo grafico/produzione resta distinto.

Applicazione sotto lo stesso run.lock dell’installer. Verifica fingerprint/identità
Package e hash dei file prima/dopo i gestori, ricalcola il piano e usa SafeFileWriter
con backup privati e CAS. Fallimenti dei gestori non portano a riscritture degli import.
Nessun aggiornamento globale, commit o cancellazione delle copie incorporate.

Checkpoint nel campo legacy dello stato IntegrationState, senza alterare selezioni e
flag degli altri scenari. Il journal contiene hash/percorso/stato e riferimenti ai
payload preparati; sorgenti/payload riservati restano nei backup privati, file 0600
in directory protette. Nessuna proprietà dei template acquisita sui sorgenti HOST.
myvue:status mostra anche l’ultimo run LEGACY. Nessuna transazione atomica multi-file
promessa: una interruzione può lasciare file parzialmente applicati, esplicitamente partial.

```sh
clear
php artisan myvue:update --scenario=legacy --legacy-resume=RUN_DAL_RISULTATO --dry-run
php artisan myvue:update --scenario=legacy --legacy-resume=RUN_DAL_RISULTATO --yes
```

Resume verifica payload, identità Package e hash; recupera anche una scrittura finita
prima dell’ultimo checkpoint, senza duplicarla. Un’interruzione precedente alla
preparazione richiede di ripetere apply sul medesimo profilo. Se Package è cambiato,
serve un piano nuovo. La ripresa segue la direzione registrata, anche durante restore.

```sh
clear
php artisan myvue:update --scenario=legacy --legacy-restore=RUN_DAL_RISULTATO --dry-run
php artisan myvue:update --scenario=legacy --legacy-restore=RUN_DAL_RISULTATO --yes
```

Restore rifiuta file cambiati dall’HOST dopo il run; non li sovrascrive. Ripristina i
sorgenti preesistenti. I nuovi helper generati restano conservati/inattivi; manifest,
lock e dipendenze installate non vengono annullati automaticamente. Nessun rollback DB.
Il ripristino non equivale a reset dell’albero o dei gestori. Build solo se già autorizzata.

## Verifiche essenziali e limiti residui

Eseguita una verifica tecnica privata in /tmp, usando sorgenti generici delle raccolte
storiche e metadati di dipendenze, senza creare un applicativo o un database:
JSONC/@, gruppo noto, frontend condiviso, riscrittura import-only, interruzione e resume,
idempotenza, backup/ripristino con CAS e conservazione di variante personalizzata.
Verificato anche il blocco del gruppo UI che lascerebbe Core storico e il piano coerente
Core+UI; CLI apply/yes/build/migrations con dry-run senza scritture. Sintassi PHP controllata.
Nessun gestore, migration o build eseguito dall’agente; nessuna modifica a Legacy,
applicativi HOST o ambienti Sandbox. I metadati sintetici non attestano una build frontend riuscita.

Non certificati: tutti i componenti/varianti, runtime su HOST Legacy reale, ogni
interruzione/guasto, installazione remota e build produzione. Backend non dimostrato
compatibile e componenti personalizzati rimangono manuali. Questi limiti non impediscono
l’uso beta dei gruppi idonei. Il collaudo su un applicativo storico reale rimane aperto.

API: LegacySourceInspector 0.2.0 (jsonc/inspect/tokens/version), LegacyAnalyzer 0.2.0
(analyze, anche overlay interno), LegacyMigrationService 0.1.0 (plan/apply/resume/
recoveryPlan/restore), InstallerService 0.7.0 (legacyPlan/legacyFrontendPlan),
IntegrationCommand 0.6.0, install/update 0.5.0, StatusCommand 0.4.0.
