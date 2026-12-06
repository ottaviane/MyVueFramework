<!--
File: resources/js/UI/MyInputAutocomplete.vue
Versione componente: 1.0.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/UI/MyInputAutocomplete.vue
Versione storica di riferimento: 1.0.0
Scopo: --------------------------------------------------------------------------
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
/*
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/UI/MyInputAutocomplete.vue
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.0.0
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Campo input con autocompletamento.
|
| Funzionalità:
| - v-model
| - elenco valori stringa
| - ricerca case-insensitive
| - priorità ai valori che iniziano con il testo cercato
| - navigazione da tastiera
| - selezione tramite mouse
| - modalità strict
| - pulsante di cancellazione opzionale
| - evidenziazione del testo cercato
|--------------------------------------------------------------------------
*/

import {
    computed,
    nextTick,
    ref,
    watch,
} from 'vue'

/*
|--------------------------------------------------------------------------
| Props
|--------------------------------------------------------------------------
*/

const props = defineProps({

    modelValue: {
        type: String,
        default: '',
    },

    items: {
        type: Array,
        default: () => [],
    },

    strict: {
        type: Boolean,
        default: false,
    },

    clearable: {
        type: Boolean,
        default: false,
    },

    placeholder: {
        type: String,
        default: '',
    },

    disabled: {
        type: Boolean,
        default: false,
    },

    autofocus: {
        type: Boolean,
        default: false,
    },

    emptyText: {
        type: String,
        default: 'Nessun elemento trovato',
    },

})

/*
|--------------------------------------------------------------------------
| Emits
|--------------------------------------------------------------------------
*/

const emit = defineEmits([
    'update:modelValue',
    'select',
    'change',
    'focus',
    'blur',
])

/*
|--------------------------------------------------------------------------
| Stato
|--------------------------------------------------------------------------
*/

const inputRef = ref(null)

const inputText = ref(props.modelValue ?? '')

const isOpen = ref(false)

const activeIndex = ref(-1)

const optionRefs = ref([])

/*
|--------------------------------------------------------------------------
| Utility
|--------------------------------------------------------------------------
*/

function normalize(value) {

    return String(value ?? '')
        .trim()
        .toLocaleLowerCase()

}

function cleanItems(items) {

    return [...new Set(
        items
            .filter(item => item !== null && item !== undefined)
            .map(item => String(item))
    )]

}

/*
|--------------------------------------------------------------------------
| Elenco filtrato
|--------------------------------------------------------------------------
*/

const filteredItems = computed(() => {

    const items = cleanItems(props.items)

    const search = normalize(inputText.value)

    if (!search) {
        return items
    }

    const starts = []
    const contains = []

    for (const item of items) {

        const normalized = normalize(item)

        if (normalized.startsWith(search)) {

            starts.push(item)

            continue

        }

        if (normalized.includes(search)) {
            contains.push(item)
        }

    }

    return [
        ...starts,
        ...contains,
    ]

})

/*
|--------------------------------------------------------------------------
| Sincronizzazione modelValue
|--------------------------------------------------------------------------
*/

watch(
    () => props.modelValue,
    value => {

        const normalizedValue = value ?? ''

        if (normalizedValue !== inputText.value) {
            inputText.value = normalizedValue
        }

    }
)

/*
|--------------------------------------------------------------------------
| Model
|--------------------------------------------------------------------------
*/

function updateModel(value) {

    emit('update:modelValue', value)

}

function onInput(event) {

    const value = event.target.value

    inputText.value = value

    updateModel(value)

    isOpen.value = true

    activeIndex.value = filteredItems.value.length
        ? 0
        : -1

}

/*
|--------------------------------------------------------------------------
| Selezione
|--------------------------------------------------------------------------
*/

function selectItem(item) {

    if (props.disabled) {
        return
    }

    inputText.value = item

    updateModel(item)

    emit('select', item)
    emit('change', item)

    isOpen.value = false
    activeIndex.value = -1

}

/*
|--------------------------------------------------------------------------
| Validazione strict
|--------------------------------------------------------------------------
*/

function validateStrictValue() {

    if (!props.strict) {
        return
    }

    const current = normalize(inputText.value)

    if (!current) {

        inputText.value = ''

        updateModel('')

        return

    }

    /*
    |--------------------------------------------------------------------------
    | Prima cerca una corrispondenza esatta.
    |--------------------------------------------------------------------------
    */

    const exact = cleanItems(props.items).find(
        item => normalize(item) === current
    )

    if (exact !== undefined) {

        inputText.value = exact

        updateModel(exact)

        return

    }

    /*
    |--------------------------------------------------------------------------
    | Se esiste una sola proposta compatibile, la completa automaticamente.
    |--------------------------------------------------------------------------
    */

    if (filteredItems.value.length === 1) {

        const item = filteredItems.value[0]

        inputText.value = item

        updateModel(item)

        emit('select', item)
        emit('change', item)

        return

    }

    /*
    |--------------------------------------------------------------------------
    | Valore non ammesso.
    |--------------------------------------------------------------------------
    */

    inputText.value = ''

    updateModel('')

}

/*
|--------------------------------------------------------------------------
| Focus / Blur
|--------------------------------------------------------------------------
*/

function onFocus(event) {

    if (props.disabled) {
        return
    }

    isOpen.value = true

    activeIndex.value = filteredItems.value.length
        ? 0
        : -1

    emit('focus', event)

}

function onBlur(event) {

    validateStrictValue()

    isOpen.value = false
    activeIndex.value = -1

    emit('blur', event)

}

