<!-- Generato da documentation/Wiki/manual/BASIC_COMPONENTS_API.md; modificare la fonte, poi build-guide.py. -->
# Componenti grafici di base — API e integrazione HOST

Aggiornamento: 2026-12-08. Target MyVueFramework **1.2.0**.
Documentazione indipendente da Tester; sei componenti originali, senza nuove
librerie. Stato operativo/collaudo: registro interno separato, non incluso nella distribuzione.
Collaudo manuale positivo confermato dall’utente per i sei componenti nelle versioni
qui documentate e per DemoPlayground (reattività, sticky, eventi e responsive).
La fase Layout successiva mantiene un collaudo distinto.

## Contratti comuni

Importare da @MyVueFramework nel bootstrap HOST già predisposto. Vue è richiesto;
i default configurabili passano da useMyConfigProps/MyConfig esistenti, con MyDataApp
soltanto per le preferenze abilitate e MyEvents nel sistema Core. MyLabel usa anche
MyAlert e l’API Clipboard del browser; montare MyAlertContainer per vedere i toast.
MyLayout lo include già. Nessuna logica di autenticazione viene aggiunta.

Prerequisiti CSS e bootstrap pubblico: [THEME_API.md](THEME_API.md). Nessuna nuova
palette o parametro MyConfig è introdotto. I default sotto sono quelli Package;
il valore effettivo può provenire da configurazione generale, preferenze ammesse,
temporanei scoped, props esplicite e lock HOST secondo CORE_API. Per ereditare,
**omettere la prop**, senza inviarla con undefined; false esplicito è un valore.
L’alias copy_able mantiene la precedenza storica descritta nella propria sezione.

Class/style/aria-* e listener non dichiarati sono attributi HOST fallthrough alla
radice secondo Vue. Personalizzazioni esplicite restano responsabilità dell’HOST;
non si promette contrasto per CSS arbitrario. I componenti non espongono metodi
con defineExpose: non invocare funzioni interne né usare emit artificiali nei demo.
Slots/props non vengono uniformati quando hanno finalità differenti.

Le palette correnti hanno 20 temi e 63 token. I testi di badge attenuati sono ≥7:1;
le coppie normali rispettano almeno 4.5:1 e focus/controlli almeno 3:1 nel perimetro
analizzato. Font, tastiera, contenuti arbitrari e responsive richiedono verifica
reale: [THEME_API.md](THEME_API.md).

## MyButton


Pulsante HTML nativo per azioni, submit e reset del form HOST.

### Rendering e playground interattivo

Prima prova il componente originale. Il playground permette di modificare varianti,
dimensioni, icone iniziali/finali, loading, disabled, block e title; puoi cambiare
il testo dello slot oppure ometterlo. Il codice si aggiorna subito e può essere copiato.
Il confronto delle varianti e il registro degli eventi sono disponibili nello stesso esempio.

<!-- mywiki-example: components.my-button.basic -->

Il click è l’evento nativo realmente emesso da MyButton. Loading e disabled impediscono
l’attivazione; lo slot vuoto mantiene un nome accessibile dimostrativo. Nessuna
operazione accede alle API, alla sessione o ai dati dell’applicazione HOST.
Ripristina esempio azzera soltanto i controlli e il registro locale.
La copia usa MyLabel e la Clipboard API: richiede un contesto sicuro (HTTPS o
localhost) e il consenso del browser; in HTTP rimane disponibile la selezione del
codice per la copia manuale. Il modello funzionale è stato approvato dall’utente; le rifiniture e l’estensione della guida restano da collaudare.

