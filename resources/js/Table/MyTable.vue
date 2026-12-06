<!--
File: resources/js/Table/MyTable.vue
Versione componente: 1.3.0
Aggiornamento: 2026-12-04
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Table/MyTable.vue
Versione storica di riferimento: 1.2.0
Scopo: --------------------------------------------------------------------------
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

/*
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/Table/MyTable.vue
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.2.0
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Tabella generica MyFramework con:
|
| - colonne configurabili
| - ricerca globale
| - filtri per singola colonna
| - ordinamento
| - header fisso
| - colonne sticky
| - slot personalizzati
|--------------------------------------------------------------------------
*/


import {
    computed,
    ref,
    watch,
} from 'vue'


/*
|--------------------------------------------------------------------------
| Props
|--------------------------------------------------------------------------
*/


const rawProps = defineProps({

    rows: {
        type: Array,
        default: () => [],
    },

    columns: {
        type: Array,
        default: () => [],
    },

    /*
    |--------------------------------------------------------------------------
    | Ricerca globale
    |--------------------------------------------------------------------------
    */

    search: {
        type: String,
        default: '',
    },

    /*
    |--------------------------------------------------------------------------
    | Identificazione righe
    |--------------------------------------------------------------------------
    */

    rowKey: {
        type: [String, Function],
        default: 'id',
    },

    /*
    |--------------------------------------------------------------------------
    | Empty
    |--------------------------------------------------------------------------
    */

    emptyText: {
        type: String,
        default: 'Nessun dato disponibile.',
    },

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    */

    headerFixed: {
        type: Boolean,
        default: false,
    },

    maxHeight: {
        type: [String, Number],
        default: null,
    },

    /*
    |--------------------------------------------------------------------------
    | Override filtro globale
    |--------------------------------------------------------------------------
    */

    filterFn: {
        type: Function,
        default: null,
    },

    /*
    |--------------------------------------------------------------------------
    | Classi righe
    |--------------------------------------------------------------------------
    */

    rowClass: {
        type: Function,
        default: null,
    },

    /*
    |--------------------------------------------------------------------------
    | Editing Excel-like
    |--------------------------------------------------------------------------
    |
    | Modalità opt-in. Se false MyTable mantiene esattamente il comportamento
    | classico. Se true espone agli slot lo stato della cella attiva.
    |--------------------------------------------------------------------------
    */

    excelLike: {
        type: Boolean,
        default: false,
    },

})
const props = useMyConfigProps(rawProps, {"headerFixed":"components.table.header_fixed","excelLike":"components.table.excel_like"})


/*
|--------------------------------------------------------------------------
| Emits
|--------------------------------------------------------------------------
*/


const emit = defineEmits([
    'row-click',
    'row-dblclick',
    'filtered-count',
    'processed-rows',
])


/*
|--------------------------------------------------------------------------
| Models - Ordinamento
|--------------------------------------------------------------------------
*/


const sortKey = defineModel(
    'sortKey',
    {
        type: String,
        default: '',
    }
)


const sortDirection = defineModel(
    'sortDirection',
    {
        type: String,
        default: 'asc',
    }
)


/*
|--------------------------------------------------------------------------
| Models - Filtri colonne
|--------------------------------------------------------------------------
|
| Struttura:
|
| {
|     autista: 'rossi',
|     turno: 'A',
|     sede_servizio: 'Siracusa'
| }
|--------------------------------------------------------------------------
*/


const filters = defineModel(
    'filters',
    {
        type: Object,
        default: () => ({}),
    }
)


/*
|--------------------------------------------------------------------------
| Editing Excel-like
|--------------------------------------------------------------------------
*/

const activeCell = ref(null)


function cellId(row, column, index) {
    return `${String(getRowKey(row, index))}::${String(column?.key ?? '')}`
}


function isCellActive(row, column, index) {
    if (!props.excelLike || !activeCell.value) return false

    return activeCell.value === cellId(row, column, index)
}


function activateCell(row, column, index) {
    if (!props.excelLike) return

    activeCell.value = cellId(row, column, index)
}


function deactivateCell() {
    activeCell.value = null
}


