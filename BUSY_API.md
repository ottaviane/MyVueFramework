<!-- Generato da documentation/Wiki/manual/BUSY_API.md; modificare la fonte, poi build-guide.py. -->
# MyBusy — coordinamento delle operazioni

MyBusy **0.2.0** e useMyBusy **0.1.0**, 2026-12-07. Core frontend opt-in, target 1.2.0;
v1.2.0-beta.1 pubblicata immutata. Implementato, **Da collaudare** nell’HOST.

Un solo registro reattivo volatile. Nessuna tabella, storage, dipendenza nuova,
intercettazione globale di fetch o sostituzione del client HOST. La complessità
operativa appartiene al framework: ogni comando deve avere feedback immediato.

## Attivazione una sola volta

Il bootstrap deve conservare l’inizializzazione del progress nativo Inertia: non
impostare `progress:false` quando si usa il suo renderer. Registrare Axios/router
all’inizio del setup, prima di bootstrap e mount dei componenti. Collegare il
progress soltanto dopo la risoluzione di createInertiaApp, quando è pronto.

```js
import axios from 'axios'
import { createInertiaApp, router, progress } from '@inertiajs/vue3'
import MyBusy from '@MyVueFramework/Busy/MyBusy.js'

createInertiaApp({
    resolve,
    setup(args) {
        MyBusy.init({ axios, router }) // Prima delle operazioni iniziali pertinenti.
        return setupHost(args) // Setup HOST esistente: plugin, bootstrap e mount.
    },
    progress: { delay: 150, color: 'var(--my-primary)', showSpinner: false },
}).then(() => {
    MyBusy.init({ axios, router, progress, ownsInertiaProgress: true })
})
```

`ownsInertiaProgress:true` è un consenso esplicito: MyBusy conserva il renderer
nativo e coordina i suoi metodi pubblici start/set/finish/reset/remove/hide/reveal.
Gli avvii automatici non producono un secondo indicatore o un secondo scheduler;
il cleanup ripristina i metodi originari. Nessuna API privata Inertia modificata.
Il renderer è inizializzato da Inertia, non ricreato da MyBusy. Il solo driver
usa set(0) per l’avvio indeterminato, senza trickle numerico artificiale.

MyLayout offre annuncio accessibile, indicazione prolungata e blocco esplicito
nell’area contenuti; la barra nativa è indipendente dal layout, quindi utilizzabile
anche con layout HOST proprietari. CSS in mytheme.css, colori dai token esistenti.
Senza driver, il registro e il feedback locale funzionano, ma non viene inventato
un secondo renderer globale. Non attivare contemporaneamente altri loader globali
sugli stessi eventi. Inertia/client HOST vengono conservati fino al consenso.

## API del servizio

| API | Contratto |
| --- | --- |
| init(options) | enabled=true; delay=150 ms, minDuration=250 ms, longAfter=5000 ms; axios/router/progress facoltativi |
| state | readonly: enabled, operations, recent, last, visible, longRunning |
| active | computed readonly delle operazioni non silent |
| begin(options) | Handle sincrono; null se scope/action già occupati; handle neutro quando disattivato |
| run(work, options) | Avvia immediatamente work(handle), restituisce Promise; stessa scope/action in corso condivide la Promise già disponibile |
| isBusy(scope?,action?) | Verifica del registro, non un controllo autorizzativo |
| registerAxios(client, options?) | Installazione idempotente; restituisce cleanup del solo adapter MyBusy |
| installInertia(router) | Listener idempotenti start/progress/finish; cleanup restituito |
| bindVisit(visit, handle) | Collega onBefore a un’operazione composta; marcatore Symbol copiato dalle opzioni native, mai inviato come dato HTTP |
| cancel(id) | Invoca solo il callback di annullamento esplicitamente registrato; non promette rollback |
| reset() | Cambio identità/logout: chiude come uncertain e cancella i riepiloghi del contesto precedente |
| dispose() | Cleanup interceptor propri, listener, timer, progress e ownership; HMR |

