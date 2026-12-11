<!--
File: resources/js/Label/MyLabel.vue
Versione componente: 1.2.3
Aggiornamento: 2026-12-07
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Label/MyLabel.vue
Versione storica di riferimento: 1.0.1
Scopo: Label testuale basata su <span>.
Dipendenze: vue, ../Alert/useMyAlert.js
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
API, esempi e limiti: BASIC_COMPONENTS_API.md (sezione MyLabel).
-->
<!--
|--------------------------------------------------------------------------
| File: resources/js/Label/MyLabel.vue
|--------------------------------------------------------------------------
| Versione storica: 1.0.1
|--------------------------------------------------------------------------
| Scopo:
|   Label testuale basata su <span>.
|   Se copyable=true, al click copia il contenuto testuale nella clipboard
|   e mostra un toast tramite MyAlert.
|--------------------------------------------------------------------------
-->

<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

import { computed, useSlots, useAttrs, Comment } from 'vue'
import { useMyAlert } from '../Alert/useMyAlert.js'

const rawProps = defineProps({
    copyable: {
        type: Boolean,
        default: true,
    },

    copy_able: {
        type: Boolean,
        default: null,
    },

    copyText: {
        type: String,
        default: '',
    },

    title: {
        type: String,
        default: '',
    },

    successMessage: {
        type: String,
        default: 'Copied',
    },

    errorMessage: {
        type: String,
        default: 'Error: not copied',
    },
})
const props = useMyConfigProps(rawProps, {"copyable":"components.label.copyable"})

const emit = defineEmits([
    'copied',
    'copy-error',
])

const attrs = useAttrs()
const slots = useSlots()
const alert = useMyAlert()

const isCopyable = computed(() => {
    return props.copy_able !== null
        ? props.copy_able
        : props.copyable
})

const labelTitle = computed(() => {
    if (props.title) return props.title
    return isCopyable.value ? 'Clicca per copiare' : ''
})

function extractSlotText(nodes) {
    return nodes
        .map((node) => {
            if (node.type === Comment) return ''
            if (typeof node.children === 'string') {
                return node.children
            }

            if (Array.isArray(node.children)) {
                return extractSlotText(node.children)
            }

            return ''
        })
        .join('')
        .trim()
}

function getTextToCopy() {
    if (props.copyText) return props.copyText.trim()

    const defaultSlot = slots.default?.() ?? []
    return extractSlotText(defaultSlot)
}

function handleKeydown(event) {
    if (!isCopyable.value || Object.keys(attrs).some(key => key.startsWith('onKeydown')) || event.defaultPrevented
        || event.target !== event.currentTarget || event.currentTarget.getAttribute('role') !== 'button') return
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault()
        if (!event.repeat) event.currentTarget.click()
    }
}

async function handleClick() {
    if (!isCopyable.value) return

    const text = getTextToCopy()

    if (!text) {
        alert.warning('Nothing to copy')
        return
    }

    try {
        await navigator.clipboard.writeText(text)

        alert.good(props.successMessage)

        emit('copied', text)
    } catch (error) {
        alert.error(props.errorMessage)

        emit('copy-error', error)
    }
}
</script>

<template>
    <span data-myvue-root
        :title="labelTitle"
        :role="isCopyable ? 'button' : undefined"
        :tabindex="isCopyable ? 0 : undefined"
        @keydown="handleKeydown"
        :class="[
            'inline-flex items-center',
            isCopyable
                ? 'cursor-pointer select-none hover:underline decoration-current focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-my-focus'
                : '',
        ]"
        @click="handleClick"
    >
        <slot />
    </span>
</template>