watch(
    () => props.excelLike,
    enabled => {
        if (!enabled) deactivateCell()
    }
)


/*
|--------------------------------------------------------------------------
| Normalizzazione
|--------------------------------------------------------------------------
*/


function normalize(value)
{
    return String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLocaleLowerCase('it')
}


/*
|--------------------------------------------------------------------------
| Lettura field
|--------------------------------------------------------------------------
*/


function getFieldValue(
    row,
    field
) {
    if (!field) {
        return undefined
    }


    return String(field)
        .split('.')
        .reduce(
            (value, key) =>
                value?.[key],
            row
        )
}


/*
|--------------------------------------------------------------------------
| Valore cella
|--------------------------------------------------------------------------
*/


function getValue(
    row,
    column
) {
    if (
        typeof column.value === 'function'
    ) {
        return column.value(row)
    }


    return getFieldValue(
        row,
        column.field ?? column.key
    )
}


/*
|--------------------------------------------------------------------------
| Valore filtro
|--------------------------------------------------------------------------
*/


function getFilterValue(
    row,
    column
) {
    if (
        typeof column.filterValue === 'function'
    ) {
        return column.filterValue(row)
    }


    return getValue(
        row,
        column
    )
}


/*
|--------------------------------------------------------------------------
| Valore ordinamento
|--------------------------------------------------------------------------
*/


function getSortValue(
    row,
    column
) {
    if (
        typeof column.sortValue === 'function'
    ) {
        return column.sortValue(row)
    }


    return getValue(
        row,
        column
    )
}


/*
|--------------------------------------------------------------------------
| Verifica filtro colonna
|--------------------------------------------------------------------------
*/


function matchColumnFilter(
    row,
    column,
    filter
) {
    /*
    |--------------------------------------------------------------------------
    | Filtro personalizzato
    |--------------------------------------------------------------------------
    */

    if (
        typeof column.filterFn === 'function'
    ) {
        return column.filterFn(
            row,
            filter,
            getFilterValue(
                row,
                column
            )
        )
    }


    const value =
        getFilterValue(
            row,
            column
        )


    const search =
        normalize(filter)


    /*
    |--------------------------------------------------------------------------
    | Array
    |--------------------------------------------------------------------------
    */

    if (Array.isArray(value)) {

        return value.some(
            item =>
                normalize(item)
                    .includes(search)
        )
    }


    /*
    |--------------------------------------------------------------------------
    | Exact
    |--------------------------------------------------------------------------
    */

    if (
        column.filterType === 'exact'
    ) {
        return normalize(value) === search
    }


    /*
    |--------------------------------------------------------------------------
    | Starts with
    |--------------------------------------------------------------------------
    */

    if (
        column.filterType === 'startsWith'
    ) {
        return normalize(value)
            .startsWith(search)
    }


    /*
    |--------------------------------------------------------------------------
    | Contains - default
    |--------------------------------------------------------------------------
    */

    return normalize(value)
        .includes(search)
}


/*
|--------------------------------------------------------------------------
| Filtro globale
|--------------------------------------------------------------------------
*/


function matchesGlobalSearch(
    row
) {
    const search =
        normalize(
            props.search
        )


    if (!search) {
        return true
    }


    /*
    |--------------------------------------------------------------------------
    | Funzione custom
    |--------------------------------------------------------------------------
    */

    if (
        typeof props.filterFn === 'function'
    ) {
        return props.filterFn(
            row,
            search
        )
    }


    /*
    |--------------------------------------------------------------------------
    | Colonne ricercabili
    |--------------------------------------------------------------------------
    */

    const searchableColumns =
        props.columns.filter(
            column =>
                column.searchable !== false
        )


    return searchableColumns.some(
        column => {

            const value =
                getFilterValue(
                    row,
                    column
                )


            if (Array.isArray(value)) {

                return value.some(
                    item =>
                        normalize(item)
                            .includes(search)
                )
            }


            return normalize(value)
                .includes(search)
        }
    )
}


/*
|--------------------------------------------------------------------------
| Filtro per colonne
|--------------------------------------------------------------------------
*/