Opzioni operazione: scope, action, message, mode e cancel(callback). Per run,
`write:true` classifica come incerti gli errori senza risposta o HTTP 5xx.

Ogni record contiene id, scope, action, message, mode, status, progress,
startedAt, prolonged e cancellable. Nessun URL, body, credenziale, token o errore
grezzo nel registro. Riepiloghi recenti limitati a 20, soltanto in RAM e ripuliti
al cambio identità. Passare descrizioni operative, mai informazioni riservate.

Handle: id, request, update(percent|null), outcome(status), finish(status?),
cancel(). `finish` è idempotente. `request` è il metadata `{myBusy:{operationId}}`
da passare ad Axios, non un header o un dato del backend.

## Modalità, esiti e avanzamento

- normal: feedback locale immediato e barra discreta dopo 150 ms.
- blocking: stesso registro, blocco soltanto dell’area esplicitamente associata.
  MyLayout gestisce lo scope application, MyGroups il proprio scope d’istanza.
- silent: nessuna barra o annuncio globale invasivo; polling/prefetch/background.

La durata minima visibile è 250 ms; dopo 5 secondi l’attività è prolungata, non
fallita. Esiti: completed, failed, cancelled, uncertain, saved-refresh-failed,
unchanged. La ricezione è notificata da my-busy:received; segue my-busy:start.
Altri eventi MyEvents: my-busy:prolonged e my-busy:finish, con soli ID/scope/action/
mode/status. Nessuna modifica dei protocolli esistenti Auth/Session/Config.

Il completamento HTTP indica il trasporto: non certifica un salvataggio applicativo.
Le scritture Inertia generiche terminano uncertain se manca un esito applicativo
esplicito. Un’interruzione/annullamento dopo l’avvio di una scrittura resta uncertain;
non suggerire retry. Per le letture annullate si usa cancelled. Errori e timeout
rilasciano lo stato; una Promise ancora pendente rimane attiva, senza timeout fittizi
che ne dichiarino arbitrariamente la conclusione. I trasporti mantengono i loro timeout.

Percentuali solo misurate e attribuibili: se è attiva una sola operazione con
progress noto, si utilizza quel valore; con operazioni concorrenti o fasi non
misurabili la barra è indeterminata, senza medie o percentuali inventate. Upload:
100% dei byte non equivale a elaborazione server terminata; dopo il trasferimento
si torna all’indeterminato finché arriva la risposta. Reduced motion rispettato.

## Composable e pulsanti

```vue
<script setup>
import { useMyBusy } from '@MyVueFramework/Busy/useMyBusy.js'
import MyButton from '@MyVueFramework/UI/MyButton.vue'
const busy = useMyBusy('editor', 'save')
async function save() {
    await busy.run(async operation => {
        await client.post('/host/save', payload, operation.request)
        // Le eventuali richieste successive usano lo stesso operation.request.
    }, { message: 'Salvataggio in corso…', write: true })
}
</script>
<template>
    <MyButton busy-scope="editor" busy-action="save"
        busy-text="Salvataggio in corso…" @click="save">Salva</MyButton>
</template>
```

useMyBusy(scope?,action?,options?) espone state, operations, busy, blocking,
message, status, run e begin. Tutte proiezioni del medesimo registro. MyButton
**1.3.0** aggiunge busyScope/busyAction/busyText; loading e disabled precedenti
mantengono efficacia. Non invoca automaticamente le funzioni dell’HOST e non cerca
il pulsante nel DOM. MyForm **1.1.0** offre busyScope/busyAction oltre a saving.

Per aree blocking, options del composable accetta areaRef e focusRef (riferimento
all’overlay esistente), più blockingScope facoltativo. I consumer applicano inert
al contenuto e mostrano il proprio overlay. Il composable conserva/ripristina il
focus senza sottrarlo a una modale già aperta. MyLayout/MyGroups integrano questo
schema; gli overlay sono sotto MyModal. Non viene introdotto un nuovo componente
grafico o un focus trap globale. Il comportamento reale focus/modali resta da collaudare.

