<!-- Generato da documentation/Wiki/manual/INERTIA_API.md; modificare la fonte, poi build-guide.py. -->
# MyInertia — distribuzione modulare Laravel → Vue

Versione iniziale **0.1.0**, 2026-12-07, Unreleased. Target stabile 1.2.0;
release pubblica v1.2.0-beta.1 immutata. Nuovi flussi **Da collaudare**.

## Consolidamento e architettura

Analizzati ShareInertiaData e il middleware Legacy HandleInertiaRequests, MyAuth,
MySession, MyGroups, MyConfig, MyTheme, MyDataApp/MyEvents, MyLayout, MyPages/MyMenu
e MyDeveloper. Il middleware storico conteneva anche logiche applicative specifiche:
non recuperate. I servizi operativi e i singleton già presenti sono conservati.

ShareInertiaData **0.7.0** delega al catalogo MyInertia; non rimane un secondo
blocco di distribuzione parallelo. Le chiamate duplicate MyConfig.configure di
MyAuth/MyLayout diventano un solo observer condiviso. I composable specialistici
continuano a mantenere le API e gli stati operativi; non si unificano form, errori,
polling, persistenza o eventi in uno store monolitico.

**Le props native piatte esistenti sono la sola fonte.** Il contesto concettuale
user/auth/groups/config/... è una proiezione computed, non una seconda copia sotto
`myvue`. Il solo namespace aggiunto `myvueContext` contiene versione, identificatore
opaco di contesto e descrittori di disponibilità/caricamento/provenienza. I provider
HOST usano chiavi riservate `myvueHost_<id>`; ID e descrizioni non devono essere segreti.
Questa scelta preserva API precedenti e semantica nativa delle props annidate/partial.

Catalogo provider nello stesso catalogo moduli `myvue-dependencies.php`, proprietà
`contexts`. Nessuna dipendenza inversa dai moduli verso una selezione MyInertia
separata; `inertia` resta il modulo opt-in esistente. Moduli disattivati non valutano
resolver; le tombstone null eliminano valori precedentemente mantenuti nei partial; nelle risposte complete i provider indisponibili sono omessi.
Duplicati di ID/prop, chiavi annidate e dipendenze mancanti/circolari sono bloccati.

## Provider e sorgenti

| ID logico | Prop nativa | Comportamento |
| --- | --- | --- |
| app | app | LAZY, proiezione name/sub_name/env/version già condivisa |
| user | auth.user | ALWAYS, allowlist id/name/email HOST, identità anche guest |
| auth | myvueAuth | ALWAYS, capabilities/endpoints MyAuth gestito quando attivo |
| groups | myvueGroups | ALWAYS, MyGroups.context, UUID/prerogative senza albero completo |
| config | myvueConfig | LAZY, publicSnapshot/revisione, nessun segreto/preferenza privata |
| navigation | myvueNavigation | ALWAYS, nome rotta e soli parametri scalari |
| session | myvueSession | OPTIONAL, configurazione reader, non duplicazione del timer |
| administration | myvueAdministrationLinks | ALWAYS, solo collegamenti autorizzati |
| mail | myvueMail | ALWAYS, solo endpoint con Gate MyMail autorizzata |

Theme deriva dal valore pubblico MyConfig; preview/tokens restano MyTheme. Pagina,
ID e layout vengono derivati dal catalogo JS/TS MyPages, quando caricato, attraverso
una proiezione registrata dal modulo. Non viene distribuito il catalogo pagine/menu
ad ogni richiesta. Stato sessione corrente e polling rimangono esclusivamente
MySession; il provider opzionale session pubblica solo configurazione non riservata.
MyDataApp conserva la persistenza client, MyEvents gli eventi: MyInertia non li sostituisce.

## Registrazione HOST

Nel **boot** di un Service Provider HOST, dopo la registrazione dei provider Laravel:

```php
use Illuminate\Http\Request;
use MyVueFramework\Facades\MyInertia;

MyInertia::register('autorimessa', function (Request $request) {
    // Proiezione esplicita, già autorizzata; mai un model intero.
    return ['titolo' => 'Autorimessa'];
}, [
    'description' => 'Informazioni necessarie alla pagina Autorimessa',
    'mode' => 'OPTIONAL',
    'authorize' => 'autorimessa.view',
    'depends' => ['user'],
    'identity' => true,
    'refresh' => 'reload esplicito dopo una modifica applicativa',
    'invalidate' => 'cambio identità o nuova valutazione',
]);
```

