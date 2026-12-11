<!--
File: resources/js/Input/MySmartSelect.vue
Versione componente: 1.3.0
Aggiornamento: 2026-12-07
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Input/MySmartSelect.vue
Versione storica di riferimento: 1.1.2
Scopo: Selezione ricercabile strict/smart/fuzzy con valori personalizzati opzionali; INPUT_API.md.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/Input/MySmartSelect.vue
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.1.2
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Select intelligente riusabile.
|
| Supporta:
| - ricerca strict / smart / fuzzy;
| - selezione da elenco;
| - navigazione da tastiera;
| - valori liberi tramite "creatable";
| - trasformazione del nuovo valore tramite "createTransform";
| - slot personalizzati;
| - errori;
| - readonly / disabled.
|--------------------------------------------------------------------------
-->

<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'


import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'


const model = defineModel({
    type: [String, Number, Boolean],
    default: null,
})


const rawProps = defineProps({

    options: {
        type: Array,
        default: () => [],
    },

    valueKey: {
        type: String,
        default: 'id',
    },

    labelKey: {
        type: String,
        default: 'label',
    },

    searchKeys: {
        type: Array,
        default: () => [],
    },

    placeholder: {
        type: String,
        default: 'Seleziona...',
    },

    disabled: {
        type: Boolean,
        default: false,
    },

    readonly: {
        type: Boolean,
        default: false,
    },

    clearable: {
        type: Boolean,
        default: true,
    },

    maxResults: {
        type: Number,
        default: 30,
    },

    minSearchLength: {
        type: Number,
        default: 0,
    },

    searchMode: {
        type: String,
        default: 'smart',
        validator: value => ['strict', 'smart', 'fuzzy'].includes(value),
    },

    error: {
        type: [String, Array],
        default: null,
    },

    name: {
        type: String,
        default: null,
    },

    /*
    |--------------------------------------------------------------------------
    | Creatable
    |--------------------------------------------------------------------------
    */

    creatable: {
        type: Boolean,
        default: false,
    },

    createTransform: {
        type: Function,
        default: null,
    },

    createLabel: {
        type: [String, Function],
        default: 'Usa "{value}" come nuovo valore',
    },

    showSelectedInfo: {
        type: Boolean,
        default: true,
    },

    /*
    |--------------------------------------------------------------------------
    | Visualizzazione flat / Excel-like
    |--------------------------------------------------------------------------
    */

    flat: {
        type: Boolean,
        default: false,
    },

    autofocus: {
        type: Boolean,
        default: false,
    },

})
const props = useMyConfigProps(rawProps, {"maxResults":"components.smart_select.max_results","minSearchLength":"components.smart_select.min_search_length","searchMode":"components.smart_select.search_mode","clearable":"components.smart_select.clearable"})


const emit = defineEmits([
    'selected',
    'created',
    'cleared',
    'opened',
    'closed',
    'search',
])


/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const rootRef = ref(null)
const inputRef = ref(null)

const opened = ref(false)
const search = ref('')
const highlightedIndex = ref(-1)
const showAllRanked = ref(false)


/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function hasValue(value) {
    return value !== null && value !== undefined && value !== ''
}


function normalize(value) {
    return String(value ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^\p{L}\p{N}\s.-]/gu, ' ')
        .replace(/\s+/g, ' ')
        .trim()
}


function tokenize(value) {
    return normalize(value)
        .split(' ')
        .map(token => token.trim())
        .filter(Boolean)
}


function getValue(item) {
    return item?.[props.valueKey]
}


function getLabel(item) {
    return String(item?.[props.labelKey] ?? '')
}


/*
|--------------------------------------------------------------------------
| Base computed
|--------------------------------------------------------------------------
*/

const effectiveSearchKeys = computed(() => {
    return props.searchKeys.length ? props.searchKeys : [props.labelKey]
})


const selectedItem = computed(() => {
    if (!hasValue(model.value)) return null

    return props.options.find(item => {
        return String(getValue(item)) === String(model.value)
    }) ?? null
})


