<!-- Generato da documentation/Wiki/manual/QUICK_HELP_API.md; modificare la fonte, poi build-guide.py. -->
# MyQuickHelp — Microguida operativa contestuale

Componente `resources/js/UI/MyQuickHelp.vue` **0.2.0**, stato **Da collaudare**.
Nessun equivalente generico rilevato nei componenti Package/Legacy esaminati:
le guide modali esistenti e la documentazione Wiki hanno scopi differenti.

La microguida suggerisce azioni e interazioni già disponibili, senza eseguirle,
interrompere il lavoro o duplicare il catalogo operativo. Prima integrazione:
MyGroups 0.5.0, nel fondo della scheda, separata dall’area informativa scorrevole.
Non è un manuale, una finestra o un sistema autorizzativo.

## Uso minimo

```vue
<script setup>
import MyQuickHelp from '@MyVueFramework/UI/MyQuickHelp.vue'
// actions è lo stesso createActionCatalog usato da toolbar, menu e tastiera.
</script>
<template>
  <div class="flex h-full min-h-0 flex-col">
    <article class="min-h-0 flex-1 overflow-auto">Informazioni dell’elemento</article>
    <MyQuickHelp instance-id="editor.details" :actions="actions" :context="selected" />
  </div>
</template>
```

Il contenitore HOST deve assegnare un’altezza effettiva, ad esempio un pannello
MySplit. Il componente rimane nel flusso flex, senza position:fixed, sticky globale,
contenuti sovrapposti o dimensioni del browser imposte dall’aiuto.

## Props ed eventi

| Prop | Default | Contratto |
| --- | --- | --- |
| instanceId | obbligatorio | ID stabile, da 1 a 96 caratteri: lettere/numeri iniziali, poi lettere/numeri/punto/trattino/underscore/due punti |
| actions | obbligatorio | Catalogo prodotto da createActionCatalog 0.3.0, con metodo hints |
| context | null | Contesto corrente; null usa quello corrente del catalogo |
| title | Comandi rapidi | Titolo e nome accessibile |
| visible | true | Visibilità del componente |
| defaultExpanded | true | Stato iniziale quando manca la preferenza personale |
| persistent | true | Consenso alla preferenza MyDataApp; false usa solo RAM |
| maxSuggestions | 5 | Massimo desiderato, limitato a 1–8 e allo spazio effettivo |

Eventi: `toggled({expanded})`, `persistence-error({reason:'preference-unavailable'})`.
Nessun evento contiene credenziali, errori completi, contesto utente o payload operativo.
Il componente non produce scritture backend e non avvia servizi o singleton nuovi.

L’espansione si cambia con un clic o un’attivazione da tastiera; il focus resta sul
controllo quando questo cambia rappresentazione. Ridotto mostra soltanto il pulsante
con punto interrogativo, ancorato al fondo. Espanso usa titolo e pochi suggerimenti,
con kbd per i tasti, tooltip per testi lunghi e stato aria-expanded/aria-controls.

ResizeObserver misura il pannello: riduce le righe prima di sottrarre troppo spazio
alle informazioni. Nei pannelli molto bassi rimane un suggerimento sintetico nella
riga del titolo; non viene riscritta la preferenza espansa dell’utente. Il contenuto
non diventa una lunga lista. Nessun colore rigido: surface-alt, text, muted e bordi
MyTheme esistenti, icone secondo lo standard condiviso.

## Catalogo unico: actionCatalog 0.3.0

Le API `list`, `execute` e `keydown` sono preservate. `hints(context?, device?)`
aggiunge una proiezione dichiarativa: parte soltanto dalle azioni visibili e abilitate,
legge direttamente label e shortcut normalizzate e applica priorità e filtri input.
Cambiare uno shortcut nel catalogo cambia automaticamente la guida.

```js
const actions = createActionCatalog([
  {
    id: 'rename', label: 'Rinomina', shortcut: 'F2',
    visible: context => context.kind === 'document',
    enabled: context => context.canEdit,
    help: { priority: 90 },
    run: context => openEditor(context),
  },
], () => selection.value, {
  interactions: [
    {
      id: 'edit-with-mouse', requiresAction: 'rename',
      input: 'pointer', command: 'Doppio clic', priority: 40,
      // Omettere description per utilizzare label dell’azione collegata.
    },
  ],
})
```