Alternativa identica: iniettare ContextRegistry nel boot e chiamare register.
Resolver: closure oppure `Class@method`; opzioni available/authorize possono essere
callback native. Una stringa authorize senza @ è una Gate Laravel. Condizioni di
disponibilità/autorizzazione devono essere **pure** e leggere la Request corrente;
non catturare un utente al boot o dati personali in singleton. I resolver devono
produrre dati senza effetti collaterali, come qualsiasi shared prop Inertia.
Nessuna registrazione di codice dalla dashboard.

Opzioni: prop (default myvueHost_id), module (modulo Package da cui dipende oppure
null per HOST), description, depends, available, authorize, mode, identity,
refresh/invalidate (politiche descrittive), cache. Dipendenze registrate prima dei
provider dipendenti; graph validato immediatamente. `cache` supporta request:
memoizzazione del singolo risultato nella Request, nessuna cache personale condivisa.
I provider possono riutilizzare i cache/revisioni dei rispettivi servizi.

Accettati array/scalari/null; DTO trasformati esplicitamente in array. Model,
risorse, oggetti e nomi di campi segreti comuni vengono rifiutati prima della
serializzazione. Questo non è un sistema DLP: il resolver HOST resta responsabile
del contenuto e dell’isolamento applicativo/tenant. Nessun errore/payload completo
viene scritto da MyInertia nei log. Autorità effettiva sempre backend.

## Caricamento nativo e partial reload

| Modalità | API nativa | Semantica |
| --- | --- | --- |
| ALWAYS | Inertia::always | Inclusa anche se esclusa da un partial |
| LAZY | closure | Valutata quando il resolver della risposta richiede la prop |
| OPTIONAL | Inertia::optional | Esclusa dalla prima risposta, solo richiesta esplicita |
| DEFERRED | Inertia::defer | Gruppo differito nativo, caricamento client Inertia |
| ONCE | Inertia::once | Cache client nativa, solo dati dichiarati non personali |

API verificate nelle dipendenze effettivamente installate in Tester. Le funzionalità
non vengono simulate se assenti: catalogo/doctor segnalano API mancanti. ONCE è
rifiutato per dati identity-bound o con autorizzazione; una dichiarazione identity:false
è una responsabilità esplicita HOST, non un’analisi automatica del contenuto.

Ogni provider occupa una **prop radice**. Non avvolgere optional/deferred/once in
un enorme oggetto annidato, che ne altererebbe selezione e metadata nativi. Le
props HOST annidate e le relative semantiche restano proprietà dell’HOST.
`reload(...,{fresh:true})` usa l’opzione native fresh per aggiornare anche once.

## API frontend

```js
import { useMyInertia } from '@MyVueFramework/Inertia/useMyInertia.js'
const inertia = useMyInertia()
// inertia.user.value, groups.value, config.value, auth.value, session.value
// inertia.app.value, navigation.value, administration.value, mail.value
// inertia.page.value: component/url/route/parameters + id/layout da MyPages se presente
// inertia.theme.value: identificativo persistente da MyConfig, non preview MyTheme

const { value: autorimessa, state, reload } = useMyInertia('autorimessa')
await reload()
await inertia.reload(['groups', 'config'])
```

Refs computed sulle props correnti: nessuna copia, Pinia non richiesto, aggiornamento
con navigazione/partial/deferred. Stati: loaded, missing, unavailable, not-loaded,
deferred, revalidating; derived per proiezioni frontend. unavailable non distingue
pubblicamente un modulo inattivo da una negazione, evitando dettagli riservati.
Un null esplicito è un valore valido (guest), non un invito a riutilizzare un vecchio
props.user. Le richieste contemporanee sono accorpate/single-flight; non c’è polling
generalizzato. I nomi logici diventano nomi radice reali, con il manifest ALWAYS.

`auth` conserva la forma delle capabilities myvueAuth, disponibili solo per MyAuth
gestito; stato login/utente attraverso user o il composable specialistico useMyAuth.
L’API specialistica non cambia: operazioni, form e relativi errori restano locali.

`useMyInertiaBridge()` collega un solo watcher MyConfig/identità/privilegi ai singleton
operativi. È già usato da MyLayout e createMyAuth. HOST che non usano questi entry
point possono chiamarlo una volta nel proprio componente radice. Non inizializza
una seconda sessione, store o timer. useMyGroups/useMyPages/useMyMenu leggono le
stesse sorgenti MyInertia; MyConfig/MyTheme restano servizi operativi reattivi.

## Ciclo di vita, autorizzazioni e history

Identità distribuita come stamp opaco HMAC, senza token sessione. Cambio identità
o nuova sessione applicano **clearHistory nativo**. EncryptHistory viene abilitato,
se configurato, solo in HTTPS o su localhost: WebCrypto non è disponibile per HTTP
su hostname arbitrari. HTTP locale conserva clearHistory e rivalidazione SDK.
Configurazione `inertia.encrypt_history=true` controlla questa capability.

