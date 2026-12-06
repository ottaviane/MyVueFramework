<!--
File: resources/js/Wiki/Components/MyWikiWorkspace.vue
Versione componente: 0.1.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiWorkspace.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiWorkspace.
Dipendenze: ./MyWikiBreadcrumb.vue, ./MyWikiViewer.vue, ./MyWikiVisualEditor.vue, ./MyWikiHtmlEditor.vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import MyWikiBreadcrumb from './MyWikiBreadcrumb.vue'
import MyWikiViewer from './MyWikiViewer.vue'
import MyWikiVisualEditor from './MyWikiVisualEditor.vue'
import MyWikiHtmlEditor from './MyWikiHtmlEditor.vue'
defineProps({ node: Object, documents: Array, html: String, mode: String, breadcrumbs: Array, loading: Boolean })
defineEmits(['update:html', 'select', 'activate'])
</script>

<template>
    <main class="flex h-full min-h-0 min-w-0 flex-col bg-slate-50">
        <MyWikiBreadcrumb :items="breadcrumbs" @select="$emit('select', $event)" />
        <div class="min-h-0 min-w-0 flex-1 overflow-hidden">
            <MyWikiViewer v-if="mode === 'view'" :node="node" :documents="documents" :html="html" :loading="loading" @activate="$emit('activate', $event)" />
            <MyWikiVisualEditor v-else-if="mode === 'visual'" :node="node" :model-value="html" @update:model-value="$emit('update:html', $event)" />
            <MyWikiHtmlEditor v-else :node="node" :model-value="html" @update:model-value="$emit('update:html', $event)" />
        </div>
    </main>
</template>
