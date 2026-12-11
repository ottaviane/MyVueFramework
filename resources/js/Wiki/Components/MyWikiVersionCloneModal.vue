<!--
File: resources/js/Wiki/Components/MyWikiVersionCloneModal.vue
Versione componente: 0.1.1
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiVersionCloneModal.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiVersionCloneModal.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { reactive, watch } from 'vue'

const props = defineProps({ open: Boolean, version: Object, loading: Boolean, error: String })
const emit = defineEmits(['close', 'submit'])
const form = reactive({ versione: '', titolo: '', note_versione: '' })

const nextVersion = value => {
    const match = String(value ?? '').match(/^(\d+)\.(\d+)$/)
    if (!match) return `${value || '01.00'}-next`
    return `${match[1]}.${String(Number(match[2]) + 1).padStart(match[2].length, '0')}`
}

watch(() => [props.open, props.version], () => {
    if (!props.open) return
    form.versione = nextVersion(props.version?.versione)
    form.titolo = `${props.version?.titolo ?? 'Wiki'} - nuova versione`
    form.note_versione = `Clonata dalla versione ${props.version?.versione ?? ''}`
}, { immediate: true })

const submit = () => {
    if (!form.versione || !form.titolo) return
    emit('submit', { ...form, note_versione: form.note_versione || null })
}
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/55 p-4 backdrop-blur-sm" @mousedown.self="$emit('close')">
            <form class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl" @submit.prevent="submit">
                <header class="flex items-center justify-between border-b border-slate-100 px-6 py-4"><div><div class="text-xs font-bold uppercase tracking-wider text-violet-700">Versioni Wiki</div><h2 class="mt-1 text-lg font-bold text-slate-900">Clona in una nuova versione</h2></div><button type="button" class="h-8 w-8 rounded-lg text-slate-400 hover:bg-slate-100" @click="$emit('close')"><i class="fa-solid fa-xmark" /></button></header>
                <div class="space-y-4 p-6">
                    <div class="grid gap-4 sm:grid-cols-[140px_1fr]">
                        <label class="wiki-version-field"><span>Versione *</span><input v-model="form.versione" maxlength="15" /></label>
                        <label class="wiki-version-field"><span>Titolo *</span><input v-model="form.titolo" maxlength="150" /></label>
                    </div>
                    <label class="wiki-version-field"><span>Note versione</span><textarea v-model="form.note_versione" rows="4" /></label>
                    <div class="rounded-xl bg-violet-50 p-3 text-xs leading-5 text-violet-800">Verranno copiati struttura, contenuti più recenti e allegati. La nuova versione sarà creata come draft.</div>
                    <p v-if="error" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ error }}</p>
                </div>
                <footer class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4"><button type="button" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm text-slate-600" @click="$emit('close')">Annulla</button><button type="submit" :disabled="loading" class="rounded-xl bg-violet-700 px-5 py-2 text-sm font-bold text-white hover:bg-violet-800 disabled:opacity-50"><i v-if="loading" class="fa-solid fa-spinner fa-spin mr-2" />Clona versione</button></footer>
            </form>
        </div>
    </Teleport>
</template>

<style scoped>
@reference "tailwindcss";
.wiki-version-field { @apply block; }
.wiki-version-field span { @apply mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500; }
.wiki-version-field input, .wiki-version-field textarea { @apply w-full rounded-xl border-slate-200 bg-slate-50 text-sm focus:border-violet-500 focus:ring-violet-500; }
</style>