function matchesColumnFilters(
    row
) {
    return props.columns.every(
        column => {

            if (
                column.filterable !== true
            ) {
                return true
            }


            const filter =
                filters.value?.[
                    column.key
                ]


            if (
                filter === undefined ||
                filter === null ||
                String(filter).trim() === ''
            ) {
                return true
            }


            return matchColumnFilter(
                row,
                column,
                filter
            )
        }
    )
}


/*
|--------------------------------------------------------------------------
| Righe filtrate
|--------------------------------------------------------------------------
*/


const filteredRows = computed(() => {

    return props.rows.filter(
        row => {

            /*
            |--------------------------------------------------------------------------
            | Ricerca globale
            |--------------------------------------------------------------------------
            */

            if (
                !matchesGlobalSearch(row)
            ) {
                return false
            }


            /*
            |--------------------------------------------------------------------------
            | Filtri colonne
            |--------------------------------------------------------------------------
            */

            if (
                !matchesColumnFilters(row)
            ) {
                return false
            }


            return true
        }
    )

})


/*
|--------------------------------------------------------------------------
| Collator
|--------------------------------------------------------------------------
*/


const collator =
    new Intl.Collator(
        'it',
        {
            numeric: true,
            sensitivity: 'base',
        }
    )


/*
|--------------------------------------------------------------------------
| Righe ordinate
|--------------------------------------------------------------------------
*/


const processedRows = computed(() => {

    const rows =
        [...filteredRows.value]


    if (!sortKey.value) {
        return rows
    }


    const column =
        props.columns.find(
            item =>
                item.key === sortKey.value
        )


    if (
        !column ||
        column.sortable !== true
    ) {
        return rows
    }


    const direction =
        sortDirection.value === 'desc'
            ? -1
            : 1


    return rows.sort((a, b) => {

        const valueA =
            getSortValue(
                a,
                column
            )

        const valueB =
            getSortValue(
                b,
                column
            )


        /*
        |--------------------------------------------------------------------------
        | Null
        |--------------------------------------------------------------------------
        */

        if (
            valueA == null &&
            valueB == null
        ) {
            return 0
        }


        if (valueA == null) {
            return 1
        }


        if (valueB == null) {
            return -1
        }


        /*
        |--------------------------------------------------------------------------
        | Numeri
        |--------------------------------------------------------------------------
        */

        if (
            typeof valueA === 'number' &&
            typeof valueB === 'number'
        ) {
            return (
                valueA - valueB
            ) * direction
        }


        /*
        |--------------------------------------------------------------------------
        | Date
        |--------------------------------------------------------------------------
        */

        if (
            column.sortType === 'date'
        ) {
            return (
                new Date(valueA).getTime() -
                new Date(valueB).getTime()
            ) * direction
        }


        /*
        |--------------------------------------------------------------------------
        | Stringhe
        |--------------------------------------------------------------------------
        */

        return collator.compare(
            String(valueA),
            String(valueB)
        ) * direction
    })

})


/*
|--------------------------------------------------------------------------
| Notifica righe elaborate
|--------------------------------------------------------------------------
*/


watch(
    processedRows,
    rows => {

        emit(
            'filtered-count',
            rows.length
        )


        emit(
            'processed-rows',
            [...rows]
        )
    },
    {
        immediate: true,
        flush: 'post',
    }
)


/*
|--------------------------------------------------------------------------
| Ordinamento
|--------------------------------------------------------------------------
*/


function toggleSort(column)
{
    if (
        column.sortable !== true
    ) {
        return
    }


    /*
    |--------------------------------------------------------------------------
    | Nuova colonna
    |--------------------------------------------------------------------------
    */

    if (
        sortKey.value !== column.key
    ) {
        sortKey.value =
            column.key

        sortDirection.value =
            'asc'

        return
    }


    /*
    |--------------------------------------------------------------------------
    | Inversione
    |--------------------------------------------------------------------------
    */

    sortDirection.value =
        sortDirection.value === 'asc'
            ? 'desc'
            : 'asc'
}


/*
|--------------------------------------------------------------------------
| Reset filtro singolo
|--------------------------------------------------------------------------
*/


function clearColumnFilter(
    column
) {
    updateColumnFilter(
        column,
        ''
    )
}

