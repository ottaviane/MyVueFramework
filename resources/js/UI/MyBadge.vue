<!--
File: resources/js/UI/MyBadge.vue
Versione componente: 1.2.3
Aggiornamento: 2026-12-07
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/UI/MyBadge.vue
Versione storica di riferimento: 1.0.0
Scopo: Badge standard del framework.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
API, esempi e limiti: BASIC_COMPONENTS_API.md (sezione MyBadge).
-->
<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

/**
 * File:
 * resources/js/UI/MyBadge.vue
 *
 * Versione storica:
 * 1.0.0
 *
 * Data:
 * 2026-07-29
 *
 * Scopo:
 * Badge standard del framework.
 */

import { computed } from 'vue'

const rawProps = defineProps({

    color: {
        type: String,
        default: 'secondary',
        validator(value) {
            return [
                'primary',
                'secondary',
                'success',
                'warning',
                'danger',
                'info',
            ].includes(value)
        },
    },

    size: {
        type: String,
        default: 'md',
        validator(value) {
            return [
                'sm',
                'md',
                'lg',
            ].includes(value)
        },
    },

    rounded: {
        type: Boolean,
        default: true,
    },

})
const props = useMyConfigProps(rawProps, {"size":"components.badge.size","rounded":"components.badge.rounded","color":"theme.badge_color"})

const classes = computed(() => [

    'my-badge',
    'inline-flex',
    'gap-1',
    'leading-none',
    'items-center',
    'font-medium',

    props.rounded
        ? 'rounded-full'
        : 'rounded',

    {
        'px-2 py-0.5 text-xs': props.size === 'sm',
        'px-2.5 py-1 text-sm': props.size === 'md',
        'px-3 py-1.5 text-base': props.size === 'lg',
    },

    {
        'bg-my-surface-active text-my-text':
            props.color === 'primary',

        'bg-my-secondary text-my-on-secondary':
            props.color === 'secondary',

        'bg-my-success-surface text-my-on-success-surface':
            props.color === 'success',

        'bg-my-warning-surface text-my-on-warning-surface':
            props.color === 'warning',

        'bg-my-danger-surface text-my-on-danger-surface':
            props.color === 'danger',

        'bg-my-info-surface text-my-on-info-surface':
            props.color === 'info',
    },

])
</script>

<template>

    <span data-myvue-root
        :class="classes"
    >

        <slot />

    </span>

</template>