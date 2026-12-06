<!--
File: resources/js/Icons/DownloadIcon.vue
Versione componente: 0.1.1
Aggiornamento: 2026-12-05
Scopo: Icona inline equivalente Heroicons 24 outline; nessuna dipendenza runtime aggiunta.
Provenienza: @heroicons/vue 2.2.0, 24/outline/ArrowDownTrayIcon.js.
Copyright (c) Tailwind Labs, Inc. — MIT: licenses/heroicons-MIT.txt.
Tracciati/provenienza: resources/js/Icons/HEROICONS_PROVENANCE.json; API: ICONS_API.md.
Props: class='h-5 w-5'; nessun evento, slot o metodo pubblico.
Preservati viewBox 0 0 24 24, currentColor, stroke-width 2 e attributi HOST fallthrough.
Differenza upstream: stroke-width originale 1.5 adattato a 2 per mantenere il peso storico.
Collaudo visivo della sostituzione: Da collaudare.
-->
<script setup>
defineProps({ class: { type: String, default: 'h-5 w-5' } })
</script>
<template>
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" :class="$props.class">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
    </svg>
</template>
