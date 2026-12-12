<!-- Generato da documentation/Wiki/manual/CORE_API.md; modificare la fonte, poi build-guide.py. -->
# API dei servizi Core — target 1.2.0

Versioni effettive nei contratti generati dai sorgenti. I riferimenti API correnti
sono organizzati per servizio; gli esiti tecnici non sostituiscono il collaudo HOST.

## MyAuth

Aggiunte Unreleased: `capabilities`, `completeTwoFactor(credentials, options?)`,
`onLoginChallenge`/`EVENT_LOGIN_CHALLENGE`; risposta `{esito: CHALLENGE, redirect}`
senza login-success fino al completamento del secondo fattore. Stesso lock del
login e nessun retry CSRF per il challenge. MyLogin **1.2.0** e MyAuthPage **0.1.0**
usano i controller nativi Fortify soltanto con opt-in HOST. [API complete LOCAL/LDAP,
provisioning approvato e MyMail](AUTH_MAIL_API.md). Logout e API pregresse preservati; true indica solo l’avvio, non il successo.

Entrambi gli entry point esportano la funzione nominata `useMyAuth(options={})`.
La logica risiede in createMyAuth; non è stato creato un altro singleton auth.
Opzioni iniziali: logoutUrl, logoutRoute (logout), routeResolver (globalThis.route).
Restano i computed user/userId/username/userKey/isAuthenticated su props Inertia
(auth.user, fallback user). Il fallback username guest è "guest" nel helper e
null nel composable. Non viene introdotta una copia dello stato di autenticazione.

| Entry point | Chiamata e ritorno | Legacy before/after |
| --- | --- | --- |
| Auth/MyAuth.js | logout(url?); booleano di avvio, non una Promise di esito | before prima del POST; after su onFinish anche dopo errore, detail null |
| Auth/useMyAuth.js | logout(options?); booleano di avvio, non una Promise di esito | before prima del POST; after su onSuccess, detail con userKey |

Il composable conserva url/data/preserveScroll/preserveState/onSuccess/onError/
onFinish; aggiunge callback opzionali onCancel/onHttpException/onNetworkError
coerenti con Inertia. I callback ricevono gli argomenti originali: non registrarli
integralmente nei log. I vecchi emitBeforeLogout/emitAfterLogout,
onBeforeLogout/onAfterLogout e le costanti EVENT_BEFORE_LOGOUT/EVENT_AFTER_LOGOUT
rimangono disponibili. Non reinterpretare `my-auth:after-logout` come successo.

Nuovi eventi DOM window, uguali nei due entry point:

| Evento | Costante / listener | Significato |
| --- | --- | --- |
| my-auth:logout-start | EVENT_LOGOUT_START / onLogoutStart(callback) | Richiesta iniziata, inclusa risoluzione della destinazione |
| my-auth:logout-success | EVENT_LOGOUT_SUCCESS / onLogoutSuccess(callback) | onSuccess Inertia con identità esplicitamente guest nella risposta |
| my-auth:logout-failure | EVENT_LOGOUT_FAILURE / onLogoutFailure(callback) | Validazione, HTTP, rete, cancellazione, eccezione o identità ancora autenticata |
| my-auth:logout-complete | EVENT_LOGOUT_COMPLETE / onLogoutComplete(callback) | Conclusione dell’operazione, una sola volta, indipendente dall’esito |

Tutti i listener restituiscono unsubscribe. Il detail canonico contiene soltanto
operationId, entryPoint (helper/composable), outcome (success/failure/unverified
o null all’inizio), reason e httpStatus numerico/null. Nessun URL, utente, token,
Request o errore grezzo. Success e failure sono mutuamente esclusivi per operazione;
complete segue l’esito e non lo sostituisce. La cancellazione globale inertia:before
è rilevata anche quando Inertia non invoca onFinish: vengono emessi failure e
complete canonici, senza inventare un after legacy mai prodotto dal trasporto. Se manca una proprietà utente esplicita
(auth.user o user) nella risposta Inertia, viene emesso solo complete con outcome
unverified: il trasporto riuscito non è una prova dell’uscita dall’account.

I payload legacy rimangono differenti, compreso user nel before: chi li osserva
deve selezionare i soli campi consentiti. Le emissioni manuali dei vecchi eventi
non eseguono POST e non producono artificialmente eventi canonici.

