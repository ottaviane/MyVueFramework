<!-- Generato da documentation/Wiki/manual/ICONS_API.md; modificare la fonte, poi build-guide.py. -->
# Icone — API, provenienza e dipendenze

Documento originale 0.1.0 — 2026-12-05; target stabile 1.2.0. Nessun testo o immagine
della guida storica riutilizzato. La sostituzione grafica richiede collaudo visivo.

## Sette wrapper inline

Percorso resources/js/Icons, tutti **0.1.1**:

| Wrapper/import pubblico | Tracciato Heroicons 24 outline 2.2.0 |
| --- | --- |
| CheckIcon.vue | CheckIcon |
| CloseIcon.vue | XMarkIcon |
| DownloadIcon.vue | ArrowDownTrayIcon |
| EyeIcon.vue | EyeIcon |
| PencilIcon.vue | PencilIcon |
| TrashIcon.vue | TrashIcon |
| UploadIcon.vue | ArrowUpTrayIcon |

```vue
<script setup>
import DownloadIcon from '@MyVueFramework/Icons/DownloadIcon.vue'
</script>
<template>
    <button type="button" aria-label="Scarica il documento">
        <DownloadIcon class="h-5 w-5" aria-hidden="true" />
    </button>
</template>
```

API conservata: prop class String='h-5 w-5'; nessun evento/slot/metodo esposto,
nessuna prop name o size nei sette wrapper. Singola radice svg, attributi HOST
fallthrough conservati, viewBox 0 0 24 24, fill none, stroke currentColor e spessore
2. I tracciati upstream sono invariati; lo spessore originale Heroicons 1.5 viene
adattato a quello dei wrapper storici. Nomi/import e peso visivo restano compatibili;
i disegni equivalenti non sono geometricamente identici a quelli sostituiti.

Colore ereditato dal contesto; nessun token MyTheme o impostazione MyConfig propria.
È il contenitore a fornire il foreground coerente con lo sfondo. Impostare nome
accessibile sul controllo o attributi appropriati sullo SVG: il wrapper non assegna
implicitamente un’etichetta. Verificare dimensioni, contrasto e allineamento.

Tracciati incorporati: **non richiedono @heroicons/vue nell’HOST**. Provenienza,
integrità NPM e hash dei file/tracciati sono in
resources/js/Icons/HEROICONS_PROVENANCE.json; licenza MIT completa in
licenses/heroicons-MIT.txt, copyright Tailwind Labs, Inc. Conservare attribuzione
e licenza nelle redistribuzioni sostanziali. La licenza generale Package è invariata.

## Altri sistemi presenti, invariati

MyIcon.vue (resources/js/Icon, 1.0.0): name obbligatorio; size String/Number=16,
strokeWidth String/Number=2. Nomi effettivi: plus, trash, search, refresh, filter,
save, file, pdf, check, warning; nome sconosciuto mostra il fallback. Colore
currentColor, aria-hidden=true. Non è il registro dei sette wrapper e i suoi
tracciati non sono stati sostituiti da questa attività.

HeroIcon.vue e icons.js (resources/js/HeroIcons, 1.0.0) importano invece la libreria
opzionale @heroicons/vue/24/outline. Prop name obbligatoria; lookup del registro,
nessun rendering per nome assente; attributi HOST inoltrati. I nomi ammessi sono le
chiavi del registro corrente, non tutti i nomi upstream. Non imporre questa
dipendenza agli HOST che usano soltanto i sette wrapper inline o MyIcon.

I componenti che usano classi Font Awesome mantengono quel proprio contratto:
non sono convertiti automaticamente a Heroicons. Questa guida documenta i tre
percorsi distinti senza introdurre un nuovo registro o una nuova API.


## Esempi nella guida

Le unità MyIcon e CheckIcon/CloseIcon/DownloadIcon/EyeIcon/PencilIcon/TrashIcon/
UploadIcon mostrano gli SVG originali nel playground comune. MyIcon consente di
cambiare nome e dimensione; i wrapper ereditano `currentColor` dalla superficie.
Il titolo descrive l’icona dimostrata; nell’applicativo un’icona che costituisce
l’unica etichetta di un comando richiede un nome accessibile sul pulsante HOST.
Non vengono generati tracciati alternativi o copiate implementazioni.
