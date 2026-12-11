<!-- Generato da documentation/Wiki/manual/MENU_API.md; modificare la fonte, poi build-guide.py. -->
# MyMenu — navigazione nativa gerarchica

Versione **0.1.0**, 2026-12-06, Unreleased. Nuovi flussi **Da collaudare**.
Architettura, tooling AST, autorizzazioni e writer condivisi: [PAGES_API](PAGES_API.md).

## Definizioni e separazione

```js
// resources/js/Navigation/Menus.js, oppure .ts
export const Menus = {
  MAIN: [
    { id: 'examples', type: 'GROUP', title: 'Esempi', children: [
      { id: 'examples-index', type: 'PAGE', page: 'EXAMPLE_INDEX' },
      { id: 'help', type: 'URL', title: 'Assistenza', url: 'https://example.test', target: '_blank' },
    ] },
  ],
  FOOTER: [{ id: 'legal', type: 'ROUTE', title: 'Informazioni', route: 'legal' }],
}
```

Menu indipendenti MAIN/SIDEBAR/USER/FOOTER o ID HOST, senza enumerazione obbligatoria.
Voci PAGE, ROUTE, URL, GROUP, DIVIDER, LABEL. Ogni voce ha ID stabile; ID duplicati
sono errori. Gerarchia annidata senza livello massimo configurato; limiti naturali
di memoria/parser rimangono risorse tecniche. Cicli/riferimenti duplicati rifiutati.

PAGE riferisce l’ID MyPages (oppure `Pages.SYMBOL` importato nativamente). Titolo,
icona, rotta, parametri e metadati sono ereditati salvo override; non si duplicano
le pagine per mostrarle in menu differenti. Titolo/icona vuoti ripristinano l’eredità.
Nessuna pagina è obbligata a comparire nei menu, e ROUTE/URL/LABEL non richiedono pagine.
Tooltip/descrizione, target, parametri e condizioni active sono dichiarativi.

URL: percorsi assoluti locali, frammenti, http/https, mailto/tel. Javascript/data,
protocol-relative, backslash e controlli/spazi non validi sono rifiutati. Nuova
finestra con noopener/noreferrer; nessuna esecuzione di stringhe.

## Un solo filtro di visibilità

`visible(rule, context)` e `resolveMenu(definition, context, pages?, routeResolver?)`
sono funzioni condivise tra runtime e simulazione. Regole ALWAYS, NEVER, GUEST, AUTH,
GROUP_ANY, GROUP_ALL, ADMIN, DEVELOPER. Gruppi solo UUID espliciti, nessuna eredità;
ADMIN effettivo non equivale all’appartenenza al gruppo ADMIN.

Visibilità risultante = antenati AND voce AND pagina. Un contenitore nascosto elimina
il ramo, la voce può solo restringere la pagina. Gruppi senza figli visibili rimossi;
separatori consecutivi/ai margini e intestazioni non significative vengono puliti.
Il filtraggio non assegna privilegi e non protegge URL o dati riservati: middleware
Laravel sempre necessari. I cataloghi frontend non contengano informazioni segrete.

`context`: authenticated, uuids, isAdmin, isDeveloper, route, component, parameters.
`useMyMenu(menu)` lo ricava da Inertia/useMyGroups e condivide le proiezioni MyPages.
La simulazione riceve un oggetto separato, non modifica login/sessione/appartenenze.

## Attivazione, rappresentazioni e compatibilità

Registrare i cataloghi HOST tramite `configureNavigation` (vedere PAGES_API):

```vue
<MyMenu menu="MAIN" orientation="horizontal" />
<MyMenu menu="SIDEBAR" orientation="vertical" />
<MyLayout menu="MAIN" sidebar-menu="SIDEBAR" user-menu="USER">
  <!-- contenuto HOST -->
</MyLayout>
```

MyLayout **1.7.0** aggiunge props opzionali `menu`, `sidebarMenu`, `userMenu`, stringa
oppure definizione diretta array. Null conserva integralmente il ramo storico e
le sue props/slot; nessuna migrazione automatica di vociDiMenu. Nuovi menu condividono
renderer e filtro su desktop/mobile; nessun cambiamento alle configurazioni EXISTING.
`MyMenu` può essere impiegato in sidebar/footer/contextual HOST senza duplicare dati.

Props MyMenu: menu, items (definizioni dirette), context (simulazione esplicita),
orientation horizontal|vertical, label; resolvedItems (DTO già filtrati per anteprime).
Evento navigate. Renderer ricorsivo `MenuBranch`, icone classi Font Awesome oppure
componenti Vue forniti nativamente dall’HOST. Gli editor lavorano con nomi/classi,
non importano codice componenti arbitrario dall’API. MyTheme: coppie semantiche,
selection/on-selection anche hover; badge danger/on-danger.

Sottomenu nativi details/summary accessibili da tastiera; click apre, selezione,
Escape ed esterno chiudono. In orizzontale mouseleave dell’intera area chiude,
transito verso discendenti preservato; touch/verticale mantengono l’apertura click.
Espansione del ramo attivo, riconoscimento da route/component/parametri dichiarativi,
antenati evidenziati. Inertia/cronologia aggiornano i computed; niente matching
approssimativo degli URL quando sono disponibili nomi di rotta.

