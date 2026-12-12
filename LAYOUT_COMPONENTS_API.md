<!-- Generato da documentation/Wiki/manual/LAYOUT_COMPONENTS_API.md; modificare la fonte, poi build-guide.py. -->
# Layout e navigazione — API e integrazione HOST

Aggiornamento: **2026-12-12**. Target **MyVueFramework 1.2.0**.
Nove unità: otto componenti Vue pubblici e MyUnsavedChanges, servizio di supporto
integrato nelle prove MyPages. Tutte le nuove versioni/demo sono **Da collaudare**.
Il gruppo base e DemoPlayground sono stati collaudati positivamente dall’utente.

## Contratti comuni

Alias @MyVueFramework predisposto dall’HOST. Vue 3, CSS Tailwind 4 e bootstrap
MyTheme richiesti per la presentazione; Inertia e Ziggy dove indicati sotto.
Token dal catalogo centrale (20 temi, 63 token), palette invariate; cinque
impostazioni MyConfig aggiunte per MySplit 0.3.0. CSS HOST esplicito mantiene la propria responsabilità.
Import/default/slot sono estratti dai sorgenti; MySplit espone resetSizes().
Gli attributi non dichiarati e i listener DOM passano alla radice secondo Vue.
Eventi di figli, click DOM e osservazioni HOST non diventano emit del contenitore.
Visibilità/disabled frontend non sostituiscono mai autorizzazioni backend.

MyConfig mantiene la precedenza originale: lock HOST/security, props esplicite
quando ammesse, temporanei/preferenze consentiti, configurazione generale e fallback
Package. Per ereditare **omettere** la prop, senza passarla con undefined.

Wrapper installer Home 0.1.1 (2026-12-06): showSessionTimeout omessa per ereditare
layout.show_session_timeout, incluso false. manageSession resta collegata al modulo
sessione e non determina più la visibilità del timer. Prop esplicita e preferenze/
temporanei ammessi conservano la precedenza. Correzione del solo stub, MyLayout
invariato; aggiornamento con hash/backup in INSTALLATION.md. Update NEW/EXISTING
riusciti; timer false→true→false confermato in EXISTING, verifica timer NEW dopo patch
ancora aperta (riscontro 2026-12-06).

MySplit 0.3.0 richiede l’attivazione del catalogo aggiornato se MyConfig è già
inizializzato; nessuna nuova dipendenza o migration. Procedura nella sezione MySplit.

## Parametri MyConfig verificati

| Parametro | Componente / prop | Effetto e limite |
| --- | --- | --- |
| layout.background_overlay | MyLayout.backgroundOverlay | Overlay semantico solo se è presente backgroundImage |
| layout.fixed | MyLayout.fixedLayout | h-screen e main scrollabile oppure min-h-screen e flusso documento |
| layout.session_interval_ms | MyLayout.sessionInterval | Configurazione del monitor originale, soltanto con manageSession=true |
| layout.show_session_timeout | MyLayout.showSessionTimeout | Indicatore desktop e timeout mobile; non sostituisce una sessione attiva |
| layout.split_breakpoint_px | MySplit.collapseBreakpoint | Pannelli in colonna sotto il viewport indicato; aggiornamento reattivo |
| layout.split_left_width | MySplit.leftWidth | Larghezza del pannello sinistro su desktop; in mobile è naturale |
| layout.split_orientation | MySplit.orientation | auto/horizontal/vertical |
| layout.split_resizable | MySplit.resizable | Default false |
| layout.split_resizer_size_px | MySplit.resizerSize | Default 6, generale 0..64 px |
| layout.split_preserve_first_size | MySplit.preserveFirstSize | Default false |
| layout.split_preserve_second_size | MySplit.preserveSecondSize | Default false |
| components.navigation.scroll_active | MyPages.scrollActiveIntoView | Scroll su mount, cambio active/pages/rotta Inertia e riattivazione del flag |

## Modalità di collaudo e revisione aperta

**Aggiornamento approvato:** MySplit 0.3.0 aggiunge ora la barra universale e i
vincoli richiesti; la precedente constatazione di assenza nel Legacy rimane storia
del recupero, non una limitazione della nuova versione. Default Package resizable=false;
la demo lo abilita esplicitamente. Attivazione catalogo e collaudo nella sezione MySplit.

**La fase Layout e navigazione non è completata.** MySplit ha ricevuto un riscontro
negativo e le altre unità richiedono un nuovo collaudo: tutte restano Da collaudare.
Indice /layout; otto pagine /layout/layout, /layout/split, /layout/pages, /layout/logo,
/layout/dropdown, /layout/dropdown-link, /layout/nav-link e /layout/responsive-nav-link.

Sette componenti preferiscono il **rendering diretto**, con iframe opzionale.
MyLayout rimane isolato per non aggiungere al parent contenitori globali e contesti
Core; il layout reale del Tester consente il confronto diretto osservativo, senza
montarne un secondo. MyUnsavedChanges si verifica nel frame MyPages, evitando guard
nel parent. DemoPlayground resta lo standard di entrambe le modalità.

LayoutSample è l’unico campione HOST: importa il componente Package e fornisce gli
stessi slot/binding adattati nei due contesti. Il diretto eredita Vue, Inertia,
Ziggy, MyConfig e MyTheme già presenti. L’iframe usa lo stesso CSS app.css mediante
la root view esistente, applica snapshot e preferenze/temporanei ammessi con le API
MyConfig originali e non avvia polling. manageSession=false nel MyLayout figlio.
Nessun catalogo/persistenza/servizio sostitutivo. Il bootstrap ordinario è invariato.

Il diretto imposta una larghezza **massima del contenitore**, non un viewport finto.
MySplit confronta window.innerWidth: restringere il contenitore non deve cambiare
il breakpoint del browser. L’iframe imposta invece width/height reali del documento;
il preset iniziale 1280 supera il default 1024 (il precedente 960 era già mobile).
MySplit ha un’altezza HOST definita in entrambi i campioni; senza altezza definita
in una pagina Vue ordinaria i contenuti restano nel flusso naturale e non si deve
promettere scroll interno vincolato. Dropdown ha un contenitore centrato e compatto,
per non collocare il menu all’estremità di una superficie larga oltre il visibile.

La diagnostica è un’osservazione HOST del DOM, non un’API Package: mostra viewport,
rettangoli del campione/pannelli, scrollWidth/scrollHeight, flex-direction, display,
gap calcolato, presenza del token MyTheme, binding realmente forniti e nomi degli
slot. È aggiornata dopo il rendering e al resize, con cleanup del ResizeObserver.
Non attesta un collaudo automatico. Se display non è flex o il token è assente,
verificare CSS/bootstrap del collaudatore prima di cambiare il componente.

Protocollo iframe: origin/source/channel verificati, handshake connect/ready al
load, configurazione reattiva e diagnostica. Errori di rendering visibili e nel log,
senza stack; funzioni e componenti sono descritti, non inviati come oggetti clonabili.
Non sono stati osservati in un browser errori CSS/handshake: sono controlli resi
verificabili, non cause dichiarate senza riscontro runtime.

I click Link sono annullati dall’HOST dopo la normale interazione; i button di
MyPages usano onBefore nel solo diretto. Nel frame il router globale viene
intercettato dopo il guard, consentendo Salva/Scarta/Annulla. Nessuna visita annullata
prova il successo di una navigazione. external=true usa la navigazione nativa reale;
il campione propone un frammento interno, e destinazioni esterne personalizzate
richiedono consapevolezza. Login/logout del frame sono intercettati; identità fittizia.

Guard MyUnsavedChanges solo nel documento MyPages: unregister allo smontaggio,
listener init per la durata del documento, eliminati distruggendo l’iframe. Nessun
nuovo login/logout o editor reale. L’indicatore nel MyLayout figlio non ha countdown
reale: il monitor operativo rimane quello del Tester principale. Fullscreen e
beforeunload dipendono dal browser. Gli eventi HOST restano distinti dagli emit reali.

## ApplicationLogo

Versione **0.1.0**, [sorgente](resources/js/Layout/ApplicationLogo.vue).

Dipendenze: .

### Props

| Nome | Tipo | Default | Vincoli |
| --- | --- | --- | --- |
| `src` | String | `null` | API HOST |
| `alt` | String | `'MyVueFramework'` | API HOST |

Eventi dichiarati: **nessuno**. Slot: `default`.

Logo elementare: img con src/alt, oppure span con slot default o alt come fallback.
Le classi HOST sono fallthrough; la dimensione img predefinita è h-20 w-20,
MyLayout può sovrascriverla. Nessun evento/metodo, autorizzazione o parametro
MyConfig. Nessuna palette propria: testo ereditato. Un’immagine deve avere alt
pertinente; l’HOST controlla l’URL, non viene caricato un logo remoto obbligatorio.

