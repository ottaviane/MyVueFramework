<!--
File: resources/js/Wiki/Components/MyWikiInspector.vue
Versione componente: 0.1.1
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiInspector.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiInspector.
Dipendenze: vue, ./MyWikiVersionContextMenu.vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { computed, ref } from 'vue'
import MyWikiVersionContextMenu from './MyWikiVersionContextMenu.vue'

const props = defineProps({
    node: Object,
    version: Object,
    versions: { type: Array, default: () => [] },
    dirty: Boolean,
    editor: Boolean,
    saving: Boolean,
    canPublish: Boolean,
    publishBlockedReason: String,
    sections: { type: Object, default: () => ({}) },
})

const emit = defineEmits(['collapse', 'select-version', 'version-action', 'update:sections'])
const versionContext = ref(null)

const sectionState = computed(() => ({
    versions: props.sections?.versions !== false,
    publication: props.sections?.publication !== false,
    node: props.sections?.node !== false,
}))

const toggle = name => emit('update:sections', { ...sectionState.value, [name]: !sectionState.value[name] })

const statusLabel = status => ({ draft: 'Bozza', published: 'Pubblicata', archived: 'Archiviata' }[status] ?? status)
const statusClass = status => ({
    draft: 'bg-amber-50 text-amber-700 ring-amber-200',
    published: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    archived: 'bg-slate-100 text-slate-500 ring-slate-200',
}[status] ?? 'bg-slate-100 text-slate-600 ring-slate-200')

const openVersionContext = (version, event) => {
    if (!props.editor || props.saving) return
    versionContext.value = { version, position: { x: event.clientX, y: event.clientY } }
}
</script>

