<!--
File: resources/js/Wiki/Components/MyWikiNodeContextMenu.vue
Versione componente: 0.1.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiNodeContextMenu.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiNodeContextMenu.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { onBeforeUnmount, onMounted } from 'vue'
const props = defineProps({ node: Object, position: Object })
const emit = defineEmits(['action', 'close'])
const actions = [
    { key: 'rename', label: 'Rinomina', icon: 'fa-pencil' },
    { key: 'add', label: 'Aggiungi sottoelemento', icon: 'fa-plus', parentsOnly: true },
    { key: 'duplicate', label: 'Duplica', icon: 'fa-copy' },
    { key: 'toggle-visibility', label: 'Mostra / nascondi', icon: 'fa-eye' },
    { key: 'unlink', label: 'Scollega', icon: 'fa-link-slash', danger: true },
    { key: 'delete', label: 'Elimina definitivamente', icon: 'fa-trash-can', danger: true },
]
const close = event => { if (!event.target.closest('[data-wiki-context-menu]')) emit('close') }
onMounted(() => window.addEventListener('pointerdown', close))
onBeforeUnmount(() => window.removeEventListener('pointerdown', close))
</script>

<template>
    <div data-wiki-context-menu class="fixed z-50 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-2xl" :style="{ left: `${position.x}px`, top: `${position.y}px` }">
        <div class="border-b border-slate-100 px-3 py-2 text-xs font-semibold text-slate-500">{{ node.data.titolo }}</div>
        <button v-for="action in actions.filter(item => !item.parentsOnly || node.type !== 'paragrafo')" :key="action.key" class="flex w-full items-center gap-3 px-3 py-2 text-left text-sm hover:bg-slate-50" :class="action.danger ? 'text-rose-600' : 'text-slate-700'" @click="emit('action', action.key); emit('close')"><i class="fa-solid w-4" :class="action.icon" />{{ action.label }}</button>
    </div>
</template>
