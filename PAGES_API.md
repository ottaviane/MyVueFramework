<!-- Generato da documentation/Wiki/manual/PAGES_API.md; modificare la fonte, poi build-guide.py. -->
# MyPages — catalogo e infrastruttura nativa delle pagine

Versione documento **0.1.1**, 2026-12-08, Unreleased; target stabile 1.2.0.
Beta pubblica v1.2.0-beta.1 immutata. Nuovi flussi **Da collaudare**.

## Ricognizione SFC e limiti del parser

NativeSources **0.3.0**, navigation-source.mjs **0.3.0** e NavigationWorkspace
**0.2.1** riutilizzano lo stesso parser AST anche in lotti limitati: massimo 64 SFC
e 1 MiB JSON per invocazione batch. L’inventario accumula normalmente non oltre
512 KiB di sorgenti; un singolo file più grande segue il percorso ordinario.
Rimangono i limiti di 2 MiB per sorgente/input e 2.000 file per radice,
la protezione dei symlink e la classificazione degli errori per singolo file.
UTF-8 non valido in un file non impedisce l’analisi degli altri.
Nessun sorgente HOST viene eseguito. Cache AST per hash invariata; nessuna cache
aggiunta alle autorizzazioni. Il batching elimina l’avvio di Node per ogni SFC,
non modifica il contratto dei cataloghi o il writer.

## Architettura e recupero

MyPages gestisce metadati e infrastruttura, non il contenuto applicativo. Il componente
storico `Navigation/MyPages.vue` 2.1.1 rimane il navigatore UI già disponibile, con
route/parametri, active_when, icone, badge e callback HOST; non viene sostituito.
Confrontati i MyLayout/MyPages Legacy 1.1.1/1.1.4 con Package: conservati i contratti
route_name/route_href/submenu/visible/active_when e il ramo grafico storico MyLayout.
Nessun helper denominato useVociDiMenu è presente nei file del corpus analizzato:
non ne viene inventata una firma. L’adapter documentato in MENU_API conserva i
contratti effettivamente disponibili. I breadcrumb Wiki sono specifici del Wiki:
qui si producono dati di navigazione generici, senza importare il motore Wiki.

Le definizioni vivono **solo nei sorgenti JS/TS HOST**, non in tabelle o JSON runtime.
MyRoutes resta il router Laravel; MyGroups l’autorità dei privilegi; MyConfig il
motore dei default; MyLayout la presentazione; MyDeveloper l’editor opzionale.

```js
// resources/js/Navigation/Pages.js (oppure .ts, con percorso HOST configurato)
import { Groups } from '../Enums/Groups.js'
export const Pages = {
  EXAMPLE_INDEX: {
    title: 'Esempi', description: 'Elenco applicativo',
    component: 'Examples/Index', route: 'examples.index', parameters: {},
    icon: 'fa-solid fa-list', layoutMode: 'GLOBAL', layoutManaged: true,
    visibility: { mode: 'GROUP_ANY', groups: [Groups.EXAMPLE_OPERATORS] },
    documentation: 'example-index',
  },
}
```

L’ID simbolico è stabile. Il catalogo riferisce nomi di rotta, non ne duplica URI,
controller o middleware. Più rotte possono renderizzare lo stesso componente;
le associazioni dinamiche non vengono presunte. Una pagina può non avere menu o
avere una rotta rinviata. Titolo, descrizione, icona, parametri, metadati HOST,
breadcrumb espliciti e riferimento documentale sono conservati nei sorgenti.

## Moduli, dipendenze e configurazione

Moduli `pages` e `menus` distinti e opt-in, registrati nel catalogo unico. Entrambi
richiedono l’infrastruttura amministrativa MyRoutes; MyMenu non obbliga ad attivare
l’editor MyPages. I cataloghi frontend sono utilizzabili senza gli editor.
Sezioni automatiche `/myvue/developer/pages` e `/myvue/developer/menus`, solo
DEVELOPER effettivo, anche lato API. Nessuna assegnazione di privilegi o migration.

Parser riutilizzati dallo stack: **@babel/parser 7** per JS/TS e compiler Vue per
SFC/template. Node è invocato solo sul runner Package fidato; i sorgenti HOST vengono
letti come AST, mai importati/eseguiti. Nessuna nuova installazione effettuata;
parser Babel dichiarato nel tooling opzionale dei moduli, non nel runtime utente.

Configurazione `myvue-framework.pages`:

```php
'pages' => [
    'enabled' => false,
    'node' => 'node',
    'components' => 'resources/js/Pages',
    'layout_components' => 'resources/js/Layouts',
    'sources' => [
        'pages' => 'resources/js/Navigation/Pages.js',
        'menus' => 'resources/js/Navigation/Menus.js',
        'layouts' => 'resources/js/Navigation/Layouts.js',
    ],
],
'menus' => ['enabled' => false],
```

