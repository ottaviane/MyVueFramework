/*
 * File: resources/js/Alert/MyAlert.js
 * Versione componente: 1.1.1
 * Aggiornamento: 2026-12-07
 * Provenienza: Legacy/3/MyFramework/1.1.4/Alert/MyAlert.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: Risorsa di supporto MyAlert.
 * Dipendenze: ./MyAlertStore.js
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 * Consolidamento 1.1.1: close/clear cancellano timer; HMR conserva ID e scadenze residue.
 */
/*
|--------------------------------------------------------------------------
| File: resources/js/Alert/MyAlert.js
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
|--------------------------------------------------------------------------
*/

import MyConfig from '../Config/MyConfig.js'
import { MyAlertStore } from './MyAlertStore.js'

let counter = import.meta.hot?.data.alertCounter ?? 0
const timers = new Map()
const deadlines = new Map()

function normalize(payload, type = 'alert') {
    if (typeof payload === 'string') {
        return {
            type,
            title: '',
            message: payload,
        }
    }

    return {
        type: payload.type ?? type,
        title: payload.title ?? '',
        message: payload.message ?? '',
        timeout: payload.timeout ?? MyConfig.resolve('notifications.timeout_ms', { fallback: 4000 }),
        closable: payload.closable ?? MyConfig.resolve('notifications.closable', { fallback: true }),
    }
}

function show(payload = {}) {
    const item = {
        id: ++counter,
        timeout: MyConfig.resolve('notifications.timeout_ms', { fallback: 4000 }),
        closable: MyConfig.resolve('notifications.closable', { fallback: true }),
        ...normalize(payload),
    }

    MyAlertStore.items.push(item)

    if (item.timeout && item.timeout > 0) {
        deadlines.set(item.id, Date.now() + Number(item.timeout))
        timers.set(item.id, setTimeout(() => {
            close(item.id)
        }, item.timeout))
    }

    return item.id
}

function close(id) {
    clearTimeout(timers.get(id))
    timers.delete(id)
    deadlines.delete(id)
    const index = MyAlertStore.items.findIndex(item => item.id === id)

    if (index !== -1) {
        MyAlertStore.items.splice(index, 1)
    }
}

function clear() {
    for (const timer of timers.values()) clearTimeout(timer)
    timers.clear()
    deadlines.clear()
    MyAlertStore.items.splice(0)
}

export default {
    show,
    close,
    clear,

    alert(payload) {
        return show(normalize(payload, 'alert'))
    },

    good(payload) {
        return show(normalize(payload, 'good'))
    },

    error(payload) {
        return show(normalize(payload, 'error'))
    },

    info(payload) {
        return show(normalize(payload, 'info'))
    },

    warning(payload) {
        return show(normalize(payload, 'warning'))
    },
}

for (const [id, deadline] of import.meta.hot?.data.alertDeadlines ?? []) {
    deadlines.set(id, deadline)
    timers.set(id, setTimeout(() => close(id), Math.max(0, deadline - Date.now())))
}
if (import.meta.hot) import.meta.hot.dispose(data => {
    data.alertCounter = counter
    data.alertDeadlines = [...deadlines]
    for (const timer of timers.values()) clearTimeout(timer)
    timers.clear()
})