const hasModelValue = computed(() => hasValue(model.value))


const isCustomValue = computed(() => {
    return props.creatable && hasModelValue.value && !selectedItem.value
})


const selectedLabel = computed(() => {
    if (selectedItem.value) return getLabel(selectedItem.value)
    if (isCustomValue.value) return String(model.value)

    return ''
})


const normalizedError = computed(() => {
    if (!props.error) return null
    if (Array.isArray(props.error)) return props.error[0] ?? null

    return props.error
})


/*
|--------------------------------------------------------------------------
| Search engine
|--------------------------------------------------------------------------
*/

function getSearchText(item) {
    return effectiveSearchKeys.value
        .map(key => item?.[key])
        .filter(value => value !== null && value !== undefined && value !== '')
        .join(' ')
}


function computeStrictScore(item, query) {
    const q = normalize(query)

    if (!q) return 1

    const label = normalize(getLabel(item))
    const text = normalize(getSearchText(item))

    if (label === q) return 100
    if (label.startsWith(q)) return 80
    if (label.includes(q)) return 60
    if (text.includes(q)) return 40

    return 0
}


function computeSmartScore(item, query) {
    const q = normalize(query)

    if (!q) return 1

    const queryTokens = tokenize(q)
    const label = normalize(getLabel(item))
    const fullText = normalize(getSearchText(item))

    const fieldTexts = effectiveSearchKeys.value
        .map(key => normalize(item?.[key]))
        .filter(Boolean)

    let score = 0

    if (label === q) score += 300
    else if (label.startsWith(q)) score += 220
    else if (label.includes(q)) score += 160

    if (fullText === q) score += 180
    else if (fullText.startsWith(q)) score += 120
    else if (fullText.includes(q)) score += 90

    for (const field of fieldTexts) {
        if (field === q) score += 120
        else if (field.startsWith(q)) score += 90
        else if (field.includes(q)) score += 60
    }

    for (const token of queryTokens) {
        let tokenMatched = false

        if (label.startsWith(token)) {
            score += 70
            tokenMatched = true
        } else if (label.includes(token)) {
            score += 45
            tokenMatched = true
        }

        for (const field of fieldTexts) {
            const words = field.split(/\s+/)

            if (field.startsWith(token)) {
                score += 45
                tokenMatched = true
            } else if (field.includes(token)) {
                score += 25
                tokenMatched = true
            }

            for (const word of words) {
                if (word === token) {
                    score += 35
                    tokenMatched = true
                } else if (word.startsWith(token)) {
                    score += 20
                    tokenMatched = true
                }
            }
        }

        if (!tokenMatched) score -= 30
    }

    return Math.max(score, 0)
}


function computeScore(item, query) {
    if (props.searchMode === 'strict') {
        return computeStrictScore(item, query)
    }

    return computeSmartScore(item, query)
}


const filteredItems = computed(() => {
    const q = search.value
    const rankingMode = showAllRanked.value

    if (!rankingMode && q && q.length < props.minSearchLength) return []

    const items = props.options
        .map(item => ({
            item,
            score: computeScore(item, q),
        }))
        .filter(entry => rankingMode || !q || entry.score > 0)
        .sort((a, b) => {
            if (b.score !== a.score) return b.score - a.score

            return getLabel(a.item).localeCompare(
                getLabel(b.item),
                'it',
                {
                    numeric: true,
                    sensitivity: 'base',
                }
            )
        })

    // Con un valore già selezionato l'apertura della tendina serve a
    // consultare/cambiare scelta: mostriamo quindi tutte le options,
    // ordinate per affinità rispetto al valore corrente. Durante la
    // digitazione resta invece valido maxResults come limite di ricerca.
    return rankingMode ? items : items.slice(0, props.maxResults)
})


/*
|--------------------------------------------------------------------------
| Creatable
|--------------------------------------------------------------------------
*/

const createCandidate = computed(() => {
    let value = search.value

    if (props.createTransform) {
        value = props.createTransform(value)
    }

    return value ?? ''
})