Configurare radice componenti e `.ts` secondo lo stack reale; nessuna conversione
implicita. Le definizioni supportate sono import e un export const letterale, anche
`as const`/`satisfies`. Spread, funzioni, computed properties ed espressioni dinamiche
rimangono protetti. Enum Groups e riferimenti Pages sono riconosciuti strutturalmente;
altre dipendenze a oggetti/componenti importati restano manuali. Layout: import Vue
relativi o alias `@/` coerente con resources/js HOST, non risoluzione di Vite arbitrario.

Cache AST per hash di contenuto/runner/HOST, 10 minuti sul cache driver esistente;
se indisponibile si usa la sola cache della richiesta. Nessuna scansione o parsing
nelle normali richieste utenti. Censimenti solo amministrativi/CLI, limitati alle
radici configurate (2000 file per radice, 2 MiB per sorgente). Limiti di risorse,
non un livello massimo imposto alla struttura dei menu.

## Layout nativi e Inertia

```js
// resources/js/Navigation/Layouts.js
import MainLayout from '../Layouts/MainLayout.vue'
import PrintLayout from '../Layouts/PrintLayout.vue'
export const Layouts = { MainLayout, PrintLayout }
```

`layoutMode`: GLOBAL (MyConfig `pages.default_layout`), SPECIFIC (`layout` come ID),
NONE (layout nullo). Stringa globale vuota = nessun default. Il nuovo parametro è
pubblico, generale e scrivibile solo DEVELOPER, senza preferenze personali.
Negli archivi MyConfig esistenti il catalogo va attivato esplicitamente con il
consueto CAS/revisione, dopo la verifica e il drain dei vecchi worker:

```bash
clear
php artisan myvue:config --list
php artisan myvue:config --activate-catalog --revision=REVISIONE_CORRENTE --dry-run
```

Confermare poi separatamente la medesima operazione senza `--dry-run`, aggiornando
la revisione se cambiata. Nessuna attivazione del catalogo viene eseguita dallo sviluppo.

Integrazione **esplicita** del resolver Inertia:

```js
import { configureNavigation, applyPageLayout } from '@MyVueFramework/Navigation/Navigation.js'
import { Pages } from './Navigation/Pages.js'
import { Menus } from './Navigation/Menus.js'
import { Layouts } from './Navigation/Layouts.js'
configureNavigation({ pages: Pages, menus: Menus, layouts: Layouts, routeResolver: route })
// Dentro il resolver HOST esistente, mantenendo la sua logica:
const page = await hostResolver(name)
return applyPageLayout(page, name)
```

L’operazione editor `bootstrap` prepara un nuovo `Navigation/Bootstrap.js` con
`resolveNavigationPage(name, hostResolver)` e gli import nativi. Non modifica app.js,
app.ts, Vite o il resolver HOST; non sovrascrive Bootstrap esistenti. L’alias Package
deve essere quello HOST già predisposto. Il codice generato è solo una comodità
opt-in, non un renderer alternativo. È possibile integrare direttamente gli import.

`applyPageLayout` usa il normale `component.layout` Inertia, solo per pagine
`layoutManaged:true`. Layout HOST espliciti (anche null, funzioni o array annidati)
prevalgono. La scansione rileva wrapper template e dichiarazioni layout; non
riscrive la pagina per rimuoverli. Il resolver non applica un secondo wrapper.
Il default MyConfig viene riletto alla successiva risoluzione e distinto dai layout
precedentemente applicati dal framework. Cataloghi modificati richiedono HMR/build
secondo il normale stack HOST; nessun fetch periodico.

## API frontend

`Navigation.js`: `configureNavigation`, `applyPageLayout`, `visible`, `resolveMenu`,
`breadcrumbs`, `safeUrl`, `adaptLegacy`. `useNavigation.js`: `useMyPages()` espone
`pages`, `currentId`, `current`, `context`, `defaultLayout` come proiezioni computed;
`useMyMenu(menu)` aggiunge `items` e `breadcrumbs(preferredPath)`.

Il contesto usa già MyGroups/useMyGroups, auth e MyConfig, senza duplicare singleton.
ShareInertiaData aggiunge soltanto `myvueNavigation.route/parameters` scalari; niente
catalogo completo, utenti/gruppi completi, token o sessioni duplicate. ID pagina e
layout applicabile sono derivati localmente dai cataloghi nativi.

