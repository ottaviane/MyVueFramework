<!--
File: resources/js/Session/MySessionProvider.vue
Versione componente: 1.1.0
Aggiornamento: 2026-12-04
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Session/MySessionProvider.vue
Versione storica di riferimento: 1.0.0
Scopo: Provider globale per MySession.
Dipendenze: vue, ./MySession.js
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| MySessionProvider.vue
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
| Data: 2026-06-02
| Scopo:
|   Provider globale per MySession.
|   Avvia una sola istanza del polling sessione e gestisce gli eventi
|   principali di warning, scadenza e logout.
|--------------------------------------------------------------------------
-->

<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

import { onMounted, onBeforeUnmount , defineProps} from 'vue'
import MySession from './MySession.js'
import { provideMySessionOwner, bindMySessionConfig } from './useMySession.js'

const rawProps = defineProps({
    statusUrl: {
        type: String,
        default: '/api/user-activity',
    },

    logoutUrl: {
        type: String,
        default: '/logout',
    },

    interval: {
        type: Number,
        default: 30000,
    },

    warningBelow: {
        type: Number,
        default: 300,
    },

    autoStart: {
        type: Boolean,
        default: true,
    },

    stopOnUnmount: {
        type: Boolean,
        default: false,
    },

    redirectOnExpired: {
        type: Boolean,
        default: false,
    },

    expiredRedirectUrl: {
        type: String,
        default: '/',
    },
})
provideMySessionOwner()
const props = useMyConfigProps(rawProps, {"interval":"session.poll_interval_ms","warningBelow":"session.warning_below_seconds"})
bindMySessionConfig(() => ({ interval: props.interval, warningBelow: props.warningBelow }))

const emit = defineEmits([
    'updated',
    'warning',
    'expired',
    'beforeLogout',
])

let unsubscribe = null

function handleUpdated(state) {
    emit('updated', state)
}

function handleWarning(event) {
    emit('warning', event.detail)
}

function handleExpired(event) {
    emit('expired', event.detail)

    if (props.redirectOnExpired) {
        window.location.href = props.expiredRedirectUrl
    }
}

function handleBeforeLogout(event) {
    emit('beforeLogout', event.detail)
}

onMounted(() => {
    MySession.configure({
        statusUrl: props.statusUrl,
        logoutUrl: props.logoutUrl,
        interval: props.interval,
        warningBelow: props.warningBelow,
        autoStart: props.autoStart,
    })

    unsubscribe = MySession.subscribe(handleUpdated)

    window.addEventListener('my-session:warning', handleWarning)
    window.addEventListener('my-session:expired', handleExpired)
    window.addEventListener('my-session:before-logout', handleBeforeLogout)

    if (props.autoStart) {
        MySession.start()
    }
})

onBeforeUnmount(() => {
    if (unsubscribe) {
        unsubscribe()
        unsubscribe = null
    }

    window.removeEventListener('my-session:warning', handleWarning)
    window.removeEventListener('my-session:expired', handleExpired)
    window.removeEventListener('my-session:before-logout', handleBeforeLogout)

    if (props.stopOnUnmount) {
        MySession.stop()
    }
})
</script>

<template>
    <slot />
</template>