### Esempio HOST

```vue
<script setup>
import ApplicationLogo from '@MyVueFramework/Layout/ApplicationLogo.vue'
</script>
<template><ApplicationLogo alt="Applicazione HOST" /></template>
```

## Dropdown

Versione **0.3.0**, [sorgente](resources/js/Layout/Dropdown.vue).

Dipendenze: `vue`.

### Props

| Nome | Tipo | Default | Vincoli |
| --- | --- | --- | --- |
| `align` | String | `'right'` | API HOST |
| `width` | String | `'48'` | API HOST |
| `contentClasses` | String / Array / Object | `'py-1 bg-my-surface text-my-text'` | API HOST |

Eventi dichiarati: **nessuno**. Slot: `trigger`, `content`.

Contenitore relativo, contenuto assoluto z-50 aperto dal click sul wrapper trigger.
align=left usa start-0, qualsiasi altro valore end-0. width=48 applica w-48;
altri valori non vengono trasformati automaticamente in classi o pixel.
contentClasses sostituisce il gruppo di classi del contenuto e può essere stringa,
array o oggetto. Default surface/text; bordo da border.

Slot trigger riceve {open}, per aria-expanded sul controllo nativo HOST; slot
content contiene azioni reali. Lo stato resta interno: nessun emit né API imperativa.
Click nel contenuto, pointerdown esterno ed Escape chiudono; Escape restituisce
focus al primo controllo trigger. I listener globali vengono rimossi allo smontaggio.
Non impone role=menu, focus trap o navigazione a frecce: il contenuto è generico.
Lo slot trigger deve contenere un button/link o altro controllo progettato dall’HOST.

### Esempio HOST

```vue
<script setup>
import Dropdown from '@MyVueFramework/Layout/Dropdown.vue'
import DropdownLink from '@MyVueFramework/Layout/DropdownLink.vue'
</script>
<template>
  <Dropdown>
    <template #trigger="{ open }"><button type="button" :aria-expanded="open">Azioni</button></template>
    <template #content><DropdownLink as="button">Azione HOST</DropdownLink></template>
  </Dropdown>
</template>
```

## DropdownLink

Versione **0.2.1**, [sorgente](resources/js/Layout/DropdownLink.vue).

Dipendenze: `@inertiajs/vue3`.

### Props

| Nome | Tipo | Default | Vincoli |
| --- | --- | --- | --- |
| `as` | String | `'a'` | API HOST |
| `href` | String | `null` | API HOST |

Eventi dichiarati: **nessuno**. Slot: `default`.

as=button produce button type=button senza href; gli altri valori producono Link
Inertia con href. Lo slot default è contenuto reale. Nessun emit o metodo; click e
attributi rimangono fallthrough. Non trasforma qualsiasi stringa as in tag arbitrario.
Foreground ereditato e hover/focus su surface-hover/text e surface-active/text.
Integrazione con Dropdown verificata nella demo principale MyLayout e nel confronto.

### Esempio HOST

```vue
<script setup>
import DropdownLink from '@MyVueFramework/Layout/DropdownLink.vue'
function action() { /* azione HOST */ }
</script>
<template><DropdownLink as="button" @click="action">Esegui</DropdownLink></template>
```

## MyLayout

Versione **1.11.0**, [sorgente](resources/js/Layout/MyLayout.vue).

Dipendenze: `../Theme/bootstrap.js`, `../Config/useMyConfig.js`, `vue`, `@inertiajs/vue3`, `./ApplicationLogo.vue`, `./Dropdown.vue`, `./DropdownLink.vue`, `./NavLink.vue`, `./ResponsiveNavLink.vue`, `../Config/MyConfig.js`, `../Session/MySession.js`, `../Session/MySessionIndicator.vue`, `../Alert/MyAlertContainer.vue`, `../Modal/MyModalContainer.vue`, `../DocumentViewer/MyDocumentViewer.vue`, `../Events/useMyEvents.js`, `../Auth/useMyAuth.js`, `../Session/useMySession.js`, `../Data/useMyDataApp.js`.

### Props

| Nome | Tipo | Default | Vincoli |
| --- | --- | --- | --- |
| `appName` | String | `null` | API HOST |
| `homeRoute` | String | `'home'` | API HOST |
| `loginRoute` | String | `'login'` | API HOST |
| `logoutRoute` | String | `'logout'` | API HOST |
| `profileRoute` | String | `'profile.edit'` | API HOST |
| `sessionRoute` | String | `'api.user-activity.show'` | API HOST |
| `manageSession` | Boolean | `true` | API HOST |
| `publicMode` | Boolean | `false` | Opt-in solo presentazionale: navbar pubblica, senza Admin/menu utente/monitor |
| `publicAction` | Object | `null` | In publicMode: `{ href, label, fullReload? }`, unico link a destra, anche mobile |
| `sessionInterval` | Number | `10000` | MyConfig `layout.session_interval_ms` |
| `debug` | Boolean | `false` | API HOST |
| `fixedLayout` | Boolean | `true` | MyConfig `layout.fixed` |
| `showSessionTimeout` | Boolean | `false` | MyConfig `layout.show_session_timeout` |
| `resetDataOnLogout` | Array | `() => []` | API HOST |
| `AppLogo` | Object | `null` | API HOST |
| `dropdownComponent` | Object / Function | `null` | API HOST |
| `dropdownLinkComponent` | Object / Function | `null` | API HOST |
| `routeResolver` | Function | `null` | API HOST |
| `appLogo` | Object | `null` | API HOST |
| `backgroundImage` | String | `null` | API HOST |
| `backgroundOverlay` | Boolean | `false` | MyConfig `layout.background_overlay` |
| `vociDiMenu` | Array | `() => [ { route_name: 'home', active_when: ['dashboard', 'home'], label: 'Home', visible: true, }, { route_href: '/help', active_when: ['help'], label: 'Guida', visible: true, }, { route_name: 'about', active_when: ['about'], label: 'About', visible: true, }, ]` | API HOST |

Eventi dichiarati: `before-login`, `login-success`, `login-error`, `before-logout`, `logout-success`, `logout-error`, `logout`, `session-expired`, `session-checked`, `change`. Slot: `logo`, `topbar-right`, `user-menu-before`, `user-menu-after`, `mobile-user-menu-before`, `mobile-user-menu-after`, `header`, `default`.

Layout applicativo Inertia con menu desktop/mobile, header e footer debug. Richiede
page.props auth.user (o null), app.name/version e route resolver Ziggy. appName
prevale su app.name; appLogo prevale sull’alias AppLogo. In assenza di logo
personalizzato, il testo nella barra superiore usa lo stesso titolo applicativo
(`appName`, poi `app.name`, poi `MyApp`) invece del marchio del pacchetto.
Logo src/alt e slot logo espliciti restano prioritari. Nome utente/menu esistono
solo con identità; le autorizzazioni sono HOST.

MyLayout 1.11.0 aggiunge `publicMode` e `publicAction` senza modificare i default
storici. In modalità pubblica l'identità reale non è alterata: non mostra menu
utente, voce Admin o timer, non avvia il monitor MySession e non assegna
prerogative. Il link pubblico usa NavLink (oppure un link nativo quando
`fullReload` è true), il logo collega alla home anche se non Inertia.
Con menu pubblico vuoto non appare l'hamburger. Il menu opzionale resta
configurabile. Nessun controllo di sicurezza backend è affidato alla prop.
I layout HOST persistenti possono reagire a variazioni dell'identità/sessione.
Il resolver di rotte esplicito viene passato anche a MyMenu per risolvere i
menu locali senza sovrascrivere il catalogo globale. Il getter opzionale
`useMyMenu(menu, () => routeResolver)` conserva il resolver globale se omesso.

Il menu supporta label, route_name o route_href, active_when (stringa/array), visible,
badge/badgeColor e submenu a un livello. route_href prevale su route_name;
active_when determina il link attivo e propaga l’attività ai genitori. Non offre
API ricorsiva, disabled, icone, target esterno o scroll della voce attiva. Non
aggiungere questi campi credendo siano supportati. Le route dipendono dall’HOST.

Desktop da sm (640 px): gestione esistente click/hover, una voce aperta, pannello
contiguo all’intera area, uscita del mouse, click esterno in capture, Escape e
selezione chiudono il sottomenu. Touch/pen non attivano l’hover mouse. Mobile mantiene
hamburger e toggle del singolo gruppo; non è stato riscritto per i problemi desktop.
Le funzioni di apertura e chiusura precedentemente collaudate sono preservate.

