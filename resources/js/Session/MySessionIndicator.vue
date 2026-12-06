<!--
File: resources/js/Session/MySessionIndicator.vue
Versione componente: 1.2.1
Aggiornamento: 2026-12-04
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Session/MySessionIndicator.vue
Versione storica di riferimento: 1.0.0
Scopo: Indicatore visuale del tempo residuo della sessione.
Dipendenze: vue, ./useMySession.js
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
-->
<!--
|--------------------------------------------------------------------------
| MySessionIndicator.vue
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
| Data: 2026-06-02
| Scopo:
|   Indicatore visuale del tempo residuo della sessione.
|--------------------------------------------------------------------------
-->

<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

import { computed, defineProps } from 'vue'
import { useMySession, hasMySessionOwner, bindMySessionConfig } from './useMySession.js'

const rawProps = defineProps({
    interval: {
        type: Number,
        default: 30000,
    },

    warningBelow: {
        type: Number,
        default: 300,
    },

    statusUrl: {
        type: String,
        default: '/my-session/status',
    },

    logoutUrl: {
        type: String,
        default: '/logout',
    },
})
const props = useMyConfigProps(rawProps, {"interval":"session.poll_interval_ms","warningBelow":"session.warning_below_seconds"})

const owned = hasMySessionOwner()
const {
    state,
    formattedExpiresIn,
    logout,
} = useMySession({
    observeOnly: owned,
    interval: props.interval,
    warningBelow: props.warningBelow,
    statusUrl: props.statusUrl,
    logoutUrl: props.logoutUrl,
})

if (!owned) bindMySessionConfig(() => ({ interval: props.interval, warningBelow: props.warningBelow }))

const statusClass = computed(() => {
    if (state.expired) {
        return 'bg-my-danger-surface text-my-on-danger-surface border-my-danger'
    }

    if (state.expiresIn !== null && state.expiresIn <= props.warningBelow) {
        return 'bg-my-warning-surface text-my-on-warning-surface border-my-warning'
    }

    return 'bg-my-success-surface text-my-on-success-surface border-my-success'
})

const label = computed(() => {
    if (state.loading && !state.initialized) {
        return 'Sessione: ...'
    }

    if (state.expired) {
        return 'Sessione scaduta'
    }

    return `Sessione: ${formattedExpiresIn.value}`
})
</script>

<template>
    <div
        class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold shadow-sm"
        :class="statusClass"
    >
        <span>{{ label }}</span>

        <button
            v-if="state.expired"
            type="button"
            class="underline"
            @click="logout"
        >
            Esci
        </button>
    </div>
</template>