/*
|--------------------------------------------------------------------------
| Tastiera
|--------------------------------------------------------------------------
*/

function onKeydown(event) {

    if (!isOpen.value) {

        if (
            event.key === 'ArrowDown' ||
            event.key === 'ArrowUp'
        ) {
            isOpen.value = true
        }

    }

    switch (event.key) {

        case 'ArrowDown':

            event.preventDefault()

            moveActive(1)

            break

        case 'ArrowUp':

            event.preventDefault()

            moveActive(-1)

            break

        case 'Enter':

            if (
                isOpen.value &&
                activeIndex.value >= 0 &&
                filteredItems.value[activeIndex.value]
            ) {

                event.preventDefault()

                selectItem(
                    filteredItems.value[activeIndex.value]
                )

            } else if (props.strict) {

                validateStrictValue()

            }

            break

        case 'Escape':

            event.preventDefault()

            isOpen.value = false
            activeIndex.value = -1

            break

        case 'Tab':

            if (
                props.strict &&
                activeIndex.value >= 0 &&
                filteredItems.value[activeIndex.value]
            ) {

                selectItem(
                    filteredItems.value[activeIndex.value]
                )

            } else {

                validateStrictValue()

            }

            break

    }

}

function moveActive(direction) {

    const count = filteredItems.value.length

    if (!count) {

        activeIndex.value = -1

        return

    }

    if (activeIndex.value === -1) {

        activeIndex.value = direction > 0
            ? 0
            : count - 1

    } else {

        activeIndex.value =
            (activeIndex.value + direction + count) % count

    }

    nextTick(scrollActiveIntoView)

}

function scrollActiveIntoView() {

    const element = optionRefs.value[activeIndex.value]

    element?.scrollIntoView({
        block: 'nearest',
    })

}

/*
|--------------------------------------------------------------------------
| Clear
|--------------------------------------------------------------------------
*/

function clear() {

    if (props.disabled) {
        return
    }

    inputText.value = ''

    updateModel('')

    emit('change', '')

    activeIndex.value = -1

    nextTick(() => {

        inputRef.value?.focus()

        isOpen.value = true

    })

}

/*
|--------------------------------------------------------------------------
| Evidenziazione ricerca
|--------------------------------------------------------------------------
*/

function highlightParts(item) {

    const text = String(item)

    const search = inputText.value.trim()

    if (!search) {

        return [{
            text,
            match: false,
        }]

    }

    const index = text
        .toLocaleLowerCase()
        .indexOf(search.toLocaleLowerCase())

    if (index === -1) {

        return [{
            text,
            match: false,
        }]

    }

    const result = []

    if (index > 0) {

        result.push({
            text: text.slice(0, index),
            match: false,
        })

    }

    result.push({
        text: text.slice(
            index,
            index + search.length
        ),
        match: true,
    })

    if (index + search.length < text.length) {

        result.push({
            text: text.slice(
                index + search.length
            ),
            match: false,
        })

    }

    return result

}
</script>

<template>

    <div class="relative w-full">

        <!-- Input -->

        <input
            ref="inputRef"
            :value="inputText"
            type="text"
            :placeholder="placeholder"
            :disabled="disabled"
            :autofocus="autofocus"
            autocomplete="off"
            class="
                w-full rounded-md border border-gray-300
                bg-white px-3 py-2 pr-9
                text-sm text-gray-900
                outline-none transition
                placeholder:text-gray-400
                focus:border-blue-500
                focus:ring-1 focus:ring-blue-500
                disabled:cursor-not-allowed
                disabled:bg-gray-100
                disabled:text-gray-500
            "
            @input="onInput"
            @focus="onFocus"
            @blur="onBlur"
            @keydown="onKeydown"
        >

        <!-- Clear -->

        <button
            v-if="
                clearable &&
                inputText &&
                !disabled
            "
            type="button"
            tabindex="-1"
            class="
                absolute right-2 top-1/2
                -translate-y-1/2
                rounded px-1
                text-gray-400
                hover:text-gray-700
            "
            title="Cancella"
            @mousedown.prevent
            @click="clear"
        >
            ×
        </button>

        <!-- Dropdown -->

        <div
            v-if="isOpen && !disabled"
            class="
                absolute left-0 right-0 z-50
                mt-1 max-h-60
                overflow-y-auto
                rounded-md border border-gray-200
                bg-white shadow-lg
            "
        >

            <!-- Elementi -->

            <button
                v-for="(item, index) in filteredItems"
                :key="item"
                :ref="el => optionRefs[index] = el"
                type="button"
                class="
                    block w-full
                    px-3 py-2
                    text-left text-sm
                    transition-colors
                "
                :class="
                    activeIndex === index
                        ? 'bg-blue-50 text-blue-900'
                        : 'text-gray-800 hover:bg-gray-50'
                "
                @mouseenter="activeIndex = index"
                @mousedown.prevent="selectItem(item)"
            >

                <template
                    v-for="(part, partIndex) in highlightParts(item)"
                    :key="partIndex"
                >

                    <span
                        :class="{
                            'font-semibold text-blue-700': part.match,
                        }"
                    >
                        {{ part.text }}
                    </span>

                </template>

            </button>

            <!-- Nessun risultato -->

            <div
                v-if="filteredItems.length === 0"
                class="px-3 py-3 text-sm text-gray-400"
            >
                {{ emptyText }}
            </div>

        </div>

    </div>

</template>
