<!--
File: resources/js/UI/MyButton.vue
Versione componente: 1.4.0
Aggiornamento: 2026-12-07
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/UI/MyButton.vue
Versione storica di riferimento: 1.0.0
Scopo: Pulsante generico del framework.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
API, esempi e limiti: BASIC_COMPONENTS_API.md (sezione MyButton).
-->
<script setup>
import { useMyBusy } from '../Busy/useMyBusy.js'
import { useMyConfigProps, hasMyConfigPropOverride } from '../Config/useMyConfig.js'

/**
 * File:
 * resources/js/UI/MyButton.vue
 *
 * Versione storica:
 * 1.0.0
 *
 * Data:
 * 2026-07-29
 *
 * Scopo:
 * Pulsante generico del framework.
 *
 * Supporta:
 * - varianti grafiche;
 * - dimensioni;
 * - stato disabled;
 * - stato loading;
 * - icona iniziale e finale;
 * - elemento button nativo (nessuna API link);
 * - slot predefinito.
 */

import { computed } from 'vue'

const rawProps = defineProps({
    type: {
        type: String,
        default: 'button',
        validator: value => ['button', 'submit', 'reset'].includes(value),
    },

    variant: {
        type: String,
        default: 'secondary',
        validator: value => [
            'primary',
            'secondary',
            'success',
            'danger',
            'warning',
            'ghost',
        ].includes(value),
    },

    size: {
        type: String,
        default: 'md',
        validator: value => ['xs', 'sm', 'md', 'lg'].includes(value),
    },

    icon: {
        type: [String, Object, Function],
        default: null,
    },

    iconRight: {
        type: [String, Object, Function],
        default: null,
    },

    busyScope: { type:String, default:null },
    busyAction: { type:String, default:null },
    busyText: { type:String, default:null },
    loading: {
        type: Boolean,
        default: false,
    },

    disabled: {
        type: Boolean,
        default: false,
    },

    block: {
        type: Boolean,
        default: false,
    },

    title: {
        type: String,
        default: null,
    },
})
const props = useMyConfigProps(rawProps, {"size":"components.button.size","variant":"theme.button_variant"})

const busyState=useMyBusy()
const operationLoading=computed(()=>!!props.busyScope && busyState.operations.value.some(o=>o.scope===props.busyScope&&(!props.busyAction||o.action===props.busyAction)))
const effectiveLoading=computed(()=>props.loading||operationLoading.value)

const emit = defineEmits([
    'click',
])

const isDisabled = computed(() => {
    return props.disabled || effectiveLoading.value
})

const variantClasses = computed(() => {
    if (isDisabled.value) return ['border-my-border-strong', 'bg-my-disabled', 'text-my-text-disabled']
    const variants = {
        primary: [
            'border-my-primary',
            'bg-my-primary',
            'text-my-on-primary',
            'hover:border-my-primary',
            'hover:bg-my-primary-hover',
            'active:bg-my-primary-active',
            'focus:ring-my-focus',
        ],

        secondary: [
            'border-my-border-strong',
            'bg-my-secondary',
            'text-my-on-secondary',
            'hover:bg-my-secondary-hover',
            'focus:ring-my-border-strong',
        ],

        success: [
            'border-my-success',
            'bg-my-success',
            'text-my-on-success',
            'hover:border-my-success',
            'hover:bg-my-success',
            'focus:ring-my-success',
        ],

        danger: [
            'border-my-danger',
            'bg-my-danger',
            'text-my-on-danger',
            'hover:border-my-danger',
            'hover:bg-my-danger',
            'focus:ring-my-danger',
        ],

        warning: [
            'border-my-warning',
            'bg-my-warning',
            'text-my-on-warning',
            'hover:border-my-warning',
            'hover:bg-my-warning',
            'focus:ring-my-warning',
        ],

        ghost: [
            'border-transparent',
            'bg-transparent',
            'text-my-text',
            'hover:bg-my-surface-alt',
            'focus:ring-my-border-strong',
        ],
    }

    return variants[props.variant]
})

const sizeClasses = computed(() => {
    const sizes = {
        xs: 'min-h-7 gap-1 px-2 py-1 text-xs',
        sm: 'min-h-8 gap-1.5 px-2.5 py-1.5 text-sm',
        md: 'min-h-9 gap-2 px-3 py-2 text-sm',
        lg: 'min-h-11 gap-2 px-4 py-2.5 text-base',
    }

    return sizes[props.size]
})

const iconClasses = computed(() => {
    const sizes = {
        xs: 'h-3.5 w-3.5',
        sm: 'h-4 w-4',
        md: 'h-4 w-4',
        lg: 'h-5 w-5',
    }

    return sizes[props.size]
})

const buttonClasses = computed(() => {
    return [
        'my-button inline-flex items-center justify-center rounded-md border font-medium',
        'transition-colors duration-150',
        'focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-my-background',
        'disabled:cursor-not-allowed',
        variantClasses.value,
        sizeClasses.value,
        props.block ? 'w-full' : '',
    ]
})

function resolveIcon(icon) {
    if (!icon) return null

    if (
        typeof icon === 'object' ||
        typeof icon === 'function'
    ) {
        return icon
    }

    return null
}

function handleClick(event) {
    if (isDisabled.value) {
        event.preventDefault()
        event.stopPropagation()
        return
    }

    emit('click', event)
}
</script>

<template>

<button data-myvue-root
    :data-my-ergonomic="!hasMyConfigPropOverride(props, 'size') ? '' : undefined"
    :type="type"
    :disabled="isDisabled"
    :aria-busy="effectiveLoading || undefined"
    :title="title"
    :class="buttonClasses"
    @click="handleClick"
>
    <svg
        v-if="effectiveLoading"
        :class="[
            iconClasses,
            'animate-spin',
        ]"
        xmlns="http://www.w3.org/2000/svg"
        fill="none"
        viewBox="0 0 24 24"
        aria-hidden="true"
    >
        <circle
            class="opacity-25"
            cx="12"
            cy="12"
            r="10"
            stroke="currentColor"
            stroke-width="4"
        />

        <path
            class="opacity-75"
            fill="currentColor"
            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
        />
    </svg>

    <component
        :is="resolveIcon(icon)"
        v-else-if="resolveIcon(icon)"
        :class="iconClasses"
        aria-hidden="true"
    />

    <span
        v-else-if="icon"
        class="leading-none"
        aria-hidden="true"
    >
        {{ icon }}
    </span>

    <span
        v-if="$slots.default"
        class="my-button-content truncate"
    >
        <template v-if="effectiveLoading && busyText">{{ busyText }}</template><slot v-else />
    </span>

    <component
        :is="resolveIcon(iconRight)"
        v-if="resolveIcon(iconRight)"
        :class="iconClasses"
        aria-hidden="true"
    />

    <span
        v-else-if="iconRight"
        class="leading-none"
        aria-hidden="true"
    >
        {{ iconRight }}
    </span>
</button>

</template>