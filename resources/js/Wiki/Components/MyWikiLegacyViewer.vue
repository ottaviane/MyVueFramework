<!--
File: resources/js/Wiki/Components/MyWikiLegacyViewer.vue
Versione componente: 0.1.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiViewer.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiViewer.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { nextTick, ref, watch } from 'vue'

const props = defineProps({ node: Object, documents: { type: Array, default: () => [] }, html: String, loading: Boolean })
const emit = defineEmits(['activate'])
const scroller = ref(null)
let activeId = null

const scrollToSelected = async () => {
    if (props.node?.type !== 'paragrafo') return
    if (props.node.id === activeId) return
    activeId = props.node.id
    await nextTick()
    const target = scroller.value?.querySelector(`[data-wiki-paragraph="${props.node.id}"]`)
    target?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

const detectActive = () => {
    if (!scroller.value || !props.documents.length) return
    const threshold = scroller.value.getBoundingClientRect().top + 140
    const elements = [...scroller.value.querySelectorAll('[data-wiki-paragraph]')]
    const current = [...elements].reverse().find(element => element.getBoundingClientRect().top <= threshold) ?? elements[0]
    const id = current?.dataset.wikiParagraph
    if (!id || id === activeId) return

    activeId = id
    const document = props.documents.find(item => item.node.id === id)
    if (document) emit('activate', document.node)
}

watch(() => props.node?.id, scrollToSelected)
watch(() => props.documents, async () => {
    activeId = null
    await scrollToSelected()
    detectActive()
})
</script>

<template>
    <div ref="scroller" class="h-full scroll-smooth overflow-y-auto bg-slate-50 px-4 py-6 sm:px-8 lg:px-12" @scroll.passive="detectActive">
        <div v-if="loading" class="py-20 text-center text-sm text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2" />Caricamento capitolo…</div>

        <div v-else-if="documents.length" class="mx-auto max-w-5xl space-y-5">
            <header v-if="node?.type === 'capitolo'" class="rounded-2xl border border-slate-200 bg-white px-6 py-5 shadow-sm sm:px-10">
                <div class="text-xs font-semibold uppercase tracking-wider text-cyan-700">{{ node.data.codice }}</div>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ node.data.titolo }}</h1>
                <p v-if="node.data.descrizione" class="mt-2 text-sm leading-6 text-slate-500">{{ node.data.descrizione }}</p>
            </header>

            <article
                v-for="document in documents"
                :key="document.node.id"
                :data-wiki-paragraph="document.node.id"
                class="wiki-content scroll-mt-5 rounded-2xl border bg-white p-6 shadow-sm transition sm:p-10"
                :class="document.node.id === node?.id ? 'border-cyan-300 ring-2 ring-cyan-100' : 'border-slate-200'"
            >
                <header class="wiki-document-header">
                    <div class="wiki-document-code">{{ document.node.data.codice }}</div>
                    <h2 class="titolo-paragrafo">{{ document.node.data.titolo }}</h2>
                    <p v-if="document.node.data.descrizione" class="wiki-document-description">{{ document.node.data.descrizione }}</p>
                </header>
                <div v-if="document.html" v-html="document.html" />
                <div v-else class="wiki-empty-content">Questo paragrafo non contiene ancora documentazione.</div>
            </article>
        </div>

        <article v-else-if="node?.type === 'paragrafo'" class="wiki-content mx-auto max-w-5xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
            <header class="wiki-document-header"><div class="wiki-document-code">{{ node.data.codice }}</div><h1 class="titolo-paragrafo">{{ node.data.titolo }}</h1></header>
            <div v-if="html" v-html="html" /><div v-else class="wiki-empty-content">Questo paragrafo non contiene ancora documentazione.</div>
        </article>

        <div v-else class="flex h-full items-center justify-center text-center text-slate-400"><div><i class="fa-regular fa-file-lines mb-3 text-4xl" /><p>Seleziona un capitolo o un paragrafo dall’albero.</p></div></div>
    </div>
</template>