fixedLayout=true rende navbar/header/footer fermi e main min-h-0 scrollabile;
false usa il flusso documento. Header esiste solo con slot; footer solo debug,
non esiste una prop o slot footer. Immagine cover e overlay semantico opzionale.
MyAlertContainer/MyModalContainer/MyDocumentViewer sono montati dal layout: evitare
layout completi annidati nella stessa applicazione.

manageSession=true (default) gestisce lo stesso MySession originale e conserva
l’integrazione esistente. false è un opt-out HOST: osservazione soltanto, nessun
avvio/configurazione/arresto del polling e ownership fornita ai figli. Cambiare il
flag può avviare/arrestare il monitor di cui questo layout ha assunto ownership;
non è un secondo motore sessione. bindMySessionConfig riceve impostazioni solo se
abilitato. La sessionRoute e il resolver sono configurati prima dell’avvio.
Non altera autenticazione Laravel o i suoi timeout; non disabilita CSRF.

Eventi: before-logout senza payload; da MyLayout 1.10.0 logout-success/logout
richiedono esito canonico MyAuth success (identità esplicitamente guest nella
risposta). logout-error espone soltanto reason/outcome/httpStatus, anche quando
l’esito è incerto. Un redirect o onSuccess da soli non certificano il logout. before-login/login-success/login-error/change
sono dichiarati ma non emessi dal codice attuale. session-expired/session-checked
hanno funzioni interne con payload pass-through, attualmente non collegate a
listener nel template: non promettere eventi automatici assenti. Apertura/chiusura
menu non espongono emit. In Tester sono osservazioni DOM HOST chiaramente distinte.

Token: header/header-text, footer/footer-text, background/text, surface/text,
overlay, navigation-hover/text, navigation-active/text, border, primary e badge
semantici tramite i sottocomponenti. Focus e aria-expanded sugli elementi originali.
Indicatore e composable rimangono i servizi già consolidati; nel frame non si
collaudano login/logout reali o scadenze. Prima della release verificare menu
utente/mobile anche dopo questa evoluzione.

### Esempio HOST

```vue
<script setup>
import { inject } from 'vue'
import MyLayout from '@MyVueFramework/Layout/MyLayout.vue'
const route = inject('route')
const menu = [{ label: 'Home', route_name: 'home', active_when: ['home'] }]
</script>
<template>
  <MyLayout :route-resolver="route" :voci-di-menu="menu">
    <template #header>Applicazione HOST</template>
    <p>Contenuto</p>
  </MyLayout>
</template>
```

## NavLink

Versione **0.2.2**, [sorgente](resources/js/Layout/NavLink.vue).

Dipendenze: `vue`, `../Theme/surfaceForeground.js`, `@inertiajs/vue3`.

### Props

| Nome | Tipo | Default | Vincoli |
| --- | --- | --- | --- |
| `href` | String | `Non dichiarato` | Obbligatoria. API HOST |
| `active` | Boolean | `false` | API HOST |
| `badge` | Number | `0` | API HOST |
| `badgeColor` | String | `'bg-my-danger'` | API HOST |

Eventi dichiarati: **nessuno**. Slot: `default`.

Link Inertia desktop con href obbligatoria. active modifica il bordo e assegna
aria-current=page; titolo/target/altre opzioni Link passano come attributi HOST.
badge deve essere numero positivo finito, altrimenti non viene mostrato.
badgeColor è una classe HOST; per classi semantiche supportate surfaceForeground
sceglie il token on-* coerente. Per classi arbitrarie il foreground è responsabilità HOST.
Nessun evento/metodo/slot icona o API disabled: slot default libero, render condizionale
HOST. currentColor eredita header-text in MyLayout; focus da token focus.

### Esempio HOST

```vue
<script setup>
import NavLink from '@MyVueFramework/Layout/NavLink.vue'
</script>
<template><NavLink href="/" active :badge="3">Home</NavLink></template>
```

## ResponsiveNavLink

Versione **0.3.0**, [sorgente](resources/js/Layout/ResponsiveNavLink.vue).

Dipendenze: `vue`, `../Theme/surfaceForeground.js`, `@inertiajs/vue3`.

### Props

| Nome | Tipo | Default | Vincoli |
| --- | --- | --- | --- |
| `as` | String | `'a'` | API HOST |
| `href` | String | `null` | API HOST |
| `active` | Boolean | `false` | API HOST |
| `badge` | Number | `0` | API HOST |
| `badgeColor` | String | `'bg-my-danger'` | API HOST |

Eventi dichiarati: **nessuno**. Slot: `default`.

Link Inertia mobile con bordo sinistro e superfici navigation-active/text o
navigation-hover/text; lo slot default è libero. Nessun breakpoint interno: MyLayout
ne determina la visibilità. badge/badgeColor come NavLink. active aggiunge aria-current.

as=button abilita il button nativo type=button, elimina href e permette il logout
mobile già richiesto da MyLayout senza Link privo di destinazione. Default as=a
conserva il comportamento Link; href è opzionale per il caso button. Non inventare
un evento custom: click è fallthrough. Nessun metodo esposto o disabled proprio.

### Esempio HOST

```vue
<script setup>
import ResponsiveNavLink from '@MyVueFramework/Layout/ResponsiveNavLink.vue'
function action() { /* azione HOST */ }
</script>
<template><ResponsiveNavLink as="button" @click="action">Esegui</ResponsiveNavLink></template>
```

## MyPages

Versione **2.1.1**, [sorgente](resources/js/Navigation/MyPages.vue).

Dipendenze: `../Config/useMyConfig.js`, `vue`, `@inertiajs/vue3`.

### Props

| Nome | Tipo | Default | Vincoli |
| --- | --- | --- | --- |
| `pages` | Array | `() => []` | API HOST |
| `active` | String | `null` | API HOST |
| `ariaLabel` | String | `'Navigazione tra pagine'` | API HOST |
| `scrollActiveIntoView` | Boolean | `true` | MyConfig `components.navigation.scroll_active` |

Eventi dichiarati: `navigate`. Slot: **nessuno**.

Navigazione piatta su button nativi, separatori esclusi da focus e attivazione.
Schema pagina: key, label, route_name, route_params, active_route (stringa/array),
href, external, target, action(page), icon (componente Vue), badge, tooltip,
visible, enabled e visit_options. key richiesta per elementi normali; visible=false
omette, enabled=false disabilita. Nessun sottomenu o slot; icone decorative.

active esplicito diverso da null confronta key; altrimenti active_route/route_name
usano Ziggy route().current. active='' forza nessuna voce: usare null per la rotta
automatica. Priorità action → route_name → href. navigate(page) è emesso prima
dell’azione/visita, non significa successo. Callback asincrone propagate senza un
nuovo protocollo di errore. Loading solo della visita Inertia, non delle action;
loading inizia in onStart, quindi un guard before che annulla non blocca il pulsante.
onStart HOST viene inoltrato; onFinish/onError/onCancel azzerano lo stato e inoltrano i callback HOST.

Frecce sinistra/destra con ciclo, Home/End e Invio/Spazio; ignorati disabilitati,
separatori e pulsanti attualmente in caricamento. Scroll dell’attivo reattivo anche
alla rotta Inertia e al parametro generale scrollActiveIntoView. Nessun metodo
esposto; sono tutti pulsanti con tabindex normale, non un widget ARIA tablist.

external=true usa window.open per target=_blank (noopener,noreferrer) oppure
window.location.href. Non è un’API autorizzativa o di validazione URL: l’HOST
fornisce destinazioni attendibili. Token: surface/text, selection/on-selection,
navigation-hover/text, disabled/text-disabled, border, focus e badge su surface-active/text.
Niente opacità sull’intero pulsante; spinner mantiene currentColor.

### Esempio HOST

```vue
<script setup>
import MyPages from '@MyVueFramework/Navigation/MyPages.vue'
const pages = [{ key: 'help', label: 'Aiuto', action: () => { /* azione HOST */ } }]
function onNavigate(page) { /* filtrare eventuali dati prima di registrarli */ }
</script>
<template><MyPages :pages="pages" @navigate="onNavigate" /></template>
```

## MyUnsavedChanges

Versione **1.0.0**, [sorgente](resources/js/Navigation/MyUnsavedChanges.js).

Dipendenze: `@inertiajs/vue3`, `../Modal/MyModal.js`, `../Alert/MyAlert.js`.


Eventi dichiarati: **nessuno**. Slot: **nessuno**.

Servizio JS di supporto, non componente da montare né servizio Core riaperto.
API pubblica: init():void (idempotente nel documento); register(options):unregister;
hasUnsavedChanges():boolean. options: label='Editor', isDirty=()=>false,
save=null e discard=null. Solo callback function valide vengono usate.

