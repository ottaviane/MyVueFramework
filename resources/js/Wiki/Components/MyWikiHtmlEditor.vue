<!--
File: resources/js/Wiki/Components/MyWikiHtmlEditor.vue
Versione componente: 0.1.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Components/MyWikiHtmlEditor.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Risorsa di supporto MyWikiHtmlEditor.
Dipendenze: nessuna dipendenza di modulo esterna.
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
defineProps({ modelValue: String, node: Object })
defineEmits(['update:modelValue'])
</script>

<template>
    <div class="grid h-full min-h-0 bg-slate-950 lg:grid-cols-2">
        <section class="flex min-h-0 flex-col border-r border-slate-800">
            <header class="flex h-10 shrink-0 items-center justify-between border-b border-slate-800 px-3 text-xs text-slate-400"><span><i class="fa-solid fa-code mr-2 text-cyan-400" />HTML</span><span>{{ modelValue.length }} caratteri</span></header>
            <textarea :value="modelValue" spellcheck="false" class="min-h-0 flex-1 resize-none border-0 bg-slate-950 p-4 font-mono text-xs leading-6 text-slate-200 focus:ring-0" @input="$emit('update:modelValue', $event.target.value)" />
        </section>
        <section class="hidden min-h-0 flex-col bg-slate-50 lg:flex">
            <header class="flex h-10 shrink-0 items-center border-b border-slate-200 bg-white px-3 text-xs font-semibold text-slate-500"><i class="fa-solid fa-eye mr-2 text-cyan-600" />Anteprima</header>
            <div class="min-h-0 flex-1 overflow-y-auto p-6"><article class="wiki-content mx-auto rounded-xl bg-white p-7 shadow-sm"><h1 class="titolo-paragrafo">{{ node?.data.titolo }}</h1><div v-html="modelValue" /></article></div>
        </section>
    </div>
</template>
