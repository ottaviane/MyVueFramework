/*
 * File: resources/js/Alert/MyAlert.js
 * Versione componente: 1.1.0
 * Aggiornamento: 2026-12-04
 * Provenienza: Legacy/3/MyFramework/1.1.4/Alert/MyAlert.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: Risorsa di supporto MyAlert.
 * Dipendenze: ./MyAlertStore.js
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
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

let counter = 0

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
        setTimeout(() => {
            close(item.id)
        }, item.timeout)
    }

    return item.id
}

function close(id) {
    const index = MyAlertStore.items.findIndex(item => item.id === id)

    if (index !== -1) {
        MyAlertStore.items.splice(index, 1)
    }
}

function clear() {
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
