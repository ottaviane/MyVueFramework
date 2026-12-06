<!--
File: resources/js/Icons/TrashIcon.vue
Versione componente: 0.1.1
Aggiornamento: 2026-12-05
Scopo: Icona inline equivalente Heroicons 24 outline; nessuna dipendenza runtime aggiunta.
Provenienza: @heroicons/vue 2.2.0, 24/outline/TrashIcon.js.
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
        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
    </svg>
</template>
