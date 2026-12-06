<!--
File: resources/js/Icons/EyeIcon.vue
Versione componente: 0.1.1
Aggiornamento: 2026-12-05
Scopo: Icona inline equivalente Heroicons 24 outline; nessuna dipendenza runtime aggiunta.
Provenienza: @heroicons/vue 2.2.0, 24/outline/EyeIcon.js.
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
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
    </svg>
</template>
