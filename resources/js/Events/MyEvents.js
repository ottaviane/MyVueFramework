/*
 * File: resources/js/Events/MyEvents.js
 * Versione componente: 1.0.1 — Aggiornamento: 2026-12-03
 * Scopo: Bus globale originale; once si disiscrive prima del callback, anche con eccezioni o emit rientranti.
 * API e singleton invariati. Nessun listener di altre applicazioni rimosso dalla demo.
 */
/*
|--------------------------------------------------------------------------
| MyEvents.js
|--------------------------------------------------------------------------
| Versione: 1.0.0
| Data: 2026-06-02
| Scopo:
|   Bus eventi globale per MyVueFramework.
|
| API:
|   MyEvents.on(eventName, callback)
|   MyEvents.once(eventName, callback)
|   MyEvents.off(eventName, callback)
|   MyEvents.emit(eventName, payload)
|   MyEvents.clear(eventName)
|   MyEvents.clearAll()
|   MyEvents.has(eventName)
|   MyEvents.count(eventName)
|   MyEvents.setDebug(true|false)
|
| Esempio:
|   import MyEvents from './MyEvents'
|
|   function handler(payload) {
|     console.log(payload)
|   }
|
|   MyEvents.on('toast:show', handler)
|
|   MyEvents.emit('toast:show', {
|     type: 'success',
|     message: 'Operazione completata'
|   })
|
|   MyEvents.off('toast:show', handler)
|
|--------------------------------------------------------------------------
*/

class MyEventsBus {
    constructor() {
        this.events = new Map()
        this.debug = false
    }

    on(eventName, callback) {
        this.#validate(eventName, callback)

        if (!this.events.has(eventName)) {
            this.events.set(eventName, new Set())
        }

        this.events.get(eventName).add(callback)

        this.#log('on', eventName)

        return () => this.off(eventName, callback)
    }

    once(eventName, callback) {
        this.#validate(eventName, callback)

        const wrapper = (payload) => {
            this.off(eventName, wrapper)
            callback(payload)
        }

        return this.on(eventName, wrapper)
    }

    off(eventName, callback) {
        this.#validate(eventName, callback)

        if (!this.events.has(eventName)) {
            return false
        }

        const removed = this.events.get(eventName).delete(callback)

        if (this.events.get(eventName).size === 0) {
            this.events.delete(eventName)
        }

        this.#log('off', eventName)

        return removed
    }

    emit(eventName, payload = null) {
        if (typeof eventName !== 'string' || eventName.trim() === '') {
            throw new Error('[MyEvents] eventName deve essere una stringa non vuota.')
        }

        if (!this.events.has(eventName)) {
            this.#log('emit:no-listeners', eventName, payload)
            return false
        }

        const listeners = Array.from(this.events.get(eventName))

        listeners.forEach((callback) => {
            try {
                callback(payload)
            } catch (error) {
                console.error(`[MyEvents] Errore nel listener di "${eventName}"`, error)
            }
        })

        this.#log('emit', eventName, payload)

        return true
    }

    clear(eventName) {
        if (typeof eventName !== 'string' || eventName.trim() === '') {
            throw new Error('[MyEvents] eventName deve essere una stringa non vuota.')
        }

        const existed = this.events.delete(eventName)

        this.#log('clear', eventName)

        return existed
    }

    clearAll() {
        this.events.clear()
        this.#log('clearAll')
        return true
    }

    has(eventName) {
        return this.events.has(eventName)
    }

    count(eventName) {
        return this.events.has(eventName)
            ? this.events.get(eventName).size
            : 0
    }

    setDebug(value = true) {
        this.debug = Boolean(value)
    }

    #validate(eventName, callback) {
        if (typeof eventName !== 'string' || eventName.trim() === '') {
            throw new Error('[MyEvents] eventName deve essere una stringa non vuota.')
        }

        if (typeof callback !== 'function') {
            throw new Error('[MyEvents] callback deve essere una funzione.')
        }
    }

    #log(action, eventName = null, payload = null) {
        if (!this.debug) return

        console.log('[MyEvents]', {
            action,
            eventName,
            payload,
            listeners: eventName ? this.count(eventName) : null
        })
    }
}

const MyEvents = new MyEventsBus()

export default MyEvents