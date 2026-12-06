/*
 * File: resources/js/Log/MyLog.js
 * Versione componente: 1.1.0
 * Aggiornamento: 2026-12-02
 * Provenienza: Legacy/3/MyFramework/1.1.4/Log/MyLog.js
 * Versione storica di riferimento: 1.1.0
 * Scopo: Logger frontend globale con soglia configurabile.
 * Dipendenze: nessuna dipendenza di modulo esterna.
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/*
|--------------------------------------------------------------------------
| File: resources/js/Log/MyLog.js
|--------------------------------------------------------------------------
| Versione storica: 1.1.0
|--------------------------------------------------------------------------
| Scopo:
|   Logger frontend globale con soglia configurabile.
|--------------------------------------------------------------------------
*/

const levels = {
    debug: 10,
    message: 20,
    info: 20,
    notice: 25,
    warning: 30,
    error: 40,
    critical: 50,
    alert: 55,
    emergency: 60,
    off: Number.POSITIVE_INFINITY,
}

let configuredLevel = 'off'

function normalizeLevel(level) {
    const normalized = String(level ?? '').trim().toLowerCase()

    return Object.hasOwn(levels, normalized)
        ? normalized
        : 'off'
}

function enabled(level) {
    return levels[level] >= levels[configuredLevel]
}

const MyLog = {
    configure(level = 'off') {
        configuredLevel = normalizeLevel(level)

        return this
    },

    level() {
        return configuredLevel
    },

    isEnabled(level) {
        const normalized = normalizeLevel(level)

        return normalized !== 'off' && enabled(normalized)
    },

    debug(...args) {
        if (enabled('debug')) console.debug(...args)
    },

    message(...args) {
        if (enabled('message')) console.log(...args)
    },

    info(...args) {
        if (enabled('info')) console.info(...args)
    },

    notice(...args) {
        if (enabled('notice')) console.info(...args)
    },

    warning(...args) {
        if (enabled('warning')) console.warn(...args)
    },

    error(...args) {
        if (enabled('error')) console.error(...args)
    },

    critical(...args) {
        if (enabled('critical')) console.error(...args)
    },

    alert(...args) {
        if (enabled('alert')) console.error(...args)
    },

    emergency(...args) {
        if (enabled('emergency')) console.error(...args)
    },
}

export default MyLog
