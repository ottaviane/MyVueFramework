<!-- File: resources/js/Wiki/Components/MyWikiViewer.vue — Versione componente: 0.2.0 — 2026-12-07.
Facciata compatibile: default legacy; library-json-v1 opt-in, contesti indipendenti.
Editor strutturato caricato soltanto nel ramo nuovo. WIKI_API.md. -->
<script setup>
import { defineAsyncComponent } from 'vue'
import Legacy from './MyWikiLegacyViewer.vue'
defineOptions({ inheritAttrs: false })
defineProps({ contract: { type: String, default: 'legacy' } })
const Structured = defineAsyncComponent(() => import('./MyWikiDocument.vue'))
</script>
<template><Structured v-if="contract === 'library-json-v1'" v-bind="$attrs" /><Legacy v-else v-bind="$attrs" /></template>