[Consulta le props](#props) oppure [leggi l’integrazione MyConfig e MyTheme](#myconfig-e-mytheme).

### Codice di utilizzo

```vue
<script setup>
import MyButton from '@MyVueFramework/UI/MyButton.vue'
import CheckIcon from '@MyVueFramework/Icons/CheckIcon.vue'
function conferma(event) { /* evento originale; niente log DOM/credenziali */ }
</script>
<template>
  <MyButton @click="conferma">Default generali</MyButton>
  <MyButton variant="success" size="lg" :icon="CheckIcon" @click="conferma">Conferma</MyButton>
  <MyButton :icon="CheckIcon" aria-label="Conferma" @click="conferma" />
</template>
```


### Props

| Nome | Tipo | Default Package | Valori e vincoli |
| --- | --- | --- | --- |
| `type` | String | `"button"` | "button", "submit", "reset" |
| `variant` | String | `"secondary"` | "primary", "secondary", "success", "danger", "warning", "ghost" |
| `size` | String | `"md"` | "xs", "sm", "md", "lg" |
| `icon` | String / Object / Function | `null` | Componente Vue Object/Function, testo o null |
| `iconRight` | String / Object / Function | `null` | Componente Vue Object/Function, testo o null |
| `loading` | Boolean | `false` | true / false |
| `disabled` | Boolean | `false` | true / false |
| `block` | Boolean | `false` | true / false |
| `title` | String | `null` | Testo (vedi limitazioni) |


Le props MyBusy introdotte dopo la beta pubblicata sono disponibili nel sorgente
locale 1.4.0, non nel riferimento pubblico iniziale 1.2.2:

| Nome | Tipo | Default Package | Significato |
|---|---|---|---|
| `busyScope` | String | `null` | Osserva le operazioni MyBusy del perimetro scelto |
| `busyAction` | String | `null` | Limita l’osservazione a un’azione del perimetro |
| `busyText` | String | `null` | Testo sostitutivo durante loading, se esiste lo slot default |

Queste opzioni non avviano né duplicano servizi; il caricamento manuale e quello
delle operazioni osservate confluiscono nello stato già implementato.

### Eventi, slot e metodi

Eventi emessi: `click`. Slot: `default`. Nessun metodo pubblico esposto.

Il componente rende sempre button: non esistono props href/as o una modalità link.
loading rende il button disabled, mostra lo spinner e imposta aria-busy; disabled
non mostra lo spinner. Il click non viene emesso quando il controllo è inattivo.
Il payload click è l’evento nativo originale, tipicamente MouseEvent/PointerEvent;
non è un oggetto inventato dal framework. type=submit/reset segue il form HOST.
L’icona stringa viene resa come testo, non come nome di una libreria; Object/Function
rappresentano componenti Vue. Le icone sono decorative (aria-hidden): in assenza
di testo fornire aria-label tramite attributi HOST. Nessun caricamento di HeroIcons
è imposto da questo componente. Il target xs ha altezza minima 28 px; controllare
anche spaziatura e dimensioni effettive nell’HOST.


### MyConfig e MyTheme

- `size` → `components.button.size`.
- `variant` → `theme.button_variant`.

Token rilevati nel sorgente: `border-strong`, `disabled`, `text-disabled`, `primary`, `on-primary`, `primary-hover`, `primary-active`, `focus`, `secondary`, `on-secondary`, `secondary-hover`, `success`, `on-success`, `danger`, `on-danger`, `warning`, `on-warning`, `text`, `surface-alt`, `background`.


### Esempi applicativi e limitazioni

Usalo per confermare un’azione locale, inviare un form Laravel o indicare uno stato
di caricamento. L’esempio compilato non invia form HOST: gli eventi submit/reset
rimangono confinati al form dimostrativo e non producono richieste HTTP.

Non esistono props href/as o una modalità link. Le icone stringa sono testo, non
nomi Font Awesome: il playground usa CheckIcon compilata o un simbolo testuale.
MyButton non espone metodi pubblici. Per il bottone senza slot, fornisci aria-label;
per gli stati asincroni reali usa l’infrastruttura MyBusy già disponibile.

La variante e la dimensione esplicite dell’esempio prevalgono sulla configurazione
nei limiti dei lock HOST. Il controllo “Eredita MyConfig” omette entrambe le props:
non simula l’omissione passando undefined. La demo legge MyConfig e segue MyTheme,
ma non modifica configurazione generale o preferenze personali.

La guida descrive il sorgente in sviluppo 1.4.0. Il riferimento locale della beta
pubblicata riporta MyButton 1.2.2: non attribuire le evoluzioni successive a quel tag.
Il collaudo definitivo delle nuove integrazioni rimane distinto dalla build.

## MyBadge


Etichetta informativa, non un controllo interattivo.

### Props

| Nome | Tipo | Default Package | Valori e vincoli |
| --- | --- | --- | --- |
| `color` | String | `"secondary"` | "primary", "secondary", "success", "warning", "danger", "info" |
| `size` | String | `"md"` | "sm", "md", "lg" |
| `rounded` | Boolean | `true` | true / false |

### Eventi, slot e metodi

Eventi emessi: **nessuno**. Slot: `default`. Nessun metodo pubblico esposto.

Le varianti sono primary/secondary/success/warning/danger/info; non esiste ghost.
Le dimensioni sono sm/md/lg, non xs. rounded=false usa l’arrotondamento standard,
true quello pieno. Lo span non emette eventi e non ha disabled/loading: non usare
un badge come pulsante senza una scelta esplicita di semantica e comportamento HOST.
primary usa surface-active/text; secondary usa secondary/on-secondary; gli stati
semantici usano superfici attenuate e il relativo on-*-surface. I foreground di
queste combinazioni sono almeno 7:1 nelle palette builtin correnti.

### MyConfig e MyTheme

- `size` → `components.badge.size`.
- `rounded` → `components.badge.rounded`.
- `color` → `theme.badge_color`.

Token rilevati nel sorgente: `surface-active`, `text`, `secondary`, `on-secondary`, `success-surface`, `on-success-surface`, `warning-surface`, `on-warning-surface`, `danger-surface`, `on-danger-surface`, `info-surface`, `on-info-surface`.

### Esempio HOST

```vue
<script setup>
import MyBadge from '@MyVueFramework/UI/MyBadge.vue'
</script>
<template>
  <MyBadge>Default MyConfig</MyBadge>
  <MyBadge color="success" size="sm" :rounded="false">Disponibile</MyBadge>
</template>
```

### Collaudo dedicato

Pagina Tester: `/componenti/my-badge`. Provare props, omissione/forzatura, slot e varianti; procedura completa sotto.

## MyLabel


Testo su span, con copia opzionale nella Clipboard e notifiche originali MyAlert.

### Props

| Nome | Tipo | Default Package | Valori e vincoli |
| --- | --- | --- | --- |
| `copyable` | Boolean | `true` | true / false |
| `copy_able` | Boolean | `null` | true / false / null |
| `copyText` | String | `""` | Testo (vedi limitazioni) |
| `title` | String | `""` | Testo (vedi limitazioni) |
| `successMessage` | String | `"Copied"` | Testo (vedi limitazioni) |
| `errorMessage` | String | `"Error: not copied"` | Testo (vedi limitazioni) |

### Eventi, slot e metodi

Eventi emessi: `copied`, `copy-error`. Slot: `default`. Nessun metodo pubblico esposto.

copy_able è l’alias storico: se diverso da null prevale su copyable, incluso
false. Questa precedenza è intenzionalmente preservata anche dopo MyConfig.
copyText non vuoto prevale sul testo dello slot ed è sottoposto a trim. Con copyText
vuoto si estraggono i testi VNode/nativi annidati; i commenti Vue sono ignorati.
Non viene renderizzato o ispezionato il testo interno di un componente Vue figlio
passato nello slot: il testo deve essere nativo oppure fornito in copyText.

Se il risultato è vuoto, viene mostrato un avviso MyAlert (Nothing to copy), senza
copied/copy-error. Su successo viene emesso copied(string); su fallimento dell’API
Clipboard copy-error(Error) e la notifica configurata. Non serializzare Error/stack.
I messaggi default Copied/Error: not copied sono preservati, senza localizzazioni
incompatibili. Nessun fallback HOST duplica la scrittura Clipboard.

Quando copiabile, il default è role=button, tabindex=0, focus visibile e attivazione
Invio/Spazio. Il testo e la sottolineatura usano il foreground del contenitore;
non è una label HTML associata a un input. Role/tabindex/keydown HOST espliciti sono
preservati. Con copyable=false i default interattivi vengono omessi. Una Clipboard
non disponibile su HTTP o negata dal browser è un esito di errore legittimo.

### MyConfig e MyTheme

- `copyable` → `components.label.copyable`.

Token rilevati nel sorgente: `focus`.
Testo e sottolineatura restano currentColor: devono ereditare il foreground della superficie ospitante.

### Esempio HOST

```vue
<script setup>
import MyLabel from '@MyVueFramework/Label/MyLabel.vue'
function copiato(text) { /* testo non riservato */ }
function errore(error) { /* gestire senza registrare stack o oggetti grezzi */ }
</script>
<template>
  <MyLabel copy-text="Valore fittizio" success-message="Copiato" @copied="copiato" @copy-error="errore">Copia valore</MyLabel>
  <MyLabel :copyable="false">Testo non copiabile</MyLabel>
</template>
```

### Collaudo dedicato

Pagina Tester: `/componenti/my-label`. Provare props, omissione/forzatura, slot e varianti; procedura completa sotto.

### Esempi originali MyLabel

Gli esempi seguenti sono ricavati dalle API correnti, senza riprendere la guida
storica. Il contenuto default è inizialmente visibile e può essere copiato:

```vue
<MyLabel>Codice dimostrativo</MyLabel>
<MyLabel copy-text="riferimento-demo">Testo visibile diverso</MyLabel>
<MyLabel :copyable="false">Etichetta statica</MyLabel>
```

copyText esplicito precede il testo dello slot; copy_able, quando non null,
precede copyable per compatibilità. La copia richiede navigator.clipboard nel
contesto browser appropriato e genera copied(text) oppure copy-error(error).
Lo slot vuoto produce l’avviso di assenza testo, non una copia riuscita. Il toast
usa MyAlert: montare il container una volta, senza duplicarlo se presente in MyLayout.
Non registrare errori grezzi o testi riservati nelle demo. Nessuna modifica MyLabel
è stata introdotta da questi esempi.

## MyCard


Contenitore con padding, selezione controllata dall’HOST e attivazione cliccabile opzionale.

### Props

| Nome | Tipo | Default Package | Valori e vincoli |
| --- | --- | --- | --- |
| `clickable` | Boolean | `false` | true / false |
| `selected` | Boolean | `false` | true / false |
| `disabled` | Boolean | `false` | true / false |
| `padding` | String | `"md"` | "none", "sm", "md", "lg"; mappa classi, nessun validator Vue |

### Eventi, slot e metodi

Eventi emessi: **nessuno**. Slot: `default`. Nessun metodo pubblico esposto.

Non esiste un emit dichiarato: @click resta un listener DOM fallthrough.
clickable=true rende il contenitore azionabile con role button, tabindex=0, focus
visibile e Invio/Spazio, senza inventare un evento custom. selected è controllato
dall’HOST: non viene cambiato automaticamente. Per role button è riflesso in
aria-pressed soltanto quando la prop selected è fornita: una card azione senza
selected non viene presentata come toggle. Role/tabindex/keydown HOST espliciti rimangono autorevoli.

Con disabled si omette il tab stop predefinito, si comunica aria-disabled, si
blocca il puntatore e si intercettano i click anche programmatici. Non equivale a
un fieldset disabled: l’HOST deve gestire gli input eventualmente contenuti e il
loro stato/focus. Non annidare controlli interattivi in una card usata come pulsante
senza progettare esplicitamente le interazioni.

padding non ha un validator Vue: none/sm/md/lg sono i valori riconosciuti dalla
mappa delle classi. Un altro valore non aggiunge una classe di padding; non viene
introdotto un nuovo rifiuto incompatibile. Il ring selected non modifica lo sfondo.
Le superfici sono surface/text oppure disabled/text-disabled.

### MyConfig e MyTheme

- `padding` → `components.card.padding`.

Token rilevati nel sorgente: `border`, `disabled`, `text-disabled`, `surface`, `text`, `primary`, `focus`.

### Esempio HOST

```vue
<script setup>
import { ref } from 'vue'
import MyCard from '@MyVueFramework/UI/MyCard.vue'
const selected = ref(false)
</script>
<template>
  <MyCard clickable :selected="selected" @click="selected = !selected">Seleziona la card</MyCard>
</template>
```

### Collaudo dedicato

Pagina Tester: `/componenti/my-card`. Provare props, omissione/forzatura, slot e varianti; procedura completa sotto.

## MyPanel


Contenitore con intestazione, corpo scrollabile e footer opzionali.

### Props

| Nome | Tipo | Default Package | Valori e vincoli |
| --- | --- | --- | --- |
| `title` | String | `""` | Testo (vedi limitazioni) |
| `subtitle` | String | `""` | Testo (vedi limitazioni) |
| `padding` | String | `"md"` | "none", "sm", "md", "lg" |

### Eventi, slot e metodi

Eventi emessi: **nessuno**. Slot: `header`, `default`, `footer`. Nessun metodo pubblico esposto.

title/subtitle generano l’intestazione quando non si fornisce lo slot header;
header la sostituisce integralmente. Il footer viene montato soltanto quando lo
slot footer è fornito. Uno slot fornito ma vuoto non equivale alla sua omissione.
Il padding riguarda il corpo; intestazione/footer mantengono le proprie spaziature.
Il body è un div scrollabile: il layout HOST, non ogni pannello, definisce il
landmark main. Il contenitore h-full segue l’altezza assegnata dall’HOST; senza
altezza finita cresce con il contenuto. Nessuna seconda logica di layout o evento
è implementata nel pannello.

### MyConfig e MyTheme

- `padding` → `components.panel.padding`.

Token rilevati nel sorgente: `border`, `surface`, `text`, `muted`.

### Esempio HOST

```vue
<script setup>
import MyPanel from '@MyVueFramework/UI/MyPanel.vue'
import MyButton from '@MyVueFramework/UI/MyButton.vue'
</script>
<template>
  <div style="height: 320px">
    <MyPanel title="Titolo" subtitle="Sottotitolo">
      <p>Corpo del pannello.</p>
      <template #footer><MyButton>Azione HOST</MyButton></template>
    </MyPanel>
  </div>
</template>
```

### Collaudo dedicato

Pagina Tester: `/componenti/my-panel`. Provare props, omissione/forzatura, slot e varianti; procedura completa sotto.

## MyToolbar


Contenitore flex di gruppi di azioni; wrapping dei gruppi opzionale.

### Props

| Nome | Tipo | Default Package | Valori e vincoli |
| --- | --- | --- | --- |
| `wrap` | Boolean | `true` | true / false |

### Eventi, slot e metodi

Eventi emessi: **nessuno**. Slot: `left`, `center`, `right`. Nessun metodo pubblico esposto.

Sono supportati solo gli slot left/center/right: il contenuto dello slot default
non viene mostrato. center cresce con flex-1, right usa il margine automatico.
wrap riguarda il contenitore dei gruppi, non il layout arbitrario dei figli.
Un gruppo molto lungo può richiedere spazio/scorrimento anche con wrap=true.
Il componente non dichiara eventi: i click dei pulsanti negli slot appartengono
ai pulsanti. Non viene imposto role=toolbar, che richiederebbe una navigazione
con frecce/roving tabindex; un HOST può etichettare il gruppo secondo il contesto.
La superficie ora usa surface/text e border, senza il precedente bianco fisso.

### MyConfig e MyTheme

- `wrap` → `components.toolbar.wrap`.

Token rilevati nel sorgente: `border`, `surface`, `text`.

### Esempio HOST

```vue
<script setup>
import MyToolbar from '@MyVueFramework/UI/MyToolbar.vue'
import MyButton from '@MyVueFramework/UI/MyButton.vue'
</script>
<template>
  <MyToolbar>
    <template #left><MyButton>Indietro</MyButton></template>
    <template #center>Contesto HOST</template>
    <template #right><MyButton variant="primary">Conferma</MyButton></template>
  </MyToolbar>
</template>
```

### Collaudo dedicato

Pagina Tester: `/componenti/my-toolbar`. Provare props, omissione/forzatura, slot e varianti; procedura completa sotto.

## Correzioni motivate della fase

- MyButton 1.2.1 → 1.2.2: aria-busy riflette loading; corretto il commento che
  suggeriva una modalità link inesistente. Nessuna nuova prop/evento.
- MyLabel 1.2.1 → 1.2.2: tastiera/ruolo/focus predefiniti quando copiabile, rispetto
  dei gestori HOST e filtro dei commenti VNode dalla copia. Testo/alias/Clipboard
  mantengono le firme. Rimosso il workaround tastiera da DemoCode HOST.
- MyCard 0.3.1 → 0.3.2: tastiera, semantica condizionale e blocco click disabled,
  senza dichiarare nuovi emit o gestire internamente selected.
- MyPanel 1.2.0 → 1.2.1: corpo neutro div al posto di main, eliminando landmark
  annidati/ripetuti; classi, spaziature, slot e layout restano gli stessi.
- MyToolbar 1.1.0 → 1.1.1: surface/text/border al posto del bianco fisso.
- MyBadge 1.2.1: analizzato e documentato, nessuna modifica funzionale o incremento.

## Demo HOST e procedura manuale

Indice autenticato `/componenti`; sei pagine `/componenti/my-button`, `/my-badge`,
`/my-label`, `/my-card`, `/my-panel`, `/my-toolbar` sotto lo stesso prefisso.
Tutte usano DemoPage/Panel/Code/EventLog esistenti, con la modalità playground
condivisa: controlli a sinistra e anteprima sticky con eventi recenti a destra;
su mobile comandi Controlli/Anteprima. Informazioni tecniche in sezioni espandibili.
Standard e collaudo disposizione: DEMO_STANDARD.md nell’applicazione dimostrativa separata. Il supporto BasicComponentDemo
è solo HOST, non un nuovo runtime del framework. Versioni dagli header effettivi;
default/tipi dalle opzioni pubbliche Vue importate, enum configurabili dal catalogo
originale. Nessuna scrittura MyConfig/preferenze o selezione tema personale.

1. Mantenere Vite dev e Apache/PHP-FPM esistenti. Ricaricare Tester. Se configurazione o rotte
   HOST sono in cache, cancellarle manualmente dalla directory Tester:

```sh
clear
php artisan config:clear
php artisan route:clear
```

2. Con admin e utente ordinario autenticati aprire l’indice e ogni pagina; da guest
   aspettarsi il login. Verificare nomi, versioni, percorsi e navigazione attiva.
3. Per ogni prop configurabile confrontare default, generale ed effettivo. Cambiare
   il generale da un altro contesto autorizzato, tornare al focus della demo e
   confrontare l’esempio senza prop. Forzare anche il valore uguale al default,
   poi omettere di nuovo la chiave: il parametro generale deve riprendere effetto.
   Verificare false esplicito e le preferenze consentite, senza impostarle qui.
4. MyButton: tutte le varianti e dimensioni, block, title, icone testo/componente/
   funzione e icona destra. Provare click, tastiera e submit/reset nel piccolo form
   fittizio: submit è intercettato, reset è nativo. disabled/loading non emettono
   click. L’icona sola richiede un nome accessibile, aria-busy segue loading.
5. MyBadge: sei colori, tre dimensioni, rounded true/false, testo lungo e slot;
   nessun emit atteso. Verificare contrasto del testo piccolo nei temi chiari/scuri.
6. MyLabel: copyText esplicito, slot annidato, commenti, stringa vuota e alias
   true/false/null. Provare Tab/Invio/Spazio, poi copyable=false. Clipboard negata
   o assente deve dare copy-error gestito; vuoto dà solo warning. Non inserire dati reali.
7. MyCard: padding, selected controllato, clickable, keyboard e disabled. Provare
   anche aria-label/role/tabindex/keydown HOST espliciti in un wrapper. Verificare
   che i click siano DOM e che disabled non attivi handler, senza duplicazioni.
8. MyPanel: title/subtitle e header sostitutivo, footer fornito/omesso, padding,
   larghezza e altezza HOST; body deve scorrere e non creare altri landmark main.
9. MyToolbar: tre slot, slot omessi, testi lunghi, viewport stretta e wrap true/false.
   Il registro dei click dei pulsanti negli slot deve identificarli come MyButton.
10. In ogni pagina modificare gli slot, ripristinare il playground, copiare il codice
    generato e svuotare il registro: nessuna modifica ai dati generali o ai log degli
    altri servizi. I payload sono filtrati, mai DOM o Error completi.
11. Ripetere campioni/stati sui temi chiari/scuri e sugli altri temi secondo la fase
    di contrasto; osservare focus, hover/active, aria, zoom e contenuti lunghi.

Solo verifiche statiche/sintattiche svolte dall’agente; nessuna attestazione di
collaudo funzionale delle sei demo. Nessuna build, installazione, migration,
seeder, suite automatica, commit o tag. Le differenze di padding, slot ed eventi
sono intenzionali, non sono state uniformate artificialmente.

## Allineamento condiviso delle icone — 2026-12-07

MyButton **1.2.3**, MyBadge **1.2.2**, MyToolbar **1.1.2**: API, props e slot preservati.
MyButton usa un contenuto inline-flex centrato, eliminando lo spazio di baseline del
precedente wrapper inline attorno alle icone. Badge e toolbar condividono lo standard
senza margin-top, traslazioni o compensazioni per glifo. Le classi radice my-button,
my-badge e my-toolbar consentono alle icone Font Awesome interne di ricevere display
flex, line-height:1 e centratura condivisi, indipendentemente dall’ordine dei CSS.

Gli elementi Font Awesome sono glifi ::before: non usare lo stesso elemento come
line box inline non centrata dentro un rettangolo più alto. Le classi my-icon (icona
nuda), my-action-icon (azione nuda con tono) e my-semantic-icon (chip identificativo)
sono stili condivisi in mytheme.css **0.3.1**, non componenti o palette paralleli.
I chip rimangono per intestazioni/categorie/prerogative/stati, non per ogni azione.

## Feedback MyBusy — 2026-12-07

MyButton 1.3.0 aggiunge busyScope/busyAction/busyText. Lo stato effettivo è loading
esplicito oppure un’operazione associata nel registro: spinner, aria-busy e blocco
del click, senza eseguire automaticamente handler o dedurre il pulsante dal DOM.
MyForm 1.1.0 usa busyScope/busyAction oltre a saving. Esempi e attivazione in BUSY_API.md.
Nessun cambiamento alle API degli altri componenti base.

## MyToolbar 1.1.3 — gruppi responsive, 2026-12-07

wrap (default true) governa anche i gruppi left/center/right: min-width:0,
max-width:100% e ritorno a capo impediscono che ricerca/selettori vengano tagliati
in pannelli stretti. wrap=false conserva i gruppi senza ritorno a capo. Nessuna
nuova API, dipendenza o colore. Patch di supporto alla revisione amministrativa;
verificata nel browser in viewport 390px, conferma ergonomica utente residua.

## Profili ergonomici MyTheme — 2026-12-07

MyButton 1.4.0, MyInput 1.3.0 e MyToolbar 1.2.0 consumano i token approvati.
MyBadge 1.2.3, MyLabel 1.2.3, MyCard 0.3.3 e MyPanel 1.2.2 delimitano la propria
root anche fuori da MyLayout. Normale preserva gli stili correnti; size esplicita,
preferenze e configurazione del componente prevalgono sulla geometria del profilo.
Nessun cambio alle API precedenti. Vedere THEME_API.md; nuove integrazioni Da collaudare.
