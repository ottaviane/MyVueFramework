<!--
File: resources/js/Wiki/Components/MyWikiSidebar.vue
Versione componente: 0.1.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiSidebar.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiSidebar.
Dipendenze: vue, ./MyWikiTreeNode.vue, ./MyWikiNodeContextMenu.vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import MyWikiTreeNode from './MyWikiTreeNode.vue'
import MyWikiNodeContextMenu from './MyWikiNodeContextMenu.vue'

const props = defineProps({ nodes: Array, selectedId: String, editor: Boolean, search: String, expandedIds: Array })
const emit = defineEmits(['select', 'update:expandedIds', 'node-action', 'node-drop', 'collapse'])
const context = ref(null)
const treeScroller = ref(null)
const expanded = computed(() => new Set(props.expandedIds))
const filter = nodes => nodes.reduce((result, node) => {
    const children = filter(node.children ?? [])
    if (!props.search || node.data.titolo.toLowerCase().includes(props.search.toLowerCase()) || children.length) result.push({ ...node, children })
    return result
}, [])
const visibleNodes = computed(() => filter(props.nodes ?? []))
const toggle = id => {
    const next = new Set(props.expandedIds)
    next.has(id) ? next.delete(id) : next.add(id)
    emit('update:expandedIds', [...next])
}
const openContext = ({ node, event }) => { context.value = { node, position: { x: Math.min(event.clientX, window.innerWidth - 240), y: Math.min(event.clientY, window.innerHeight - 250) } } }
watch(() => props.selectedId, async id => {
    if (!id) return
    await nextTick()
    treeScroller.value?.querySelector(`[data-wiki-tree-node="${id}"]`)?.scrollIntoView({ block: 'nearest' })
})
</script>

<template>
    <aside class="flex h-full min-h-0 flex-col bg-white">
        <div class="flex h-11 shrink-0 items-center justify-between border-b border-slate-100 px-2 pl-3">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Navigazione</span>
            <div class="flex items-center gap-1">
                <button v-if="editor" class="h-7 w-7 rounded text-cyan-700 hover:bg-cyan-50" title="Aggiungi libro" @click="emit('node-action', { action: 'add-root', node: null })"><i class="fa-solid fa-plus" /></button>
                <button class="h-7 w-7 rounded text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" title="Comprimi navigazione" @click="emit('collapse')"><i class="fa-solid fa-angles-left" /></button>
            </div>
        </div>
        <div ref="treeScroller" class="min-h-0 flex-1 overflow-y-auto p-2">
            <MyWikiTreeNode v-for="node in visibleNodes" :key="node.id" :node="node" :selected-id="selectedId" :expanded="expanded" :editor="editor" :search="search" @select="emit('select', $event)" @toggle="toggle" @context="openContext" @drop="emit('node-drop', $event)" />
            <div v-if="!visibleNodes.length" class="p-6 text-center text-sm text-slate-400">Nessun nodo trovato.</div>
        </div>
        <MyWikiNodeContextMenu v-if="context" :node="context.node" :position="context.position" @close="context = null" @action="emit('node-action', { action: $event, node: context.node })" />
    </aside>
</template>