`help=false` esclude un’azione. `help={priority,when,description,trigger,group}` permette
la selezione dei suggerimenti; description può essere funzione del contesto, senza trigger o shortcut viene usata l’icona reale dell’azione. Senza help esplicito, un’azione con
shortcut può essere suggerita; un’azione senza shortcut non viene aggiunta da sola.
L’HOST decide le priorità, senza mantenere una seconda lista di comandi nella vista.

Le interazioni dichiarate nel terzo argomento possono usare `requiresAction`, `when`,
`input=keyboard|pointer|touch`, `command`, `description`, `priority`. La guida non
implementa il gesto: dichiararlo solo se esiste davvero. `requiresAction` impedisce
il suggerimento quando l’azione corrispondente non è disponibile. Senza description
viene usata la label dell’azione; senza azione collegata dichiarare una descrizione.
Nessuna esecuzione di stringhe o handler remoti.

`hints` restituisce righe `{id,command,icon,description,input,priority,alternatives}`, ordinate per priorità.
Il componente applica poi il limite visuale. Mouse/touch sono rilevati tramite le
media query any-pointer; keyboard è un’euristica per dispositivi con puntatore fine
o non classificati. I dispositivi ibridi possono offrire entrambi i tipi di suggerimento.
La rilevazione non disabilita alcuna modalità di input dell’applicazione.

## Preferenza personale MyDataApp

Chiave riservata `myvue.quickhelp.<instanceId>.expanded`. Scope user, storage local,
lifetime permanent, resetOnLogin=false, resetOnLogout=false. L’item è registrato nel
singleton esistente, conservando appName, userKey e tutti gli altri item HOST.
Non accedere o cancellare direttamente lo storage. Nessuna tabella o migration.

L’HOST inizializza normalmente MyDataApp con un contesto utente stabile: l’applicativo
fa parte della chiave e le identità restano separate. MyQuickHelp non deduce identità
da nomi o email e non impone un nuovo bootstrap HOST. Contesto guest/non inizializzato,
ID non valido o persistenza disabilitata: sola RAM, nessuna preferenza guest salvata.
Usare ID diversi tra sezioni indipendenti; lo stesso ID condivide deliberatamente la
preferenza nella stessa coppia applicativo/utente. Non ridefinire il namespace riservato
con scope o lifetime incompatibili. Storage non disponibile: la guida resta utilizzabile;
la persistenza dipende dalle capacità effettive di MyDataApp/browser.

## Integrazione e sicurezza MyGroups

ID `groups.details`, catalogo originale dell’esploratore. Le descrizioni delle azioni
non sono replicate nella pagina. Radice, gruppi, utenti e protetti cambiano i suggerimenti
tramite selezione, capacità, disponibilità e metadati. Non vengono suggerite eliminazioni
disabilitate o spostamenti di appartenenze privilegiate potenzialmente protette.
Il suggerimento di modifica utenti attende la scheda autorizzata effettiva.

Interazioni dichiarate: doppio clic, trascinamento consentito, Ctrl+trascinamento,
tasto destro e tre puntini touch. **Nessuna pressione prolungata**, perché non implementata.
La guida non attribuisce permessi: il backend continua a ricontrollare ogni richiesta.
Risposte 401/403 sospendono le scritture e i relativi suggerimenti fino a una rilettura
riuscita; il ripristino delle capacità avviene dal backend, senza override client.
Non esiste un nuovo polling o una promessa di ricezione push delle revoche remote.

## Verifiche e collaudo

Controlli essenziali del catalogo: label/shortcut reattive, priorità, azioni disabilitate
omesse, mouse/touch e interazioni collegate. Verifica Chrome su fixture con componenti
originali, CSS/font Tester e dati fittizi: Classic/Graphite desktop, mobile, ancoraggio
senza sovrapposizione durante scroll, riduzione/espansione e focus, refresh, cambio
contesto utente e lifecycle logout MyDataApp. Nessuna sessione Laravel reale usata.

