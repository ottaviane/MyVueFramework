/*
 * File: resources/js/Modal/MyModal.js
 * Versione componente: 1.2.0
 * Aggiornamento: 2026-12-04
 * Provenienza: Legacy/3/MyFramework/1.1.4/Modal/MyModal.js
 * Versione storica di riferimento: 1.1.0
 * Scopo: API globale per la gestione delle modali MyFramework.
 * Dipendenze: ./MyModalStore.js
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/*
|--------------------------------------------------------------------------
| File: resources/js/Modal/MyModal.js
|--------------------------------------------------------------------------
| Versione storica: 1.1.0
|--------------------------------------------------------------------------
| Scopo:
|   API globale per la gestione delle modali MyFramework.
|
| Uso:
|
|   import { useMyModal } from '@MyVueFramework/Modal/useMyModal'
|
|   const modal = useMyModal()
|
|   const ok = await modal.confirm({
|       title: 'Eliminazione record',
|       message: 'Vuoi eliminare definitivamente questo record?',
|       confirmText: 'Elimina',
|       cancelText: 'Annulla',
|       type: 'error',
|   })
|
|   if (!ok) return
|
|   await modal.info({
|       title: 'Informazione',
|       message: 'Operazione completata.'
|   })
|
|   const yes = await modal.yesNo('Vuoi procedere?')
|--------------------------------------------------------------------------
*/

import MyConfig from '../Config/MyConfig.js'
import { MyModalStore } from './MyModalStore.js'

let counter = 0

function open(payload = {}) {
    return new Promise((resolve) => {
        const item = {
            id: ++counter,

            type: payload.type ?? 'default',
            title: payload.title ?? '',
            message: payload.message ?? '',
            links: Array.isArray(payload.links) ? payload.links : [],

            confirmText: payload.confirmText ?? MyConfig.resolve('modal.confirm_text', { fallback: 'Conferma' }),
            cancelText: payload.cancelText ?? MyConfig.resolve('modal.cancel_text', { fallback: 'Annulla' }),

            showCancel: payload.showCancel ?? false,
            showConfirm: payload.showConfirm ?? true,

            closable: payload.closable ?? MyConfig.resolve('modal.closable', { fallback: true }),
            persistent: payload.persistent ?? MyConfig.resolve('modal.persistent', { fallback: false }),

            resolve,
        }

        MyModalStore.items.push(item)
    })
}

function close(id, result = false) {
    const index = MyModalStore.items.findIndex(item => item.id === id)

    if (index === -1) return

    const item = MyModalStore.items[index]

    item.resolve(result)
    MyModalStore.items.splice(index, 1)
}

function clear() {
    MyModalStore.items.forEach(item => item.resolve(false))
    MyModalStore.items.splice(0)
}

const MyModal = {
    open,
    close,
    clear,

    show(payload = {}) {
        return open({
            ...payload,
            type: payload.type ?? 'default',
            showCancel: false,
            showConfirm: true,
            confirmText: payload.confirmText ?? payload.closeText ?? 'OK',
        })
    },

    info(payload = {}) {
        return open({
            ...payload,
            type: 'info',
            title: payload.title ?? 'Informazione',
            message: payload.message ?? '',
            showCancel: false,
            showConfirm: true,
            confirmText: payload.confirmText ?? 'OK',
        })
    },

    good(payload = {}) {
        return open({
            ...payload,
            type: 'good',
            title: payload.title ?? 'Operazione completata',
            message: payload.message ?? '',
            showCancel: false,
            showConfirm: true,
            confirmText: payload.confirmText ?? 'OK',
        })
    },

    warning(payload = {}) {
        return open({
            ...payload,
            type: 'warning',
            title: payload.title ?? 'Attenzione',
            message: payload.message ?? '',
            showCancel: false,
            showConfirm: true,
            confirmText: payload.confirmText ?? 'OK',
        })
    },

    error(payload = {}) {
        return open({
            ...payload,
            type: 'error',
            title: payload.title ?? 'Errore',
            message: payload.message ?? '',
            showCancel: false,
            showConfirm: true,
            confirmText: payload.confirmText ?? 'OK',
        })
    },

    confirm(payload = {}) {
        return open({
            ...payload,
            type: payload.type ?? 'warning',
            title: payload.title ?? 'Conferma operazione',
            message: payload.message ?? '',
            showCancel: true,
            showConfirm: true,
            confirmText: payload.confirmText ?? MyConfig.resolve('modal.confirm_text', { fallback: 'Conferma' }),
            cancelText: payload.cancelText ?? MyConfig.resolve('modal.cancel_text', { fallback: 'Annulla' }),
            persistent: payload.persistent ?? MyConfig.resolve('modal.persistent', { fallback: false }),
        })
    },

    yesNo(message, title = 'Conferma') {
        return this.confirm({
            title,
            message,
        })
    },
}

export default MyModal