Il logout di MyLayout utilizza il coordinatore canonico condiviso, senza un secondo
POST o un flusso concorrente. Gli eventi legacy restano distinti dagli esiti
canonici. Vedere [MyLayout](LAYOUT_COMPONENTS_API.md#mylayout) e il contratto
corrente del coordinatore nella sezione Logout canonico condiviso di AUTH_MAIL_API.
MyLogin rimane UI con evento submit; il trasporto e i nuovi eventi di login appartengono a MyAuth.

## Login e rinnovo CSRF (2026-12-04)

Entrambi gli entry point MyAuth espongono l’API additiva
`login(credentials, settings={}) → Promise<{esito: 'OK', redirect}>`.
I computed continuano a leggere Inertia: il wrapper HOST naviga al redirect
restituito mediante `router.visit()`, che aggiorna le props; nessuna identità viene
simulata dal servizio. MyLogin resta il componente di presentazione.

```js
import axios from 'axios'
import { useMyAuth } from '@MyVueFramework/Auth/useMyAuth.js'
const auth = useMyAuth({ httpClient: axios })
// Nel submit del wrapper, con blocco dell'invio e pulizia password in finally:
const result = await auth.login({ u: username.value, p: password.value })
router.visit(result.redirect)
```

Il client Axios HOST è un punto d’integrazione esplicito, non una seconda logica
CSRF. `httpClient` accetta Axios con metodo `create`; fallback `globalThis.axios`.
Il solo logout non acquisisce una dipendenza Axios. Per il login viene creato un
client isolato che eredita i default HOST (anche nomi cookie/header XSRF), senza
interceptor globali che possano ripetere autonomamente il POST. Eventuali HOST che
necessitano di interceptor per il proprio login devono integrarli esplicitamente
senza replay automatici o registrazione di credenziali.

`settings` prevale sulle opzioni iniziali per httpClient/loginUrl/csrfRefreshUrl/
timeoutMs. Gli URL e il timeout derivano poi da `page.props.myvueAuth`, aggiunto dal
controller Package alla pagina login. Solo loginUrl ha infine il fallback al
routeResolver/loginRoute (`login`). Sono accettati solo URL HTTP(S) della stessa
origine. Timeout predefinito 15000 ms, sempre finito. Credenziali: oggetto JSON di
campi piatti string/boolean/number/null, con nomi scelti dall’HOST. Nessun campo
sensibile viene salvato in storage, eventi o log; payload e token vengono rilasciati
alla conclusione. Il wrapper mantiene la password in RAM fino al termine della
Promise e la cancella nel proprio finally, anche quando il rinnovo fallisce.

### Protocollo e configurazione HOST

La scadenza della sessione anonima rende il cookie/header XSRF della pagina aperta
obsoleto rispetto al token della nuova sessione Laravel. Prima della correzione il
wrapper concludeva subito al 419, pulendo la password; il reload riallineava i
cookie. Il POST login di Tester era Axios JSON, non una visita Inertia: gestire il
problema soltanto negli eventi HTTP Inertia non lo avrebbe intercettato.
MySession effettua il redirect al login e non gestisce il contesto anonimo seguente.
La ricostruzione deriva dall’analisi statica; non sono stati ispezionati dati di
sessione, password o richieste reali dell’utente.

1. `LoginCsrfProtection` estende il verificatore Laravel 13 standard, chiamando la
   validazione originale con le stesse policy, esclusioni e cookie HOST. Intercetta
   soltanto TokenMismatchException prima di invocare lo stack successivo, sul POST
   JSON al controller login Package. Restituisce 419 con header
   `X-MyVue-CSRF-Rejected: login-v1` e codice `MYVUE_LOGIN_CSRF_REJECTED`.
   Eccezioni downstream, errori applicativi 419 e rifiuti dell’origine non vengono
   marcati. Nessun metodo di autenticazione è stato chiamato nel caso marcato.
2. Solo la presenza contemporanea di status, header e codice abilita il rinnovo.
   GET alla rotta configurata, con normale stack web/guest, rinnova ID e token della
   sessione anonima mediante `session()->regenerate(true)`. Mantiene gli altri dati
   anonimi. Risponde senza cache con `MYVUE_LOGIN_CSRF_RENEWED` e token; Laravel
   applica le proprie impostazioni cookie. Se l’adapter rileva un utente già
   autenticato, risponde 409; eventuali redirect guest a HTML sono parimenti
   rifiutati dal client. Origini diverse vengono respinte.
3. Solo dopo rinnovo confermato viene ripetuto **una volta** il POST, con le stesse
   credenziali e X-CSRF-TOKEN fresco; anche un eventuale `_token` viene riallineato.
   Non vengono impostati token/header globali. Un secondo 419 termina il flusso.
   Qualsiasi fallimento del rinnovo impedisce il secondo POST. 401/422/429, 419 non
   marcati, rete e timeout non avviano rinnovi né replay.

Configurazioni nuove (default aggiunti in memoria senza sovrascrivere l’HOST):

| Chiave sotto auth | Default / funzione |
| --- | --- |
| csrf.enabled | true; disattiva solo questo protocollo, mai la protezione Laravel |
| csrf.middleware_groups | ['web']; gruppi nei quali specializzare il verificatore standard |
| csrf.timeout_ms | 15000; timeout frontend pubblicato alla pagina login |
| routes.csrf_uri | /myvue/auth/csrf; URL configurabile del rinnovo |
| routes.csrf_name | myvue.auth.csrf; nome configurabile della rotta |

Il provider sostituisce solo l’esatta classe Laravel `PreventRequestForgery`, se
non ha binding container HOST, senza aggiungere CSRF dove prima era assente.
Middleware personalizzati, alias legacy VerifyCsrfToken/ValidateCsrfToken e loro
binding non vengono sovrascritti: senza il marcatore il comportamento è conservativo
(nessun retry). L’HOST può integrare esplicitamente LoginCsrfProtection nel proprio
stack se compatibile con le proprie policy. Non marcare genericamente i 419 nel
handler delle eccezioni: non dimostra che l’azione non sia stata eseguita.
Con rotte Package disabilitate occorre registrare esplicitamente il rinnovo con
stack web/guest e fornire gli URL; con login_response personalizzata si può usare
`AuthenticatedSessionController::clientConfiguration($request)` nelle props o
fornire le opzioni del composable. Nessun percorso Sanctum è richiesto o assunto.

### Errori, concorrenza ed eventi

Un lock condiviso nel modulo impedisce operazioni login concorrenti nello stesso
contesto JavaScript, anche tra helper e composable. La seconda chiamata viene
respinta con reason=busy, senza richieste né nuovi eventi. Non sincronizza schede
browser differenti e non persiste credenziali o lock nello storage.
Gli errori sono MyAuthLoginError con reason, httpStatus e response.status
(eventualmente assenti/null), senza config/request/response.data/cause Axios.
Reason: configuration, invalid-response, csrf-refresh-failed, http, network,
timeout, busy. Un errore non comporta ulteriori replay impliciti.

| Evento | Costante / listener |
| --- | --- |
| my-auth:login-start | EVENT_LOGIN_START / onLoginStart(callback) |
| my-auth:login-csrf-refresh | EVENT_LOGIN_CSRF_REFRESH / onLoginCsrfRefresh(callback) |
| my-auth:login-success | EVENT_LOGIN_SUCCESS / onLoginSuccess(callback) |
| my-auth:login-failure | EVENT_LOGIN_FAILURE / onLoginFailure(callback) |
| my-auth:login-complete | EVENT_LOGIN_COMPLETE / onLoginComplete(callback) |

Detail sicuro: operationId (login-N), entryPoint, outcome (null/success/failure),
reason, httpStatus, retried booleano. Start una volta, eventuale csrf-refresh una
volta con reason=csrf-rejected, un solo success/failure, poi complete una volta.
Success richiede il contratto JSON esito=OK/redirect del controller, non un generico
2xx. retried indica che il secondo POST è stato avviato. Gli eventi di logout,
inclusi timing/payload legacy e semantica del successo, restano invariati.
Tutti i nuovi listener restituiscono unsubscribe.

### Collaudo manuale rapido

- Aprire la pagina di login dell’HOST di sviluppo. In DevTools → Application → Cookies
  eliminare **solo il cookie di sessione Laravel** della configurazione HOST,
  lasciando XSRF-TOKEN e la pagina aperta. Non copiare né registrare i valori.
  Si simula immediatamente una sessione anonima non più presente lato server.
- Inserire credenziali locali valide. In Network aspettarsi POST login 419 marcato,
  GET rinnovo 200, un solo POST login ripetuto 200, navigazione corretta. Nel registro
  MyAuth dopo la navigazione: start, csrf-refresh, success, complete con stesso ID.
- Ripetere con password errata: dopo rinnovo il POST restituisce 401, nessun altro
  rinnovo/retry; failure e complete una sola volta e messaggio normale di credenziali.
- Bloccare temporaneamente l’URL del rinnovo tramite DevTools e ripetere la prima
  situazione: nessun secondo POST, errore recuperabile e password rimossa dal
  wrapper. Rimuovere il blocco prima delle prove successive.
- Verificare anche login normale (un POST), doppio submit (una sola operazione),
  logout e autologout esistenti. Un 419 applicativo senza marcatore non deve causare
  GET/retry. Non aggiungere rotte applicative fittizie per questa verifica.

Laravel 13 può accettare `Sec-Fetch-Site: same-origin` senza confronto token:
quando il browser invia quel dato e la policy lo accetta, la rimozione del cookie
può produrre direttamente un login valido. È atteso. Sul normale HOST HTTP locale
quel dato può essere assente; verificare i soli nomi degli header. Non indebolire
la policy di origine per forzare un 419. Le prove funzionali restano manuali.
Se le rotte sono in cache, prima del collaudo eseguire dalla directory HOST:

```bash
clear
php artisan route:clear
```

## MySession

Un unico MySessionCore, esportato come default e named MySession. Configurazioni
preesistenti conservate: statusUrl/routeName/routeResolver, loginUrl/loginRouteName,
logoutUrl/logoutRedirectUrl, interval (30000 ms), warningBelow (300 s), autoStart
(true) e **autoLogout=true**. loginRouteName usa il resolver HOST se fornito.
Non sono introdotti nuovi URL; tutti i percorsi derivano dalla configurazione.

API conservate: configure, getUrl, getState, subscribe (restituisce unsubscribe),
refresh (Promise di snapshot), start/stop/isRunning, logout (Promise),
redirectToLogin. notify/emit e i metodi con prefisso `_` sono meccanismi interni,
non punti per simulare scadenze. Il composable continua a esporre state e computed
expiresIn/lifetime/isAuthenticated/isExpired/formattedExpiresIn, più le deleghe.

| Situazione | Stato/polling | Navigazione automatica |
| --- | --- | --- |
| Payload SessionStatus valido non scaduto | Stato aggiornato, lastUpdate riuscito | Nessuna |
| Payload valido expired=true | authenticated=false, expired=true, timer fermato | Login una volta se autoLogout |
| HTTP 401 | Perdita di autenticazione confermata, timer fermato | Login una volta se autoLogout |
| HTTP 419 con payload valido expired=true | Scadenza confermata dal contratto | Login una volta se autoLogout |
| HTTP 419 senza prova di scadenza | failureReason=csrf, dati precedenti conservati, timer fermato | Nessuna: CSRF non prova che l’utente sia guest |
| Rete / altri errori HTTP | Errore, dati precedenti conservati | Nessuna; polling può riprendere letture riuscite |
| Payload non conforme | failureReason=invalid-payload, dati precedenti conservati | Nessuna |

Il contratto già esistente richiede expired booleano e remaining_seconds/
lifetime_seconds numerici non negativi; user_id è opzionale. Non si presume
un’autenticazione valida da HTML o JSON non conformi. initialized=true non prova
che l’ultima lettura sia riuscita: consultare lastUpdate/error/failureReason.

Gli eventi legacy updated/warning/expired/before-logout sono mantenuti; expired
viene emesso alla transizione in stato scaduto. Aggiunti `my-session:csrf-error`
(reason/httpStatus), `my-session:logout-success` (POST riuscito secondo il contratto
HOST) e `my-session:logout-failure` (reason/httpStatus). Non confondere il successo
del POST con un redirect di logout: la politica legacy di navigare anche dopo
un POST fallito è preservata e documentata. I nuovi eventi non portano errori grezzi.

AutoLogout non esegue un POST logout: su prova di scadenza torna al login, senza
richieste ripetute. redirecting impedisce navigazioni concorrenti; se già sull’URL
login non ricarica. start non avvia il monitor durante redirect/logout. Le chiamate
concorrenti a logout restituiscono lo stesso Promise e usano un solo POST; una
lettura iniziata prima del logout non può riapplicare dati obsoleti. stop non
annulla le altre letture in corso. Gli errori dei subscriber sono isolati con
messaggio privo di payload, così non bloccano refresh/notifiche degli altri.

Lo stato mantiene error legacy, che può essere un oggetto Axios: non serializzarlo.
Il log del POST contiene solo un codice numerico. failureReason è un nuovo campo
non riservato. Il residuo resta campionato dal backend, senza secondo countdown.
Il reader Laravel database, cookie decrittato e endpoint senza StartSession non
sono stati modificati; il polling non rinnova last_activity.

## MyEvents

Singleton originale; wrapper useMyEvents sullo stesso bus.

- on(name, callback): Set di listener, ritorna unsubscribe.
- once(name, callback): rimuove il wrapper **prima** di invocarlo, anche se il callback
  lancia o emette ricorsivamente. Questo corregge il difetto della versione 1.0.0.
- off(name, callback): booleano, rimuove solo la funzione indicata.
- emit(name, payload=null): consegna sincrona su snapshot, true se vi erano listener,
  false altrimenti; non certifica che ogni callback sia riuscito.
- has/count: osservazione della presenza/numero, senza reattività Vue intrinseca.
- clear(name), clearAll(), setDebug(bool): operazioni globali esistenti, da non usare
  per il cleanup di un singolo componente. Debug può stampare payload: usarlo solo
  consapevolmente e mai con dati riservati.

useMyEvents rimuove automaticamente solo le sottoscrizioni create attraverso
il proprio on/once allo smontaggio. Un unsubscribe manuale anticipato è ammesso.
I payload sono passati per riferimento ai callback, non clonati dal bus.

## MyDataApp

Singleton originale e wrapper delegante. Il servizio non applica tipi applicativi,
non contiene un TTL numerico e non registra automaticamente hook di autenticazione.

| API | Contratto |
| --- | --- |
| init({appName,userKey,items}) | Merge items superficiale, configurazioni annidate o chiavi piatte/dot notation |
| use(key) / get(key) / set(key,value) | Ref condiviso / valore / assegnazione; watcher deep con persistenza sincrona |
| reset(key) | Rivaluta/clona default o factory e scrive lo storage |
| remove(key) | Ref al default e chiave storage assente; configurazione rimane registrata |
| resetOnLogin(keys?) | Reset delle sole variabili con flag resetOnLogin |
| resetOnLogout(keys?) | Reset delle variabili con flag resetOnLogout o lifetime=login |
| clearUser(keys?) | remove solo delle variabili scope=user |
| key(key) / keys() | Chiave storage effettiva / elenco configurato |

Il nuovo filtro opzionale è un array di chiavi configurate. Senza argomento (o
null) gli hook mantengono l’ambito globale storico. Un filtro invalido fallisce
prima di modificare dati. Il wrapper bind inoltra gli argomenti: nessuna nuova
implementazione o modifica di useMyDataApp è necessaria.

Scope user → appName:userKey:key; app → appName:key; global → key; manual → manualKey.
Storage local/session/memory; lifetime permanent/login/volatile. volatile prevale
sulla persistenza; login richiede l’hook HOST. Il browser decide la durata effettiva
di sessionStorage/localStorage e può negarvi accesso: gli errori non sono mascherati.

Correzioni 1.2.0 motivate: init riallinea i ref già esposti quando cambia contesto,
chiave/storage/lifetime, senza persistere valori del precedente utente. I caricamenti
sono preparati prima del cambio dei ref; su errore la configurazione viene ripristinata.
Il watcher sincrono rende remove definitivo nello storage: in precedenza un watcher
accodato poteva riscrivere il default appena cancellato. Il warning di JSON non
valido non stampa più il valore grezzo.

Default statici o funzioni vengono clonati. Date native sono supportate in memoria
con structuredClone disponibile; JSON le persiste come ISO e al reload restano
stringhe (nessun reviver). Non è introdotto un formato alternativo o TTL. Per le
mutazioni interne di Date usare set con una nuova Date, non attendersi reattività
da Date.setDate. Non esiste clearApp: eliminato il riferimento documentale errato,
nessuna API sostitutiva inventata. L’HOST deve registrare le configurazioni a ogni
avvio e chiamare gli hook appropriati sugli eventi di login/logout osservati.

## MyConfig 0.1.0 — API effettive

Il servizio PHP MyVueFramework\Config\MyConfigService è scoped e ha un catalogo
pubblico tipizzato di 37 key. Nessuna query DB nel provider o nei file config.
La sezione myvue-framework.config e il flag config.enabled sono descritti in
MYCONFIG_ROADMAP.md, con procedura completa di attivazione/collaudo manuale.

| API PHP | Contratto effettivo |
| --- | --- |
| catalog() | Array di definizioni per key; nessun config HOST arbitrario |
| snapshot(allowCacheWrite=true) | Snapshot memoizzata nello scope, values/sources/overrides/revision/status/diagnostica |
| get(key) / describe(key) | Valore tipizzato / valore con baseline, provenienza, lock e revisione |
| publicSnapshot() | Solo values/sources/revision/status/catalog, policy di sicurezza non verificata=null |
| administrativeSnapshot(context) | Gate view, definizioni/baseline/override/capacità/lock e diagnostica non sensibili |
| validate(changes) / preview(changes, revision, context) | Validazione finale / preview autorizzata e senza scritture MyConfig/cache |
| apply(changes, revision, context) | CAS e batch atomico, audit, risultato changed/revision/keys/token |
| set(key, value, revision, context) / reset(keys, revision, context) | Delegano allo stesso batch; null non equivale a reset |
| export(context) / import(document, revision, context, dryRun=true) | Formato schema=1/catalog/changes, solo key supportate; Gate distinti |
| activateCatalog(revision, context, dryRun=true, changes=[]) | Solo console autorizzata, validazione/CAS e audit della nuova epoca di schema |
| storageReady() / invalidate() / ttlSupported() | Diagnostica read-only / invalidazione memo scoped / capacità TTL dichiarata HOST |

Context: ConfigContext::http(request) deriva l'attore dall'utente autenticato;
ConfigContext::console(channel='cli') verifica il processo e usa system:cli o
system:installer. Il client non può impostare updated_by, ruolo o canale.
Gate HTTP assenti = deny. console_writes=false = nessuna amministrazione console.
ConfigException espone solo reason/httpStatus/keys e nessuna causa SQL/HTTP grezza.

Il set di changes è un array di {key, op:'set', value} oppure {key, op:'reset'}.
Revisione assente HTTP 428; conflitto 409; valore non ammesso 422; divieto 403;
storage critico non disponibile 503. Nessun replay automatico dei batch.
Un set uguale al baseline normalizza l'override in reset. Batch vuoto/no-op non
avanza revisione o audit. Le obsolete sono conservate senza applicazione implicita.

Configuratore Artisan interattivo (`ConfigCommand` 0.4.0): `myvue:config --customize`
mostra menu numerati con titoli, valori allineati e unità di misura. I timeout
in millisecondi sono visualizzati anche in secondi, l’input conserva l’unità
del catalogo. Il valore in attesa è distinto con `[in attesa]`; nelle
alternative sono separati `[SALVATO]` e `[IN ATTESA]`. La scheda mostra il valore salvato, il default
HOST/Package, la provenienza e la descrizione. `0` torna indietro o esce; `A`
mostra anche le categorie associate esclusivamente a moduli non attivi secondo
il catalogo. Nessun parametro è eliminato o reso non modificabile da questo filtro.
`S` apre riepilogo e salvataggio, `R` ripristina il default e `D` rimuove soltanto
la modifica in attesa del parametro corrente. Booleani ed enumerazioni si scelgono
direttamente; testi e misure si inseriscono senza virgolette JSON, numeri con punto
decimale. `/annulla` interrompe il solo inserimento testuale; `:annulla` annulla
la procedura. Le descrizioni e i titoli provengono dal catalogo unico; eventuali
`option_labels` e `option_descriptions` sono metadati di presentazione e non
modificano valori, regole o fingerprint. La chiave tecnica è visibile con `-v`,
tooltip con `-vv`, esempi con `-vvv` quando presenti.

Indietro alle categorie e rifiuto della conferma mantengono le scelte in RAM.
Il servizio valida le modifiche, anche nella preview finale; il riepilogo mostra
precedente/nuovo. La conferma finale `[s/N]` è richiesta anche con `--yes`;
`--dry-run` mostra l'anteprima validata e termina senza scrivere. Le altre opzioni
CLI mantengono il comportamento esistente. Salvataggio riuscito esplicito, errori
comprensibili e nessuna causa SQL o eccezione grezza. Un conflitto richiede uscita
e riapertura, nessun aggiornamento automatico della revisione o replay. Uscire
scartando, Ctrl+C o chiudere il processo perde le scelte non salvate; nessuna
persistenza del draft. Il percorso strutturale continua a richiedere un attore
DEVELOPER effettivo tramite `groups.console_actor` quando MyGroups è attivo.

Operatore console: `O` nelle categorie mostra lo stato dell'identità e, solo
in CLI interattiva local/development, se `groups.console_actor` non è impostato,
permette di scegliere e confermare un DEVELOPER abilitato dall'elenco MyGroups.
Entrambi i consensi HOST `config.console_writes` e `groups.console_writes`
sono obbligatori. È lo stesso modello di identità dichiarata da operatore OS
fidato dei comandi MyGroups: non è un'autenticazione utente, non verifica una
password e non assegna privilegi. La scelta vale soltanto per la chiamata a
`--customize`, viene ripristinata all'uscita e non modifica file o database.
Nessuna sostituzione di un attore già configurato; nessuna selezione di sessione
nell'installer o in produzione. L'audit MyConfig mantiene `system:cli`.
La scheda strutturale verifica preliminarmente la disponibilità e le prerogative
ed offre `O` se pertinente; in mancanza di autorizzazione resta consultabile.
Preview, transazione, autorizzazione a scrittura e revisione CAS restano
obbligatorie; la prevalidazione non autorizza il salvataggio.

Frontend:

- MyConfig.configure({publicUrl,adminUrl,httpClient,bootstrap,personalEnabled})
  configura il trasporto HOST. Client Axios con create per admin, fetch stateless
  per pubblico; nessun storage di snapshot/draft e nessuna dipendenza obbligatoria
  da Sanctum. Non si installano dipendenze all'attivazione.
- load({force=false}) deduplica il GET; state è readonly con values/sources,
  revision/status/loading/error/personalEnabled. Fallback presentazionale e
  degraded dichiarato; letture obsolete dopo un apply/bootstrap vengono ignorate.
- get(key), resolve(key,{present,instance,fallback,personal}) ed explain(key,options)
  risolvono il valore e la provenienza effettiva. Policy HOST e sicurezza non sono
  sovrascrivibili da livelli client. Props esplicite e alias prevalgono dove ammesso.
- loadAdmin(), preview(changes,revision), apply(changes,revision), reset(keys,revision),
  export(), import(document,{dryRun=true,expectedRevision}) delegano al backend;
  una sola operazione admin per volta, errori ridotti senza payload Axios.
- useMyConfig() espone state, value(key) e provenance(key) computed, resolve,
  setPreference/resetPreference e setTemporary/clearTemporary. setTemporary
  restituisce anche release; il composable ripulisce i propri temporanei a fine
  scope. Preferenze via MyDataApp nel contesto app/utente HOST; key non ammesse
  ignorate/rifiutate. I lock HOST prevalgono anche su preferenze già memorizzate.
- useMyConfigProps(rawProps,bindings) è l'adapter interno dei consumer: traccia la
  presenza camel/kebab senza cambiare default o API delle props originali.

Eventi MyEvents: my-config:loaded/updated/reset/degraded/error; payload ristretto
{reason, keys, revision}, senza valori, credenziali o errori completi. Rilettura al
focus/visibilitychange, nessun aggiornamento remoto immediato garantito.

MyConfig.vue 0.1.0: props endpoints/httpClient/categories/initialCategory/readonly;
eventi loaded/saved/reset/error/conflict, slot header/footer. readonly può solo
restringere l'UI. Conferme MyModal richiedono un unico container montato (già in
MyLayout). Nessuna pagina specifica Tester implementata.

