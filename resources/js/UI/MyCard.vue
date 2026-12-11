<!--
File: resources/js/UI/MyCard.vue
Versione componente: 0.3.3
Aggiornamento: 2026-12-07
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/UI/MyCard.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Contenitore UI con padding e stati di selezione.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
API, esempi e limiti: BASIC_COMPONENTS_API.md (sezione MyCard).
-->
<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

import { computed, useAttrs, getCurrentInstance } from 'vue'

const rawProps = defineProps({

    clickable: {
        type: Boolean,
        default: false,
    },

    selected: {
        type: Boolean,
        default: false,
    },

    disabled: {
        type: Boolean,
        default: false,
    },

    padding: {
        type: String,
        default: 'md',
    },

})
const props = useMyConfigProps(rawProps, {"padding":"components.card.padding"})

const attrs = useAttrs()
const instance = getCurrentInstance()
function hasSelectedProp() { return Object.prototype.hasOwnProperty.call(instance?.vnode.props ?? {}, 'selected') }
function handleKeydown(event) {
    if (!props.clickable || props.disabled || Object.keys(attrs).some(key => key.startsWith('onKeydown')) || event.defaultPrevented
        || event.target !== event.currentTarget || event.currentTarget.getAttribute('role') !== 'button') return
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault()
        if (!event.repeat) event.currentTarget.click() // Stesso click DOM/fallthrough dell'attivazione con puntatore.
    }
}
function guardDisabled(event) {
    if (!props.disabled) return
    event.preventDefault()
    event.stopImmediatePropagation()
}

const classes = computed(() => [

    'rounded-lg',
    'border border-my-border',
    props.disabled ? 'bg-my-disabled text-my-text-disabled' : 'bg-my-surface text-my-text',
    'transition-all',
    'duration-150',

    {

        'cursor-pointer hover:shadow-md hover:border-my-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-my-focus':
            props.clickable && !props.disabled,

        'border-my-primary ring-2 ring-my-focus':
            props.selected,

        'pointer-events-none':
            props.disabled,

    },

    {
        'p-0': props.padding === 'none',
        'p-2': props.padding === 'sm',
        'p-4': props.padding === 'md',
        'p-6': props.padding === 'lg',
    },

])
</script>

<template>

<div data-myvue-root
    :class="classes"
    :role="props.clickable ? 'button' : undefined"
    :tabindex="props.clickable ? (props.disabled ? -1 : 0) : undefined"
    :aria-pressed="props.clickable && hasSelectedProp() && (!attrs.role || attrs.role === 'button') ? props.selected : undefined"
    :aria-disabled="props.disabled || undefined"
    @keydown="handleKeydown"
    @click.capture="guardDisabled"
>

    <slot />

</div>

</template>