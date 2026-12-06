<!--
File: resources/js/Wiki/Components/MyWikiExtractedBooksContent.vue
Versione componente: 1.0.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiExtractedBooksContent.vue
Versione storica di riferimento: 1.0.0
Scopo: --------------------------------------------------------------------------
Dipendenze: nessuna dipendenza di modulo esterna.
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/Wiki/Components/MyWikiExtractedBooksContent.vue
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.0.0
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Renderizza più libri Wiki come un unico documento continuo di sola lettura.
-->

<script setup>
defineProps({
    books: {
        type: Array,
        default: () => [],
    },
})
</script>

<template>
    <main class="h-full min-h-0 min-w-0 flex-1 overflow-y-auto bg-slate-50 px-4 py-6 sm:px-8 lg:px-12">
        <div class="mx-auto max-w-5xl space-y-10">
            <section v-for="book in books" :key="book.node.id" class="space-y-6">
                <header class="rounded-2xl border border-slate-200 bg-white px-6 py-6 shadow-sm sm:px-10">
                    <div v-if="book.node.data.codice" class="text-xs font-semibold uppercase tracking-wider text-cyan-700">
                        {{ book.node.data.codice }}
                    </div>
                    <h1 class="mt-1 text-3xl font-bold text-slate-900">{{ book.node.data.titolo }}</h1>
                    <p v-if="book.node.data.descrizione" class="mt-2 text-sm leading-6 text-slate-500">
                        {{ book.node.data.descrizione }}
                    </p>
                </header>

                <section v-for="chapter in book.chapters" :key="chapter.node.id" class="space-y-5">
                    <header class="px-1 pt-2">
                        <div v-if="chapter.node.data.codice" class="text-xs font-semibold uppercase tracking-wider text-cyan-700">
                            {{ chapter.node.data.codice }}
                        </div>
                        <h2 class="mt-1 text-2xl font-bold text-slate-900">{{ chapter.node.data.titolo }}</h2>
                        <p v-if="chapter.node.data.descrizione" class="mt-2 text-sm leading-6 text-slate-500">
                            {{ chapter.node.data.descrizione }}
                        </p>
                    </header>

                    <article
                        v-for="paragraph in chapter.paragraphs"
                        :key="paragraph.node.id"
                        class="wiki-content rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10"
                    >
                        <header class="wiki-document-header">
                            <div class="wiki-document-code">{{ paragraph.node.data.codice }}</div>
                            <h3 class="titolo-paragrafo">{{ paragraph.node.data.titolo }}</h3>
                            <p v-if="paragraph.node.data.descrizione" class="wiki-document-description">
                                {{ paragraph.node.data.descrizione }}
                            </p>
                        </header>
                        <div v-if="paragraph.html" v-html="paragraph.html" />
                        <div v-else class="wiki-empty-content">Questo paragrafo non contiene ancora documentazione.</div>
                    </article>

                    <div v-if="!chapter.paragraphs.length" class="rounded-xl border border-dashed border-slate-200 bg-white p-6 text-center text-sm text-slate-400">
                        Questo capitolo non contiene paragrafi visibili.
                    </div>
                </section>

                <div v-if="!book.chapters.length" class="rounded-xl border border-dashed border-slate-200 bg-white p-6 text-center text-sm text-slate-400">
                    Questo libro non contiene capitoli visibili.
                </div>
            </section>
        </div>
    </main>
</template>
