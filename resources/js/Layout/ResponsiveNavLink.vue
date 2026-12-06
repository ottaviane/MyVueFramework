<!--
File: resources/js/Layout/ResponsiveNavLink.vue
Versione componente: 0.3.0
Aggiornamento: 2026-12-05
Provenienza: Legacy/3/MyFramework/1.1.4/Layout/ResponsiveNavLink.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Link Inertia mobile con stato attivo e badge.
Dipendenze: vue, @inertiajs/vue3
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
API: LAYOUT_COMPONENTS_API.md#responsivenavlink.
-->
<script setup>
import { computed } from 'vue'
import { surfaceForeground } from '../Theme/surfaceForeground.js'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
    as: { type: String, default: 'a' },
    href: {
        type: String,
        default: null,
    },

    active: {
        type: Boolean,
        default: false,
    },

    badge: {
        type: Number,
        default: 0,
    },

    badgeColor: {
        type: String,
        default: 'bg-my-danger',
    },
})

const classes = computed(() =>
    props.active
        ? 'block w-full border-l-4 border-my-primary bg-my-navigation-active py-2 pe-4 ps-3 text-start text-base font-medium text-my-text transition duration-150 ease-in-out focus:border-my-primary focus:bg-my-navigation-active focus:text-my-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-my-focus'
        : 'block w-full border-l-4 border-transparent py-2 pe-4 ps-3 text-start text-base font-medium text-current transition duration-150 ease-in-out hover:border-my-border-strong hover:bg-my-navigation-hover hover:text-my-text focus:border-my-border-strong focus:bg-my-navigation-hover focus:text-my-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-my-focus',
)

const normalizedBadge = computed(() => {
    const value = Number(props.badge)

    return Number.isFinite(value) && value > 0
        ? value
        : 0
})
</script>

<template>
    <component
        :is="as === 'button' ? 'button' : Link"
        :type="as === 'button' ? 'button' : undefined"
        :href="as === 'button' ? undefined : href"
        :aria-current="active ? 'page' : undefined"
        :class="classes"
    >
        <span class="flex w-full items-center justify-between gap-3">
            <span>
                <slot />
            </span>

            <span
                v-if="normalizedBadge > 0"
                class="flex min-h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1 text-[10px] font-bold leading-none"
                :class="[badgeColor, surfaceForeground(badgeColor)]"
            >
                {{ normalizedBadge }}
            </span>
        </span>
    </component>
</template>