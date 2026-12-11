<!--
File: resources/js/UI/MyInput.vue
Versione componente: 1.3.0
Aggiornamento: 2026-12-07
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/UI/MyInput.vue
Versione storica di riferimento: 1.0.0
Scopo: Campo input generico del framework.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
-->
<script setup>
import { useMyConfigProps, hasMyConfigPropOverride } from '../Config/useMyConfig.js'

/**
 * File:
 * resources/js/UI/MyInput.vue
 *
 * Versione storica:
 * 1.0.0
 *
 * Data:
 * 2026-07-29
 *
 * Scopo:
 * Campo input generico del framework.
 *
 * Supporta:
 * - v-model;
 * - tipi input standard;
 * - label;
 * - placeholder;
 * - stato disabled e readonly;
 * - messaggio di errore;
 * - testo descrittivo;
 * - icona iniziale e finale;
 * - pulsante di cancellazione;
 * - dimensioni.
 */

import { computed, useAttrs } from 'vue'

defineOptions({
    inheritAttrs: false,
})

const rawProps = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },

    type: {
        type: String,
        default: 'text',
    },

    name: {
        type: String,
        default: null,
    },

    id: {
        type: String,
        default: null,
    },

    label: {
        type: String,
        default: null,
    },

    placeholder: {
        type: String,
        default: null,
    },

    autocomplete: {
        type: String,
        default: null,
    },

    disabled: {
        type: Boolean,
        default: false,
    },

    readonly: {
        type: Boolean,
        default: false,
    },

    required: {
        type: Boolean,
        default: false,
    },

    autofocus: {
        type: Boolean,
        default: false,
    },

    error: {
        type: String,
        default: null,
    },

    help: {
        type: String,
        default: null,
    },

    size: {
        type: String,
        default: 'md',
        validator: value => ['sm', 'md', 'lg'].includes(value),
    },

    icon: {
        type: [Object, Function],
        default: null,
    },

    iconRight: {
        type: [Object, Function],
        default: null,
    },

    clearable: {
        type: Boolean,
        default: false,
    },
})
const props = useMyConfigProps(rawProps, {"size":"components.input.size"})

const emit = defineEmits([
    'update:modelValue',
    'input',
    'change',
    'focus',
    'blur',
    'clear',
])

const attrs = useAttrs()

const inputId = computed(() => {
    return props.id ?? props.name ?? null
})

const hasLeftIcon = computed(() => {
    return Boolean(props.icon)
})

const hasRightContent = computed(() => {
    return Boolean(
        props.iconRight ||
        (
            props.clearable &&
            props.modelValue !== '' &&
            props.modelValue !== null
        )
    )
})

const sizeClasses = computed(() => {
    const sizes = {
        sm: 'min-h-8 py-1.5 text-sm',
        md: 'min-h-10 py-2 text-sm',
        lg: 'min-h-12 py-2.5 text-base',
    }

    return sizes[props.size]
})

const horizontalClasses = computed(() => {
    return [
        hasLeftIcon.value ? 'pl-9' : 'pl-3',
        hasRightContent.value ? 'pr-9' : 'pr-3',
    ]
})

const inputClasses = computed(() => {
    return [
        'bg-my-input-background placeholder:text-my-input-placeholder block w-full rounded-md border shadow-sm outline-none',
        'transition-colors duration-150',
        'placeholder:text-my-input-placeholder',
        'disabled:cursor-not-allowed disabled:bg-my-input-disabled disabled:text-my-input-text',
        'read-only:bg-my-input-background',
        sizeClasses.value,
        horizontalClasses.value,

        props.error
            ? [
                'border-my-danger',
                'text-my-input-text',
                'focus:border-my-danger',
                'focus:ring-2',
                'focus:ring-my-danger',
            ]
            : [
                'border-my-input-border',
                'text-my-input-text',
                'focus:border-my-input-focus',
                'focus:ring-2',
                'focus:ring-my-focus',
            ],
    ]
})

const iconSizeClasses = computed(() => {
    const sizes = {
        sm: 'h-4 w-4',
        md: 'h-5 w-5',
        lg: 'h-5 w-5',
    }

    return sizes[props.size]
})

function normalizeValue(value) {
    if (props.type === 'number') {
        if (value === '') return ''

        const number = Number(value)

        return Number.isNaN(number) ? value : number
    }

    return value
}

function handleInput(event) {
    const value = normalizeValue(event.target.value)

    emit('update:modelValue', value)
    emit('input', event)
}

function handleChange(event) {
    emit('change', event)
}

function handleFocus(event) {
    emit('focus', event)
}

function handleBlur(event) {
    emit('blur', event)
}

function clear() {
    if (props.disabled || props.readonly) return

    emit('update:modelValue', '')
    emit('clear')
}
</script>

<template>

<div data-myvue-root class="w-full">

    <label
        v-if="label"
        :for="inputId"
        class="mb-1 block text-sm font-medium text-current"
    >
        {{ label }}

        <span
            v-if="required"
            class="text-current"
        >
            *
        </span>
    </label>

    <div class="relative">

        <div
            v-if="icon"
            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
        >
            <component
                :is="icon"
                :class="[
                    iconSizeClasses,
                    error ? 'text-my-danger' : 'text-my-input-placeholder',
                ]"
                aria-hidden="true"
            />
        </div>

        <input
            :data-my-ergonomic="!hasMyConfigPropOverride(props, 'size') ? '' : undefined"
            v-bind="attrs"
            :id="inputId"
            :name="name"
            :type="type"
            :value="modelValue"
            :placeholder="placeholder"
            :autocomplete="autocomplete"
            :disabled="disabled"
            :readonly="readonly"
            :required="required"
            :autofocus="autofocus"
            :class="inputClasses"
            @input="handleInput"
            @change="handleChange"
            @focus="handleFocus"
            @blur="handleBlur"
        />

        <div
            v-if="hasRightContent"
            class="absolute inset-y-0 right-0 flex items-center pr-3"
        >
            <button
                v-if="
                    clearable &&
                    modelValue !== '' &&
                    modelValue !== null
                "
                type="button"
                class="rounded text-my-input-placeholder hover:text-my-input-text focus:outline-none"
                :disabled="disabled || readonly"
                title="Cancella"
                @click="clear"
            >
                <svg
                    class="h-4 w-4"
                    viewBox="0 0 20 20"
                    fill="currentColor"
                    aria-hidden="true"
                >
                    <path
                        fill-rule="evenodd"
                        d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                        clip-rule="evenodd"
                    />
                </svg>
            </button>

            <component
                :is="iconRight"
                v-else-if="iconRight"
                :class="[
                    iconSizeClasses,
                    error ? 'text-my-danger' : 'text-my-input-placeholder',
                ]"
                aria-hidden="true"
            />
        </div>

    </div>

    <div
        v-if="error"
        class="mt-1 rounded bg-my-danger-surface p-2 text-sm text-my-on-danger-surface"
    >
        {{ error }}
    </div>

    <div
        v-else-if="help"
        class="mt-1 text-sm text-current"
    >
        {{ help }}
    </div>

</div>

</template>