`active: {routes:['examples.*'], components:['Examples/Index'], parameters:{tab:'all'}}`.
`active_when` storico supportato. `adaptLegacy(items)` normalizza label/route_name/
route_href/submenu/visible/active_when e conserva badge e metadati. Non interpreta
callback HOST in PHP e non inventa un contratto useVociDiMenu assente nel corpus.

## Breadcrumb

`breadcrumbs(filteredTree, pageId, preferredPath?, parameters?)`: cerca il percorso
nella struttura già visibile. Percorso unico automatico; se la pagina compare più
volte si richiede scelta esplicita degli ID antenati, altrimenti il DTO segnala
ambiguità. Pagine senza menu usano `page.breadcrumbs` espliciti o il solo titolo.
Nessuna seconda gerarchia obbligatoria; parametri dinamici forniti dall’HOST.

## Editor e diagnostica

MyDeveloper `/myvue/developer/menus`, stesso catalogo sezioni, Gate e servizi CLI.
MySplit e RouteTree riutilizzati; menu multipli, albero con espansione/compressione,
ricerca, selezione, aggiunta/sottovoci, duplicazione con nuovi ID, eliminazione
solo definizioni, ordinamento, DnD, pulsanti equivalenti e trasferimento tra menu.
Proprietà della voce e della pagina ereditata sono separate. Prima di spostare un
ramo viene richiesta conferma sul cambiamento degli antenati; simulazione e confronto
mostrano la struttura risultante prima di applicare il piano.

Anteprima guest/auth/gruppi/ADMIN/DEVELOPER usa lo stesso filtro, senza impersonificazione.
Diagnostica: pagine/rotte orfane, gruppi/enum assenti, ID duplicati, URL pericolosi,
componenti/layout mancanti, parametri da fornire, associazioni non determinabili.
Policy HOST sconosciute non sono dichiarate automaticamente insicure; distinzione
error/warning/unknown. Nessun errore per pagine volutamente fuori dai menu.

Cataloghi statici non posseduti richiedono acquire esplicito; sorgenti dinamici
rimangono in sola lettura. Import/export sono JSON di interscambio; il salvataggio
produce JS/TS nativo, non archivi JSON runtime. Nessun DB di struttura menu.

```bash
clear
php artisan myvue:menus list --actor=ID_DEVELOPER --json
php artisan myvue:menus scan --actor=ID_DEVELOPER --json
php artisan myvue:menus export --actor=ID_DEVELOPER --json
php artisan myvue:menus preview --actor=ID_DEVELOPER --file=storage/app/menus-request.json
php artisan myvue:menus validate --actor=ID_DEVELOPER --file=storage/app/menus-request.json
php artisan myvue:menus import --actor=ID_DEVELOPER --file=storage/app/menus-request.json --dry-run
php artisan myvue:menus import --actor=ID_DEVELOPER --file=storage/app/menus-request.json
```

Richiesta `{action:'navigation',module:'menus',operation:'replace',items:{MAIN:[...]}}`.
Dopo conferma dell’anteprima:

```bash
clear
php artisan myvue:menus apply --actor=ID_DEVELOPER --plan=ID_PIANO --digest=DIGEST --acknowledge-security-change
php artisan myvue:menus restore --actor=ID_DEVELOPER --plan=ID_PIANO
```

Il writer è MyRoutes, non un secondo motore; produzione e PHP-FPM non scrivono
sorgenti. Non si modificano Vite, resolver, autenticazione, gruppi o sessioni HOST.

## Verifiche e limiti

Verificate funzioni reali con 150 livelli, combinazione antenati/voce/pagina,
nessuna eredità gruppi, prerogative effettive, URL/cicli, ereditarietà titoli e
breadcrumb. Compilazione di produzione tramite Tester e entry amministrative.
Nessun collaudo browser certificato: UI/DnD/mobile, focus e casi HOST restano
**Da collaudare**. Posizionamento di popup orizzontali vicino ai bordi e menu estremamente
profondi richiedono riscontro visivo; nessuna duplicazione locale delle palette.
Prossimo macro-obiettivo: consolidamento Inertia/contesto condiviso; poi componenti
MyTheme e fase conclusiva MyWiki/documentazione, senza MyDocs indipendente.

## Prerogative e navigazione infrastrutturale — 2026-12-07

La visibilità ADMIN include sempre DEVELOPER; GROUP_ANY/GROUP_ALL verificano invece
solo UUID espliciti. La voce Admin è fornita da MyLayout, senza registrazioni nei
cataloghi pagine/menu; le destinazioni equivalenti visibili sono deduplicate.
Gli editor di sorgenti rimangono DEVELOPER, con protezioni ambientali invariate.

## Interfacce amministrative — 2026-12-07

NavigationEditor 0.2.0: menu contestuale MyContextMenu, definizioni selezionate semanticamente, nuovo menu/rinomina in modale, MySplit persistente. DnD e confronto delle condizioni continuano a usare i servizi nativi esistenti.

Dettagli, versioni, verifiche e collaudi residui in ADMINISTRATION_API.md. Nuove interfacce Da collaudare.

## ApplicationDesign — 2026-12-08

ApplicationDesign è ora il percorso ordinario per menu e pagine; API e limiti in [APPLICATION_DESIGN_API](APPLICATION_DESIGN_API.md). Nessun tipo ACTION introdotto. Il menu HOST dinamico rimane protetto: la sola bozza non lo sostituisce.
