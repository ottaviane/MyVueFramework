<!--
File: resources/js/Wiki/Components/MyWikiEmptyState.vue
Versione componente: 0.1.1
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiEmptyState.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiEmptyState.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { computed, reactive, ref, watch } from 'vue'

const props = defineProps({ editor: Boolean, version: Object, saving: Boolean })
const emit = defineEmits(['create'])
const submitted = ref(false)
const form = reactive({
    version: { versione: '01.00', titolo: 'Prima versione Wiki', note_versione: null, wiki_versione_parent_id: null },
    book: { codice: 'LIBRO-01', titolo: 'Primo libro', slug: 'primo-libro', descrizione: 'Primo libro della documentazione.', attivo: true },
})

const slugify = value => String(value ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '')
let slugTouched = false
watch(() => form.book.titolo, value => { if (!slugTouched) form.book.slug = slugify(value) })
const valid = computed(() => form.book.codice && form.book.titolo && form.book.slug && (props.version || (form.version.versione && form.version.titolo)))
const submit = () => {
    submitted.value = true

    if (!valid.value) return

    emit('create', {
        version: { ...form.version },
        book: { ...form.book },
    })
}
</script>

<template>
    <div class="h-full overflow-y-auto bg-slate-50 p-5 sm:p-8">
        <div class="mx-auto max-w-3xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="bg-slate-900 px-6 py-7 text-white sm:px-9">
                <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-cyan-400/20 text-xl text-cyan-300"><i class="fa-solid fa-book-open" /></div>
                <h2 class="text-2xl font-bold">{{ editor ? 'Inizializziamo la Wiki' : 'Wiki non ancora disponibile' }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-300">{{ editor ? 'Non esistono ancora libri in questa versione. Crea il primo elemento della documentazione per iniziare a costruire l’albero.' : 'Non è stata ancora pubblicata una versione della documentazione.' }}</p>
            </div>

            <form v-if="editor" class="space-y-7 p-6 sm:p-9" @submit.prevent="submit">
                <section v-if="!version">
                    <div class="mb-4"><h3 class="font-bold text-slate-800">1. Versione iniziale</h3><p class="mt-1 text-xs text-slate-500">La versione viene creata in stato draft e potrà essere pubblicata in seguito.</p></div>
                    <div class="grid gap-4 sm:grid-cols-[140px_1fr]">
                        <label class="wiki-bootstrap-field"><span>Versione</span><input v-model="form.version.versione" maxlength="15" placeholder="01.00" /></label>
                        <label class="wiki-bootstrap-field"><span>Titolo versione</span><input v-model="form.version.titolo" maxlength="150" /></label>
                    </div>
                </section>

                <section>
                    <div class="mb-4"><h3 class="font-bold text-slate-800">{{ version ? 'Primo libro' : '2. Primo libro' }}</h3><p class="mt-1 text-xs text-slate-500">Potrai aggiungere capitoli e paragrafi subito dopo la creazione.</p></div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="wiki-bootstrap-field"><span>Codice</span><input v-model="form.book.codice" maxlength="50" /></label>
                        <label class="wiki-bootstrap-field"><span>Titolo</span><input v-model="form.book.titolo" maxlength="255" /></label>
                        <label class="wiki-bootstrap-field sm:col-span-2"><span>Slug</span><input v-model="form.book.slug" maxlength="255" @input="slugTouched = true" /></label>
                        <label class="wiki-bootstrap-field sm:col-span-2"><span>Descrizione</span><textarea v-model="form.book.descrizione" rows="3" /></label>
                    </div>
                </section>

                <p v-if="submitted && !valid" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">Compila tutti i campi obbligatori.</p>
                <button type="submit" :disabled="saving" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cyan-700 px-5 py-3 text-sm font-bold text-white transition hover:bg-cyan-800 disabled:opacity-50"><i class="fa-solid" :class="saving ? 'fa-spinner fa-spin' : 'fa-plus'" />{{ saving ? 'Creazione in corso…' : 'Crea il primo libro' }}</button>
            </form>
        </div>
    </div>
</template>

<style scoped>
@reference "tailwindcss";
.wiki-bootstrap-field { @apply block; }
.wiki-bootstrap-field span { @apply mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500; }
.wiki-bootstrap-field input, .wiki-bootstrap-field textarea { @apply w-full rounded-xl border-slate-200 bg-slate-50 text-sm focus:border-cyan-500 focus:ring-cyan-500; }
</style>
