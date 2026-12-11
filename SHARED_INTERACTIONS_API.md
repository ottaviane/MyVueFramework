<!-- Generato da documentation/Wiki/manual/SHARED_INTERACTIONS_API.md; modificare la fonte, poi build-guide.py. -->
# Interazioni condivise

Versioni iniziali 0.1.0, 2026-12-07. Stato **Da collaudare**. Nessuna dipendenza
MyGroups nei componenti generici, nessuna autorizzazione o persistenza client.

## MyTree.vue e treeModel.js

Import `@MyVueFramework/UI/MyTree.vue`. Nodi piatti con `id` univoco,
`parentId`, `label`, `kind`, `hasChildren`; facoltativi `icon` (Font Awesome già
HOST), `badge`, `searchText`, `disabled`, `draggable`, `dragData`.
Props: `nodes=[]`, `expanded=Set()`, `selected=null`, `search=''`,
`label='Struttura'`, `disabled=false`, `dragType='application/x-myvue-tree'`.

L’HOST controlla selezione ed espansione tramite eventi:

| Evento | Payload / comportamento |
| --- | --- |
| select / toggle / activate | Nodo; selezione, espansione, doppio clic o Invio |
| context | `{node,event,x,y}`; tasto destro, ellipsis touch, Maiusc+F10 |
| dragstart / dragend | Dati sorgente / cleanup |
| dragover / drop | `{source,target,placement,event}`; placement inside/before/after |

MyDnD originale serializza solo il `dragData` fornito. Durante dragover il browser
può oscurare i dati: l’HOST conserva temporaneamente la sorgente da dragstart.
L’HOST deve autorizzare la destinazione e validare nuovamente lato server.
MyTree non inventa un significato per lo spostamento dei dati.

Frecce, Home/End, Invio, focus visibile, roving tabindex, `aria-level`,
`aria-expanded`/`aria-selected`; nomi e contenuti sempre interpolati, mai HTML grezzo.
`visibleTreeRows(nodes,expanded,search)` è iterativa, include gli antenati dei match,
conserva l’ordine dei fratelli in input ed evita ricorsione/cicli. Non effettua query.

## MyContextMenu.vue

Props `open=false`, `position={x:0,y:0}`, `actions=[]`, `label='Azioni disponibili'`.
Ogni azione: `{id,label,icon,group,enabled,reason,description,shortcut}`.
Emette `action(id)` e `close`; Teleport, limiti viewport, frecce/Home/End, Escape,
Tab e click esterno. Le azioni disabilitate espongono il motivo nel suggerimento.
La UI non esegue script ricevuti dal backend: solo ID presenti nel catalogo HOST.

## actionCatalog.js

`createActionCatalog(definitions,currentContext)` restituisce:

- `list(context?,toolbar=false)` → azioni normalizzate; toolbar include `toolbar=true`,
  disabilitando quelle non pertinenti. Menu omette `visible(context)===false`.
- `execute(id,context?,payload?)` → verifica esistenza, visibilità, disponibilità,
  poi richiama `run(context,payload)`; nessun comando arbitrario.
- `keydown(event)` → scorciatoie `F2`, `Delete`, `Ctrl+C/X/V`, `F5` configurate
  nelle definizioni. Ignora campi editabili e la copia di testo selezionato.

Definizione: `id`, `label` (testo o funzione), `icon`, `group`, `toolbar`,
`visible(context)`, `enabled(context)`, `reason(context)`, `shortcut`, `run`.
Collegare `execute` anche al DnD: nessuna seconda implementazione dell’operazione.
Il chiamante gestisce errori asincroni e autorizzazioni backend.

## Presentazione semantica — 2026-12-07

MyTree e MyContextMenu **0.2.0**: API operative ed eventi conservati. MyTree accetta
nei nodi metadati presentazionali facoltativi `tone` (famiglia semantica) e `status`
(success/danger); le righe hanno selezione attenuata primary-surface, indicatore
laterale e focus esplicito, 36px ordinari / bersagli da 44px per puntatore touch.
MyContextMenu applica `action.tone` alle icone; disabilitato sempre neutro e spiegato.
Nessuna logica gruppi o autorizzazione incorporata nei componenti generici.
Gli stili condivisi sono in mytheme.css, senza palette o colori locali.

## Dettagli dell’albero e delle azioni — 2026-12-07

MyTree **0.3.0**, treeModel **0.2.0**, MyContextMenu **0.2.1**. Le azioni e gli eventi
esistenti restano invariati. Icone nude centrate; i toni non aggiungono indiscriminatamente
sfondi. Selezione primary-surface distinta dall’hover, indicatore laterale e focus
preservati. Classic rimane volutamente neutro: nessun token alterato per forzarlo blu.