## Axios, fetch e operazioni composte

Registrare il client principale nel bootstrap. Non modificare axios.create a
livello globale: registrare le istanze derivate utilizzate. I client derivati di
MyAuth e MyConfig sono registrati e rilasciati dai servizi stessi.

```js
const custom = axios.create({ /* configurazione HOST */ })
const stop = MyBusy.registerAxios(custom, { getAdapter: axios.getAdapter })
// Quando il client non è più utilizzato:
stop()
```

Il resolver del client Axios principale è riutilizzato per le istanze standard;
per client non standard fornire un resolver compatibile oppure integrare run.
Il tracking automatico nasce al dispatch reale dell’adapter, dopo gli interceptor
HOST di richiesta: un loro errore precedente non lascia token orfani. L’adapter
nativo e gli interceptor HOST restano operativi. Il registro automatico riguarda
il trasporto; per lavoro applicativo successivo alla risposta usare run.
Le richieste Inertia non vengono contate anche da Axios quando l’adapter Inertia
è installato. X-MySession-Polling classifica il polling come silent.

Per fetch/Promise utilizzare run, senza patch di window.fetch:

```js
await busy.run(async operation => {
    const response = await fetch('/host/action', { method: 'POST', /* CSRF HOST */ })
    if (!response.ok) throw Object.assign(new Error('Richiesta rifiutata'), {
        httpStatus: response.status,
    })
    // Eventuale parsing e controllo dell'esito applicativo appartengono all'HOST.
}, { message: 'Elaborazione in corso…', write: true })
```

Non usare un contesto asincrono globale implicito: ogni richiesta figlia riceve
il metadata del proprio handle. Non associare l’ID per euristiche su URL o DOM.
Callback cancel soltanto quando il lavoro supporta davvero l’annullamento.

## Integrazioni effettive

- MyGroups **0.6.0**, explorer **0.4.0**: read/mutate comprendono la rilettura;
  pulsanti della toolbar e dei dialoghi collegati, busy scope d’istanza, stessi
  guard/CAS e distinzione saved-refresh-failed. Catalogo azioni **0.4.0** espone
  running e accetta busy metadata; il terzo argomento dell’handler riceve l’handle.
- MyLogin **1.4.0** usa logging oppure lo scope auth; login **0.3.0** racchiude
  login/rinnovo CSRF/retry in una sola operazione. Nessuna modifica alle credenziali
  o ai criteri di retry. createMyAuth **0.6.0** correla il logout Inertia.
- MySession **1.4.0** registra Axios, polling sempre silent; singleton invariato.
- useMyInertia / bridge **0.2.0**: reload coalescenti collegati, history refresh silent,
  reset delle operazioni al cambio identità; nessuno store Inertia duplicato.
- MyConfig JS **0.3.0**: operazioni admin composte con rilettura pubblica; letture
  pubbliche/focus automatici silent. Stato degraded e validazioni preservati.
- MyFileUploader **1.1.0**: una sola operazione, picker guardato, progress reale;
  eventi pubblici conservati. MyModal non modificato.
- MyLayout **1.9.0**, CSS MyTheme **0.4.0**: annunci, scope blocking e progress nativo
  con token esistenti. Nessuna palette o nuova dipendenza.

## Installer e HOST

Modulo frontend `busy`, flag busy.enabled=false per default; nessuna migration.
Catalogo dipendenze **0.15.0**, configurazione **0.16.0**, HostIntegrator **0.3.0**,
entry stub HOST **0.2.0**. Il piano aggiunge init solo nell’entry dedicata gestita
quando busy è selezionato e utilizzabile. Restano hash, backup e protezione dei
file personalizzati. NEW e area dedicata usano lo stesso template.