init intercetta router.before e beforeunload; register aggiunge un guard e restituisce
la funzione che elimina soltanto quel guard. Gli errori isDirty sono intercettati;
il salvataggio dei guard dirty è sequenziale, seguito da verifica hasUnsavedChanges.
Dialogo MyModal con Salva/Esci senza salvare/Annulla. Annulla non riprende la visita;
Save fallito o guard ancora dirty blocca e mostra MyAlert; scarto riprende la visita.
La visita viene ricostruita con le opzioni elencate dal modulo, non tutti i callback
Inertia arbitrari. Prefetch escluso. Il bypass autorizza la visita successiva.

Nessun emit pubblico, props o slot. Dipende da Inertia, MyModal e MyAlert e dai
rispettivi contenitori montati dall’HOST. init non restituisce teardown e non espone
destroy: usarlo nel bootstrap del documento, registrando/unregistrando gli editor.
Il playground lo isola nel documento iframe invece di aggiungere API o guard globali
al Tester principale. Il browser controlla l’avviso nativo di unload.

### Esempio HOST

```vue
<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import MyUnsavedChanges from '@MyVueFramework/Navigation/MyUnsavedChanges.js'
const dirty = ref(false)
let unregister
onMounted(() => {
  MyUnsavedChanges.init()
  unregister = MyUnsavedChanges.register({
    label: 'Editor HOST', isDirty: () => dirty.value,
    save: async () => { /* persistere realmente, poi */ dirty.value = false },
    discard: () => { dirty.value = false },
  })
})
onBeforeUnmount(() => unregister?.())
</script>
<template><label><input v-model="dirty" type="checkbox">Modifiche fittizie</label></template>
```

## MySplit

Versione **0.4.0**, [sorgente](resources/js/UI/MySplit.vue). Target framework 1.2.0.
Evoluzione approvata dello splitter, non recupero di una barra Legacy inesistente.
Un’istanza controlla due pannelli; altri pannelli si ottengono annidando istanze,
senza limiti prefissati. Stato dimensionale locale e persistenza opzionale tramite
MyDataApp; un registro volatile rileva chiavi concorrenti duplicate.
Dipendenze: Vue 3, useMyConfigProps, MyDataApp, ResizeObserver e Pointer Events.

### Props definitive

| Prop | Tipo / default | Semantica |
| --- | --- | --- |
| persistenceKey | String, null | Chiave stabile: abilita persistenza se il contesto MyDataApp è autenticato |
| persistent | Boolean, true | false forza il comportamento volatile, anche con una chiave |
| orientation | String, auto | horizontal, vertical, auto; auto confronta il viewport con il breakpoint |
| resizable | Boolean, false | Barra e interazione pointer/tastiera; false non rende separatori interattivi |
| firstSize | Number/String, null | Misura iniziale o aggiornamento esterno del primo pannello |
| minFirstSize / maxFirstSize | Number/String, null | Limiti indipendenti del primo pannello |
| minSecondSize / maxSecondSize | Number/String, null | Limiti indipendenti del secondo pannello |
| preserveFirstSize | Boolean, false | Mantiene il primo pannello al variare del contenitore |
| preserveSecondSize | Boolean, false | Mantiene il secondo; con entrambi true prevale il primo |
| resizerSize | Number, 6 | Ingombro grafico in px; non negativo, limitato allo spazio effettivo |
| gap | String/Number, '4' | Stringa numerica: scala Tailwind Legacy; numero: px; lunghezze CSS, null=0; chiavi HOST precompilate come fallback |
| breakpoint | Number, null → MyConfig | Alias moderno della soglia responsive |
| leftWidth | String, '320px' | Alias Legacy/fallback iniziale orizzontale quando firstSize è null |
| collapseBreakpoint | Number, 1024 | Alias Legacy collegato a layout.split_breakpoint_px |
| reverse | Boolean, false | Inverte solo l’ordine fisico orizzontale; primo pannello a destra |

Numeri e stringhe numeriche sono px; supportati px, %, rem, em e, per compatibilità,
vh/vw. Le percentuali dei pannelli si riferiscono allo **spazio utile dei pannelli**, esclusi gap
ed eventuale barra; gap percentuale usa invece il contenitore prima delle sottrazioni. rem usa la radice documento, em il font del componente. Il motore
rilegge contesto CSS al layout/resize. Lunghezze calc/arbitrarie restano pass-through
solo nel percorso Legacy; nel motore numerico sono invalide, non vengono eseguite.
Null significa assenza: min=0, max=illimitato; firstSize nullo usa leftWidth su X,
metà dello spazio su Y. Gli input percentuali definiscono la misura iniziale, poi
l’adattamento segue preserve; non sono una percentuale rigida ripetuta a ogni resize.

Precedenza: firstSize non nullo prevale su leftWidth; breakpoint non nullo prevale
su collapseBreakpoint. Il moderno breakpoint usa lo stesso parametro MyConfig,
senza chiave equivalente duplicata. Le props configurabili mantengono lock HOST,
props esplicite e gerarchia MyConfig originale. firstSize e i quattro limiti sono
locali, non catalogati. Nessun aggiornamento dello storage durante il drag.

### Slot e compatibilità 0.2.2

Slot universali **first/second**; left/right rimangono alias. La presenza di first
prevale su left anche se il contenuto è vuoto; analogamente second su right.
Non cambiano significato con l’orientamento. Il ref del componente espone resetSizes().

Senza nuove misure/vincoli, preserve o orientamento esplicito, con i nuovi default
MyConfig (auto/false), il percorso Legacy conserva leftWidth orizzontale, gap,
reverse, responsive viewport e compressione mobile corretta in 0.2.2. I due pannelli
verticali sono comprimibili con base auto e scroll interno. L’uso dei soli slot
nuovi non impone la barra. Le configurazioni HOST esistenti di split_left_width e
split_breakpoint_px sono mantenute. Abilitare resizable/configurazioni nuove attiva
il motore universale. Una volta attivato, l’istanza rimane universale fino allo
smontaggio: disabilitare resizable rimuove la barra senza perdere le misure.
Un’esplicita orientation='auto' usa il motore universale anche
senza drag. Il percorso Legacy non emette snapshot numerici di resize.

### Motore dimensionale unico

L’asse cambia soltanto la lettura X/Y: stessa risoluzione di unità, vincoli e
preservazione in entrambi gli orientamenti. Dimensione disponibile dal client box
meno padding; bordo escluso dal client box. Gap effettivo limitato al contenitore;
con barra viene ripartito sui due lati, mantenendo lo stesso gap totale. Barra
limitata allo spazio residuo. `usefulSize = containerSize - gapSize - resizerSize`.
I pannelli hanno min-width/min-height:0, overflow:auto e basi CSS controllate; lo
spazio libero non fa crescere un pannello oltre il suo massimo.

1. Risolvere i minimi/massimi nelle unità richieste. Valori non validi, negativi o
   non finiti diventano fallback e producono issues invalid:nomeProp. Breakpoint
   invalido → 1024; resizerSize invalido → 6. Nessun valore negativo/NaN nel layout.
2. Minimo oltre il massimo dello stesso pannello: prevale il minimo, massimo
   effettivo elevato al minimo, issue first/second:min-above-max.
3. Somma dei minimi oltre lo spazio utile: minimi ridotti proporzionalmente allo
   spazio reale, senza overflow; limite effettivo della barra unico, issue
   minimums-exceed-space. Nessun rapporto fisso 50% introdotto.
4. Somma dei massimi finiti inferiore allo spazio: entrambi ai massimi, residuo
   esplicito unusedSpace, issue maximums-leave-space. Il residuo resta in fondo
   al flusso flex (a sinistra se row-reverse). Nessuna violazione dei massimi.
5. Caso compatibile: primo fra max(minFirst,U-maxSecond) e min(maxFirst,U-minSecond);
   secondo=U-primo. Gli ARIA min/max usano questi limiti effettivi.

Contenitore nullo/nascosto: snapshot zero e interazione disabilitata, memoria e
modello conservati; non viene emesso update:firstSize=0 per il solo nascondimento.
ResizeObserver e richiesta RAF accorpano i cambi del contenitore, senza polling;
misure/layout identici non generano una nuova serie di emissioni. Un’altezza
vincolata del padre è necessaria per lo splitter verticale universale: senza altezza
utile non può inventare spazio. Sul percorso Legacy l’altezza auto resta naturale.

### Preservazione e controllo esterno

Memoria indipendente per horizontal/vertical; una larghezza trascinata non diventa
implicitamente un’altezza. Se esiste già memoria dell’asse, viene ripresa e adattata.
Un firstSize esterno nuovo riguarda l’asse corrente; l’eco del v-model non lo resetta.
La prima misura di ogni asse usa il firstSize iniziale al mount, risolto nelle
proprie unità, oppure il fallback; gli aggiornamenti esterni successivi riguardano
soltanto l’asse attivo e non riscrivono il seed dell’altro. Una larghezza trascinata
restituita dal v-model non diventa quindi il seed verticale. Rimontare per azzerare
entrambi i riferimenti senza persistenza; da 0.4.0 resetSizes() ripristina i default
anche in presenza di preferenze (contratto sotto).

