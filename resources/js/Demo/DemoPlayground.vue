<!--
File: resources/js/Demo/DemoPlayground.vue
Versione componente: 0.3.1 — Aggiornamento: 2026-12-08
Scopo: Disposizione generica riutilizzabile per playground; controlli a sinistra, campione sticky a destra.
Slot: controls opzionale, default (anteprima originale), variants, recent-events.
Senza controls, anteprima a larghezza piena e nessuna scheda Controlli vuota. Nessuna dipendenza HOST.
Desktop: altezza disponibile dal main scrollabile MyLayout, osservata senza modificarlo.
Prop mobileLayout=tabs (default) o stack per documento verticale.
Mobile: selezione controlli/anteprima con CSS, senza smontare slot o perdere lo stato dei controlli.
-->
<script setup>
import { onMounted, onBeforeUnmount, nextTick, ref, useId } from 'vue'

const props=defineProps({mobileLayout:{type:String,default:'tabs',validator:value=>['tabs','stack'].includes(value)}})
const root = ref(null), view = ref('preview'), availableHeight = ref(null)
const id = useId()
let observer
let measure
let scrollport
async function selectView(key) {
    view.value = key
    await nextTick()
    if(root.value&&scrollport)scrollport.scrollTop+=root.value.getBoundingClientRect().top-scrollport.getBoundingClientRect().top
    else root.value?.scrollIntoView({ block:'start',behavior:'instant' })
}
onMounted(() => {
    scrollport=root.value?.parentElement
    while(scrollport&&!/(auto|scroll)/.test(getComputedStyle(scrollport).overflowY))scrollport=scrollport.parentElement
    scrollport??=root.value?.closest('main')
    measure = () => { availableHeight.value = scrollport ? Math.max(160, Math.min(scrollport.clientHeight, window.innerHeight) - 32) + 'px' : null }
    measure()
    if (scrollport && typeof ResizeObserver !== 'undefined') {
        observer = new ResizeObserver(measure)
        observer.observe(scrollport)
    }
    window.addEventListener('resize', measure)
})
onBeforeUnmount(() => {
    observer?.disconnect()
    if (measure) window.removeEventListener('resize', measure)
})
</script>
<template>
    <div ref="root" class="demo-playground" :class="{'demo-playground-stack':props.mobileLayout==='stack'}" :style="{ '--demo-playground-height': availableHeight }">
        <nav v-if="props.mobileLayout==='tabs' && $slots.controls" class="sticky top-0 z-10 mb-3 flex gap-2 rounded-xl border border-my-border bg-my-surface p-2 lg:hidden" aria-label="Vista del playground">
            <button v-for="item in [{key:'controls',label:'Controlli'},{key:'preview',label:'Anteprima'}]" :key="item.key" type="button"
                class="flex-1 rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-my-focus"
                :class="view === item.key ? 'bg-my-primary text-my-on-primary' : 'bg-my-surface text-my-text'"
                :aria-pressed="view === item.key" :aria-controls="id+'-'+item.key" @click="selectView(item.key)">{{ item.label }}</button>
        </nav>
        <div class="grid items-start gap-4" :class="$slots.controls ? 'lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]' : 'grid-cols-1'">
            <div v-if="$slots.controls" :id="id+'-controls'" class="demo-playground-pane min-w-0 space-y-4" :class="{'is-inactive':view !== 'controls'}"><slot name="controls" /></div>
            <div :id="id+'-preview'" class="demo-playground-pane demo-playground-preview min-w-0 space-y-3" :class="{'is-inactive':$slots.controls && view !== 'preview'}">
                <slot />
                <slot name="recent-events" />
                <details v-if="$slots.variants" class="rounded-xl border border-my-border bg-my-surface p-3 text-my-text">
                    <summary class="cursor-pointer text-sm font-semibold focus-visible:outline-2 focus-visible:outline-my-focus">Varianti principali</summary>
                    <div class="mt-3"><slot name="variants" /></div>
                </details>
            </div>
        </div>
    </div>
</template>
<style scoped>
.demo-playground-pane.is-inactive { display: none; }
.demo-playground-stack .demo-playground-pane.is-inactive {display:block;}
@media (min-width: 1024px) {
    .demo-playground-pane.is-inactive { display: block; }
    .demo-playground-preview {
        position: sticky;
        top: 0.75rem;
        max-height: var(--demo-playground-height, calc(100dvh - 2rem));
        overflow-y: auto;
        scrollbar-gutter: stable;
    }
}
</style>
