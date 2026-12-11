<!--
File: resources/js/Wiki/Components/MyWikiLegacyVisualEditor.vue
Versione componente: 0.1.1
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiVisualEditor.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiVisualEditor.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { nextTick, onMounted, ref, watch } from 'vue'
const props = defineProps({ modelValue: String, node: Object })
const emit = defineEmits(['update:modelValue'])
const editor = ref(null)
const syncFromModel = async value => {
    await nextTick()
    if (editor.value && editor.value.innerHTML !== (value ?? '')) editor.value.innerHTML = value ?? ''
}
watch(() => props.modelValue, syncFromModel)
onMounted(() => syncFromModel(props.modelValue))
const command = (name, value = null) => { document.execCommand(name, false, value); editor.value?.focus(); emit('update:modelValue', editor.value?.innerHTML ?? '') }
</script>

<template>
    <div class="flex h-full min-h-0 flex-col bg-slate-50">
        <div class="flex shrink-0 flex-wrap items-center gap-1 border-b border-slate-200 bg-white px-3 py-2">
            <button class="wiki-editor-button" title="Grassetto" @click="command('bold')"><i class="fa-solid fa-bold" /></button>
            <button class="wiki-editor-button" title="Corsivo" @click="command('italic')"><i class="fa-solid fa-italic" /></button>
            <button class="wiki-editor-button" title="Elenco puntato" @click="command('insertUnorderedList')"><i class="fa-solid fa-list-ul" /></button>
            <button class="wiki-editor-button" title="Elenco numerato" @click="command('insertOrderedList')"><i class="fa-solid fa-list-ol" /></button>
            <span class="mx-1 h-6 w-px bg-slate-200" />
            <button class="wiki-editor-button !w-auto px-2 text-xs" @click="command('formatBlock', 'h2')">Titolo</button>
            <button class="wiki-editor-button !w-auto px-2 text-xs" @click="command('formatBlock', 'p')">Testo</button>
            <button class="wiki-editor-button !w-auto px-2 text-xs" @click="command('formatBlock', 'pre')">Codice</button>
            <button class="wiki-editor-button" title="Annulla" @click="command('undo')"><i class="fa-solid fa-rotate-left" /></button>
            <button class="wiki-editor-button" title="Ripristina" @click="command('redo')"><i class="fa-solid fa-rotate-right" /></button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-8">
            <div class="mx-auto max-w-5xl rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-7 py-5"><div class="text-xs font-semibold uppercase tracking-wider text-cyan-700">Editor visuale</div><h1 class="mt-1 text-xl font-bold text-slate-900">{{ node?.data.titolo }}</h1></div>
                <div ref="editor" contenteditable="true" spellcheck="true" class="wiki-content min-h-[500px] p-7 outline-none" @input="emit('update:modelValue', $event.target.innerHTML)" />
            </div>
        </div>
    </div>
</template>

<style scoped>
@reference "tailwindcss";
.wiki-editor-button { @apply flex h-8 w-8 items-center justify-center rounded-md text-sm text-slate-600 transition hover:bg-slate-100 hover:text-slate-900; }
</style>
