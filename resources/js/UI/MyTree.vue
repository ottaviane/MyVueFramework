<!-- File: resources/js/UI/MyTree.vue — 0.5.1 — 2026-12-08.
Albero generico piatto: nodi misti, profondità iterativa, ricerca/espansione controllate,
roving tabindex/frecce/contesto touch, MyDnD originale. Eventi select/toggle/activate/context/drop/dragover.
Nessuna autorizzazione o persistenza client. API SHARED_INTERACTIONS_API.md. -->
<script setup>
import { computed, ref, nextTick } from 'vue'
import MyDnD from '../DragDrop/MyDnD.vue'
import { visibleTreeRows } from './treeModel.js'
const props = defineProps({ nodes: { type: Array, default: () => [] }, expanded: { type: Object, default: () => new Set() }, selected: { type: String, default: null }, search: { type: String, default: '' }, label: { type: String, default: 'Struttura' }, disabled: Boolean, placementResolver: { type: Function, default: null }, dragType: { type: String, default: 'application/x-myvue-tree' } })
const emit = defineEmits(['select', 'toggle', 'activate', 'context', 'drop', 'dragover', 'dragstart', 'dragend']), root = ref(null), hovering = ref(null)
const rows = computed(() => visibleTreeRows(props.nodes, props.expanded, props.search))
// Un filtro non deve eliminare il punto di ingresso da tastiera dell’albero.
const focusId = computed(() => rows.value.some(n=>n.id===props.selected)?props.selected:rows.value[0]?.id)
async function select(node, focus = false) { emit('select', node); if (focus) { await nextTick(); [...(root.value?.querySelectorAll('[data-tree-id]') ?? [])].find(el => el.dataset.treeId === node.id)?.focus() } }
function toggleNode(node) {
  if (props.expanded.has(node.id)) {
    let item = props.nodes.find(row => row.id === props.selected)
    const seen = new Set()
    while (item && !seen.has(item.id)) {
      seen.add(item.id)
      if (item.parentId === node.id) { void select(node, true); break }
      item = props.nodes.find(row => row.id === item.parentId)
    }
  }
  emit('toggle', node)
}
function key(event, node) {
  if (event.ctrlKey || event.metaKey || event.altKey) return // Comandi del consumer, non navigazione dell’albero.
  const index = rows.value.findIndex(row => row.id === node.id), opened = props.expanded.has(node.id)
  let next
  if (event.key === 'ArrowDown') next = rows.value[index + 1]
  else if (event.key === 'ArrowUp') next = rows.value[index - 1]
  else if (event.key === 'Home') next = rows.value[0]
  else if (event.key === 'End') next = rows.value.at(-1)
  else if (event.key === 'ArrowRight' && node.hasChildren) { if (!opened) toggleNode(node); else next = rows.value[index + 1] }
  else if (event.key === 'ArrowLeft') { if (opened && node.hasChildren) toggleNode(node); else next = rows.value.find(row => row.id === node.parentId) }
  else if (event.key === 'Enter') emit('activate', node)
  else if (event.key === 'ContextMenu' || event.key === 'F10' && event.shiftKey) { const rect = event.currentTarget.getBoundingClientRect(); emit('context', { node, event, x: rect.left + 30, y: rect.bottom }) }
  else return
  event.preventDefault(); event.stopPropagation(); if (next) select(next, true)
}
function placement(event, node) { const rect = event.currentTarget.getBoundingClientRect(), fraction = (event.clientY - rect.top) / rect.height; if (props.placementResolver) { const result = props.placementResolver({ node, fraction, event }); return ['before','after','inside'].includes(result) ? result : 'inside' } return node.kind === 'group' && fraction < .22 ? 'before' : node.kind === 'group' && fraction > .78 ? 'after' : 'inside' }
function over(payload, node) { const where = placement(payload.event, node); emit('dragover', { source: payload.json, target: node, placement: where, event: payload.event }); hovering.value = { id: node.id, where, denied:payload.event.dataTransfer?.dropEffect==='none' } }
function drop(payload, node) { emit('drop', { source: payload.json, target: node, placement: hovering.value?.id === node.id ? hovering.value.where : 'inside', event: payload.event }); hovering.value = null }
</script>
<template>
  <div data-myvue-root ref="root" role="tree" :aria-label="label" class="my-tree min-h-full py-2" @dragleave.self="hovering = null">
    <MyDnD v-for="(node,index) in rows" :key="node.id" drop-mode="data" effect-allowed="copyMove" drop-effect="move" :drag-type="dragType" :accept-drag-types="[dragType]" :draggable="!!node.draggable" :drag-data="node.dragData ?? { id: node.id }" :disabled="disabled" :use-default-classes="false" @drag-over="over($event,node)" @dropped="drop($event,node)" @drag-start="emit('dragstart',node.dragData ?? { id: node.id })" @drag-end="hovering = null;emit('dragend')">
      <template #default="{ drag, drop: target }">
        <div v-bind="target"><div v-bind="drag" role="treeitem" data-my-row :data-tree-id="node.id" :aria-level="node.depth+1" :aria-selected="selected === node.id" :aria-expanded="node.hasChildren ? expanded.has(node.id) : undefined" :tabindex="focusId === node.id ? 0 : -1" class="my-selectable my-tree-row group flex min-h-9 items-center gap-1 rounded-md pr-1 text-sm outline-none" :data-selected="selected === node.id" :data-drop="hovering?.id===node.id?(hovering.denied?'denied':hovering.where):undefined" :class="['text-my-text', hovering?.id === node.id ? hovering.denied ? 'ring-2 ring-inset ring-my-danger cursor-not-allowed' : hovering.where === 'inside' ? 'ring-2 ring-inset ring-my-primary' : hovering.where === 'before' ? 'border-t-2 border-my-primary' : 'border-b-2 border-my-primary' : '']" :style="{ paddingLeft: (node.depth*18+6)+'px', '--my-tree-depth':node.depth }" @click="select(node)" @dblclick="emit('activate',node)" @keydown="key($event,node)" @contextmenu.prevent="select(node);emit('context',{ node,event:$event,x:$event.clientX,y:$event.clientY })">
          <template v-if="node.depth"><span v-for="(continued,level) in node.guides" v-show="continued" :key="level" aria-hidden="true" class="my-tree-guide" :style="{left:(level*18+18)+'px'}" /><span aria-hidden="true" class="my-tree-guide" :style="{left:((node.depth-1)*18+18)+'px',bottom:node.last?'50%':'0'}" /><span aria-hidden="true" class="my-tree-elbow" :style="{left:((node.depth-1)*18+18)+'px'}" /></template>
          <button type="button" tabindex="-1" class="my-tree-target h-7 w-6 shrink-0 rounded" :class="!node.hasChildren && 'invisible'" :aria-label="(expanded.has(node.id) ? 'Comprimi ' : 'Espandi ') + node.label" @click.stop="toggleNode(node)"><i class="fa-solid text-[10px]" :class="expanded.has(node.id) ? 'fa-chevron-down' : 'fa-chevron-right'" aria-hidden="true" /></button>
          <i class="fa-solid my-icon !h-6 !w-6 text-[13px]" :data-tone="node.tone" :class="node.icon ?? (node.hasChildren ? expanded.has(node.id) ? 'fa-folder-open' : 'fa-folder' : 'fa-file')" aria-hidden="true" />
          <i v-if="hovering?.id===node.id && hovering.denied" class="fa-solid fa-ban my-icon text-my-danger" title="Destinazione non consentita" aria-hidden="true" /><span :title="node.label" class="min-w-0 flex-1 truncate" :class="node.disabled && 'italic'">{{ node.label }}</span><i v-if="node.status" class="fa-solid fa-circle my-icon !h-4 !w-4 text-[6px]" :data-tone="node.status" :title="node.status === 'success' ? 'Account attivo' : 'Account disabilitato'" aria-hidden="true" /><small v-if="node.counter?.value>0" class="inline-flex shrink-0 items-center gap-1 text-[10px]" :title="node.counter.label+': '+node.counter.value" :aria-label="node.counter.label+': '+node.counter.value"><i class="fa-solid my-icon text-[10px]" :class="node.counter.icon" aria-hidden="true" />{{ node.counter.value }}</small><small v-if="node.badge" class="ml-1 shrink-0 text-[10px]">{{ node.badge }}</small>
          <button type="button" tabindex="-1" class="my-tree-target h-7 w-7 shrink-0 rounded hover:bg-my-surface-alt hover:text-my-text" :aria-label="'Azioni per ' + node.label" title="Azioni disponibili" @click.stop="select(node);emit('context',{ node,event:$event,x:$event.currentTarget.getBoundingClientRect().right,y:$event.currentTarget.getBoundingClientRect().bottom })"><i class="fa-solid fa-ellipsis-vertical" aria-hidden="true" /></button>
        </div></div>
      </template>
    </MyDnD>
    <p v-if="!rows.length" class="px-4 py-8 text-sm text-my-muted">Nessun elemento corrispondente.</p>
  </div>
</template>

<style scoped>
.my-tree-row { min-width:calc(var(--my-tree-depth,0)*1.125rem + 11rem); }
.my-tree-row[data-selected="true"] { background:color-mix(in srgb,var(--my-primary-surface) 85%,var(--my-primary) 15%); color:var(--my-on-primary-surface); font-weight:600; }
.my-tree-row[data-selected="true"]::before { width:4px; }
.my-tree-guide { position:absolute; top:0; bottom:0; border-left:1px solid var(--my-border); pointer-events:none; }
.my-tree-elbow { position:absolute; top:50%; width:6px; border-top:1px solid var(--my-border); pointer-events:none; }

@media (pointer:coarse) { .my-tree-row { min-height:2.75rem; } .my-tree-target { min-height:2.75rem; min-width:2.75rem; } }
</style>