- Entrambi false: conserva il rapporto primo/(primo+secondo) delle misure raggiunte,
  adattandolo allo spazio corrente e poi ai limiti.
- Primo true: conserva primo px, secondo assorbe la variazione.
- Secondo true: conserva secondo px, primo assorbe la variazione.
- Entrambi true: primo prioritario, secondo assorbe il residuo.

I limiti prevalgono su preserve. La misura risultante diventa il riferimento del
resize successivo nel comportamento volatile. Con persistenza attiva la preferenza
originaria rimane invece autorevole e sopravvive alla compressione temporanea.
Preserve non blocca il drag. Ogni drag/keypress aggiorna la memoria dell’asse.
Modificare firstSize o il fallback leftWidth applicabile rivaluta richiesta e vincoli,
senza salvare una preferenza: contratto di precedenza sotto.

### Barra, pointer e accessibilità

Pointer Events e capture locale: mouse/touch/penna, solo puntatore primario e tasto
principale. Zona di contatto almeno 24 px, senza aumentare l’ingombro grafico scelto.
Nessun listener pointer globale né modifica degli stili del documento; touch-action
none sulla barra e user-select none nello splitter solo durante il drag. Pointerup
conclude; pointercancel/lostcapture/disabilitazione/orientamento/unmount concludono
con cancelled=true mantenendo la misura raggiunta. Capture rilasciata in modo idempotente.

role=separator, aria-controls con ID univoco del primo pannello, etichetta accessibile,
orientamento ARIA fisico della barra (vertical su X, horizontal su Y), value min/max/
now in px. Focus visibile; Frecce sinistra/destra su X, su/giù su Y, passi 10 px o
50 con Shift; Home/End limiti effettivi. Con reverse i segni X seguono il movimento
fisico. Quando non c’è un intervallo valido, barra non focalizzabile e aria-disabled.
Con resizable=false nessun separatore interattivo. Non esistono collasso, chiusura,
doppio click reset o altri controlli non approvati.

### Eventi e payload

- resize-start: inizio pointer o singolo comando tastiera effettivo.
- resize: nuovo snapshot di dimensioni/vincoli/configurazione, anche init/container/
  props/orientation/layout; non è una promessa di interazione utente.
- resize-end: fine pointer o comando tastiera, cancelled esplicito.
- update:firstSize: **Number in px**, senza conversione in stringa CSS. Le misure interne sono
  stabilizzate a 0,0001 px nelle posizioni intermedie; gli estremi restano esatti.
  Emesso per nuove misure e correzioni di richieste esterne clampate; eco deduplicata.
  Funziona anche senza listener/v-model: in questo caso rimane stato interno.

Snapshot: orientation, requestedOrientation, firstSize, secondSize, containerSize,
usefulSize, gapSize, resizerSize, unusedSpace, barPosition (offset logico della barra
dal lato primo pannello; null senza barra), limits:{min,max}, constraints:
{minFirst,minSecond,maxFirst,maxSecond} (massimo illimitato=null), issues:[],
preserveFirstSize, preserveSecondSize, dragging, source e cancelled. Tutte le misure
sono px; source può essere pointer/keyboard/init/container/props/orientation/layout.
Nessun DOM, PointerEvent o dato utente nel payload. Nessuna emissione duplicata per
lostcapture dopo pointerup, né riscrittura infinita del modello dopo il clamp.

### Annidamento e MyTheme

Ogni istanza ha memoria, capture, ID, observer e RAF propri. Eventi pointer/tastiera
interattivi non propagano ad altri separatori. Il contenitore misurato è quello
della singola istanza, quindi resize dei genitori aggiorna i figli tramite RO;
nessuna profondità massima. Auto rimane legato al viewport, non alla colonna stretta:
usare orientamenti espliciti quando la gerarchia deve essere indipendente dal viewport.

Token della barra: surface-alt, surface-active, text-muted per la linea normale,
primary per hover/drag, focus per outline; nessuna opacità globale o colore fisso.
Palette 20 temi/63 token invariate. Contrasto statico minimo sui 20 temi:
linea normale text-muted/surface-alt 7,86:1; linea attiva primary/surface-active
4,50:1; focus/surface-alt 5,04:1. Verifica visiva e focus reale restano manuali. Gli sfondi dei contenuti rimangono responsabilità
HOST; layout/overflow sono CSS locali e non dipendono da classi Tailwind costruite.

### MyConfig e attivazione

Layout.json 0.1.0 → **0.2.0** aggiunge split_orientation=auto, split_resizable=false,
split_resizer_size_px=6, split_preserve_first_size=false e split_preserve_second_size=false,
tutti prefissati layout. Enum orientamento guidato; spessore generale 0..64.
Parametri pubblici, amministrabili, overridable secondo il motore e i Gate esistenti.
I limiti dei pannelli restano locali. Installer, Artisan e MyConfig.vue consumano lo
stesso catalogo JSON attraverso ConfigCatalog/MyConfigService: nessun ramo parallelo.
Nessuna migration; per DB già inizializzato serve attivazione esplicita del nuovo hash.

Da Tester, con i consensi console HOST esistenti, leggere la revisione:

```sh
clear
php artisan myvue:config --list
```

Dopo aver gestito eventuali vecchi worker secondo il normale deployment HOST,
inserire la revisione stampata e verificare/applicare l’attivazione:

```sh
clear
read -r -p "Revisione MyConfig stampata da --list: " split_catalog_revision
if php artisan myvue:config --activate-catalog --revision="$split_catalog_revision" --dry-run; then
    php artisan myvue:config --activate-catalog --revision="$split_catalog_revision"
    php artisan myvue:config --list
fi
```

Procedere alla seconda attivazione solo se l’anteprima è valida; confermare il
prompt del comando. Un conflitto di revisione richiede rilettura e nuova anteprima.
Poi usare --customize o Configurazione web (Gate admin). Questi comandi sono istruzioni
manuali, non eseguiti durante lo sviluppo; nessun installer o gestore di dipendenze
necessario per aggiornare un catalogo già installato.

### Esempi HOST

```vue
<script setup>
import { ref } from 'vue'
import MySplit from '@MyVueFramework/UI/MySplit.vue'
const panelSize = ref(300)
</script>
<template>
  <div style="height: 500px">
    <MySplit v-model:firstSize="panelSize" orientation="horizontal" min-first-size="200px"
      max-first-size="500px" min-second-size="200px" preserve-first-size resizable>
      <template #first>Navigazione</template>
      <template #second>
        <MySplit orientation="vertical" first-size="70%" min-first-size="100px" min-second-size="80px" resizable>
          <template #first>Editor</template><template #second>Console</template>
        </MySplit>
      </template>
    </MySplit>
  </div>
</template>
```

Persistenza **esplicita HOST** con API MyDataApp reali, dopo il bootstrap del
contesto app/utente già previsto dall’HOST. La demo non applica questo esempio:

```vue
<script setup>
import MySplit from '@MyVueFramework/UI/MySplit.vue'
import { MyDataApp } from '@MyVueFramework/Data/MyDataApp.js'
MyDataApp.init({ items: {
  'host.layout.panelSize': { default: 300, scope: 'user', storage: 'local', lifetime: 'permanent' },
} })
const panelSize = MyDataApp.use('host.layout.panelSize')
</script>
<template>
  <div style="height: 500px">
    <MySplit v-model:firstSize="panelSize" orientation="horizontal" resizable>
      <template #first>Albero</template><template #second>Editor</template>
    </MySplit>
  </div>
</template>
```

### Demo e procedura manuale 0.3.0

/layout/split mantiene DemoPlayground, diretto/iframe e campione condiviso. Default
HOST resizable=true esplicito (Package false); controlli per tutte le props, editor
unità/null e slot nuovi/alias. 15 scenari: horizontal, vertical, auto, non resizable,
min/max, preserve primo/secondo/entrambi, annidati, lungo, v-model, conflitti, resize
contenitore, tastiera e temi. Tema soltanto dal contesto autorizzato MyConfig.

1. Attivare il catalogo con la procedura sopra; aprire la demo. Verificare subito
   la barra, misure DOM ed eventi originali, senza configurazione preliminare.
2. Trascinare con mouse/touch/penna in entrambi gli orientamenti, anche fuori dal
   separatore; rilasciare/cancellare, disabilitare resizable o cambiare orientamento
   durante il drag. Nessuna selezione, scroll pagina o risorsa persistente dopo uscita.
