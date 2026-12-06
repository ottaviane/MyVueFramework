/*
 * File: resources/js/Events/useMyEvents.js
 * Versione componente: 1.0.0
 * Aggiornamento: 2026-12-02
 * Provenienza: Legacy/3/MyFramework/1.1.4/Events/useMyEvents.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: Composable Vue per usare MyEvents dentro i componenti.
 * Dipendenze: vue, ./MyEvents.js
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/*
|--------------------------------------------------------------------------
| useMyEvents.js
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
| Data: 2026-06-02
| Scopo:
|   Composable Vue per usare MyEvents dentro i componenti.
|--------------------------------------------------------------------------
*/

import { onBeforeUnmount } from 'vue'
import MyEvents from './MyEvents.js'

export function useMyEvents() {
    const subscriptions = []

    function on(eventName, callback) {
        const unsubscribe = MyEvents.on(eventName, callback)
        subscriptions.push(unsubscribe)
        return unsubscribe
    }

    function once(eventName, callback) {
        const unsubscribe = MyEvents.once(eventName, callback)
        subscriptions.push(unsubscribe)
        return unsubscribe
    }

    function off(eventName, callback) {
        return MyEvents.off(eventName, callback)
    }

    function emit(eventName, payload = null) {
        return MyEvents.emit(eventName, payload)
    }

    function clear(eventName) {
        return MyEvents.clear(eventName)
    }

    function clearAll() {
        return MyEvents.clearAll()
    }

    onBeforeUnmount(() => {
        subscriptions.forEach((unsubscribe) => unsubscribe())
        subscriptions.length = 0
    })

    return {
        on,
        once,
        off,
        emit,
        clear,
        clearAll,
        has: MyEvents.has.bind(MyEvents),
        count: MyEvents.count.bind(MyEvents),
        setDebug: MyEvents.setDebug.bind(MyEvents)
    }
}