/*
 * File: resources/js/Session/useMySession.js
 * Versione componente: 1.1.1
 * Aggiornamento: 2026-12-07
 * Provenienza: Legacy/3/MyFramework/1.1.4/Session/useMySession.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: Composable Vue per usare MySession nei componenti.
 * Dipendenze: vue, ./MySession.js
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 * Consolidamento 1.1.1: cleanup della sottoscrizione globale al ricambio HMR.
 */
/*
|--------------------------------------------------------------------------
| useMySession.js
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
| Data: 2026-06-02
| Scopo:
|   Composable Vue per usare MySession nei componenti.
|--------------------------------------------------------------------------
*/

import { computed, onMounted, onUnmounted, reactive, provide, inject, watch } from 'vue'
import MySession from './MySession.js'

const ownerKey = Symbol('myvue.session.owner')
export const provideMySessionOwner = () => provide(ownerKey, true)
export const hasMySessionOwner = () => inject(ownerKey, false)
export function bindMySessionConfig(resolve) {
    watch(resolve, next => {
        const changed = next.interval !== undefined && next.interval !== MySession.config.interval
        MySession.configure(next)
        if (changed && MySession.isRunning()) MySession.start()
    })
}

const state = reactive({
    initialized: false,
    loading: false,
    authenticated: true,
    expired: false,
    expiresIn: null,
    lifetime: null,
    userId: null,
    lastUpdate: null,
    error: null,
})

let unsubscribe = null

function sync(nextState) {
    Object.assign(state, nextState)
}

export function useMySession(options = {}) {
    const { observeOnly = false, ...configuration } = options
    if (!observeOnly) MySession.configure(configuration)

    if (!unsubscribe) {
        unsubscribe = MySession.subscribe(sync)
    }

    const expiresIn = computed(() => state.expiresIn)
    const lifetime = computed(() => state.lifetime)
    const isAuthenticated = computed(() => state.authenticated)
    const isExpired = computed(() => state.expired)

    const formattedExpiresIn = computed(() => {
        if (state.expiresIn === null) return '--:--'

        const total = Math.max(0, Number(state.expiresIn))
        const hours = Math.floor(total / 3600)
        const minutes = Math.floor((total % 3600) / 60)
        const seconds = total % 60

        if (hours > 0) {
            return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`
        }

        return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`
    })

    onMounted(() => {
        if (!observeOnly && options.autoStart !== false) {
            MySession.start()
        }
    })

    onUnmounted(() => {
        // Non fermiamo automaticamente il polling:
        // MySession è pensato come singleton globale.
    })

    return {
        state,

        expiresIn,
        lifetime,
        isAuthenticated,
        isExpired,
        formattedExpiresIn,

        start: () => MySession.start(),
        stop: () => MySession.stop(),
        refresh: () => MySession.refresh(),
        logout: () => MySession.logout(),
        configure: options => MySession.configure(options),
    }
}
if (import.meta.hot) import.meta.hot.dispose(() => { unsubscribe?.(); unsubscribe = null })
