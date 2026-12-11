<!-- File: resources/js/Wiki/MyWiki.vue — Versione componente: 1.2.0 — 2026-12-07.
Facciata compatibile: default legacy; library-json-v1 opt-in, contesti indipendenti.
Editor strutturato caricato soltanto nel ramo nuovo. WIKI_API.md. -->
<script setup>
import { defineAsyncComponent } from 'vue'
import Legacy from './MyWikiLegacy.vue'
defineOptions({ inheritAttrs: false })
defineProps({ contract: { type: String, default: 'legacy' } })
const Structured = defineAsyncComponent(() => import('./Components/MyWikiLibrary.vue'))
</script>
<template><Structured v-if="contract === 'library-json-v1'" v-bind="$attrs" /><Legacy v-else v-bind="$attrs" /></template>
