<!-- Generato da documentation/Wiki/manual/DOCUMENT_VIEWER_API.md; modificare la fonte, poi build-guide.py. -->
# MyDocumentViewer — API effettive

Documento originale 0.1.0 — 2026-12-05. Descrive il codice corrente, non riproduce
la guida storica. Target stabile 1.2.0; collaudo funzionale ancora da eseguire.

MyDocumentViewer.vue è 1.0.1; le altre quattro unità restano 1.0.0:
MyDocumentViewer.js/.vue, MyDocumentViewerStore.js, MyDocumentViewerContainer.vue
e useMyDocumentViewer.js. Il singleton e il composable condividono lo stesso store.

## Integrazione e API

Montare una volta MyDocumentViewerContainer oppure MyDocumentViewer.vue nel layout.
MyLayout include già il visualizzatore; non duplicarlo. Il componente non espone
props/emits o metodi defineExpose: l’apertura è governata dal servizio/store.
Richiede Vue, MyIcon e MyAlert per gli errori; cornice, toolbar, loading e overlay usano i token MyTheme e il portale
condiviso; PDF e immagini conservano lo sfondo bianco del contenuto. Non ha impostazioni
MyConfig proprie. Nessun backend di storage o URL pubblico viene creato.

```vue
<script setup>
import MyDocumentViewerContainer from '@MyVueFramework/DocumentViewer/MyDocumentViewerContainer.vue'
</script>
<template><slot /><MyDocumentViewerContainer /></template>
```

```js
import { useMyDocumentViewer } from '@MyVueFramework/DocumentViewer/useMyDocumentViewer.js'
const viewer = useMyDocumentViewer()
const opened = viewer.open({
    title: 'Documento dimostrativo', filename: 'esempio.pdf',
    url: '/documenti/123/preview', downloadUrl: '/documenti/123/download',
    mime: 'application/pdf', allowDownload: true,
})
// URL illustrative: le rotte protette devono esistere nell’HOST.
```

| API | Risultato / effetto |
| --- | --- |
| MyDocumentViewer.open(payload={}) | true se url valorizzata; popola store e imposta visible/loading. Con url vuota restituisce false, nasconde il viewer e registra un errore |
| MyDocumentViewer.close() | Nasconde, azzera loading/error e ripristina i campi del documento |
| MyDocumentViewer.setLoading(value) | Converte value in boolean e aggiorna loading |
| MyDocumentViewer.setError(message) | Imposta message o errore generico e loading=false |
| useMyDocumentViewer() | Restituisce soltanto state readonly, open e close; non espone setError/setLoading |

L’oggetto MyDocumentViewer è un export nominato, non default:

```js
import { MyDocumentViewer } from '@MyVueFramework/DocumentViewer/MyDocumentViewer.js'
MyDocumentViewer.close()
```

Payload: title='Documento', filename='', url='', downloadUrl='', mime='',
allowDownload=true salvo false esplicito. Non vengono validati formati/schema URL
nel servizio. Usare URL affidabili protette lato backend, non valori arbitrari
ricevuti da utenti; non salvare segreti in querystring. Lo stato contiene visible,
title, filename, url, downloadUrl, mime, allowDownload, loading ed error.
L’apertura di un secondo documento sostituisce quello corrente: non esiste una coda.

## Rendering e limiti

PDF se MIME application/pdf o estensione pdf; immagini se JPEG/PNG per MIME o
estensione jpg/jpeg/png. Estensione estratta prima da filename, altrimenti URL,
rimuovendo query/hash. Le altre risorse non hanno una preview nativa. Il PDF usa
iframe, le immagini img; disponibilità/rendering dipendono da browser, header e CSP.
Non è garantita la rilevazione di tutti gli errori del browser PDF tramite iframe.

Il download è mostrato solo se allowDownload e downloadUrl sono valorizzati.
Non viene inventato un URL di download a partire da url. Il backdrop e il pulsante
chiudono il viewer; non è implementato qui un listener Escape. Non dichiarare una
navigazione/accessibilità da tastiera completa senza collaudo. Nessun evento sul
bus viene promesso; osservare state tramite il composable.

Collaudo manuale: PDF e immagini autorizzate, MIME/estensioni, URL mancante,
formato non supportato, loading/error, download consentito/negato, chiusura e
sostituzione documento. Verificare anche focus, CSP e accesso negato dall’HOST.

Aggiornamento MyTheme 2026-12-07: THEME_API.md descrive modalità scoped/document,
preferenze e limiti. Nessuna modifica alle API documentali, rotte o storage. Da collaudare.
