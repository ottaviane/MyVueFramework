<!-- File: resources/js/Wiki/Components/MyWikiVisualEditor.vue — Versione componente: 0.2.0 — 2026-12-07.
Facciata compatibile: default legacy; library-json-v1 opt-in, contesti indipendenti.
Editor strutturato caricato soltanto nel ramo nuovo. WIKI_API.md. -->
<script setup>
import { defineAsyncComponent, ref } from 'vue'
import Legacy from './MyWikiLegacyVisualEditor.vue'
defineOptions({ inheritAttrs: false })
defineProps({ contract: { type: String, default: 'legacy' } })
const structured=ref(null)
defineExpose({insertAsset:asset=>structured.value?.insertAsset?.(asset)})
const Structured = defineAsyncComponent(() => import('./MyWikiStructuredEditor.vue'))
</script>
<template><Structured ref="structured" v-if="contract === 'library-json-v1'" v-bind="$attrs" /><Legacy v-else v-bind="$attrs" /></template>