const candidateText = computed(() => {
    return String(createCandidate.value ?? '').trim()
})


const exactExistingItem = computed(() => {
    if (!candidateText.value) return null

    const candidate = normalize(candidateText.value)

    return props.options.find(item => {
        return (
            normalize(getLabel(item)) === candidate ||
            normalize(getValue(item)) === candidate
        )
    }) ?? null
})


const candidateAlreadyCommitted = computed(() => {
    if (!hasModelValue.value) return false

    return normalize(candidateText.value) === normalize(model.value)
})


const canCreateCandidate = computed(() => {
    return (
        props.creatable &&
        candidateText.value !== '' &&
        !exactExistingItem.value &&
        !candidateAlreadyCommitted.value
    )
})


const createLabelText = computed(() => {
    if (typeof props.createLabel === 'function') {
        return props.createLabel(createCandidate.value)
    }

    return String(props.createLabel).replace('{value}', candidateText.value)
})


const selectableCount = computed(() => {
    return filteredItems.value.length + (canCreateCandidate.value ? 1 : 0)
})


function resetHighlight() {
    highlightedIndex.value = selectableCount.value > 0 ? 0 : -1
}


/*
|--------------------------------------------------------------------------
| Open / close
|--------------------------------------------------------------------------
*/

function open() {
    if (props.disabled || props.readonly || opened.value) return

    const committedLabel = currentCommittedLabel()

    showAllRanked.value = Boolean(
        hasModelValue.value &&
        committedLabel &&
        normalize(search.value) === normalize(committedLabel)
    )

    opened.value = true
    emit('opened')

    nextTick(resetHighlight)
}


function close() {
    if (!opened.value) return

    opened.value = false
    showAllRanked.value = false
    highlightedIndex.value = -1

    emit('closed')
}


function toggle() {
    if (opened.value) close()
    else open()
}


/*
|--------------------------------------------------------------------------
| Selection
|--------------------------------------------------------------------------
*/

function selectEntry(entry) {
    if (!entry?.item) return

    model.value = getValue(entry.item)
    search.value = getLabel(entry.item)

    emit('selected', entry.item)

    close()
}


function createValue() {
    if (!canCreateCandidate.value) return

    const value = createCandidate.value

    model.value = value
    search.value = String(value)

    emit('created', value)

    close()
}


function clear() {
    if (props.disabled || props.readonly) return

    model.value = null
    search.value = ''

    emit('cleared')

    open()

    nextTick(() => {
        inputRef.value?.focus()
    })
}


/*
|--------------------------------------------------------------------------
| Keyboard
|--------------------------------------------------------------------------
*/

function highlightNext() {
    if (!opened.value) open()

    if (!selectableCount.value) {
        highlightedIndex.value = -1
        return
    }

    highlightedIndex.value++

    if (highlightedIndex.value >= selectableCount.value) {
        highlightedIndex.value = 0
    }
}


function highlightPrevious() {
    if (!opened.value) open()

    if (!selectableCount.value) {
        highlightedIndex.value = -1
        return
    }

    highlightedIndex.value--

    if (highlightedIndex.value < 0) {
        highlightedIndex.value = selectableCount.value - 1
    }
}


function selectHighlighted() {
    if (!opened.value) {
        open()
        return
    }

    if (highlightedIndex.value < 0) return

    if (highlightedIndex.value < filteredItems.value.length) {
        const entry = filteredItems.value[highlightedIndex.value]

        if (entry) {
            selectEntry(entry)
        }

        return
    }

    if (
        canCreateCandidate.value &&
        highlightedIndex.value === filteredItems.value.length
    ) {
        createValue()
    }
}


function handleKeydown(event) {
    switch (event.key) {

        case 'ArrowDown':
            event.preventDefault()
            highlightNext()
            break

        case 'ArrowUp':
            event.preventDefault()
            highlightPrevious()
            break

        case 'Enter':
            event.preventDefault()
            selectHighlighted()
            break

        case 'Escape':
            event.preventDefault()
            close()
            break

        case 'Tab':
            close()
            break

    }
}


