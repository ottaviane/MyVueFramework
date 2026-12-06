<!--
File: resources/js/Wiki/Components/MyWikiVersionContextMenu.vue
Versione componente: 0.1.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiVersionContextMenu.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiVersionContextMenu.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { computed, onBeforeUnmount, onMounted } from 'vue'

const props = defineProps({ version: Object, position: Object })
const emit = defineEmits(['action', 'close'])

const actions = computed(() => [
    { key: 'publish', label: 'Pubblica', icon: 'fa-rocket', visible: props.version.stato === 'draft' && !props.version.locked_at },
    { key: 'unpublish', label: 'Depubblica e modifica', icon: 'fa-rotate-left', visible: props.version.stato === 'published' },
    { key: 'clone', label: 'Clona in nuova versione', icon: 'fa-copy', visible: true },
    { key: 'delete', label: 'Elimina definitivamente', icon: 'fa-trash-can', danger: true, visible: props.version.stato === 'draft' && !props.version.is_current && !props.version.locked_at },
].filter(action => action.visible))

const positionStyle = computed(() => ({
    left: `${Math.min(props.position.x, window.innerWidth - 240)}px`,
    top: `${Math.min(props.position.y, window.innerHeight - (actions.value.length * 40 + 55))}px`,
}))

const close = event => {
    if (!event.target.closest('[data-wiki-version-context-menu]')) emit('close')
}

const onKeydown = event => {
    if (event.key === 'Escape') emit('close')
}

onMounted(() => {
    window.addEventListener('pointerdown', close)
    window.addEventListener('keydown', onKeydown)
})
onBeforeUnmount(() => {
    window.removeEventListener('pointerdown', close)
    window.removeEventListener('keydown', onKeydown)
})
</script>

<template>
    <div data-wiki-version-context-menu class="fixed z-50 w-60 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-2xl" :style="positionStyle">
        <div class="border-b border-slate-100 px-3 py-2">
            <div class="truncate text-xs font-semibold text-slate-600">{{ version.titolo }}</div>
            <div class="mt-0.5 text-[10px] text-slate-400">Versione {{ version.versione }}</div>
        </div>
        <button v-for="action in actions" :key="action.key" class="flex w-full items-center gap-3 px-3 py-2 text-left text-sm transition hover:bg-slate-50" :class="action.danger ? 'text-rose-600' : 'text-slate-700'" @click="emit('action', action.key); emit('close')"><i class="fa-solid w-4 text-center" :class="action.icon" />{{ action.label }}</button>
    </div>
</template>
