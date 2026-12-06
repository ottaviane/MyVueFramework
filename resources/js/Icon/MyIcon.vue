<!--
File: resources/js/Icon/MyIcon.vue
Versione componente: 1.0.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Icon/MyIcon.vue
Versione storica di riferimento: 1.0.0
Scopo: Componente icona SVG interno al MyVueFramework.
Dipendenze: nessuna dipendenza di modulo esterna.
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File: resources/js/Icon/MyIcon.vue
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
|--------------------------------------------------------------------------
| Scopo:
| Componente icona SVG interno al MyVueFramework.
|
| Uso:
|
| <MyIcon name="plus" />
| <MyIcon name="trash" class="h-4 w-4" />
| <MyIcon name="search" size="20" />
|--------------------------------------------------------------------------
-->

<script setup>
defineProps({
    name: {
        type: String,
        required: true,
    },

    size: {
        type: [String, Number],
        default: 16,
    },

    strokeWidth: {
        type: [String, Number],
        default: 2,
    },
})
</script>

<template>
    <svg
        :width="size"
        :height="size"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        :stroke-width="strokeWidth"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <!-- PLUS -->
        <template v-if="name === 'plus'">
            <path d="M12 5v14" />
            <path d="M5 12h14" />
        </template>

        <!-- TRASH -->
        <template v-else-if="name === 'trash'">
            <path d="M3 6h18" />
            <path d="M8 6V4h8v2" />
            <path d="M19 6l-1 14H6L5 6" />
            <path d="M10 11v6" />
            <path d="M14 11v6" />
        </template>

        <!-- SEARCH -->
        <template v-else-if="name === 'search'">
            <circle cx="11" cy="11" r="7" />
            <path d="M20 20l-4.5-4.5" />
        </template>

        <!-- RESET / REFRESH -->
        <template v-else-if="name === 'refresh'">
            <path d="M20 11a8 8 0 1 0-2.3 5.7" />
            <path d="M20 4v7h-7" />
        </template>

        <!-- FILTER -->
        <template v-else-if="name === 'filter'">
            <path d="M4 6h16" />
            <path d="M7 12h10" />
            <path d="M10 18h4" />
        </template>

        <!-- SAVE -->
        <template v-else-if="name === 'save'">
            <path d="M5 3h12l2 2v16H5z" />
            <path d="M9 3v6h6V3" />
            <path d="M8 21v-7h8v7" />
        </template>

        <!-- FILE -->
        <template v-else-if="name === 'file'">
            <path d="M6 2h9l5 5v15H6z" />
            <path d="M14 2v6h6" />
        </template>

        <!-- PDF -->
        <template v-else-if="name === 'pdf'">
            <path d="M6 2h9l5 5v15H6z" />
            <path d="M14 2v6h6" />
            <path d="M8 16h1.5a1.5 1.5 0 0 0 0-3H8v5" />
            <path d="M13 13v5h1a2 2 0 0 0 0-5z" />
            <path d="M17 18v-5h3" />
            <path d="M17 15h2" />
        </template>

        <!-- CHECK -->
        <template v-else-if="name === 'check'">
            <path d="M20 6L9 17l-5-5" />
        </template>

        <!-- WARNING -->
        <template v-else-if="name === 'warning'">
            <path d="M12 3l10 18H2z" />
            <path d="M12 9v5" />
            <path d="M12 18h.01" />
        </template>

        <!-- FALLBACK -->
        <template v-else>
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v4" />
            <path d="M12 16h.01" />
        </template>
    </svg>
</template>