Auth/gruppi/collegamenti autorizzativi ALWAYS sono ricalcolati sul backend anche nei
partial. Provider negati sono omessi nelle risposte complete e diventano null nei partial senza eseguirne il resolver. Un cambio
identità durante un partial invalida i provider personali non richiesti, senza
eseguirli inutilmente. Configurazione generale è pubblica e può essere mantenuta.

Nel frontend, ripristino history → blocco temporaneo dei contesti personali →
partial fresco → riattivazione. Se fallisce, i contesti rimangono non verificati;
la successiva richiesta esplicita può riprovare. La guardia si installa solo con
manifest MyInertia attivo. I campi di auth/gruppi devono rappresentare la stessa
identità autenticata Laravel; proiezioni HOST incoerenti non sono correggibili
indovinando un modello o un provider.

Il bridge invalida snapshot operativi vecchi, temporanei MyConfig e preview tema;
le risposte amministrative tardive di un’identità precedente non vengono accettate.
MySession conserva il proprio owner/polling, scarta risposte vecchie mediante generation
e non riavvia il polling guest. Perdita di prerogative osservata cancella preview tema.
Nessun cambiamento alla selezione LOCAL/LDAP, Fortify, 2FA, remember me o protocollo CSRF.

History/browser e dati già consegnati non sostituiscono controlli HTTP. Le pagine
HOST che leggono direttamente vecchie props al di fuori dell’SDK devono adottare
le proprie regole di rivalidazione. LDAP reale, cross-tab e sequenze HOST personalizzate
richiedono collaudo; non si promette revoca retroattiva di dati già distribuiti.

## Collisioni, worker e integrazione HOST

Middleware `myvue.inertia`/ShareInertiaData conserva HandleInertiaRequests, error bag,
flash, resolver e layout HOST. Il gruppo web configurato resta quello esistente.
Doppia presenza dell’alias e della classe nella stessa Request non duplica il lavoro.
Gli shared vengono ripristinati dopo la risposta, anche in caso di errore, evitando
callback personali trattenute nel factory di worker persistenti.

Props condivise HOST prevalgono e sono indicate come HOST; viene rilevato anche un
override shared successivo. `override_shared=true` rimane il consenso esplicito legacy,
non il default. La reserved prop myvueContext già condivisa causa un errore chiaro;
non usarla neppure come prop per-page. Le props per-page mantengono la precedenza
nativa Inertia; la provenienza diagnostica riguarda la registrazione shared, non un
audit di codice applicativo arbitrario. Non ridefinire props riservate per nascondere
una mancata integrazione: spostare la prop HOST oppure disattivare MyInertia.

Attivazione reversibile tramite il flag inertia esistente, senza sostituire app.js,
app.ts o il resolver. Il modulo non richiede una nuova migration. Dati statici
MyPages/MyMenu restano sorgenti HOST; nessuna scansione del filesystem a ogni richiesta.

## Inspector, misure e MyConfig

Sezione automatica `/myvue/developer/inertia`, solo DEVELOPER, quando administration
è disponibile. API `/myvue/inertia` GET metadata, `/measure` POST enabled boolean,
CSRF/throttle/no-store. Non esegue payload provider per popolare la dashboard.

Impostazioni MyConfig infrastrutturali, scrivibili solo DEVELOPER:

- inertia.diagnostics.enabled: false, autorizza l’avvio di finestre; non attiva da solo misure.
- inertia.diagnostics.sampling: 100%, intervallo 0–100 per richieste della finestra.
- inertia.diagnostics.max_duration: 120 secondi, 10–600; scadenza, non interruzione callback.
- inertia.diagnostics.payload_warning_threshold: 16384 byte, soglia di avviso.

Le misure richiedono anche POST esplicito della sessione DEVELOPER e ambiente non
production. Massimo 64 righe, nessun payload; JSON byte esatti solo per risultati
sotto il budget stimato di 64 KiB, altrimenti stima/bytes non disponibili. Tempo
misura resolver/proiezione/validazione; query non attribuite, nessun listener SQL
permanente. Cache interne dei moduli non vengono indovinate.

L’ultima richiesta campionata è conservata soltanto come metadata nella medesima
sessione/identità fino alla scadenza, non in tabelle di contesto. Cambio identità
annulla la finestra e i risultati. In produzione consultazione metadata consentita,
misure invasive disabilitate. Provider non valutati rimangono “non misurati”.
L’archivio MyConfig esistente richiede attivazione esplicita del catalogo aggiornato
con la procedura CAS già documentata; nessuna attivazione automatica effettuata.

## CLI e collaudo essenziale

