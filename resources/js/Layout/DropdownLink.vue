<!--
File: resources/js/Layout/DropdownLink.vue
Versione componente: 0.2.1
Aggiornamento: 2026-12-05
Scopo: azione del menu utente di MyLayout indipendente dai componenti dell'host.
Props: as='a', href=null. Slot: default. Attributi e listener inoltrati alla radice.
Dipendenze: Inertia Vue 3, Tailwind CSS. Nessun metodo pubblico.
Utilizzo: <DropdownLink href="/profilo">Profilo</DropdownLink> oppure as="button".
Limiti: sostituzione locale del componente non recuperato, personalizzabile in
MyLayout tramite dropdownLinkComponent.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
API: LAYOUT_COMPONENTS_API.md#dropdownlink.
-->
<script setup>
import { Link } from '@inertiajs/vue3'
defineProps({
    as: { type: String, default: 'a' },
    href: { type: String, default: null },
})
</script>

<template>
    <component
        :is="as === 'button' ? 'button' : Link"
        :href="as === 'button' ? undefined : href"
        :type="as === 'button' ? 'button' : undefined"
        class="block w-full px-4 py-2 text-start text-sm leading-5 text-current transition hover:bg-my-surface-hover hover:text-my-text focus:bg-my-surface-active focus:text-my-text focus:outline-none"
    ><slot /></component>
</template>
