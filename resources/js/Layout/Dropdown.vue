<!--
File: resources/js/Layout/Dropdown.vue
Versione componente: 0.3.0
Aggiornamento: 2026-12-05
Scopo: menu locale di MyLayout, sostitutivo del componente esterno non recuperato.
Props: align='right', width='48', contentClasses='py-1 bg-my-surface text-my-text'.
Slot: trigger ({ open }), content. Nessun evento emesso o metodo pubblico.
Dipendenze: Vue 3, Tailwind CSS. Chiusura al clic, all'esterno e con Escape.
Utilizzo: <Dropdown><template #trigger>...</template><template #content>...</template></Dropdown>.
Limiti: le implementazioni originali dell'host non sono disponibili; MyLayout
permette di sostituirlo tramite dropdownComponent.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
API: LAYOUT_COMPONENTS_API.md#dropdown. Focus restituito al trigger su Escape.
-->
<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'

const props = defineProps({
    align: { type: String, default: 'right' },
    width: { type: String, default: '48' },
    contentClasses: { type: [String, Array, Object], default: 'py-1 bg-my-surface text-my-text' },
})
const open = ref(false)
const root = ref(null)
const alignment = computed(() => props.align === 'left' ? 'start-0' : 'end-0')
const closeOutside = event => {
    if (!root.value?.contains(event.target)) open.value = false
}
const closeOnEscape = event => {
    if (event.key === 'Escape' && open.value) {
        open.value = false
        root.value?.querySelector('button, a[href], [tabindex]')?.focus()
    }
}
onMounted(() => {
    window.addEventListener('pointerdown', closeOutside)
    window.addEventListener('keydown', closeOnEscape)
})
onUnmounted(() => {
    window.removeEventListener('pointerdown', closeOutside)
    window.removeEventListener('keydown', closeOnEscape)
})
</script>

<template>
    <div ref="root" class="relative">
        <div :aria-expanded="open" @click="open = !open"><slot name="trigger" :open="open" /></div>
        <div
            v-if="open"
            class="absolute z-50 mt-2 rounded-md shadow-lg"
            :class="[alignment, width === '48' ? 'w-48' : '']"
            @click="open = false"
        >
            <div class="rounded-md border border-my-border" :class="contentClasses">
                <slot name="content" />
            </div>
        </div>
    </div>
</template>
