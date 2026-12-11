<!--
File: resources/js/UI/MyPanel.vue
Versione componente: 1.2.2
Aggiornamento: 2026-12-07
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/UI/MyPanel.vue
Versione storica di riferimento: 1.0.0
Scopo: Pannello standard del framework.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
API, esempi e limiti: BASIC_COMPONENTS_API.md (sezione MyPanel).
-->
<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

/**
 * File:
 * resources/js/UI/MyPanel.vue
 *
 * Versione storica:
 * 1.0.0
 *
 * Data:
 * 2026-07-29
 *
 * Scopo:
 * Pannello standard del framework.
 */

import { computed } from 'vue'

const rawProps = defineProps({

    title: {
        type: String,
        default: '',
    },

    subtitle: {
        type: String,
        default: '',
    },

    padding: {
        type: String,
        default: 'md',
        validator(value) {
            return [
                'none',
                'sm',
                'md',
                'lg',
            ].includes(value)
        },
    },

})
const props = useMyConfigProps(rawProps, {"padding":"components.panel.padding"})

const bodyClass = computed(() => ({

    'p-0': props.padding === 'none',

    'p-3': props.padding === 'sm',

    'p-5': props.padding === 'md',

    'p-6': props.padding === 'lg',

}))
</script>

<template>

    <div data-myvue-root
        class="flex flex-col h-full rounded-xl border border-my-border bg-my-surface text-my-text overflow-hidden"
    >

        <header
            v-if="title || subtitle || $slots.header"
            class="border-b px-5 py-4"
        >

            <slot name="header">

                <div class="font-semibold text-lg">

                    {{ title }}

                </div>

                <div
                    v-if="subtitle"
                    class="text-sm text-my-muted mt-1"
                >
                    {{ subtitle }}
                </div>

            </slot>

        </header>

        <div
            class="flex-1 overflow-auto"
            :class="bodyClass"
        >

            <slot />

        </div>

        <footer
            v-if="$slots.footer"
            class="border-t px-5 py-4"
        >

            <slot name="footer" />

        </footer>

    </div>

</template>