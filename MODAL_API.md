<!-- Generato da documentation/Wiki/manual/MODAL_API.md; modificare la fonte, poi build-guide.py. -->
# MyModal — API effettive

Documento originale 0.1.0 — 2026-12-05; target stabile 1.2.0. Ricavato esclusivamente
dai sorgenti attuali, senza riprendere la guida PDF storica. Documentazione non
attesta collaudo funzionale o accessibilità completa.

## Unità e inizializzazione

| File resources/js/Modal/ | Versione | Ruolo |
| --- | --- | --- |
| MyModal.js | 1.2.0 | API singleton, Promise e risoluzione |
| MyModal.vue | 1.3.4 | Presentazione ed eventi, utilizzabile direttamente |
| MyModalContainer.vue | 1.2.2 | Rendering dello store e gestione tastiera |
| MyModalStore.js | 1.1.0 | items reattivi; non modificare direttamente dall’HOST |
| useMyModal.js | 1.1.0 | Restituisce la stessa API singleton, senza nuova istanza |

Montare un solo MyModalContainer per documento, normalmente nel layout HOST.
MyLayout lo include già: non aggiungerne un secondo nello stesso documento.
Sono richiesti Vue, Tailwind/CSS MyTheme e le classi Font Awesome usate dal componente.
Non sono richiesti backend o rotte MyModal.

```vue
<script setup>
import MyModalContainer from '@MyVueFramework/Modal/MyModalContainer.vue'
</script>
<template><slot /><MyModalContainer /></template>
```

## Servizio e composable

```js
import MyModal from '@MyVueFramework/Modal/MyModal.js'
import { useMyModal } from '@MyVueFramework/Modal/useMyModal.js'
const modal = useMyModal() // stessa API di MyModal
const result = await modal.confirm({ title: 'Conferma', message: 'Proseguire?' })
if (result === true) { /* azione HOST autorizzata separatamente */ }
```

| Metodo pubblico | Contratto |
| --- | --- |
| open(payload={}) | Aggiunge un item; restituisce Promise risolta dal container/API, non un identificativo |
| show(payload={}) | Solo conferma, etichetta confirmText oppure closeText oppure OK |
| info/good/warning/error(payload={}) | Tipo e titolo appropriati; solo conferma, testo OK di default |
| confirm(payload={}) | Tipo warning e titolo Conferma operazione di default; conferma e annulla visibili |
| yesNo(message,title='Conferma') | Alias che chiama confirm; mantenere il contesto dell’oggetto |
| close(id,result=false) | Risolve la Promise dell’item e lo rimuove; ID inesistente ignorato |
| clear() | Risolve tutte le Promise con false e svuota gli item globali |

Il risultato normale è true alla conferma, false all’annullamento/chiusura;
la selezione di un link risolve con l’oggetto link. Verificare result === true se
l’azione richiede specificamente conferma. Non usare clear per ripulire le sole
modali di un componente: interviene anche sulle modali di altri utilizzatori.
Una Promise resta pendente se non esiste un container o non viene risolta.

Payload open: type='default', title='', message='', links=[], showCancel=false,
showConfirm=true, confirmText/cancelText/closable/persistent risolti da MyConfig
con fallback Conferma/Annulla/true/false. Gli helper applicano i default specifici
indicati sopra. links è accettato soltanto se array. Campi link utilizzati: label,
key opzionale e shortcut opzionale; il container restituisce il link selezionato,
non esegue automaticamente una callback o navigazione.

```js
const choice = await MyModal.open({
    title: 'Scegli', showConfirm: false,
    links: [{ key: 'preview', label: 'Anteprima', shortcut: 'p' }],
})
if (choice?.key === 'preview') { /* operazione HOST */ }
```

## Componente diretto

MyModal.vue non possiede una prop open o modelValue: il suo montaggio è deciso dal
chiamante/container. Props: type, title, message, links, confirmText, cancelText,
showCancel, showConfirm, closable, persistent con i fallback descritti; viewFull=false
è disponibile nel componente diretto e non viene inoltrata dall’API globale open.
Eventi: confirm, cancel, close e select(link). Gli eventi non chiudono da soli una
istanza diretta: l’HOST deve reagire; il container lo fa tramite MyModal.close.
Non sono dichiarati metodi defineExpose. Non assumere slot personalizzati non documentati.

MyConfig applica modal.confirm_text, modal.cancel_text, modal.closable e
modal.persistent; le props/payload espliciti mantengono priorità. MyTheme colora
superfici, foreground e stati semantici; le personalizzazioni HOST restano esplicite.

## Tastiera, limiti e collaudo

Il container gestisce l’ultimo item: Enter conferma se showConfirm, Esc annulla se
showCancel; altrimenti chiude solo se closable e non persistent. 1–9 e shortcut
selezionano i link. Eventi ripetuti vengono ignorati; Enter su BUTTON resta nativo.
La gestione tastiera globale può interagire con input/editor: collaudare quel caso.
Non dedurre una barriera di sicurezza da persistent o closable: ad esempio Esc
può annullare una conferma persistent quando showCancel è vero.

Verifica manuale: montaggio unico, conferma/annulla/close, oggetti link, modali
multiple, tasti, props esplicite/MyConfig, temi e focus/scroll. Nessuna autorizzazione
backend deriva dal risultato della modale; l’HOST deve comunque verificarla.

## Focus e sovrapposizioni — MyModal 1.3.2 / MyModalContainer 1.2.1

Le props, gli slot default/body e confirm/cancel/close/select rimangono invariati.
La primitiva associa aria-labelledby al titolo (fallback aria-label), porta il
focus nel dialogo e cicla Tab/Shift+Tab solo tra elementi visibili e abilitati.
Il dialogo superiore possiede focus/tastiera; a unmount viene ripristinato il
focus precedente se ancora nel DOM. Escape mantiene la semantica del container:
Annulla se showCancel, altrimenti Close solo se closable e non persistent.
Non conferma scritture implicitamente. Il container conserva Enter e shortcut
storici ma non li applica a un dialogo HOST sovrapposto. Listener rimossi a unmount. Un dialogo indipendente HOST sovrapposto mantiene
il proprio focus e la propria gestione di Escape; il container non agisce al suo posto.
Le modali specializzate MyModalForm e viewer non sono state riscritte né deprecate;
il loro consolidamento assistivo resta distinto dal fix della primitiva.

## Root e portale MyTheme — 2026-12-07

Il container globale teletrasporta il gruppo in `themePortal()` condiviso, senza
aggiungere un nuovo stacking context o duplicare lo store. MyModal diretto mantiene
la posizione DOM, gli attributi HOST e il contratto dei wrapper; nessuna nuova prop.
La root circoscritta eredita palette/profilo. Focus/Tab/Escape rimangono nel componente
originale, senza nuovo motore modale. Contratto completo in THEME_API.md. Da collaudare.

## Corpo opzionale e dimensionamento

MyModal 1.3.4 monta il contenitore body solo quando lo slot è presente; fuori
da `viewFull` non applica altezza percentuale al contenuto. Le conferme semplici
restano compatte, senza una superficie vuota alta quanto il viewport. Dialoghi
con contenuto e modalità piena conservano i rispettivi slot e overflow.