/*
|--------------------------------------------------------------------------
| Input
|--------------------------------------------------------------------------
*/

function currentCommittedLabel() {
    if (selectedItem.value) return getLabel(selectedItem.value)

    if (props.creatable && hasModelValue.value) {
        return String(model.value)
    }

    return ''
}


let blurTimer = null
onBeforeUnmount(() => clearTimeout(blurTimer))
function handleFocus() {
    clearTimeout(blurTimer)
    search.value = currentCommittedLabel()
    open()
}


function handleInput() {
    // Da questo momento il testo è una vera query dell'utente:
    // torniamo al comportamento di filtro normale.
    showAllRanked.value = false
    opened.value = true
    resetHighlight()

    emit('search', search.value)
}


function handleBlur() {
    clearTimeout(blurTimer)
    blurTimer = window.setTimeout(() => {
        close()

        // Il testo non confermato viene scartato.
        search.value = currentCommittedLabel()
    }, 120)
}


/*
|--------------------------------------------------------------------------
| Focus pubblico
|--------------------------------------------------------------------------
*/

function focus() {
    nextTick(() => inputRef.value?.focus())
}


onMounted(() => {
    if (props.autofocus) focus()
})


defineExpose({
    focus,
    open,
    close,
})


/*
|--------------------------------------------------------------------------
| Watchers
|--------------------------------------------------------------------------
*/

watch(
    [() => model.value, selectedItem],
    () => {
        if (!opened.value) {
            search.value = currentCommittedLabel()
        }
    },
    {
        immediate: true,
    }
)


watch(
    () => props.options,
    () => {
        /*
        |--------------------------------------------------------------------------
        | Modalità classica
        |--------------------------------------------------------------------------
        |
        | Se il model non esiste più nelle options viene eliminato.
        | In modalità creatable invece un valore custom è perfettamente valido.
        |--------------------------------------------------------------------------
        */

        if (
            !props.creatable &&
            hasModelValue.value &&
            !selectedItem.value
        ) {
            model.value = null
            search.value = ''
            return
        }

        if (!opened.value) {
            search.value = currentCommittedLabel()
        }
    }
)


watch(search, () => {
    if (opened.value) {
        resetHighlight()
    }
})

</script>


