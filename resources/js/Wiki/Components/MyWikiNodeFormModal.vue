<!--
File: resources/js/Wiki/Components/MyWikiNodeFormModal.vue
Versione componente: 0.1.1
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiNodeFormModal.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiNodeFormModal.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { computed, reactive, watch } from 'vue'

const props = defineProps({ open: Boolean, operation: String, node: Object, siblings: { type: Array, default: () => [] }, loading: Boolean, error: String })
const emit = defineEmits(['close', 'submit'])
const form = reactive({ codice: '', titolo: '', slug: '', descrizione: '', attivo: true, copia_contenuti: true, copia_allegati: true })
const duplicate = computed(() => props.operation === 'duplicate')
const editing = computed(() => props.operation === 'edit')
const creatingChild = computed(() => props.operation === 'create-child')
const elementType = computed(() => creatingChild.value ? (props.node?.type === 'libro' ? 'capitolo' : 'paragrafo') : props.node?.type ?? 'libro')
const title = computed(() => {
    if (duplicate.value) return `Duplica ${props.node?.type ?? 'nodo'}`
    if (editing.value) return `Modifica ${props.node?.type ?? 'nodo'}`
    return `Aggiungi ${elementType.value}`
})
const slugify = value => String(value ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '')
const childDefaults = () => {
    const parent = props.node?.data ?? {}
    const children = props.node?.children ?? []
    const childType = elementType.value
    const marker = childType === 'capitolo' ? 'C' : 'P'
    const label = childType === 'capitolo' ? 'Capitolo' : 'Paragrafo'
    const slugLabel = childType === 'capitolo' ? 'capitolo' : 'paragrafo'
    const usedCodes = new Set(children.map(child => child.data.codice?.toLowerCase()))
    const usedSlugs = new Set(children.map(child => child.data.slug?.toLowerCase()))
    let number = children.length + 1
    let code
    let slug

    do {
        const suffix = String(number).padStart(2, '0')
        code = `${parent.codice || marker}-${marker}${suffix}`
        slug = `${parent.slug || slugify(parent.titolo) || slugLabel}-${slugLabel}-${number}`
        number += 1
    } while (usedCodes.has(code.toLowerCase()) || usedSlugs.has(slug.toLowerCase()))

    return {
        codice: code,
        titolo: `${label} ${number - 1}`,
        slug,
        descrizione: '',
    }
}
const bookDefaults = () => {
    const usedCodes = new Set(props.siblings.map(node => node.data.codice?.toLowerCase()))
    const usedSlugs = new Set(props.siblings.map(node => node.data.slug?.toLowerCase()))
    let number = props.siblings.length + 1
    let code
    let slug

    do {
        code = `LIBRO-${String(number).padStart(2, '0')}`
        slug = `libro-${number}`
        number += 1
    } while (usedCodes.has(code.toLowerCase()) || usedSlugs.has(slug.toLowerCase()))

    return {
        codice: code,
        titolo: `Libro ${number - 1}`,
        slug,
        descrizione: '',
    }
}

watch(() => [props.open, props.operation, props.node], () => {
    if (!props.open) return
    const source = props.node?.data
    const defaults = creatingChild.value
        ? childDefaults()
        : props.operation === 'create-book'
            ? bookDefaults()
            : { codice: '', titolo: '', slug: '', descrizione: '' }
    form.codice = duplicate.value ? `${source?.codice ?? 'NODO'}_COPIA` : editing.value ? source?.codice ?? '' : defaults.codice
    form.titolo = duplicate.value ? `${source?.titolo ?? 'Nodo'} - copia` : editing.value ? source?.titolo ?? '' : defaults.titolo
    form.slug = duplicate.value ? `${source?.slug ?? 'nodo'}-copia` : editing.value ? source?.slug ?? '' : defaults.slug
    form.descrizione = (duplicate.value || editing.value) ? source?.descrizione ?? '' : defaults.descrizione
    form.attivo = editing.value ? source?.attivo !== false : true
    form.copia_contenuti = true
    form.copia_allegati = true
}, { immediate: true })

const submit = () => {
    if (!form.codice || !form.titolo || !form.slug) return
    const payload = { codice: form.codice, titolo: form.titolo, slug: form.slug }
    if (!duplicate.value) Object.assign(payload, { descrizione: form.descrizione || null, attivo: form.attivo })
    else Object.assign(payload, { copia_contenuti: form.copia_contenuti, copia_allegati: form.copia_allegati })
    emit('submit', payload)
}
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/55 p-4 backdrop-blur-sm" @mousedown.self="$emit('close')">
            <form class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl" @submit.prevent="submit">
                <header class="flex items-center justify-between border-b border-slate-100 px-6 py-4"><div><div class="text-xs font-bold uppercase tracking-wider text-cyan-700">Editing Wiki</div><h2 class="mt-1 text-lg font-bold text-slate-900">{{ title }}</h2></div><button type="button" class="h-8 w-8 rounded-lg text-slate-400 hover:bg-slate-100" @click="$emit('close')"><i class="fa-solid fa-xmark" /></button></header>
                <div class="space-y-4 p-6">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="wiki-node-field"><span>Codice *</span><input v-model="form.codice" maxlength="50" /></label>
                        <label class="wiki-node-field"><span>Titolo *</span><input v-model="form.titolo" maxlength="255" @blur="!form.slug && (form.slug = slugify(form.titolo))" /></label>
                        <label class="wiki-node-field sm:col-span-2"><span>Slug *</span><input v-model="form.slug" maxlength="255" /></label>
                        <label v-if="!duplicate" class="wiki-node-field sm:col-span-2"><span>Descrizione</span><textarea v-model="form.descrizione" rows="3" /></label>
                    </div>
                    <div v-if="duplicate" class="space-y-2 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
                        <label class="flex items-center gap-2"><input v-model="form.copia_contenuti" type="checkbox" class="rounded border-slate-300 text-cyan-700 focus:ring-cyan-500" />Copia contenuti e revisioni</label>
                        <label class="flex items-center gap-2"><input v-model="form.copia_allegati" type="checkbox" class="rounded border-slate-300 text-cyan-700 focus:ring-cyan-500" :disabled="!form.copia_contenuti" />Copia anche gli allegati</label>
                    </div>
                    <p v-if="error" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ error }}</p>
                </div>
                <footer class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4"><button type="button" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm text-slate-600" @click="$emit('close')">Annulla</button><button type="submit" :disabled="loading" class="rounded-xl bg-cyan-700 px-5 py-2 text-sm font-bold text-white hover:bg-cyan-800 disabled:opacity-50"><i v-if="loading" class="fa-solid fa-spinner fa-spin mr-2" />{{ duplicate ? 'Duplica' : editing ? 'Salva modifiche' : `Crea ${elementType}` }}</button></footer>
            </form>
        </div>
    </Teleport>
</template>

<style scoped>
@reference "tailwindcss";
.wiki-node-field { @apply block; }
.wiki-node-field span { @apply mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500; }
.wiki-node-field input, .wiki-node-field textarea { @apply w-full rounded-xl border-slate-200 bg-slate-50 text-sm focus:border-cyan-500 focus:ring-cyan-500; }
</style>