3. Provare keyboard, Home/End/Shift e ARIA contro limits effettivi; resizable=false
   deve rimuovere completamente il controllo interattivo.
4. Min/max numeri, px, %, rem/em e null; invalidi/negativi, min>max, minimi eccedenti,
   massimi insufficienti, spessore/gap e contenitore zero/nascosto. Verificare issues,
   unusedSpace, misure non negative, ritorno dalla visibilità senza modello azzerato.
5. Ridimensionare il contenitore in ogni combinazione preserve. Trascinare e ripetere:
   il riferimento deve essere la misura appena raggiunta. Con entrambi false verificare
   proporzioni; con entrambi true priorità primo. Passare X/Y/X e verificare memoria distinta.
6. v-model: trascinare, osservare il valore numerico e modificare firstSize dal controllo
   HOST; verificare normalizzazione/clamp e assenza di loop o doppie emissioni.
7. Annidati in entrambi i pannelli: trascinare figlio e padre, verificare observer,
   scroll indipendenti, ID e log identificati per istanza. Nessun limite di profondità.
8. Confermare i casi Legacy: soltanto leftWidth/collapseBreakpoint/reverse/gap e
   slot left/right, nessuna barra per default; first/second e props moderne prevalgono.
9. Ripetere diretto/iframe, viewport automatico, MyLayout fisso/dinamico, altezze
   esplicite, contenuti lunghi, tutti i temi e focus/hover/drag. Confrontare codice
   generato con props e stato; variante v-model aggiorna solo RAM, mai storage automatico.

Tutta la fase Layout resta **Da collaudare**. Nessuna build/suite/browser automatico
eseguito: controlli statici non attestano drag, accessibilità o resa visiva reali.

## Procedura di collaudo manuale

Mantenere Apache/PHP-FPM e Vite esistenti. Soltanto se config/rotte sono in cache,
dalla directory Tester:

```sh
clear
php artisan config:clear
php artisan route:clear
```

1. Indice /layout con utente ordinario e amministratore; guest deve essere rinviato
   al login. Versioni effettive degli header, otto collegamenti e guard integrato
   devono corrispondere al registro. Aprire/chiudere un’anteprima alla volta.
2. In ogni playground modificare props/slot/viewport, usare il reset e confrontare
   codice dinamico, props effettive e registro. JSON invalido deve mantenere l’ultimo
   valore valido; eventuali errori di rendering nel frame sono segnalati come HOST,
   senza stack. Il layout principale non deve cambiare.
3. MyLayout desktop: click su un genitore, spostamento nel sottomenu, uscita totale,
   ritorno, altro genitore, click esterno, Escape e selezione. Deve restare un solo
   menu aperto; nessuna chiusura prematura. Verificare anche focus/tastiera e badge.
4. Viewport 375/768/1280: il breakpoint reale MyLayout è sm=640px, quindi tablet
   può usare già il desktop. Provare hamburger, gruppi, menu utente e logout
   intercettato. Verificare aria-expanded e aria-current. Nessuna richiesta logout
   o polling nel frame; il layout principale continua il proprio monitor.
5. MyLayout: omettere/ripristinare header e logo, topbar e slot utenti/mobile;
   debug mostra il footer. fixed true/false, immagine/overlay, contenuti lunghi,
   scroll main e sticky HOST. Cambiare gli override generali da contesto autorizzato,
   verificare omissione della prop, override esplicito e lock HOST.
6. MySplit: larghezza, gap 0/1/3/4/1.5/px, reverse, breakpoint modificato senza
   resize manuale e parametro generale. Viewport intorno alla soglia; contenuti
   lunghi in entrambi i pannelli, altezze HOST e varianti annidate. Per drag/vincoli seguire la procedura MySplit 0.3.0 sopra; questi controlli Legacy
   restano un sottoinsieme del collaudo. Verificare assenza di landmark main multipli.
7. MyPages: active esplicito e null, route_params, active_route stringa/array,
   badge/icone, separatore, visible/enabled. Frecce/Home/End/Invio/Spazio devono
   ignorare voci disabled; scroll dell’attivo dopo modifiche e riattivazione parametro.
   navigate deve precedere action/visita; l’HOST indica le visite annullate.
8. MyUnsavedChanges: callback disattivata, flag editor dirty, prima voce di MyPages.
   Provare Annulla, Scarta, Salva, errore di salvataggio, poi nuovo tentativo e
   editor allineato. Solo stato fittizio nel frame; verificare cleanup uscendo dalla
   pagina. Per beforeunload usare il documento isolato, secondo le policy browser.
9. Dropdown: trigger da tastiera, contenuto, esterno, Escape e ritorno focus;
   align left/right, contentClasses stringa/array/oggetto, slot omessi. Link:
   active/badge/aria-current e button nativo senza href. ApplicationLogo: testo,
   slot e immagine locale con alt; nessuna dipendenza da logo remoto.
10. Tutti: temi chiari/scuri e altri temi del catalogo, hover/focus/active/disabled,
    testi lunghi, zoom, finestra bassa, sticky e schermo intero. Eventi recenti e
    completi devono restare isolati e filtrati. Nessun dato sensibile nei registri.

Le verifiche statiche non costituiscono collaudo funzionale. In questa fase non
sono eseguite build, installazioni, migration, seeder, suite o operazioni Git.

## Riesame delle nove unità — storico precedente a MySplit 0.3.0

Confronto: sorgenti correnti prima di questa revisione, Legacy/3/MyFramework/1.1.4,
tutte le 11 copie MySplit Legacy (contenuto identico) e snapshot Package disponibili prima della fase.
Nessuna operazione Git. Dropdown/DropdownLink erano sostituzioni Package: non sono
presenti originali Legacy locali, quindi nessuna equivalenza storica viene inventata.
Il confronto AST di API/funzioni è strutturale e semantico, non un collaudo visivo.

| Unità / versione risultante | Origine, causa e intervento | Legacy / modalità consigliata / limiti |
| --- | --- | --- |
| MyLayout 1.6.0 (invariata) | Nessun nuovo difetto Package dimostrato. Tester mascherava operazioni reali con intercettazioni e mostrava solo le props selezionate: ora binding e misure effettivi sono disponibili. Nessuna riscrittura del menu/sessione. | Nessuna prop/evento rimosso; toggle mobile/href/active/logout invariati rispetto al Legacy; gestione desktop mantiene le correzioni collaudate. Iframe per le variazioni; layout reale del Tester per osservazione diretta. Eventi dichiarati non collegati restano documentati. |
| MySplit 0.2.1 → 0.2.2 | **Sintomo segnalato:** barra assente per contratto storico, non regressione. **Altro difetto Package individuato:** shrink-0 del sinistro mobile e flex-basis 0 del destro potevano azzerare il secondo pannello. Ora shrink su entrambi e base auto del destro solo in mobile. **Tester:** preset 960 era già sotto 1024; ora 1280, diretto predefinito e altezza esplicita, slot distinguibili. | Limite già presente nel Legacy, non una funzionalità rimossa. Props/slot/reverse desktop e gap conservati. Diretto e iframe da confrontare; breakpoint del viewport, nessun resizer/min-max. leftWidth e reverse agiscono sul layout orizzontale. |
| MyPages 2.1.1 (invariata) | Nessun nuovo difetto Package dimostrato. **Tester:** callback/icone/guard di sicurezza cambiavano i binding senza mostrarli, codice/anteprima potevano divergere. Adapter comune e diagnostica esplicita; guard per-visita nel diretto, guard globale solo nel frame. | Nessuna prop/evento rimosso, 14 funzioni operative identiche al Legacy; differenze rotta reattiva/loading corretto già documentate. Diretto per pagine/icone/tastiera; iframe per MyUnsavedChanges. Visite annullate non verificano richieste riuscite/loading di rete. |
| ApplicationLogo 0.1.0 (invariata) | Nessun difetto Package individuato. Il testo alt non sostituisce uno slot esplicito, né il testo sotto un’immagine: controllo chiarito nel Tester e campione comune. | Asset storico rigido sostituito intenzionalmente da src/alt/slot nell’adattamento HOST precedente. Nessuna regressione funzionale nell’ultima fase. Diretto consigliato, iframe opzionale. URL immagine e alt sono responsabilità HOST. |
| Dropdown 0.3.0 (invariata) | **Tester:** un root block largo, align=right e l’area ritagliata spostavano il menu fuori dalla zona visibile. Wrapper HOST centrato/compatto; stesso contenuto DropdownLink nella demo e nel codice. Package invariato. | Originale Legacy non disponibile; snapshot Package conserva toggle, esterno, Escape, width e slot. Diretto consigliato, iframe confronto. Nessuna API a frecce/focus trap; width diverso da 48 non è implementato. |
| DropdownLink 0.2.1 (invariata) | Nessun difetto Package individuato. href non ha effetto con as=button, per contratto; messaggio esplicito e campione comune. Visite intenzionalmente annullate dall’HOST. | Nessun originale Legacy locale; snapshot Package senza perdita di comportamento. Diretto consigliato. Il risultato della visita reale non viene certificato dal click annullato. |
| NavLink 0.2.2 (invariata) | Nessun difetto Package individuato. Solo iframe mascherava contesto/eredità e navigazione: ora diretto, misure e binding reali, stesso slot nel codice. | Props/eventi originali conservati; differenze semantiche di colore/focus/aria già documentate. Diretto consigliato; iframe opzionale. Badge solo positivo finito; nessun disabled proprio. |
| ResponsiveNavLink 0.3.0 (invariata) | Nessun nuovo difetto Package individuato. Il componente non cambia visibilità da solo: la responsabilità è MyLayout/HOST. Tester chiarisce as=button senza href e consente diretto. | Nessuna prop/evento rimosso; supporto nativo button precedente corregge il logout mobile senza eliminare Link. Diretto e integrazione MyLayout. Non è un simulatore di breakpoint autonomo. |
| MyUnsavedChanges 1.0.0 (invariata) | Tutte le 12 funzioni operative coincidono col Legacy, escluse note/import normalizzati. **Tester:** guard e cancellazione visita devono essere distinti; controlli dirty/errore attivi solo in iframe, stato e log espliciti. Nessuna modifica al servizio. | Nessuna regressione identificata dall’analisi. Iframe MyPages raccomandato, nessun guard dimostrativo nel parent. init non offre teardown pubblico; durata documento, unregister per editor, unload deciso dal browser. |