MySession 1.3.0 integra i default globali senza cambiare la propria scadenza; i
configure espliciti HOST conservano priorità. useMySession 1.1.0 aggiunge
observeOnly e gli helper di ownership/binding per i consumer Package. Un indicatore
nel layout/provider non riconfigura il singleton né crea un proprio timer.
Le durate restano 30 s core/provider e 10 s layout finché non personalizzate.

Limiti: TTL DB soltanto con request_isolated esplicito, ordine middleware verificato
prima del driver e driver database/file/native; aumenti negati salvo accettazione
HOST del possibile riutilizzo di vecchie sessioni. Nessun adapter Redis/cookie,
worker concorrente o SSR è dichiarato compatibile. Default/descrizioni possono
cambiare senza attivazione schema; key/tipi/regole richiedono --activate-catalog.
Il protocollo di recupero CSRF login e gli eventi canonici/legacy auth sono invariati.

Integrazione preferenze: MyDataApp 1.3.0 e useMyDataApp 1.1.0 espongono getContext()
readonly {initialized,appName,userKey}, reattivo ai cambi di namespace riusciti.
MyConfig rifiuta letture/scritture personali senza contesto inizializzato o con
userKey=guest; non deduce il namespace duplicando buildStorageKey. I getter
presentazionali ricadono sui valori generali se contesto/storage non disponibili.
Il metodo non espone schema o valori delle variabili e non modifica lo storage.