/*
|--------------------------------------------------------------------------
| Aggiornamento filtro colonna
|--------------------------------------------------------------------------
*/


function updateColumnFilter(
    column,
    value
) {
    filters.value = {
        ...filters.value,
        [column.key]: value,
    }
}

/*
|--------------------------------------------------------------------------
| Row key
|--------------------------------------------------------------------------
*/


function getRowKey(
    row,
    index
) {
    if (
        typeof props.rowKey === 'function'
    ) {
        return props.rowKey(
            row,
            index
        )
    }


    return row?.[
        props.rowKey
    ] ?? index
}


/*
|--------------------------------------------------------------------------
| Allineamento
|--------------------------------------------------------------------------
*/


function alignClass(column)
{
    switch (column.align) {

        case 'center':

            return 'text-center'


        case 'right':

            return 'text-right'


        default:

            return 'text-left'
    }
}


/*
|--------------------------------------------------------------------------
| Stile contenitore
|--------------------------------------------------------------------------
*/


const containerStyle = computed(() => {

    if (!props.maxHeight) {
        return {}
    }


    return {

        maxHeight:
            typeof props.maxHeight ===
                'number'

                ? `${props.maxHeight}px`

                : props.maxHeight,

    }
})


/*
|--------------------------------------------------------------------------
| Stile colonna
|--------------------------------------------------------------------------
*/


