/*
 * File: resources/js/Wiki/Composables/useMyWikiLayout.js
 * Versione componente: 1.1.0
 * Aggiornamento: 2026-12-02
 * Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Composables/useMyWikiLayout.js
 * Versione storica di riferimento: assente (inizializzazione a 0.1.0)
 * Scopo: Risorsa di supporto useMyWikiLayout.
 * Dipendenze: vue, ../../Data/useMyDataApp.js
 * Adattamento: Chiave del layout configurabile, default wiki_layout invariato.
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
import { computed, onBeforeUnmount, ref } from 'vue'
import { useMyDataApp } from '../../Data/useMyDataApp.js'

const LIMITS = {
    left: { min: 240, max: 520, default: 320 },
    right: { min: 280, max: 600, default: 360 },
}

const clamp = (value, limits) => Math.min(limits.max, Math.max(limits.min, value))

export function useMyWikiLayout({ storageKey = 'wiki_layout' } = {}) {
    const { use } = useMyDataApp()
    const layout = use(storageKey)
    const resizing = ref(null)
    let startX = 0
    let startWidth = 0

    const leftWidth = computed(() => clamp(Number(layout.value.leftWidth), LIMITS.left))
    const rightWidth = computed(() => clamp(Number(layout.value.rightWidth), LIMITS.right))

    const stopResize = () => {
        resizing.value = null
        document.body.classList.remove('select-none', 'cursor-col-resize')
        window.removeEventListener('pointermove', resize)
        window.removeEventListener('pointerup', stopResize)
    }

    const resize = (event) => {
        if (!resizing.value) return

        const side = resizing.value
        const delta = side === 'left' ? event.clientX - startX : startX - event.clientX
        layout.value[`${side}Width`] = clamp(startWidth + delta, LIMITS[side])
    }

    const startResize = (side, event) => {
        resizing.value = side
        startX = event.clientX
        startWidth = side === 'left' ? leftWidth.value : rightWidth.value
        document.body.classList.add('select-none', 'cursor-col-resize')
        window.addEventListener('pointermove', resize)
        window.addEventListener('pointerup', stopResize)
    }

    const toggle = side => { layout.value[`${side}Open`] = !layout.value[`${side}Open`] }
    const resetWidth = side => { layout.value[`${side}Width`] = LIMITS[side].default }

    onBeforeUnmount(stopResize)

    return { layout, leftWidth, rightWidth, resizing, startResize, toggle, resetWidth }
}