Le preferenze MyConfig usano un envelope {present,value} in MyDataApp: assenza
e null esplicito restano distinti anche per future key nullable. La pulizia dei
temporanei dal composable rilascia soltanto quelli del proprio scope.

ConfigContext::duringInstaller(callback) delimita il richiamo del configuratore
comune dal processo installer: audit con channel=installer, ripristino del contesto
in finally e nessun consenso console implicito.

## MyTheme — Design System 0.2.0

API autorevole in THEME_API.md: document/scoped, 20 temi e 63 token invariati,
3 profili indipendenti/7 token ergonomici approvati, preferenze per utente/app
MyDataApp subordinate a MyConfig e anteprime con cleanup del contesto.
MyConfig 0.3.1 emette l’evento additivo my-config:context-reset; useMyConfig 0.2.0
espone hasMyConfigPropOverride per leggere la provenienza della stessa risoluzione
props, senza duplicare la precedenza. Le API precedenti rimangono compatibili.

## MyConfig e MySplit 0.3.0

Definitions/Layout.json 0.2.0 aggiunge layout.split_orientation (auto),
layout.split_resizable (false), layout.split_resizer_size_px (6),
layout.split_preserve_first_size (false), layout.split_preserve_second_size (false).
I parametri esistenti split_left_width e split_breakpoint_px restano autorevoli
per i fallback Legacy; breakpoint moderno usa la medesima chiave. Vincoli locali
restano props, nessuna persistenza automatica. Motore/Gate/revisioni/CLI/installer
MyConfig invariati; attivare il catalogo aggiornato secondo
[LAYOUT_COMPONENTS_API.md](LAYOUT_COMPONENTS_API.md#mysplit). Non è una migration.


## MyGroups — 0.1.0, Unreleased

Gruppi espliciti e prerogative ADMIN/DEVELOPER sono distinti; il default MyConfig
`groups.developer_inherits_admin=true` non altera le appartenenze. Namespace PHP
MyVueFramework\Groups; trait HOST facoltativo HasMyGroups, servizio GroupsService,
Gate e middleware Laravel. `useMyGroups` legge il solo contesto Inertia
myvueGroups (uuids/isAdmin/isDeveloper), senza store o richieste aggiuntive.
API complete, adapter, invarianti, enum e collaudo in [GROUPS_API](GROUPS_API.md).
MyConfigService/ConfigContext 0.2.0 aggiungono soltanto i controlli contestuali e
transazionali sulle chiavi riservate; gli altri parametri continuano a usare i Gate HOST.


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
Da collaudare su HOST reali. MyRoutes resta il prossimo macro-obiettivo.

## MyInertia — 2026-12-07

[API autonome](INERTIA_API.md): contesto logico computed sulle props native già
presenti. MyAuth/MyGroups/MyPages leggono questa fonte; MySession, MyConfig e
MyTheme conservano lo stato operativo nei rispettivi singleton. Nessun nuovo
polling, storage o bus globale. Un observer condiviso sostituisce le precedenti
configurazioni duplicate di MyConfig in MyAuth/MyLayout. Nuovi flussi Da collaudare.

## MyAuth/MyLogin — identificativo unico 2026-12-07

MyLogin 1.3.0: un campo, etichetta/placeholder/tipo da auth.login_identifier MyConfig
(email/username/both, default both); email e both non rimuovono domini. Props/model/eventi
precedenti conservati. MyAuth continua a inviare il contratto u/p o i campi Fortify
configurati; createMyAuth.username preferisce username reale/email, mai name.
Risoluzione, collisioni, origine LOCAL/LDAP e schema opt-in in AUTH_MAIL_API.md.

## MyBusy — nuova integrazione Core

Servizio/composable 0.1.0, API complete in [BUSY_API.md](BUSY_API.md).
MySession 1.4.0, createMyAuth 0.6.0/login 0.3.0 e MyConfig JS 0.3.0 aggiungono
coordinamento senza cambiare gli esiti pubblici o i singleton. MyLayout 1.9.0 ospita
feedback e blocking esplicito; useMyInertia/bridge 0.2.0 preservano coalescenza/history.
Nessun parametro persistente aggiunto al catalogo MyConfig: tempi iniziali tramite
init MyBusy. Nessun payload, credenziale o dato operativo nello storage.

## Responsabilità operative condivise — 2026-12-07

MySplit 0.4.0 delega la persistenza esclusivamente a MyDataApp e usa contesti HOST
esistenti (LAYOUT_COMPONENTS_API.md). Nessun secondo store personale nei consumer.
MyLayout 1.10.0 usa il protocollo canonico createMyAuth 0.7.0 per logout; il callback
opzionale onComplete e il risultato booleano di avvio sono descritti in
AUTH_MAIL_API.md. MyBusy 0.2.0 registra Axios/Inertia prima del mount, poi collega
il solo renderer nativo pronto (BUSY_API.md). Nessun nuovo singleton o backend.

## Interfacce amministrative — 2026-12-07

MyConfig.vue 0.4.0: ricerca, categorie tradotte, riepilogo prima/dopo e MyQuickHelp; stessi draft, revisioni, capabilities e validazioni. SessionSection 0.2.0 osserva useMySession senza avvio di polling; il comando manuale usa il registro MyBusy esistente.

Dettagli, versioni, verifiche e collaudi residui in ADMINISTRATION_API.md. Nuove interfacce Da collaudare.

## Lifecycle delle preferenze e dei servizi — Unreleased 2026-12-07

**MyDataApp 1.3.1**: firme init/use/get/set/reset/remove/resetOnLogin/resetOnLogout/
clearUser/key/keys/getContext invariate. Ogni ref condiviso ha un solo watcher
sincrono in uno scope distaccato posseduto dal singleton, indipendente dai consumer.
Smontare una pagina non interrompe la persistenza di MySplit/MyQuickHelp. Cambiare
app/utente riallinea gli stessi ref sotto soppressione delle scritture; nessuna
scrittura di riallineamento finisce nel namespace precedente. `reset` scrive una
sola volta anche se il valore è già quello predefinito; `remove` non ricrea la chiave.
HMR ferma lo scope vecchio e ricrea un watcher per ref preservando schema, contesto
e riferimenti. Nessun nuovo metodo dispose pubblico, nessun accesso diretto allo
storage richiesto ai consumer e nessuna modifica alle chiavi già salvate.

**MyConfig catalog 0.4.1**: JavaScript usa il glob eager Vite sullo stesso insieme
`Config/Definitions/*.json` letto da PHP; Pages e Inertia sono inclusi automaticamente.
I JSON rimangono l’unica fonte dei parametri: nessun nuovo catalogo, default o token.
Le definizioni e il fingerprint backend non sono cambiati: nessuna attivazione del
catalogo o migration aggiuntiva dovuta a questa correzione. Il codice sorgente usa
la trasformazione Vite già richiesta dalle applicazioni documentate; un browser
senza bundler non esegue direttamente import.meta.glob.

**MySession 1.4.1 / useMySession 1.1.1**: polling, eventi, errori, refresh e logout
storici invariati. HMR ferma timer/listener e invalida letture precedenti; lo
smontaggio di un semplice osservatore non ferma il singleton. Configurare un solo
owner: MyLayout con manageSession=true oppure MySessionProvider standalone; dentro
MyLayout usare observeOnly e autoStart=false. Il provider non diventa un secondo
singleton: start conserva la sostituzione del timer esistente. Composizioni con
più owner configuranti restano sconsigliate; l’unificazione del logout Axios
storico con il protocollo Inertia/MyAuth richiede una decisione dedicata.

**MyAlert JS 1.1.1** (`Alert/MyAlert.js`, default export): show(payload), close(id),
clear(), alert/good/error/info/warning(payload) conservano firme e ID restituiti.
Payload: stringa oppure {title,message,timeout,closable}; default timeout/closable
da MyConfig. Montare MyAlertContainer, già incluso da MyLayout. Close e clear
cancellano i timer associati; HMR conserva ID e scadenze residue senza timer doppi.
Nessun dato viene persistito. Il feedback di operazione resta compito di MyBusy.

**MyLog 1.1.0** (`Log/MyLog.js`, default export), approfondimento completato senza
modifica funzionale: configure(level='off') restituisce il servizio; level() legge
la soglia; isEnabled(level) è booleano. Metodi debug/message/info/notice/warning/
error/critical/alert/emergency inoltrano alla console solo sopra soglia. Livelli
non validi disabilitano; message e info condividono soglia 20. Non offre storage,
trasporto remoto, sanitizzazione o cattura automatica degli errori. Il chiamante
deve omettere segreti; non usare un logger come registro MyBusy o audit backend.
Nessun consumer statico osservato non significa API inutilizzata negli HOST.

## MyConfig — client HTTP amministrativo, 2026-12-08

`resources/js/Config/MyConfig.js` **0.3.2** e `MyConfig.vue` **0.4.1** correggono
il caricamento delle sezioni amministrative in HOST che importano Axios come
modulo senza assegnarlo a window.axios. Il client è risolto, nell’ordine, da:

1. `configure({httpClient})` esplicito dell’HOST;
2. `globalThis.axios` per le integrazioni preesistenti;
3. modulo Axios importato dal Package, già dipendenza opzionale dichiarata di config.

Il client scelto deve esporre `create`. Un client HOST fornito ma incompatibile
produce `http-client-required`: non viene ignorato per sostituirne implicitamente
le protezioni. L’assenza del globale non è più un errore in un’applicazione ESM.
Gli errori client incompatibile e risposta HTTP non conforme hanno messaggi distinti.

La correzione riguarda tutte le sezioni MyConfig, comprese configurazione generale,
autenticazione/LDAP e Tema. Non modifica filtri categorie (`Theme` resta
l’identificativo tecnico; `Tema` l’etichetta), catalogo/attivazione, Gate,
If-Match/revisioni, transazioni, CSRF, timeout, serializzazione o retry.
Le letture pubbliche continuano a usare fetch; il valore generale e la preferenza
personale restano distinti. Non richiede reset, migration o riattivazione del
catalogo quando quest’ultimo risulta già ready.