Il modello iterativo aggiunge guides e last alle righe visibili: guide gerarchiche
sottili, antenati ancora aperti e raccordi terminali, senza componenti ricorsivi.
Larghezza minima dipendente dalla profondità consente lo scroll orizzontale delle
strutture profonde invece di annullare completamente lo spazio del testo.

Metadato facoltativo del nodo: counter={value,icon,label}. MyTree mostra icona,
numero e tooltip/aria-label solo se value>0; lo zero resta consultabile nella scheda.
La semantica del conteggio è definita dal chiamante: MyGroups specifica utenti
appartenenti direttamente al gruppo, senza ereditarietà. Nessuna logica gruppi
aggiunta all’albero generico. Etichette troncate espongono il nome completo nel title.

## Proiezione dei suggerimenti — actionCatalog 0.2.0

`createActionCatalog(definitions,current,options={})` conserva list/execute/keydown
ed espone `hints(context?,device?)`. Metadati help per azione e options.interactions
consentono priorità, descrizioni, modalità di input e collegamento requiresAction.
Soltanto azioni visibili/abilitate; shortcut e label derivano dalle stesse definizioni.
Contratto completo e MyQuickHelp 0.1.0 in [QUICK_HELP_API.md](QUICK_HELP_API.md).

## Rifiniture selezione e microguida — 2026-12-07

MyTree 0.3.1: selezione con miscela primary-surface 85% / primary 15%, testo
on-primary-surface semibold e marker 4px. Contrasto testo effettivo 6,18–10,18:1
nei 20 temi; nessun token aggiunto. Selezione per ID occorrenza, hover leggero,
focus separato e data-drop inside/before/after/denied; divieto con icona e ring danger.
Il consumer continua a decidere dropEffect nella callback dragover: MyTree
rappresenta tale risultato, non applica policy autorizzative proprie.

actionCatalog 0.3.0 aggiunge alternatives e gruppi di suggerimenti mantenendo
list/execute/keydown/hints. Icona reale e alternative equivalenti condividono una
riga in MyQuickHelp 0.2.0; dettagli in QUICK_HELP_API.md. Stesse definizioni per
controlli, menu, tastiera, DnD e guida; i divieti prevedibili mostrano una ragione,
ma ogni mutazione resta soggetta alla sicurezza backend.

## Interfacce amministrative — 2026-12-07

MyUsers, MyRoutes e NavigationEditor riusano actionCatalog e MyContextMenu; RouteTree 0.2.1 conserva eventi e aggiunge accesso al contesto via Maiusc+F10. Nessun motore di azioni parallelo.

Dettagli, versioni, verifiche e collaudi residui in ADMINISTRATION_API.md. Nuove interfacce Da collaudare.

## MyTheme — 2026-12-07

MyTree 0.4.0 espone il marcatore delle righe per i profili ergonomici e la root
circoscritta; Normale conserva la geometria. MyContextMenu 0.2.2 usa themePortal()
con palette/profilo del singleton. Nessun cambio a cataloghi azioni, drag/drop o
contratti eventi. Nuove integrazioni Da collaudare; dettagli in THEME_API.md.

## Estensioni riutilizzabili D8 per Wiki — 2026-12-07

`MyTree.vue` **0.5.0** aggiunge la prop opzionale
`placementResolver({node,fraction,event})`: restituisce `before`, `after` o `inside`.
La frazione è la posizione verticale del puntatore nella riga. In assenza del
resolver resta il comportamento storico dei gruppi; il backend deve comunque
verificare destinazione, cicli e autorizzazioni. Non viene introdotto un DnD Wiki
parallelo. `MyFileUploader.vue` **1.2.0** espone tramite ref `uploadFiles(files)`
(array di File), `loading` e `progress`; applica gli stessi adapter/eventi/limiti
ed evita un secondo caricamento mentre è occupato o disabilitato. Nessun caricamento
separato per gli incolla/drop dell’editor. Entrambe le nuove versioni Da collaudare.

## MyTree 0.5.1 — 2026-12-08

La ricerca o un filtro che nasconde la selezione non eliminano più tutti i target
tabbabili: il primo nodo visibile rimane raggiungibile da tastiera. La selezione
controllata dal consumer non cambia implicitamente; nessun nuovo stato duplicato.
Ctrl/Meta/Alt vengono lasciati al catalogo comandi del consumer: ad esempio
Ctrl+Enter non viene consumato come normale attivazione del nodo.
Correzione emersa durante il collaudo ApplicationDesign, API pubbliche invariate.


### DemoPlayground senza pannello controlli

`DemoPlayground.vue` **0.3.1** accetta lo slot `controls` opzionale. Se omesso,
la preview occupa tutta la larghezza e non viene mostrata la scheda mobile
Controlli. Slot default, variants/recent-events e `mobileLayout` restano invariati.
È il caso delle demo puramente consultive; non fornire uno slot vuoto soltanto
per rispettare una disposizione a due colonne.
