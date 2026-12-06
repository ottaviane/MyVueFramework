<!--
File: resources/js/Layout/ApplicationLogo.vue
Versione componente: 0.1.0
Aggiornamento: 2026-12-05
Provenienza: Legacy/3/MyFramework/1.1.4/Layout/ApplicationLogo.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Logo configurabile senza asset specifici dell’applicazione.
Dipendenze: nessuna dipendenza di modulo esterna.
Adattamento: Logo dell’applicazione configurabile tramite src/alt o slot; rimosso asset e marchio specifici dell’host.
Props: src=null, alt="MyVueFramework". Slot: default. Nessun evento o metodo pubblico.
Utilizzo: <ApplicationLogo src="/logo.svg" alt="Applicazione" />.
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
API: LAYOUT_COMPONENTS_API.md#applicationlogo.
-->
<script setup>
defineProps({
    src: { type: String, default: null },
    alt: { type: String, default: 'MyVueFramework' },
})
</script>

<template>
    <img v-if="src" :src="src" :alt="alt" class="h-20 w-20 object-contain" />
    <span v-else><slot>{{ alt }}</slot></span>
</template>