<template>
    <aside class="flex h-full min-h-0 flex-col bg-white">
        <div class="flex h-11 shrink-0 items-center justify-between border-b border-slate-100 px-2 pl-4">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Gestione Wiki</span>
            <button class="h-7 w-7 rounded text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" title="Comprimi pannello" @click="$emit('collapse')"><i class="fa-solid fa-angles-right" /></button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto">
            <section class="border-b border-slate-100">
                <button class="wiki-section-header" @click="toggle('versions')">
                    <span><i class="fa-solid fa-code-branch mr-2 text-violet-500" />Versioni Wiki</span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform" :class="sectionState.versions ? 'rotate-180' : ''" />
                </button>
                <div v-if="sectionState.versions" class="space-y-2 px-3 pb-4">
                    <p class="text-xs leading-5 text-slate-400">Seleziona una versione per visualizzarne struttura e contenuti.</p>
                    <div
                        v-for="item in versions"
                        :key="item.id"
                        role="button"
                        tabindex="0"
                        class="group w-full cursor-pointer rounded-xl border p-3 text-left transition"
                        :class="item.id === version?.id ? 'border-violet-300 bg-violet-50 shadow-sm' : 'border-slate-200 bg-white hover:border-violet-200 hover:bg-slate-50'"
                        @click="$emit('select-version', item)"
                        @keydown.enter="$emit('select-version', item)"
                        @contextmenu.prevent="openVersionContext(item, $event)"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-700">{{ item.versione }}</span>
                            <div class="flex items-center gap-1">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset" :class="statusClass(item.stato)">{{ statusLabel(item.stato) }}</span>
                                <button v-if="editor" class="flex h-6 w-6 items-center justify-center rounded text-slate-400 opacity-60 transition hover:bg-white hover:text-slate-700 group-hover:opacity-100" title="Operazioni versione" @click.stop="openVersionContext(item, $event)"><i class="fa-solid fa-ellipsis-vertical" /></button>
                            </div>
                        </div>
                        <div class="mt-1 truncate text-xs text-slate-500">{{ item.titolo }}</div>
                        <div v-if="item.is_current" class="mt-2 text-[10px] font-bold uppercase tracking-wider text-emerald-600"><i class="fa-solid fa-circle-check mr-1" />Versione corrente</div>
                    </div>
                    <div v-if="!versions.length" class="rounded-xl bg-slate-50 p-3 text-center text-xs text-slate-400">Nessuna versione disponibile.</div>
                </div>
            </section>

            <section v-if="version" class="border-b border-slate-100">
                <button class="wiki-section-header" @click="toggle('publication')">
                    <span><i class="fa-solid fa-rocket mr-2 text-cyan-600" />Gestione versione</span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform" :class="sectionState.publication ? 'rotate-180' : ''" />
                </button>
                <div v-if="sectionState.publication" class="space-y-3 px-3 pb-4">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <div class="flex items-start justify-between gap-2"><div><div class="font-semibold text-slate-700">{{ version.titolo }}</div><div class="mt-1 text-xs text-slate-400">{{ version.versione }}</div></div><span class="rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset" :class="statusClass(version.stato)">{{ statusLabel(version.stato) }}</span></div>
                    </div>
                    <template v-if="editor">
                        <p class="text-xs leading-5 text-slate-400">Usa il menu <i class="fa-solid fa-ellipsis-vertical mx-1" /> della versione per visualizzare le operazioni disponibili.</p>
                        <p v-if="version.stato === 'draft' && publishBlockedReason" class="text-xs leading-5 text-amber-600">{{ publishBlockedReason }}</p>
                    </template>
                    <p v-else class="text-xs leading-5 text-slate-400">Modalità consultazione: puoi navigare tra le versioni pubblicate.</p>
                </div>
            </section>

            <section>
                <button class="wiki-section-header" @click="toggle('node')">
                    <span><i class="fa-solid fa-circle-info mr-2 text-slate-400" />Dettagli nodo</span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform" :class="sectionState.node ? 'rotate-180' : ''" />
                </button>
                <div v-if="sectionState.node" class="px-4 pb-5">
                    <template v-if="node">
                        <div class="mb-5 flex items-center gap-3"><div class="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700"><i class="fa-solid" :class="node.type === 'libro' ? 'fa-book' : node.type === 'capitolo' ? 'fa-folder' : 'fa-file-lines'" /></div><div class="min-w-0"><div class="truncate font-semibold text-slate-800">{{ node.data.titolo }}</div><div class="text-xs capitalize text-slate-400">{{ node.type }}</div></div></div>
                        <dl class="space-y-3 text-sm">
                            <div class="wiki-inspector-row"><dt>Codice</dt><dd>{{ node.data.codice || '—' }}</dd></div>
                            <div class="wiki-inspector-row"><dt>Slug</dt><dd class="break-all">{{ node.data.slug || '—' }}</dd></div>
                            <div class="wiki-inspector-row"><dt>Ordine</dt><dd>{{ node.join.ordine }}</dd></div>
                            <div class="wiki-inspector-row"><dt>Visibile</dt><dd>{{ node.join.visibile ? 'Sì' : 'No' }}</dd></div>
                            <div class="wiki-inspector-row"><dt>Revisione</dt><dd>{{ node.revision?.versione || '—' }}</dd></div>
                            <div class="wiki-inspector-row"><dt>Stato editor</dt><dd :class="dirty ? 'text-amber-600' : 'text-emerald-600'">{{ dirty ? 'Modificato' : 'Salvato' }}</dd></div>
                        </dl>
                        <div v-if="node.data.descrizione" class="mt-5 border-t border-slate-100 pt-4"><p class="text-sm leading-6 text-slate-600">{{ node.data.descrizione }}</p></div>
                    </template>
                    <div v-else class="py-8 text-center text-sm text-slate-400">Nessun nodo selezionato.</div>
                </div>
            </section>
        </div>
        <MyWikiVersionContextMenu v-if="versionContext" :version="versionContext.version" :position="versionContext.position" @close="versionContext = null" @action="emit('version-action', { action: $event, version: versionContext.version })" />
    </aside>
</template>

<style scoped>
@reference "tailwindcss";
.wiki-section-header { @apply flex w-full items-center justify-between px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500 transition hover:bg-slate-50 hover:text-slate-700; }
.wiki-inspector-row { @apply grid grid-cols-[90px_1fr] gap-3 border-b border-slate-50 pb-2; }
.wiki-inspector-row dt { @apply text-slate-400; }
.wiki-inspector-row dd { @apply min-w-0 text-right font-medium text-slate-700; }
</style>
