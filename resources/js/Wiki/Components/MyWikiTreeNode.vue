<!--
File: resources/js/Wiki/Components/MyWikiTreeNode.vue
Versione componente: 0.1.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiTreeNode.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiTreeNode.
Dipendenze: vue, ../../DragDrop/MyDnD.vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { computed } from 'vue'
import MyDnD from '../../DragDrop/MyDnD.vue'

defineOptions({ name: 'MyWikiTreeNode' })
const props = defineProps({ node: Object, selectedId: String, expanded: Object, editor: Boolean, search: String })
const emit = defineEmits(['select', 'toggle', 'context', 'drop'])
const icons = { libro: 'fa-book', capitolo: 'fa-folder', paragrafo: 'fa-file-lines' }
const hasChildren = computed(() => props.node.children?.length > 0)
const isExpanded = computed(() => props.expanded.has(props.node.id))
const dragData = computed(() => ({ id: props.node.id, joinId: props.node.joinId, type: props.node.type }))
</script>

<template>
    <MyDnD drop-mode="data" drag-type="application/x-mywiki-node" :accept-drag-types="['application/x-mywiki-node']" :draggable="editor" :drag-data="dragData" :use-default-classes="false" @dropped="emit('drop', { source: $event.json, target: node })">
        <template #default="{ drag, drop, isDragging, canDrop }">
            <div v-bind="drop" class="rounded-lg" :class="isDragging && (canDrop ? 'bg-cyan-50 ring-1 ring-cyan-300' : 'bg-rose-50')">
                <div v-bind="drag" :data-wiki-tree-node="node.id" class="group flex h-9 items-center gap-1 rounded-lg pr-1 text-sm transition" :class="selectedId === node.id ? 'bg-cyan-100 text-cyan-900' : 'text-slate-600 hover:bg-slate-100'" @click="emit('select', node)" @contextmenu.prevent="editor && emit('context', { node, event: $event })">
                    <button class="flex h-8 w-7 shrink-0 items-center justify-center text-[10px] text-slate-400" :class="!hasChildren && 'invisible'" @click.stop="emit('toggle', node.id)"><i class="fa-solid fa-chevron-right transition" :class="isExpanded && 'rotate-90'" /></button>
                    <i class="fa-solid w-4 shrink-0 text-center text-xs" :class="icons[node.type]" />
                    <span class="min-w-0 flex-1 truncate" :class="!node.join.visibile && 'italic opacity-50'">{{ node.data.titolo }}</span>
                    <button v-if="editor" class="invisible flex h-7 w-7 items-center justify-center rounded group-hover:visible hover:bg-white" @click.stop="emit('context', { node, event: $event })"><i class="fa-solid fa-ellipsis-vertical" /></button>
                </div>
                <div v-if="hasChildren && isExpanded" class="ml-4 border-l border-slate-200 pl-1">
                    <MyWikiTreeNode v-for="child in node.children" :key="child.id" :node="child" :selected-id="selectedId" :expanded="expanded" :editor="editor" :search="search" @select="emit('select', $event)" @toggle="emit('toggle', $event)" @context="emit('context', $event)" @drop="emit('drop', $event)" />
                </div>
            </div>
        </template>
    </MyDnD>
</template>