Visibilità: ALWAYS, NEVER, GUEST, AUTH, GROUP_ANY, GROUP_ALL, ADMIN, DEVELOPER.
Gruppi sempre espliciti; ADMIN effettivo distinto dal relativo UUID. **Non è un’ACL**.
L’opzione editor/wizard “Proteggi anche la rotta” aggiunge middleware nativi
Laravel/MyGroups con consenso e confronto nello stesso piano. Non elimina protezioni
HOST; sulle rotte esistenti richiede acquisizione MyRoutes e origine statica univoca.
Resource/gruppi complessi restano nella relativa UI MyRoutes; NEVER non genera
un finto middleware. Policy HOST sconosciute restano “non determinabili”.

## Censimento, editor e wizard

Censimento solo delle radici configurate, non di ogni Vue del progetto. SFC rilevati,
layout/template espliciti, titolo statico Head, componenti Inertia e collegamenti
`Inertia::render('Nome')` nei controller sono analizzati senza istanziarli. Si
indicano MANAGED, HOST_ACQUIRABLE, HOST_PROTECTED, HOST_UNDETERMINED, SYSTEM;
Package esterni non vengono acquisiti/scansionati. Le render dinamiche non vengono
certificate. Il catalogo statico JS/TS deve essere affidato esplicitamente prima
che l’editor possa riscriverlo: ACQUIRABLE → MANAGED; codice dinamico READ_ONLY.

Editor MySplit, ricerca, proprietà, layout, gruppi, anteprima, diagnostica e
rimozione della sola definizione; non elimina Vue, controller o rotte. La rinomina
esplicita aggiorna i riferimenti PAGE dei menu nello stesso piano, senza spostare
sorgenti applicativi. Duplicazione apre il wizard per un nuovo componente/ID.

Wizard `operation:wizard`, modulo pages:

- `id`, `page` (record nativo), `language:js|ts`.
- `componentMode:create|reuse`: mai sovrascrittura di un Vue esistente.
- `routeMode:create|reuse|defer` e `newRoute:{file,parent?,uri,method,middleware}`.
- `controllerMode:defer|create|action|reuse`, `controller`, `method`.
  Defer usa **Route::inertia nativo**, senza controller obbligatorio (GET/HEAD).
- `menuMode:attach|defer`, `menu`, `menuParent?`, `menuItem?`.
- `routeAuthorization?`: condizione esplicita da tradurre in middleware nativi.

MyRoutes genera/valida PHP e controller; MyMenu riceve l’associazione PAGE; MyGroups
risolve UUID/enum. Nuova action del wizard restituisce Inertia::render del componente
nello stesso piano; gli scheletri generici MyRoutes continuano a rispondere 501.
Titoli generati sono dati letterali con v-text, mai espressioni Vue interpolabili.
Niente model, query, tabelle o simulazioni di business. La creazione della struttura
non completa il contenuto applicativo, che rimane responsabilità dello sviluppatore.

## Piani, API e CLI

Si riusa **il medesimo RouteWorkspace** per digest, firma, attore, lock, backup,
verifiche finali, journal e rollback PHP/Vue/JS/TS. Nessun secondo writer. FPM può
preparare piani privati, mai scrivere sorgenti. Applicazione/restauro solo CLI,
ambiente local/development/testing, `routes.write_enabled`, consenso console e
DEVELOPER effettivo. Produzione sola lettura. Nessuna scrittura in vendor.

Snapshot include cataloghi, pagine/layout, aggiunte esterne, configurazione dei
percorsi e i controlli MyRoutes su PHP/manifest/router/gruppi. Modifiche manuali
invalidano il piano. Commenti dei cataloghi vengono conservati; la formattazione
può essere normalizzata solo dopo acquisizione esplicita. Strutture dinamiche
restano manuali. La sostituzione è atomica per file, recuperabile per l’intero piano,
non atomicità filesystem universale. Restano le protezioni del journal MyRoutes.

API GET `/myvue/pages` (censimento), POST `/preview` e `/prepare`; stesso per menus.
Body `{request: ...}`, prepare richiede anche il digest dell’anteprima. Auth/Gate,
CSRF, throttle e no-store; nessun endpoint apply. Richieste senza PHP/JS arbitrario.

```bash
clear
php artisan myvue:pages scan --actor=ID_DEVELOPER --json
php artisan myvue:pages export --actor=ID_DEVELOPER --json
php artisan myvue:pages preview --actor=ID_DEVELOPER --file=storage/app/pages-request.json
php artisan myvue:pages validate --actor=ID_DEVELOPER --file=storage/app/pages-request.json
php artisan myvue:pages import --actor=ID_DEVELOPER --file=storage/app/pages-request.json --dry-run
php artisan myvue:pages import --actor=ID_DEVELOPER --file=storage/app/pages-request.json
```