Collaudo finale in Tester → Centro Admin/Developer → Gruppi:

1. Selezionare radice, gruppo normale, gruppo protetto e utente: controllare i suggerimenti.
2. Ridurre a [?], ricaricare ed espandere; ripetere dopo logout/login reale e con altro utente.
3. Scorrere le informazioni e ridimensionare i pannelli: guida disponibile, nessuna copertura.
4. Verificare Classic/Graphite, tastiera e touch reale; nessun gesto suggerito se non supportato.
5. Verificare autorizzazioni realmente cambiate dopo refresh, senza usare gli ultimi
   account privilegiati come materiale distruttivo di prova.

Stato **Da collaudare**: build e fixture isolate non certificano ergonomia, tutti i
browser, storage bloccato, sessioni reali o approvazione estetica dell’utente.

Riscontro browser isolato: Classic e Graphite 1440×1000, mobile 390×844; superficie
del tema verificata anche dopo refresh. Durante scroll di 100px il bordo superiore
della guida resta a 818px in entrambi i temi desktop; nessuna sovrapposizione con
l’area informativa. In mobile il riepilogo compatto touch occupa 56px e mantiene il
controllo di riduzione. Verificati focus sul toggle, preferenza dopo refresh, cambio
utente e resetOnLogout di MyDataApp, oltre a filtraggio dei gruppi protetti e risposta
403 simulata. I dati sono fittizi: logout/login Laravel e prove con identità effettive
rimangono manuali. Build produzione Tester positiva.

## Alternative raggruppate — 0.2.0

`alternatives` contiene `{command,icon,input,tone}`. `help.group` riunisce azioni
che conducono allo stesso editor (es. modifica e F2); interazioni con requiresAction
e senza description aggiungono un’alternativa alla medesima riga (doppio clic).
L’icona è quella dell’azione, non un’etichetta generica “Toolbar”. `group` nelle
interazioni raggruppa modalità come menu mouse/touch. API precedenti conservate.
Le descrizioni dei gesti distinti restano separate. MyGroups assegna priorità
massima a menu contestuale e Ctrl+trascina, poi trascinamento e modifica: il limite
compatto non nasconde sistematicamente queste funzioni. I filtri restano dipendenti
dalle azioni realmente abilitate. Persistenza e posizione approvate invariate;
nuove rifiniture Da collaudare, senza obbligo di adozione negli altri moduli.

## Verifiche delle ultime rifiniture

Build produzione Tester positiva con MyGroups e MyQuickHelp inclusi. Fixture Vue:
menu e Ctrl+trascina tra i primi cinque suggerimenti, icona/F2/doppio clic in una
riga, azioni vietate escluse. Chrome isolato con dati fittizi: Classic/Graphite
1440px e Classic touch 390px, preferenze per utente, refresh e ancoraggio.
Queste verifiche non sostituiscono il collaudo funzionale con account reali.

## Interfacce amministrative — 2026-12-07

Le interfacce amministrative riusano createActionCatalog per comandi e suggerimenti consentiti; instance-id administration.<sezione>. MyQuickHelp e la sua API non cambiano.

Dettagli, versioni, verifiche e collaudi residui in ADMINISTRATION_API.md. Nuove interfacce Da collaudare.

## Misurazione — MyQuickHelp 0.2.1

Props/eventi/persistenza invariati. ResizeObserver pianifica una sola misura nel
frame successivo; il ref dimensionale cambia solo se altezza/larghezza effettive
sono diverse. Nessuna modifica reattiva nel ciclo dell’observer, nessuna soppressione
degli errori del browser. Unmount disconnette observer/media query e annulla il frame.
Il parent deve avere dimensioni disponibili coerenti; non viene sostituita la
persistenza MyDataApp né aggiunta un’altezza rigida alla microguida.

## MyTheme — 0.3.0, 2026-12-07

Root circoscritta e gap ergonomico nei profili non Normale. Persistenza MyDataApp,
misure, suggerimenti, toggle e limiti restano invariati. Vedere THEME_API.md; Da collaudare.
