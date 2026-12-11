<!--
File: resources/js/Wiki/Components/MyWikiToolbar.vue
Versione componente: 0.1.1
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiToolbar.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiToolbar.
Dipendenze: nessuna dipendenza di modulo esterna.
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
defineProps({ editor: Boolean, wikiEditor: Boolean, canPublish: Boolean, publishBlockedReason: String, mode: String, version: Object, dirty: Boolean, saving: Boolean, maintenance: Boolean, search: String, showRoleSimulator: Boolean, simulatedRole: String })
defineEmits(['update:mode', 'update:search', 'update:simulatedRole', 'refresh', 'save', 'publish', 'backup', 'restore'])
</script>

<template>
    <header class="flex h-14 shrink-0 items-center gap-2 border-b border-slate-200 bg-white px-3 shadow-sm">
        <div class="hidden min-w-0 sm:block">
            <div class="truncate text-sm font-bold text-slate-800">{{ version?.titolo || 'Wiki' }}</div>
            <div class="text-[10px] uppercase tracking-wide text-slate-400">Versione {{ version?.versione || '—' }}</div>
        </div>
        <label class="relative ml-1 min-w-32 flex-1 md:max-w-md">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400" />
            <input :value="search" type="search" placeholder="Cerca nell’albero…" class="h-9 w-full rounded-lg border-slate-200 py-1 pl-9 pr-3 text-sm focus:border-cyan-500 focus:ring-cyan-500" @input="$emit('update:search', $event.target.value)" />
        </label>
        <div v-if="showRoleSimulator" class="flex shrink-0 rounded-lg border border-amber-200 bg-amber-50 p-1" title="Simulatore temporaneo del ruolo Wiki">
            <button class="wiki-role-button" :class="simulatedRole === 'editor' ? 'bg-amber-500 text-white shadow-sm' : 'text-amber-700 hover:bg-amber-100'" @click="$emit('update:simulatedRole', 'editor')"><i class="fa-solid fa-pen-to-square" /><span class="hidden xl:inline">Editor</span></button>
            <button class="wiki-role-button" :class="simulatedRole === 'viewer' ? 'bg-slate-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" @click="$emit('update:simulatedRole', 'viewer')"><i class="fa-solid fa-eye" /><span class="hidden xl:inline">Solo lettura</span></button>
        </div>
        <div v-if="editor" class="hidden rounded-lg bg-slate-100 p-1 md:flex">
            <button v-for="item in [{ key: 'view', label: 'Lettura' }, { key: 'visual', label: 'Visuale' }, { key: 'html', label: 'HTML' }]" :key="item.key" class="rounded-md px-3 py-1.5 text-xs font-semibold transition" :class="mode === item.key ? 'bg-white text-cyan-700 shadow-sm' : 'text-slate-500 hover:text-slate-800'" @click="$emit('update:mode', item.key)">{{ item.label }}</button>
        </div>
        <button v-if="editor && mode !== 'view'" :disabled="!dirty || saving" class="wiki-tool-button !w-auto gap-2 bg-cyan-700 px-3 text-white hover:bg-cyan-800 disabled:opacity-40" @click="$emit('save')"><i class="fa-solid fa-floppy-disk" /> <span class="hidden sm:inline">{{ saving ? 'Salvataggio…' : 'Salva' }}</span></button>
        <button v-if="canPublish" :disabled="saving || dirty || !!publishBlockedReason" class="wiki-tool-button !w-auto gap-2 bg-emerald-600 px-3 text-white hover:bg-emerald-700 disabled:opacity-40" :title="publishBlockedReason || 'Pubblica questa versione e rendila corrente'" @click="$emit('publish')"><i class="fa-solid fa-rocket" /><span class="hidden lg:inline">Pubblica</span></button>
        <button class="wiki-tool-button" title="Ricarica" @click="$emit('refresh')"><i class="fa-solid fa-rotate" /></button>
        <div v-if="wikiEditor" class="ml-auto flex shrink-0 items-center gap-1 border-l border-slate-200 pl-2">
            <button :disabled="maintenance" class="wiki-tool-button !w-auto gap-2 px-3 text-slate-600 hover:bg-slate-100 disabled:opacity-40" title="Scarica un backup completo della Wiki" @click="$emit('backup')"><i class="fa-solid fa-download" /><span class="hidden xl:inline">Backup</span></button>
            <button :disabled="maintenance" class="wiki-tool-button !w-auto gap-2 bg-slate-800 px-3 text-white hover:bg-slate-900 disabled:opacity-40" title="Ripristina un backup Wiki" @click="$emit('restore')"><i class="fa-solid fa-upload" /><span class="hidden xl:inline">Restore</span></button>
        </div>
    </header>
</template>

<style scoped>
@reference "tailwindcss";
.wiki-tool-button { @apply inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-sm text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed; }
.wiki-role-button { @apply inline-flex h-7 items-center gap-1.5 rounded-md px-2 text-xs font-semibold transition; }
</style>
