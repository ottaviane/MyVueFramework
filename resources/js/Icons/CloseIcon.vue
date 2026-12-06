<!--
File: resources/js/Icons/CloseIcon.vue
Versione componente: 0.1.1
Aggiornamento: 2026-12-05
Scopo: Icona inline equivalente Heroicons 24 outline; nessuna dipendenza runtime aggiunta.
Provenienza: @heroicons/vue 2.2.0, 24/outline/XMarkIcon.js.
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
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
    </svg>
</template>