<template>

    <div data-myvue-root ref="rootRef" class="relative">

        <!-- ========================================================= -->
        <!-- INPUT -->
        <!-- ========================================================= -->

        <div
            class="flex items-stretch transition"
            :class="[
                flat
                    ? 'bg-transparent'
                    : 'rounded-md border bg-my-input-background shadow-sm',
                !flat && normalizedError
                    ? 'border-my-danger focus-within:border-my-input-focus focus-within:ring-1 focus-within:ring-my-input-focus'
                    : '',
                !flat && !normalizedError
                    ? 'border-my-input-border focus-within:border-my-input-focus focus-within:ring-1 focus-within:ring-my-input-focus'
                    : '',
                disabled ? 'bg-my-input-disabled text-my-text-disabled' : '',
            ]"
        >

            <input
                v-if="name"
                type="hidden"
                :name="name"
                :value="model ?? ''"
            >


            <input
                ref="inputRef"
                data-my-ergonomic
                v-model="search"
                type="text"
                :placeholder="placeholder"
                :disabled="disabled"
                :readonly="readonly"
                autocomplete="off"
                :class="[
                    'min-w-0 flex-1 border-0 px-3 py-2 text-sm text-my-input-text placeholder:text-my-input-placeholder focus:ring-0',
                    flat
                        ? 'rounded-none bg-transparent disabled:bg-transparent'
                        : 'rounded-l-md bg-my-input-background disabled:bg-my-input-disabled disabled:text-my-text-disabled',
                ]"
                @focus="handleFocus"
                @input="handleInput"
                @keydown="handleKeydown"
                @blur="handleBlur"
            >


            <button
                v-if="props.clearable && hasModelValue && !disabled && !readonly"
                type="button"
                :class="[
                    'px-2 text-sm text-my-input-placeholder hover:text-my-text',
                    flat
                        ? 'border-0 bg-transparent hover:bg-transparent'
                        : 'border-l border-my-border hover:bg-my-surface-hover hover:text-my-text',
                ]"
                title="Cancella selezione"
                @mousedown.prevent
                @click="clear"
            >
                ×
            </button>


            <button
                type="button"
                :class="[
                    'px-2 text-xs text-my-muted',
                    flat
                        ? 'rounded-none border-0 bg-transparent hover:bg-transparent'
                        : 'rounded-r-md border-l border-my-border hover:bg-my-surface-hover hover:text-my-text',
                ]"
                :disabled="disabled || readonly"
                title="Apri elenco"
                @mousedown.prevent
                @click="toggle"
            >
                ▾
            </button>

        </div>


        <!-- ========================================================= -->
        <!-- DROPDOWN -->
        <!-- ========================================================= -->

        <div
            v-if="opened"
            class="absolute z-40 mt-1 max-h-72 w-full overflow-auto rounded-md border border-my-border bg-my-input-background shadow-lg"
        >

            <button
                v-for="(entry, index) in filteredItems"
                :key="String(getValue(entry.item))"
                type="button"
                class="block w-full border-b border-my-border px-3 py-2 text-left text-sm last:border-b-0"
                :class="[
                    index === highlightedIndex
                        ? 'bg-my-selection text-my-on-selection'
                        : 'bg-my-input-background text-my-input-text hover:bg-my-surface-hover hover:text-my-text',
                    String(getValue(entry.item)) === String(model)
                        ? 'font-semibold'
                        : '',
                ]"
                @mousedown.prevent
                @mouseenter="highlightedIndex = index"
                @click="selectEntry(entry)"
            >

                <slot
                    :item="entry.item"
                    :selected="String(getValue(entry.item)) === String(model)"
                    :highlighted="index === highlightedIndex"
                    :score="entry.score"
                >
                    <span class="block font-medium">
                        {{ getLabel(entry.item) }}
                    </span>
                </slot>

            </button>


            <!-- ===================================================== -->
            <!-- CREA NUOVO -->
            <!-- ===================================================== -->

            <button
                v-if="canCreateCandidate"
                type="button"
                class="block w-full border-t border-my-border px-3 py-2.5 text-left text-sm font-medium"
                :class="
                    highlightedIndex === filteredItems.length
                        ? 'bg-my-selection text-my-on-selection'
                        : 'bg-my-input-background text-my-link hover:bg-my-selection hover:text-my-on-selection'
                "
                @mousedown.prevent
                @mouseenter="highlightedIndex = filteredItems.length"
                @click="createValue"
            >

                <slot name="create" :value="createCandidate">
                    <span class="mr-1 font-bold">+</span>
                    {{ createLabelText }}
                </slot>

            </button>


            <!-- ===================================================== -->
            <!-- VUOTO -->
            <!-- ===================================================== -->

            <div
                v-if="filteredItems.length === 0 && !canCreateCandidate"
                class="px-3 py-3 text-sm text-my-muted"
            >
                <slot name="empty" :search="search">
                    Nessun risultato trovato.
                </slot>
            </div>


            <slot name="footer" />

        </div>


        <!-- ========================================================= -->
        <!-- SELECTED -->
        <!-- ========================================================= -->

        <div
            v-if="showSelectedInfo && hasModelValue"
            class="mt-1 text-xs text-my-muted"
        >

            <slot
                name="selected"
                :item="selectedItem"
                :value="model"
                :custom="isCustomValue"
            >

                <template v-if="selectedItem">
                    Selezionato:
                    <span class="font-semibold text-my-text">
                        {{ selectedLabel }}
                    </span>
                </template>

                <template v-else>
                    Nuovo valore:
                    <span class="font-semibold text-my-text">
                        {{ selectedLabel }}
                    </span>
                </template>

            </slot>

        </div>


        <p
            v-if="normalizedError"
            class="mt-1 text-xs text-my-danger"
        >
            {{ normalizedError }}
        </p>

    </div>

</template>
