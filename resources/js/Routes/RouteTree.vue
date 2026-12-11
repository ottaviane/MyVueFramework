<!-- File: resources/js/Routes/RouteTree.vue — 0.2.1 — 2026-12-07.
Albero ricorsivo MyRoutes: selezione multipla, DnD nativo e comandi equivalenti da tastiera.
Props nodes/selected/disabled, nodeTitle opzionale e collapsible=false; eventi select/drop/context. Nessuna autorizzazione client. API: ROUTES_API.md. -->
<script setup>
import { ref } from 'vue'
const collapsed = ref(new Set())
defineProps({ nodes: { type: Array, default: () => [] }, selected: { type: Array, default: () => [] }, disabled: Boolean, nodeTitle: { type: Function, default: null }, collapsible: Boolean })
const emit = defineEmits(['select', 'drop', 'context'])
const title = node => node.kind === 'group' ? 'Gruppo · ' + (node.ops.find(op => op.method === 'prefix')?.args[0] ?? '/') : node.kind === 'include' ? 'File ' + node.target : node.kind === 'unknown' ? 'Sola lettura · riga ' + node.line : node.ops.map(op => op.method + (typeof op.args[0] === 'string' ? ' ' + op.args[0] : '')).join(' → ')
function drag(event, node) { event.dataTransfer.setData('application/x-myvue-route', node.id); event.dataTransfer.effectAllowed = 'move' }
function drop(event, node) { const id = event.dataTransfer.getData('application/x-myvue-route'); if (id) emit('drop', { id, target: node.id }) }
</script>
<template>
  <ul class="space-y-1" role="tree">
    <li v-for="node in nodes" :key="node.id" role="treeitem">
      <button type="button" class="my-selectable flex w-full items-center gap-2 rounded px-2 py-1.5 text-left text-sm" :data-route-id="node.id" :data-selected="selected.includes(node.id)"  :draggable="!disabled && node.kind !== 'unknown'" :aria-selected="selected.includes(node.id)" :title="node.reason || 'Seleziona; Ctrl/Cmd per selezione multipla. Trascina su un gruppo per inserirlo, su una rotta per posizionarlo prima.'" @click="emit('select', { id: node.id, multiple: $event.ctrlKey || $event.metaKey })" @dragstart="drag($event, node)" @dragover.prevent @drop.prevent.stop="drop($event, node)" @contextmenu.prevent="emit('context', node.id)" @keydown.shift.f10.prevent="emit('context',node.id)"><i class="fa-solid my-icon shrink-0" :class="node.children?'fa-folder':node.kind==='unknown'?'fa-lock':'fa-route'" :data-tone="node.children?'folder':undefined" aria-hidden="true" /><span class="min-w-0 flex-1 break-words">{{ nodeTitle ? nodeTitle(node) : title(node) }}</span></button>
      <button v-if="collapsible && node.children?.length" type="button" @click="collapsed.has(node.id) ? collapsed.delete(node.id) : collapsed.add(node.id)">{{ collapsed.has(node.id) ? 'Espandi' : 'Comprimi' }}</button>
      <RouteTree v-if="node.children?.length && !collapsed.has(node.id)" class="ml-4 mt-1 border-l border-my-border pl-2" :nodes="node.children" :selected="selected" :disabled="disabled" :node-title="nodeTitle" :collapsible="collapsible" @select="emit('select', $event)" @drop="emit('drop', $event)" @context="emit('context', $event)" />
    </li>
  </ul>
</template>