function columnStyle(
    column,
    header = false
) {
    const style = {}


    /*
    |--------------------------------------------------------------------------
    | Dimensioni
    |--------------------------------------------------------------------------
    */

    if (column.width) {

        style.width =
            `${column.width}px`
    }


    if (column.minWidth) {

        style.minWidth =
            `${column.minWidth}px`
    }


    /*
    |--------------------------------------------------------------------------
    | Sticky left
    |--------------------------------------------------------------------------
    */

    if (
        column.stickyLeft !== undefined &&
        column.stickyLeft !== null
    ) {

        style.position =
            'sticky'

        style.left =
            `${column.stickyLeft}px`

        style.zIndex =
            header
                ? 40
                : 10


        if (column.stickyDivider === true) {
            style.boxShadow =
                '4px 0 8px -6px rgba(15, 23, 42, 0.45)'
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Header fisso
    |--------------------------------------------------------------------------
    */

    if (
        header &&
        props.headerFixed
    ) {

        style.position =
            'sticky'

        style.top =
            '0px'


        if (
            column.stickyLeft === undefined ||
            column.stickyLeft === null
        ) {
            style.zIndex = 20
        }
    }


    return style
}
</script>


<template>

    <div
        class="
            relative
            min-h-0
            flex-1
            overflow-auto
            overscroll-contain
        "
        :style="containerStyle"
    >

        <table
            class="
                min-w-full
                border-separate
                border-spacing-0
                bg-white
                text-sm
            "
        >

            <!-- ===================================================== -->
            <!-- HEADER -->
            <!-- ===================================================== -->

            <thead>

                <tr>

                    <th
                        v-for="column in columns"
                        :key="column.key"

                        :style="
                            columnStyle(
                                column,
                                true
                            )
                        "

                        :class="[
                            'border-b border-r border-gray-300 bg-gray-100 px-3 py-2',
                            alignClass(column),
                            column.headerClass,
                        ]"
                    >

                        <div
                            class="
                                flex
                                min-w-0
                                flex-col
                                gap-2
                            "
                        >

                            <!-- ===================================== -->
                            <!-- LABEL -->
                            <!-- ===================================== -->

                            <button
                                v-if="
                                    column.sortable === true
                                "
                                type="button"

                                class="
                                    flex
                                    w-full
                                    items-center
                                    gap-1
                                    font-semibold
                                    text-gray-700
                                "

                                :class="{
                                    'justify-center':
                                        column.align === 'center',

                                    'justify-end':
                                        column.align === 'right',
                                }"

                                @click="
                                    toggleSort(column)
                                "
                            >

                                <slot
                                    :name="
                                        column.headerSlot
                                            ? `header-${column.headerSlot}`
                                            : `header-${column.key}`
                                    "
                                    :column="column"
                                >
                                    {{ column.label }}
                                </slot>


                                <span
                                    v-if="
                                        sortKey ===
                                        column.key
                                    "
                                    class="
                                        shrink-0
                                        text-[10px]
                                    "
                                >
                                    {{
                                        sortDirection ===
                                            'asc'
                                            ? '▲'
                                            : '▼'
                                    }}
                                </span>

                            </button>


                            <template v-else>

                                <slot
                                    :name="
                                        column.headerSlot
                                            ? `header-${column.headerSlot}`
                                            : `header-${column.key}`
                                    "
                                    :column="column"
                                >

                                    <span
                                        class="
                                            font-semibold
                                            text-gray-700
                                        "
                                    >
                                        {{ column.label }}
                                    </span>

                                </slot>

                            </template>


                            <!-- ===================================== -->
                            <!-- FILTRO COLONNA -->
                            <!-- ===================================== -->

                            <div
                                v-if="
                                    column.filterable === true
                                "
                                class="
                                    relative
                                    w-full
                                "
                                @click.stop
                            >

                                <input
                                    :value="
                                        filters?.[
                                            column.key
                                        ] ?? ''
                                    "

                                    type="search"

                                    :placeholder="
                                        column.filterPlaceholder
                                            ?? 'Filtra...'
                                    "

                                    class="
                                        block
                                        w-full
                                        min-w-0
                                        rounded
                                        border
                                        border-gray-300
                                        bg-white
                                        px-2
                                        py-1
                                        text-xs
                                        font-normal
                                        text-gray-800
                                        outline-none
                                        placeholder:text-gray-400

                                        focus:border-blue-500
                                        focus:ring-1
                                        focus:ring-blue-200
                                    "

                                    @input="
                                        updateColumnFilter(
                                            column,
                                            $event.target.value
                                        )
                                    "

                                    @click.stop
                                    @keydown.stop
                                >

                            </div>

                        </div>

                    </th>

                </tr>

            </thead>


            <!-- ===================================================== -->
            <!-- BODY -->
            <!-- ===================================================== -->

            <tbody>

                <tr
                    v-for="(row, index) in processedRows"
                    :key="getRowKey(row, index)"
                    :class="[
                        'group',
                        rowClass ? rowClass(row, index) : null,
                    ]"
                    @click="emit('row-click', row)"
                    @dblclick="emit('row-dblclick', row)"
                >

                    <td
                        v-for="column in columns"
                        :key="column.key"

                        :style="
                            columnStyle(
                                column,
                                false
                            )
                        "

                        :class="[
                            'border-b border-r border-gray-200 bg-white px-3 py-2.5 align-middle group-hover:bg-gray-50',
                            alignClass(column),
                            column.cellClass,
                        ]"
                    >

                        <slot
                            :name="
                                column.slot
                                    ? `cell-${column.slot}`
                                    : `cell-${column.key}`
                            "

                            :row="row"
                            :column="column"

                            :value="
                                getValue(
                                    row,
                                    column
                                )
                            "

                            :active="
                                isCellActive(
                                    row,
                                    column,
                                    index
                                )
                            "

                            :activate="
                                () => activateCell(
                                    row,
                                    column,
                                    index
                                )
                            "

                            :deactivate="deactivateCell"
                        >
                            {{
                                getValue(
                                    row,
                                    column
                                )
                            }}
                        </slot>

                    </td>

                </tr>


                <!-- ================================================= -->
                <!-- APPEND ROW -->
                <!-- ================================================= -->

                <slot
                    name="append-row"
                    :columns="columns"
                    :rows="processedRows"
                />



                <!-- ================================================= -->
                <!-- EMPTY -->
                <!-- ================================================= -->

                <tr
                    v-if="
                        processedRows.length === 0
                    "
                >

                    <td
                        :colspan="
                            Math.max(
                                columns.length,
                                1
                            )
                        "

                        class="
                            px-6
                            py-12
                            text-center
                            text-sm
                            text-gray-500
                        "
                    >
                        {{ emptyText }}
                    </td>

                </tr>

            </tbody>

        </table>

    </div>

</template>
