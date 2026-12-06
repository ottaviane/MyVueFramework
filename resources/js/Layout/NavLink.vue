<!--
File: resources/js/Layout/NavLink.vue
Versione componente: 0.2.2
Aggiornamento: 2026-12-05
Provenienza: Legacy/3/MyFramework/1.1.4/Layout/NavLink.vue
Versione storica di riferimento: assente (inizializzazione a 0.1.0)
Scopo: Link Inertia desktop con stato attivo e badge.
Dipendenze: vue, @inertiajs/vue3
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
API: LAYOUT_COMPONENTS_API.md#navlink.
-->
<script setup>
import { computed } from 'vue'
import { surfaceForeground } from '../Theme/surfaceForeground.js'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
    href: {
        type: String,
        required: true,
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
    ? 'relative inline-flex h-full items-center border-b-2 border-my-primary px-1 text-sm font-medium leading-5 text-current transition duration-150 ease-in-out focus:border-my-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-my-focus'
    : 'relative inline-flex h-full items-center border-b-2 border-transparent px-1 text-sm font-medium leading-5 text-current transition duration-150 ease-in-out hover:border-my-border-strong hover:text-current focus:border-my-border-strong focus:text-current focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-my-focus',
)

const normalizedBadge = computed(() => {
    const value = Number(props.badge)

    return Number.isFinite(value) && value > 0
        ? value
        : 0
})
</script>

<template>
    <Link
        :href="href"
        :aria-current="active ? 'page' : undefined"
        :class="classes"
    >
        <span class="inline-flex items-center gap-2">
            <span>
                <slot />
            </span>

            <span
                v-if="normalizedBadge > 0"
                class="flex min-h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1 text-[10px] font-bold leading-none shadow"
                :class="[badgeColor, surfaceForeground(badgeColor)]"
            >
                {{ normalizedBadge }}
            </span>
        </span>
    </Link>
</template>