Richiesta: `{action:'navigation',module:'pages',operation:'replace',kind:'pages',items:...}`.
Altre operazioni: acquire (kind), rename (old/new), wizard, bootstrap. Layout: replace
con kind layouts. Enum nell’interscambio: `{$group:'SYMBOL'}`, riferimento pagina
`{$page:'PAGE_ID'}`; sono generati come riferimenti JS nativi, non valutati in PHP.

Dopo il confronto usare ID/digest restituiti (oppure il comando MyRoutes già pronto):

```bash
clear
php artisan myvue:pages apply --actor=ID_DEVELOPER --plan=ID_PIANO --digest=DIGEST --acknowledge-security-change
php artisan myvue:pages restore --actor=ID_DEVELOPER --plan=ID_PIANO
```

## Verifiche e collaudo

Fixture isolata: parsing Babel JS/TS/SFC, sorgenti dinamici protetti, wizard
Route::inertia, controller/action coordinati, autorizzazione esplicita DEVELOPER,
applicazione e ripristino multifile, rollback su rifiuto simulato, frontend modificato
esternamente, diniego non-DEVELOPER e produzione. Funzioni runtime verificate su
visibilità combinata, gruppi espliciti, 150 livelli, layout espliciti/persistenti e
aggiornamento del default, URL/cicli, breadcrumb e adapter Legacy. Non sono collaudi HOST.

Compilazione produzione tramite Tester con entry amministrative lazy e output
interamente temporanei; esito positivo riportato nel resoconto, senza attivazioni HOST.
Da collaudare: UX/DnD/touch, resolver specifici HOST, permessi FPM/CLI distinti,
interruzione reale, build/cache/deploy HOST e configurazioni dinamiche protette.

Procedura essenziale: attivare esplicitamente i moduli su una copia di sviluppo;
censire e acquisire un catalogo statico; creare una pagina di prova con/senza menu;
confrontare/applicare il piano CLI; integrare esplicitamente il resolver; verificare
layout, menu e accesso diretto con utenti diversi; modificare un sorgente dopo preview
e verificare il rifiuto; ripristinare il piano senza sovrascrivere cambiamenti successivi.
Le procedure descritte richiedono un ambiente di collaudo autorizzato.

## Consolidamento MyInertia — 2026-12-07

Navigation/useNavigation 0.1.1: pagina/ID/layout derivati una sola volta dal catalogo
nativo tramite proiezione frontend registrata in MyInertia. Nessuna copia del
catalogo in backend. Context route/parametri/auth/gruppi dalla stessa sorgente;
API specialistiche e layout persistenti preservati. INERTIA_API.md; Da collaudare.

## Prerogative e navigazione infrastrutturale — 2026-12-07

La visibilità ADMIN include sempre DEVELOPER; GROUP_ANY/GROUP_ALL verificano invece
solo UUID espliciti. La voce Admin è fornita da MyLayout, senza registrazioni nei
cataloghi pagine/menu; le destinazioni equivalenti visibili sono deduplicate.
Gli editor di sorgenti rimangono DEVELOPER, con protezioni ambientali invariate.

## Interfacce amministrative — 2026-12-07

NavigationEditor 0.2.0: toolbar e aiuto da catalogo azioni, modali su richiesta, bozze per catalogo in RAM e MySplit persistente. API/wizard/preview/prepare e applicazione nativa invariati.

Dettagli, versioni, verifiche e collaudi residui in ADMINISTRATION_API.md. Nuove interfacce Da collaudare.

## Resolver — Navigation 0.1.2, 2026-12-07

applyPageLayout(module, componentName, defaultLayout?) risolve MyConfig solo dopo
aver verificato che il layout della pagina sia gestito e non esplicito nell’HOST.
Il terzo argomento omesso/undefined usa pages.default_layout; null o stringa vuota
espliciti mantengono il comportamento preesistente senza layout globale. SPECIFIC,
NONE e layout persistenti espliciti del componente mantengono precedenza.
Catalogo Pages già presente in JSON, ora incluso automaticamente anche nel JS;
nessuna nuova chiave, migrazione o attivazione del catalogo richiesta dal fix.

## Progettazione applicativa — 2026-12-08

Il punto d’ingresso ordinario diventa ApplicationDesign: [API, flussi e limiti](APPLICATION_DESIGN_API.md).
Le API MyPages/MyMenu e gli strumenti avanzati restano compatibili. Navigation.js
0.1.3 non sceglie il primo layout se lo stesso componente ha pagine con scelte
differenti. Il quarto argomento opzionale `routeName` di `applyPageLayout` permette
la selezione esplicita della rotta; senza di esso, scelte ambigue non vengono applicate.
I layout HOST espliciti e i chiamanti precedenti restano prioritari/validi.