```bash
clear
php artisan myvue:inertia providers --actor=ID_DEVELOPER --json
php artisan myvue:inertia status --actor=ID_DEVELOPER --json
php artisan myvue:inertia inspect --actor=ID_DEVELOPER --json
php artisan myvue:inertia validate --actor=ID_DEVELOPER --json
```

CLI/dashboard condividono catalogo/Inspector. Nessun callback payload eseguito dalla
CLI; nessun output di valori personali. Status/doctor riusano catalogo moduli,
validazione graph e controllo delle API native richieste.

Verifiche isolate eseguite con risposte Inertia vere e Vue reale: full/partial,
optional/deferred non richiesti con **zero valutazioni**, once con header nativo,
autorizzazione prima del payload, tombstone/cambio identità, collisioni HOST,
DTO/secret guard, metadata-only Inspector e finestra misure. Frontend: computed
senza copie, due reload simultanei accorpati in uno, unico bridge, reset identità,
page ID/layout derivati e rivalidazione history.

La baseline completa prima/dopo su HOST non è stata misurata: nessun miglioramento
di latenza o query dichiarato. Compromesso intenzionale: fresh auth/groups nei
partial per sicurezza; un piccolo manifest aggiuntivo, nessuna seconda copia dati.
Compilazione produzione Tester con entry lazy e output temporanei, senza attivazioni
HOST. Sintassi/build non attestano collaudo funzionale.

Manuale su copia di sviluppo autorizzata: configurare provider OPTIONAL con contatore,
verificare assenza iniziale e singolo reload; provare DEFERRED/ONCE; confrontare props
HOST; login/logout/LDAP, ritorno history e cambio utente; revocare gruppo e verificare
API backend; aprire Inspector, abilitare MyConfig e finestra breve, navigare e rileggere
metadata; verificare scadenza e diniego produzione. Le verifiche funzionali restano distinte dalle fixture tecniche. I controlli descritti non attestano gli HOST reali; l’assistenza contestuale usa MyWiki.

## Centro Admin e deleghe — 2026-12-07

`administration.admin` rimane il collegamento unico del centro `/myvue/admin`.
MyLayout lo usa nativamente con MyGroups e showAdmin; nessuna copia dei dati o menu
aggiunto all’HOST. DEVELOPER implica prerogativa isAdmin, mai UUID ADMIN implicito.
Le deleghe private non compaiono nello snapshot pubblico: matrice dal proprio
endpoint DEVELOPER, schede solo nella pagina Admin. Salvataggio matrice ricarica
selettivamente groups/config/administration; autorizzazioni sempre rilette dal backend.

## Coordinamento MyBusy — useMyInertia/bridge 0.2.0

Reload coalescenti preservati, con una sola operazione logica; il refresh history
è silent. onBefore associa un Symbol copiabile nelle visite native, senza dati HTTP.
Il cambio identità ripulisce il registro. Progress nativo inizializzato da
createInertiaApp, ownership concessa esplicitamente dopo la sua risoluzione:
metodi pubblici coordinati e ripristinati al cleanup, nessun secondo renderer.
BUSY_API.md descrive deferred/prefetch, cancellazioni e limiti degli esiti generici.

## Interfacce amministrative — 2026-12-07

MyInertiaInspector 0.2.0: ricerca metadata, toolbar/catalogo/help, guard e MyBusy per HTTP; partial reload dal solo useMyInertia. Nessuna valutazione artificiale, modifica delle props condivise o nuovo cache/store.

Dettagli, versioni, verifiche e collaudi residui in ADMINISTRATION_API.md. Nuove interfacce Da collaudare.

## Partial reload operativo — useMyInertia 0.3.0

`useMyInertia().reload(names, options?)` continua a risolvere nomi di provider:
`administration` rimane `myvueAdministrationLinks`. Non è il DTO della dashboard.
Nuovo metodo additivo `reloadProps(keys, options?)` per props native esplicite,
esempio `await context.reloadProps(['myvueAdministration'], {fresh:true})`.
Accetta un array non vuoto di nomi alfanumerici/underscore, inizianti con lettera;
usa la stessa coda/coalescenza, MyBusy, guardia della history e gestione errori di
reload. Il DTO viene ricalcolato dal controller con le autorizzazioni correnti;
non viene copiato in uno store frontend. Non rimuove le protezioni backend.
Inertia reload preserva stato/scroll; non rimonta la pagina né scarta bozze dei
consumer. Il nuovo metodo è nell’oggetto restituito dalla forma senza id.

## ApplicationDesign — 2026-12-08

ApplicationDesign legge esclusivamente i metadati `definitions()` opportunamente filtrati, senza risolvere payload o invocare callback HOST. Nessuna selezione provider per pagina o modifica del lifecycle: [APPLICATION_DESIGN_API](APPLICATION_DESIGN_API.md). L’Inspector specialistico mantiene il proprio contratto distinto.