Questa era la conclusione della revisione 0.2.2. La successiva specifica approvata
è implementata in MySplit 0.3.0, documentato sopra; le limitazioni storiche sul
resizer non descrivono più la nuova API.

### Evidenza del dimensionamento MySplit

Analisi del flex, non misurazione browser: con altezza 480, gap 16 e base naturale
800 per il sinistro, shrink-0 consumava già più dei 464 disponibili; il destro
flex-1 poteva ridursi a zero. La patch rende comprimibili entrambi e usa base auto
per il destro verticale: con basi naturali 800/800 l’algoritmo ripartisce lo spazio
in 232/232, lasciando lo scroll ai pannelli. Nessuna quota 50% è imposta nel codice.
Un sinistro desktop esplicitamente più largo del contenitore rimane una scelta HOST
che può togliere spazio al destro: non si inventa una nuova min-width pubblica.

### Procedura correttiva di collaudo

1. Aprire /layout/split in **diretto**: il campione deve ricevere gli slot left/right;
   misure del contenitore, display flex e token MyTheme devono essere visibili.
   Verificare leftWidth/gap/reverse sopra la soglia del browser, con override espliciti.
2. Restringere la finestra reale sotto 1024 e attivare contenuti lunghi: entrambi i
   pannelli devono avere altezza positiva e scroll utilizzabile. Ripetere in iframe
   375/768/1280, a 240/480/900 di altezza, confrontando i rettangoli reali.
3. Cambiare collapseBreakpoint senza resize e tramite MyConfig autorizzato; il
   layout deve reagire subito. Omettere/forzare props, provare reverse, gap 0/1.5/4/px,
   slot omessi, testi brevi/lunghi e contenitore normale con altezza auto.
4. Sul normale HOST Vue usare l’esempio MySplit della guida con altezza 400, quindi
   senza altezza fissa: controllare rispettivamente scroll interno e flusso naturale.
   In MyLayout il contenitore deve ricevere altezza dal main; nessun secondo main.
5. Ripetere i sette componenti diretti e confrontarli con l’iframe mantenendo props
   e slot identici. Verificare i binding ricevuti, l’elenco slot e il codice generato;
   non confondere larghezza massima del contenitore con viewport.
6. Dropdown: trigger, menu allineato, contenuto cliccabile, esterno ed Escape/focus;
   Logo: src/alt e slot assente; Link: active, badge, as e href nelle combinazioni
   pertinenti. MyPages: callback, icone, navigate e tastiera; il guard globale solo
   nell’iframe. Nessuna conferma di successo per le visite di sicurezza annullate.
7. MyLayout: ripetere desktop/mobile, passaggio al sottomenu, uscita totale,
   altro menu, esterno, Escape, selezione, fixed/dynamic e overlay con immagine.
   Confrontare con il layout reale di Tester senza montarne un altro nel parent.
8. Chiudere/cambiare modalità e navigare via: niente guard, overlay o listener del
   campione residui. Se il frame non si collega o mancano CSS/token, segnalare la
   diagnostica HOST; non classificare il caso come difetto Package senza distinguerlo.

Nessun collaudo browser eseguito dall’agente; la causa di ogni ulteriore sintomo
specifico richiede il riscontro delle misure reali. La fase resta aperta.

## MyLayout 1.7.0 — MyMenu opt-in, 2026-12-06

Nuove props menu/sidebarMenu/userMenu (stringa ID o array; default null).
MyMenu integra navigazione gerarchica desktop/mobile/sidebar/utente usando una
sola definizione. Null mantiene il ramo storico vociDiMenu senza modifiche;
props/slot esistenti conservati. Nessun singleton Core nuovo o avvio aggiuntivo
MySession. [API Menu](MENU_API.md), [cataloghi/layout nativi](PAGES_API.md).
MyPages.vue 2.1.1 storico rimane il navigatore UI; il nuovo catalogo non lo sostituisce.
Nuovo perimetro Da collaudare; verifiche e build non estendono collaudi precedenti.

## MyLayout 1.8.0 — accesso Admin nativo

Prop `showAdmin: Boolean = true`, default reattivo `layout.show_admin` MyConfig;
prop esplicita, anche false, mantiene la precedenza. Non attribuisce privilegi.
MyInertia fornisce il collegamento autorizzato `administration.admin`, MyGroups
le prerogative effettive. Infrastruttura disattivata, guest o utente ordinario:
nessun collegamento. Desktop/mobile adottano NavLink/ResponsiveNavLink originali
e token MyTheme. Deduplica destinazioni visibili anche in sottomenu/MyMenu,
sidebar e menu utente; non deduplica in base al solo testo “Admin”.
Non richiede Menus.js, nuove entry o wrapper HOST. Layout proprietari indipendenti.
API motore e procedure: ADMINISTRATION_API.md. Nuovo flusso Da collaudare.

## MySplit 0.3.1 — separatori discreti e composizione amministrativa

Linea visibile da 1px con border-strong MyTheme, fondo neutro/trasparente; hover
primary e focus esplicito. Area sensibile minima da 24px già esistente preservata:
non confondere larghezza disegnata e bersaglio del puntatore. Nessuna modifica al
solver, ai limiti, a Pointer Capture o ai contratti resize-start/resize/resize-end.

MyAdministration 0.4.0 compone lo split esterno navigazione/area operativa per tutte
le sezioni; MyGroups 0.4.0 mantiene quello interno albero/scheda. Lo split esterno è
orizzontale e ridimensionabile da desktop, verticale con navigazione scorrevole su
mobile. Navigazione compressa: 60px desktop / 48px mobile; larghezza estesa ricordata
separatamente e ripristinata all’espansione. Minimi desktop 190px navigazione / 320px
area operativa, con i consueti vincoli MySplit quando lo spazio è insufficiente.

Persistenza HOST: ascoltare soltanto resize-end, ignorare cancelled e salvare solo
source pointer o keyboard. Non collegare direttamente un valore MyDataApp persistente
a ogni evento resize/update:firstSize: si scriverebbe durante ogni movimento.
Le riconciliazioni automatiche container/props/orientation non sono scelte dell’utente.

## MyLayout 1.9.0 e feedback operativo

MyBusy attivato una volta nel bootstrap riusa il progress nativo Inertia; MyLayout
aggiunge annuncio accessibile e avviso prolungato. Lo scope blocking application
riguarda soltanto i contenuti, con inert/focus e overlay sotto MyModal; il polling
silent non imposta aria-busy globale. Nessun nuovo componente grafico o token.
SDK indipendente per layout HOST in BUSY_API.md. Collaudo visivo/focus residuo.

## Correzione del setup MyLayout 1.9.1 — 2026-12-07

Corretto useMyBusy: l’import era nel commento dell’header anziché nello script
setup. Nessuna modifica delle API o dell’architettura MyBusy. Audit dei riferimenti,
build e montaggio effettivo in Chrome con bundle produzione Tester e dati isolati
positivi; nessun errore JavaScript iniziale. Il rendering della dashboard autenticata
usa un payload dimostrativo isolato, senza sessioni reali o aggiramento del backend.

