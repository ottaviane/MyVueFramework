<!--
File: resources/js/Wiki/MyWikiExtractedBooks.vue
Versione componente: 1.1.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/MyWikiExtractedBooks.vue
Versione storica di riferimento: 1.1.0
Scopo: --------------------------------------------------------------------------
Dipendenze: vue, ./Components/MyWikiSidebar.vue, ./Components/MyWikiWorkspace.vue, ./Components/MyWikiExtractedBooksContent.vue, ./Composables/useMyWikiExtractedBooks.js, ./wiki-content.css
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/Wiki/MyWikiExtractedBooks.vue
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.1.0
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Visualizza in sola lettura uno o più libri estratti dalla Wiki pubblicata.
-->

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import MyWikiSidebar from './Components/MyWikiSidebar.vue'
import MyWikiWorkspace from './Components/MyWikiWorkspace.vue'
import MyWikiExtractedBooksContent from './Components/MyWikiExtractedBooksContent.vue'
import { useMyWikiExtractedBooks } from './Composables/useMyWikiExtractedBooks.js'
import './wiki-content.css'

const props = defineProps({
    books: {
        type: Array,
        required: true,
    },
    showSidebar: {
        type: Boolean,
        default: true,
    },
    emptyMessage: {
        type: String,
        default: 'Nessuno dei libri richiesti è disponibile nella Wiki pubblicata.',
    },
    treeSource: {
        type: String,
        default: 'wiki',
        validator: value => ['wiki', 'guida'].includes(value),
    },
})

const emit = defineEmits(['loaded', 'missing', 'error'])
const wiki = useMyWikiExtractedBooks()
const expandedIds = ref([])
const sidebarCollapsed = ref(false)

const sidebarVisible = computed(() => props.showSidebar && !sidebarCollapsed.value)
const requestedBooksKey = computed(() => JSON.stringify(props.books))

const load = async () => {
    try {
        await wiki.load(props.books, props.treeSource)
        expandedIds.value = wiki.nodes.value.flatMap(book => [
            book.id,
            ...book.children.map(chapter => chapter.id),
        ])

        const payload = {
            version: wiki.version.value,
            nodes: wiki.nodes.value,
            missingBooks: wiki.missingBooks.value,
        }
        emit('loaded', payload)
        if (wiki.missingBooks.value.length) emit('missing', wiki.missingBooks.value)
    } catch {
        emit('error', wiki.error.value)
    }
}

const selectNode = node => wiki.selectNode(node).catch(() => emit('error', wiki.error.value))

watch(requestedBooksKey, load)
watch(() => props.showSidebar, visible => {
    if (visible) sidebarCollapsed.value = false
})
onMounted(load)
</script>

<template>
    <div class="flex h-full min-h-0 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div v-if="wiki.loading.value" class="flex h-full min-h-64 flex-1 items-center justify-center text-sm text-slate-400">
            <i class="fa-solid fa-spinner fa-spin mr-2" />Caricamento documentazione…
        </div>

        <div v-else-if="wiki.error.value" class="flex h-full min-h-64 flex-1 items-center justify-center p-8 text-center text-sm text-red-600">
            <div><i class="fa-solid fa-circle-exclamation mb-3 block text-3xl" />{{ wiki.error.value }}</div>
        </div>

        <div v-else-if="!wiki.nodes.value.length" class="flex h-full min-h-64 flex-1 items-center justify-center p-8 text-center text-sm text-slate-400">
            <div><i class="fa-solid fa-book-open mb-3 block text-3xl" />{{ emptyMessage }}</div>
        </div>

        <template v-else>
            <div v-if="sidebarVisible" class="w-72 shrink-0 border-r border-slate-200">
                <MyWikiSidebar
                    :nodes="wiki.nodes.value"
                    :selected-id="wiki.selectedNode.value?.id"
                    :editor="false"
                    search=""
                    :expanded-ids="expandedIds"
                    @select="selectNode"
                    @update:expanded-ids="expandedIds = $event"
                    @collapse="sidebarCollapsed = true"
                />
            </div>

            <div v-if="showSidebar && sidebarCollapsed" class="shrink-0 border-r border-slate-200 bg-white p-2">
                <button
                    class="h-8 w-8 rounded text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                    title="Espandi navigazione"
                    @click="sidebarCollapsed = false"
                >
                    <i class="fa-solid fa-angles-right" />
                </button>
            </div>

            <MyWikiWorkspace
                v-if="showSidebar"
                class="flex-1"
                :node="wiki.selectedNode.value"
                :documents="wiki.chapterDocuments.value"
                :html="wiki.html.value"
                mode="view"
                :breadcrumbs="wiki.breadcrumbs.value"
                :loading="wiki.contentLoading.value"
                @select="selectNode"
                @activate="wiki.activateVisibleNode"
            />

            <MyWikiExtractedBooksContent
                v-else
                :books="wiki.extractedBooks.value"
            />
        </template>
    </div>
</template>