EXISTING/LEGACY: nessuna riscrittura del client o del bootstrap proprietario.
La sola attivazione del flag non può modificare un’entry HOST personalizzata:
il relativo consenso frontend si applica esplicitamente con il bootstrap illustrato.
Non chiamare init in ogni pagina. Se busy non è selezionato, lo stub conserva
l’inizializzazione automatica del progress Inertia senza ownership MyBusy.

## Verifiche e collaudo

Positive: controlli SFC/import/PHP, fixture JS isolate per concorrenza, idempotenza,
deduplica, tempi di visualizzazione, silent/prolungamento, Axios custom e interceptor
HOST, timeout/annullamenti, progress ownership/cleanup, Inertia con visite copiate e
prefetch, login CSRF con tre richieste/un token e assenza di credenziali nel registro.
Fixture MyGroups: serializzazione, saved-refresh-failed e blocco di ripetizione.
Compilazione produzione Tester positiva. Non equivalgono a navigazione reale,
collaudo grafico, sessioni reali, focus assistivo o tutti i client HOST.

In Tester, entra nel centro Admin → Gruppi e usa throttling del browser:

1. Premi Aggiorna: spinner locale immediato; con richiesta lenta barra unica,
   senza possibilità di ripetere lo stesso comando.
2. Su dati dimostrativi autorizzati salva una modifica: stessa operazione fino
   alla rilettura; controlla i messaggi esistenti anche se la rilettura fallisce.
3. Naviga fra pagine: verifica una sola barra; interrompi la navigazione e verifica
   che si chiuda. Le deferred/background non devono accendere un loader invasivo.
4. Osserva il normale polling sessione: nessuna barra periodica. Non provocare
   scadenze/sessioni reali durante le verifiche tecniche automatiche.
5. Verifica tema chiaro/scuro, riduzione movimento e conferme MyModal; i nuovi flussi
   blocking/focus e i client HOST personalizzati richiedono collaudo reale.

Nessun dato Tester modificato dalle verifiche; nessuna migration, installazione,
operazione Git o pubblicazione. Non attivare nuove campagne estese per questo modulo.

## Regressione MyLayout corretta — 2026-12-07

MyLayout 1.9.1 corregge l’import useMyBusy presente soltanto nel commento.
Le verifiche precedenti di compilazione non certificavano il rendering: il primo
collaudo reale ha individuato il ReferenceError. Eseguiti ora audit di 16 moduli,
build e montaggio Chrome con bundle reali Dashboard/Login/MyGroups e dati isolati,
console senza errori bloccanti, spinner/barra unica/rilascio osservati nel DOM.
Verificato anche il login reale Tester come ospite dopo redirect /dashboard.
Restano distinti autenticazione reale e collaudo funzionale completo; nessuna
modifica al motore MyBusy, agli account o alle configurazioni HOST.

Controllo aggiuntivo mirato nel browser: MyButton, MyForm e MyFileUploader montati
dai sorgenti originali tramite Vite isolato; zero errori JavaScript. Nessun invio
di form o caricamento reale di file.

## Bootstrap e logout consolidati — 2026-12-07

Le due chiamate init registrano progressivamente le capability dello stesso singleton:
nessun interceptor/listener duplicato. Il registro e i feedback locali sono attivi
prima del mount; il renderer nativo si collega solo quando disponibile. Operazioni
ancora attive vengono rese senza raddoppiare la barra; la durata minima parte
dall’effettiva comparsa. Attività automatiche, incluso il primo caricamento explorer
MyGroups (useGroupsExplorer 0.4.1), restano silent.

createMyAuth 0.7.0 coordina il logout anche per MyLayout 1.10.0: un guard condiviso
impedisce POST concorrenti anche prima dell’attivazione MyBusy. Rilascia l’operazione
una sola volta: completed per successo verificato, cancelled per annullo, failed
per rifiuto applicativo/HTTP <500, uncertain per mancata prova o errore rete/server.
Nessun retry/logout alternativo o dipendenza obbligatoria dall’auth backend Package.
