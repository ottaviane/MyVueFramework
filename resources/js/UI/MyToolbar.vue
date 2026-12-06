<!--
File: resources/js/UI/MyToolbar.vue
Versione componente: 1.1.1
Aggiornamento: 2026-12-05
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/UI/MyToolbar.vue
Versione storica di riferimento: 1.0.0
Scopo: Toolbar standard del framework.
Dipendenze: Vue, ../Config/useMyConfig.js.
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
API, esempi e limiti: BASIC_COMPONENTS_API.md (sezione MyToolbar).
-->
<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

/**
 * File:
 * resources/js/UI/MyToolbar.vue
 *
 * Versione storica:
 * 1.0.0
 *
 * Data:
 * 2026-07-29
 *
 * Scopo:
 * Toolbar standard del framework.
 */

const rawProps = defineProps({

    wrap: {
        type: Boolean,
        default: true,
    },

})
const props = useMyConfigProps(rawProps, {"wrap":"components.toolbar.wrap"})
</script>

<template>

    <div
        class="flex items-center gap-4 border border-my-border rounded-xl bg-my-surface text-my-text px-4 py-3"
        :class="{
            'flex-wrap': props.wrap,
        }"
    >

        <div
            v-if="$slots.left"
            class="flex items-center gap-2"
        >
            <slot name="left" />
        </div>

        <div
            v-if="$slots.center"
            class="flex-1 flex items-center gap-2"
        >
            <slot name="center" />
        </div>

        <div
            v-if="$slots.right"
            class="flex items-center gap-2 ml-auto"
        >
            <slot name="right" />
        </div>

    </div>

</template>