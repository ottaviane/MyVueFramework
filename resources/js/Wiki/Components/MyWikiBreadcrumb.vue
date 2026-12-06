<!--
File: resources/js/Wiki/Components/MyWikiBreadcrumb.vue
Versione componente: 0.1.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiBreadcrumb.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiBreadcrumb.
Dipendenze: nessuna dipendenza di modulo esterna.
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
defineProps({ items: { type: Array, default: () => [] } })
defineEmits(['select'])
</script>

<template>
    <nav class="flex h-11 shrink-0 items-center gap-2 overflow-x-auto border-b border-slate-200 bg-white px-4 text-xs text-slate-500" aria-label="Percorso Wiki">
        <i class="fa-solid fa-house text-slate-400" />
        <template v-for="item in items" :key="item.id">
            <i class="fa-solid fa-chevron-right text-[9px] text-slate-300" />
            <button class="max-w-52 shrink-0 truncate hover:text-cyan-700" @click="$emit('select', item)">{{ item.data.titolo }}</button>
        </template>
    </nav>
</template>