## MySplit 0.4.0 — persistenza nativa e precedenza

```vue
<script setup>
import { ref } from 'vue'
import MySplit from '@MyVueFramework/UI/MySplit.vue'
const split = ref(null)
</script>
<template>
  <button type="button" @click="split.resetSizes()">Ripristina dimensioni</button>
  <MySplit ref="split" persistence-key="admin.groups.workspace" :resizable="true" first-size="35%">
    <template #first>Elenco</template><template #second>Dettaglio</template>
  </MySplit>
</template>
```

L’HOST inizializza una sola volta MyDataApp con appName e userKey stabili. Senza
contesto inizializzato/autenticato (guest incluso), o con persistent=false, tutto
rimane volatile. Nessuna inizializzazione di identità o cancellazione di dati HOST
nel componente. HTML id non è una chiave di persistenza. Usare una persistenceKey
distinta per ciascuna istanza simultanea, anche annidata; riutilizzarla fra pagine
per riprendere la stessa preferenza. Ammessi 1..120 caratteri alfanumerici, punto,
trattino, underscore e due punti; inizio alfanumerico, segmenti punto non vuoti,
nessun segmento __proto__/prototype/constructor. Collisioni simultanee: seconda
istanza volatile, evento persistence-error con reason=duplicate-persistence-key.
Altri reason: invalid-persistence-key, invalid-saved-size, storage-unavailable.
MyDataApp resta responsabile del fallback dello storage eventualmente indisponibile.

La chiave interna è myvue.split.<persistenceKey>, scope user, local/permanent;
non impostata per il reset logout/login. Record version=1 con horizontal e vertical
indipendenti, ciascuno null oppure {first,second,available} in px. Nessun accesso
allo storage del browser fuori da MyDataApp. Cambio identità/app/chiave cancella
l’interazione in corso, sgancia il contesto precedente e legge quello nuovo senza
salvare accidentalmente la misura precedente.

Precedenza:

1. Al mount/ripristino/cambio asse la preferenza valida prevale sul seed firstSize;
   in sua assenza firstSize iniziale, poi leftWidth su X o metà spazio su Y.
2. Una modifica esterna effettiva di firstSize prevale sulla preferenza soltanto
   sull’asse attivo e rimane un intento volatile. leftWidth aggiornato ha lo stesso
   effetto quando firstSize è null. Gli echi numerici di update:firstSize/v-model
   non sono nuove richieste. Per ignorare sempre le preferenze usare persistent=false.
3. Drag o tastiera validi aggiornano la misura; soltanto la conclusione effettiva
   salva l’asse attivo e termina l’override volatile. Min/max prevalgono sempre.
4. Al ripristino preserveFirstSize conserva first px; altrimenti preserveSecondSize
   conserva second px, se noto; altrimenti conserva il rapporto first/available.
   Entrambi true: primo prioritario. Nessun salvataggio per viewport, breakpoint,
   orientamento, clamp, pannello nascosto, collasso o annullamento del drag.

resetSizes() annulla il drag, azzera entrambi gli assi e riparte dal firstSize
iniziale al mount (non dall’ultimo eco del v-model); in sua assenza leftWidth corrente
su X/metà su Y. Emette il normale update:firstSize. Salva un record vuoto esplicito,
così refresh successivi non reimportano una preferenza storica. Non aggiunge pulsanti
o gesti impliciti al componente. Non cancella le preferenze di altri splitter.

Migrazione automatica esclusivamente se la nuova preferenza è assente:

| persistenceKey consumer | Vecchia chiave | Conversione |
| --- | --- | --- |
| administration.navigation | myvue.administration.sidebar_width | px validi 190..1200, solo horizontal |
| groups.workspace | myvue.groups.panel_sizes | percentuali horizontal/vertical valide fra 0 e 100 |

Le vecchie chiavi restano intatte; un nuovo record esistente, anche vuoto, non viene
sovrascritto. Non rimuovere manualmente il record nuovo per ripristinare i default:
usare resetSizes(). Le misure importate attraversano gli stessi vincoli del motore.

## MyLayout 1.10.0 — logout condiviso

Il layout usa useMyAuth().logout verso logoutRoute HOST, con guard immediato,
pulsante disabilitato/aria-busy e testo «Uscita in corso…». Nessuna POST parallela,
nessuna richiesta di attivare backend MyAuth o Fortify. Il protocollo frontend
condivide gli eventi canonici e completa/rilascia MyBusy anche per errori e annulli.
L’HOST deve condividere auth.user=null (o user=null) dopo logout per certificarne
il successo; altrimenti esito unverified. Le rotte e le autorizzazioni HOST restano
inalterate. resetDataOnLogout conserva il proprio comportamento.

## Verifiche tecniche e limiti del consolidamento — 2026-12-07

| Verifica eseguita | Esito / ambito |
| --- | --- |
| Compilazione di produzione Tester | npm run build, exit 0 dopo tutte le modifiche |
| Parse/script/template Vue, JS e lint PHP HostIntegrator | Positivi; warning preesistente defineProps importato in MyLayout |
| Persistenza MySplit | Chrome, componenti originali e MyDataApp in origine isolata: refresh e ciclo guest/utente, separazione utenti/app, assi e annidamento positivi |
| Precedenza e vincoli | firstSize esplicito, eco v-model, compressione temporanea, cambio breakpoint, reset e migrazione percentuali/px non distruttiva positivi |
| Pointer e tastiera | Mouse e touch emulato salvano solo al rilascio; tastiera salva la singola operazione; drag annullato senza scritture |
| Layout e collasso | Chrome con DTO fittizi: main=1 nel default e sotto MyLayout; main=0 in solo contenuto; nessun contenitore MyLayout duplicato; larghezza ripresa dopo espansione |
| Logout | Trasporto fittizio: doppio click produce una sola POST; eventi start/success/complete coerenti. Rete/annullo/identità non condivisa completano una sola volta, sbloccano i controlli e non attestano successo |
| MyBusy con bundle produzione | Refresh esplicito MyGroups: spinner locale immediato, una sola barra nativa, rilascio a fine operazione |

Corrette durante queste prove due interferenze: render intermedi che ripristinavano
la preferenza durante un nuovo drag; eco v-model orizzontale usato come seed
verticale dopo reset. Corretto anche il ripristino attivato impropriamente dal
solo ricalcolo della presenza delle props, senza un effettivo cambio orientamento.

Dashboard, Login e MyGroups montati nel browser con i bundle produzione Tester e
DTO/API isolati, console senza errori JavaScript bloccanti. Accesso reale a Tester
/dashboard come ospite: redirect /login e montaggio riusciti. Nessuna sessione
autenticata creata per le prove, nessun accesso/scrittura a utenti o database.
Il ciclo guest/utente della prova MyDataApp non equivale a logout/login reali.

**Da collaudare dall’utente:** navigazione e logout/login autenticati in Tester,
touch fisico, Firefox/Safari, ergonomia visiva e layout HOST proprietari reali.
Il protocollo logout richiede la prova guest nella risposta HOST; casi backend
reali e aggiornamento degli stub mediante installer non eseguiti. Verifiche
isolate positive e build non sostituiscono questi riscontri.

## Correzioni di consolidamento — 2026-12-07

MySplit **0.4.1** conserva API, slot, tastiera, gesture e persistenza 0.4.0.
Il default height:100% è nel layer CSS components: una utility HOST h-* può ora
imporre realmente la propria altezza. Per una composizione a percentuale assegnare
un’altezza effettiva al contenitore; min-height:0/overflow dei pannelli restano
necessari nei flex annidati. Non vengono aggiunte props di dimensionamento o
preferenze alternative. Le unità MyUsers/MyRoutes/NavigationEditor non sono state
modificate per compensare il difetto comune.

MyUnsavedChanges **1.0.1** conserva init/register/hasUnsavedChanges e il guard
prima della navigazione; dispose HMR rimuove il listener router e beforeunload.
Non elimina registrazioni a ogni smontaggio di un osservatore né sopprime il
controllo delle bozze. Le nuove correzioni rimangono Da collaudare.

## Integrazione MyWiki a pannelli — 2026-12-08

La Wiki JSON usa MySplit originale dentro un wrapper ad altezza risolta,
`min-height:0` e overflow esterno nascosto. Il componente occupa lo spazio residuo
sotto la propria toolbar. Ogni pannello contiene il proprio scrollport; selettore
opera/ricerca restano fuori dallo scroll dell’albero. MyLayout e MySplit non sono
modificati per imporre questo comportamento alle altre pagine HOST. In Tester
il wrapper persistente omette titolo/footer esterni soltanto su Wiki/Library.
Contratto/persistenza e limiti in WIKI_API.md.
