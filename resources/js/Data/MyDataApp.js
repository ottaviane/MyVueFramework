/*
 * File: resources/js/Data/MyDataApp.js
 * Versione componente: 1.3.1
 * Aggiornamento: 2026-12-07
 * Provenienza: Legacy/3/MyFramework/1.1.4/Data/MyDataApp.js
 * Versione storica di riferimento: 1.1.0
 * Scopo: Gestione centralizzata dati browser reattivi configurabile dall'app utilizzatrice.
 * Dipendenze: vue
 * Adattamento: Consolidamento: configurazioni annidate e dot notation, mantenendo le configurazioni vuote ammesse dalle implementazioni precedenti.
 * Consolidamento 1.2.0: ref riallineati al contesto, remove persistente e hook con filtro opzionale di chiavi.
 * MyConfig: getContext() readonly permette di verificare il namespace senza duplicare la logica di storage.
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 * Consolidamento 1.3.1: watcher posseduti dal singleton, reset singolo e HMR senza perdita dei ref.
 */
/**
 * File: resources/js/Data/MyDataApp.js
 * Versione storica: 1.0.1
 * Data: 2026-06-02
 * Scopo: Gestione centralizzata dati browser reattivi configurabile dall'app utilizzatrice.
 */
/**
 * ============================================================================
 * MyDataApp
 * ============================================================================
 *
 * Scopo
 * -----
 * MyDataApp è il gestore centralizzato dei dati applicativi lato browser.
 *
 * Consente di utilizzare variabili reattive Vue senza preoccuparsi di:
 *
 * - localStorage
 * - sessionStorage
 * - persistenza dati
 * - separazione utenti
 * - reset login/logout
 * - generazione chiavi
 *
 *
 * ============================================================================
 * INIZIALIZZAZIONE
 * ============================================================================
 *
 * Registrare le configurazioni all'avvio; init può aggiornare il contesto HOST app/utente.
 *
 * Esempio:
 *
 * MyDataApp.init({
 *
 *     appName: 'RegistroFormazione',
 *
 *     userKey: page.props.auth.user.email,
 *
 *     items: {
 *
 *         visualizzazione: {
 *             default: 'calendari',
 *             scope: 'user',
 *             lifetime: 'permanent',
 *             storage: 'local'
 *         },
 *
 *         data_selezionata: {
 *             default: null,
 *             scope: 'user',
 *             lifetime: 'login',
 *             storage: 'local',
 *             resetOnLogin: true,
 *             resetOnLogout: true
 *         }
 *     }
 * })
 *
 *
 * ============================================================================
 * UTILIZZO
 * ============================================================================
 *
 * const visualizzazione =
 *     MyDataApp.use('visualizzazione')
 *
 * visualizzazione.value = 'giorno'
 *
 *
 * Oppure:
 *
 * MyDataApp.set(
 *     'visualizzazione',
 *     'giorno'
 * )
 *
 * const vista =
 *     MyDataApp.get('visualizzazione')
 *
 *
 * ============================================================================
 * CONFIGURAZIONE VARIABILI
 * ============================================================================
 *
 * Ogni variabile può definire:
 *
 * {
 *     default: 'calendari',   //questo è il valore di default se non è presente nello storage
 *     scope: 'user' | 'app' | 'global' | 'manual',
 *     lifetime: 'permanent' | 'login' | 'volatile',
 *     storage: 'local' | 'session' | 'memory',
 *     resetOnLogin: false,
 *     resetOnLogout: false,
 *     manualKey: null  //qualora scope sia 'manual', questa è la chiave completa da utilizzare nello storage
 * }
 *
 *
 * ============================================================================
 * SCOPE
 * ============================================================================
 *
 * scope: 'user'
 *
 * Variabile associata all'utente loggato.
 *
 * Chiave generata:
 *
 * appName:userKey:key
 *
 * Esempio:
 *
 * RegistroFormazione:giovanni@email.it:visualizzazione
 *
 *
 * --------------------------------------------------------------------------
 *
 * scope: 'app'
 *
 * Variabile condivisa tra tutti gli utenti della stessa applicazione.
 *
 * Chiave generata:
 *
 * appName:key
 *
 *
 * --------------------------------------------------------------------------
 *
 * scope: 'global'
 *
 * Variabile globale assoluta.
 *
 * Chiave generata:
 *
 * key
 *
 *
 * --------------------------------------------------------------------------
 *
 * scope: 'manual'
 *
 * Chiave completamente personalizzata.
 *
 * Esempio:
 *
 * {
 *     scope: 'manual',
 *     manualKey: 'mia-chiave-speciale'
 * }
 *
 *
 * ============================================================================
 * LIFETIME
 * ============================================================================
 *
 * lifetime: 'login'
 *
 * Dati validi solo per la sessione di login.
 *
 * Tipicamente:
 *
 * - filtri temporanei
 * - data selezionata
 * - pagina corrente
 *
 *
 * --------------------------------------------------------------------------
 *
 * lifetime: 'permanent'
 *
 * Dati persistenti anche dopo logout/login.
 *
 * Tipicamente:
 *
 * - preferenze utente
 * - tema
 * - sedi selezionate
 * - visualizzazione
 *
 *
 * --------------------------------------------------------------------------
 *
 * lifetime: 'volatile'
 *
 * Solo memoria RAM.
 *
 * Nessun salvataggio sul browser.
 *
 * Al refresh viene perso.
 *
 *
 * ============================================================================
 * STORAGE
 * ============================================================================
 *
 * storage: 'local'
 *
 * Utilizza localStorage.
 *
 *
 * --------------------------------------------------------------------------
 *
 * storage: 'session'
 *
 * Utilizza sessionStorage.
 *
 *
 * --------------------------------------------------------------------------
 *
 * storage: 'memory'
 *
 * Utilizza esclusivamente memoria RAM.
 *
 *
 * ============================================================================
 * LOGIN / LOGOUT
 * ============================================================================
 *
 * Al login:
 *
 * MyDataApp.resetOnLogin()
 *
 *
 * Al logout:
 *
 * MyDataApp.resetOnLogout()
 *
 *
 * Gli hook espliciti resettano le variabili se:
 *
 * resetOnLogin: true
 *
 * oppure
 *
 * resetOnLogout: true
 *
 * oppure
 *
 * lifetime: 'login'
 *
 *
 * ============================================================================
 * API DISPONIBILI
 * ============================================================================
 *
 * MyDataApp.init(config)
 *
 * MyDataApp.use(key)
 *
 * MyDataApp.get(key)
 *
 * MyDataApp.set(key, value)
 *
 * MyDataApp.reset(key)
 *
 * MyDataApp.remove(key)
 *
 * MyDataApp.resetOnLogin()
 *
 * MyDataApp.resetOnLogout()
 *
 * MyDataApp.clearUser()
 *
 *
 * MyDataApp.key(key)
 *
 * ============================================================================
 */

/**
 * File: resources/js/Data/MyDataApp.js
 * Versione storica: 1.1.0
 * Data: 2026-08-15
 * Scopo:
 * Gestione centralizzata dati browser reattivi configurabile dall'app.
 *
 * Supporta:
 * - localStorage
 * - sessionStorage
 * - memory
 * - scope user/app/global/manual
 * - reset login/logout
 * - configurazioni annidate tramite dot notation
 *
 * Esempio:
 *
 * MyDataApp.use(
 *     'capiturno_gestione_autisti.turno_selezionato'
 * )
 */

import { effectScope, ref, watch } from 'vue'


const DEBUG = false
const NS = '[MyDataApp]'


function debug(...args) {
    if (DEBUG) console.debug(NS, ...args)
}


function warn(...args) {
    console.warn(NS, ...args)
}


function error(...args) {
    console.error(NS, ...args)
}


/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const restored = import.meta.hot?.data.preferences
const state = restored?.state ?? new Map()
const persistenceScope = effectScope(true)
let suppressPersistence = false


let config = restored?.config ?? {
    appName: 'MyApp',
    userKey: 'guest',
    items: {},
}

const context = restored?.context ?? ref(Object.freeze({ initialized: false, appName: 'MyApp', userKey: 'guest' }))


/*
|--------------------------------------------------------------------------
| Item config keys
|--------------------------------------------------------------------------
|
| Servono per distinguere:
|
| gruppo:
|
| capiturno_gestione_autisti: {
|     turno_selezionato: {...},
|     sort_field: {...}
| }
|
| da una configurazione vera e propria:
|
| turno_selezionato: {
|     default: '',
|     scope: 'user',
|     ...
| }
|--------------------------------------------------------------------------
*/

const ITEM_CONFIG_KEYS = [
    'default',
    'scope',
    'lifetime',
    'storage',
    'resetOnLogin',
    'resetOnLogout',
    'manualKey',
]


/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function isObject(value) {
    return (
        value !== null &&
        typeof value === 'object' &&
        !Array.isArray(value)
    )
}


function isItemConfig(value) {

    if (!isObject(value)) return false

    return Object.keys(value).length === 0 || ITEM_CONFIG_KEYS.some(
        key => Object.prototype.hasOwnProperty.call(value, key)
    )
}


function cloneDefault(value) {

    const resolvedValue =
        typeof value === 'function'
            ? value()
            : value

    if (
        resolvedValue === null ||
        resolvedValue === undefined
    ) {
        return resolvedValue
    }

    return typeof structuredClone === 'function'
        ? structuredClone(resolvedValue)
        : JSON.parse(JSON.stringify(resolvedValue))
}


/*
|--------------------------------------------------------------------------
| Risoluzione configurazione
|--------------------------------------------------------------------------
*/

function resolveConfigNode(key) {

    /*
    |--------------------------------------------------------------------------
    | Compatibilità chiavi top-level
    |--------------------------------------------------------------------------
    */

    if (
        Object.prototype.hasOwnProperty.call(
            config.items,
            key
        )
    ) {
        return config.items[key]
    }


    /*
    |--------------------------------------------------------------------------
    | Dot notation
    |--------------------------------------------------------------------------
    */

    const parts = String(key)
        .split('.')
        .filter(Boolean)

    let current = config.items

    for (const part of parts) {

        if (
            !isObject(current) ||
            !Object.prototype.hasOwnProperty.call(
                current,
                part
            )
        ) {
            return undefined
        }

        current = current[part]
    }

    return current
}


/*
|--------------------------------------------------------------------------
| Lista delle configurazioni reali
|--------------------------------------------------------------------------
|
| Esempio:
|
| capiturno_gestione_autisti.turno_selezionato
| capiturno_gestione_autisti.sort_field
| capiturno_gestione_autisti.sort_order
|--------------------------------------------------------------------------
*/

function getConfiguredKeys(
    node = config.items,
    prefix = ''
) {

    const result = []

    if (!isObject(node)) return result

    Object.entries(node).forEach(([name, value]) => {

        const key = prefix
            ? `${prefix}.${name}`
            : name

        if (isItemConfig(value)) {
            result.push(key)
            return
        }

        if (isObject(value)) {
            result.push(
                ...getConfiguredKeys(
                    value,
                    key
                )
            )
        }
    })

    return result
}


/*
|--------------------------------------------------------------------------
| Item config
|--------------------------------------------------------------------------
*/

function getItemConfig(key) {

    debug('getItemConfig()', { key })

    const item = resolveConfigNode(key)

    if (!item || !isItemConfig(item)) {

        error(
            'Variabile non configurata',
            { key }
        )

        throw new Error(
            `[MyDataApp] Variabile non configurata: ${key}`
        )
    }

    return {
        key,
        default: null,
        scope: 'user',
        lifetime: 'permanent',
        storage: 'local',
        resetOnLogin: false,
        resetOnLogout: false,
        manualKey: null,
        ...item,
    }
}


/*
|--------------------------------------------------------------------------
| Storage key
|--------------------------------------------------------------------------
*/

function buildStorageKey(key) {

    const item = getItemConfig(key)

    if (item.scope === 'manual') {

        if (!item.manualKey) {
            throw new Error(
                `[MyDataApp] manualKey mancante per: ${key}`
            )
        }

        return item.manualKey
    }


    if (item.scope === 'global') {
        return key
    }


    if (item.scope === 'app') {
        return `${config.appName}:${key}`
    }


    return `${config.appName}:${config.userKey}:${key}`
}


/*
|--------------------------------------------------------------------------
| Storage driver
|--------------------------------------------------------------------------
*/

function getStorageDriver(storage) {

    if (storage === 'session') {
        return sessionStorage
    }

    if (storage === 'memory') {
        return null
    }

    if (storage === 'local') {
        return localStorage
    }

    throw new Error(
        `[MyDataApp] Storage non supportato: ${storage}`
    )
}


/*
|--------------------------------------------------------------------------
| Read
|--------------------------------------------------------------------------
*/

function readFromStorage(key) {

    const item = getItemConfig(key)

    if (
        item.storage === 'memory' ||
        item.lifetime === 'volatile'
    ) {
        return cloneDefault(item.default)
    }

    const driver = getStorageDriver(item.storage)
    const storageKey = buildStorageKey(key)
    const raw = driver.getItem(storageKey)

    if (
        raw === null ||
        raw === undefined
    ) {
        return cloneDefault(item.default)
    }

    try {
        return JSON.parse(raw)

    } catch (e) {

        warn(
            'Valore storage non valido, uso default',
            {
                key,
                storageKey,
            }
        )

        return cloneDefault(item.default)
    }
}


/*
|--------------------------------------------------------------------------
| Write
|--------------------------------------------------------------------------
*/

function writeToStorage(key, value) {

    const item = getItemConfig(key)

    if (
        item.storage === 'memory' ||
        item.lifetime === 'volatile'
    ) {
        return
    }

    const driver = getStorageDriver(item.storage)
    const storageKey = buildStorageKey(key)

    driver.setItem(
        storageKey,
        JSON.stringify(value)
    )
}


/*
|--------------------------------------------------------------------------
| Remove storage
|--------------------------------------------------------------------------
*/

function removeFromStorage(key) {

    const item = getItemConfig(key)

    if (
        item.storage === 'memory' ||
        item.lifetime === 'volatile'
    ) {
        return
    }

    const driver = getStorageDriver(item.storage)

    driver.removeItem(
        buildStorageKey(key)
    )
}


/*
|--------------------------------------------------------------------------
| Ref
|--------------------------------------------------------------------------
*/

function ensureRef(key) {

    if (state.has(key)) {
        return state.get(key)
    }

    const value = ref(
        readFromStorage(key)
    )

    trackPreference(key, value)

    state.set(key, value)
    return value
}

function trackPreference(key, value) {
    persistenceScope.run(() => watch(
        value,
        newValue => {
            if (!suppressPersistence) writeToStorage(key, newValue)
        },
        {
            deep: true,
            flush: 'sync', // Nessuna scrittura accodata oltre cambio identità/remove.
        }
    ))

}


/*
|--------------------------------------------------------------------------
| Public API
|--------------------------------------------------------------------------
*/

// Il filtro opzionale permette hook limitati a un modulo, mantenendo il default storico globale.
function selectKeys(keys) {
    const configured = getConfiguredKeys()
    if (keys === null || keys === undefined) return configured
    if (!Array.isArray(keys) || keys.some(key => typeof key !== 'string' || !configured.includes(key))) {
        throw new Error('[MyDataApp] Filtro di chiavi non configurate o non valido.')
    }
    return [...new Set(keys)]
}

export const MyDataApp = {

    // Snapshot readonly del namespace HOST; non espone schema o valori delle variabili.
    getContext() { return context.value },

    /*
    |--------------------------------------------------------------------------
    | Init
    |--------------------------------------------------------------------------
    */

    init(customConfig = {}) {
        const signature = key => {
            const item = getItemConfig(key)
            return JSON.stringify([buildStorageKey(key), item.storage, item.lifetime])
        }
        const previous = config
        const signatures = new Map(Array.from(state.keys(), key => [key, signature(key)]))
        config = {
            appName: customConfig.appName || config.appName || 'MyApp',
            userKey: customConfig.userKey || config.userKey || 'guest',
            items: { ...(config.items || {}), ...(customConfig.items || {}) },
        }
        const replacements = []
        try {
            for (const [key, value] of state) {
                if (signatures.get(key) !== signature(key)) replacements.push([value, readFromStorage(key)])
            }
        } catch (failure) { config = previous; throw failure }
        suppressPersistence = true
        try {
            for (const [target, value] of replacements) target.value = value
        } finally { suppressPersistence = false }
        const nextContext = { initialized: context.value.initialized || Object.hasOwn(customConfig, 'appName') || Object.hasOwn(customConfig, 'userKey'), appName: config.appName, userKey: config.userKey }
        if (context.value.initialized !== nextContext.initialized || context.value.appName !== nextContext.appName || context.value.userKey !== nextContext.userKey) context.value = Object.freeze(nextContext)
    },


    /*
    |--------------------------------------------------------------------------
    | Use
    |--------------------------------------------------------------------------
    */

    use(key) {
        return ensureRef(key)
    },


    /*
    |--------------------------------------------------------------------------
    | Get
    |--------------------------------------------------------------------------
    */

    get(key) {
        return ensureRef(key).value
    },


    /*
    |--------------------------------------------------------------------------
    | Set
    |--------------------------------------------------------------------------
    */

    set(key, value) {
        ensureRef(key).value = value
    },


    /*
    |--------------------------------------------------------------------------
    | Reset
    |--------------------------------------------------------------------------
    */

    reset(key) {

        const item = getItemConfig(key)
        const target = ensureRef(key)

        suppressPersistence = true
        try { target.value = cloneDefault(item.default) }
        finally { suppressPersistence = false }

        /*
        |--------------------------------------------------------------------------
        | Scrittura immediata
        |--------------------------------------------------------------------------
        |
        | Il watcher è soppresso durante il reset: una sola scrittura sincrona,
        | anche quando il ref contiene già il valore predefinito.
        |--------------------------------------------------------------------------
        */

        writeToStorage(
            key,
            target.value
        )
    },


    /*
    |--------------------------------------------------------------------------
    | Remove
    |--------------------------------------------------------------------------
    */

    remove(key) {
        // Aggiorna il ref condiviso, poi rimuove la chiave: il watcher sincrono non la ricrea dopo.
        suppressPersistence = true
        try { if (state.has(key)) state.get(key).value = cloneDefault(getItemConfig(key).default) }
        finally { suppressPersistence = false }
        removeFromStorage(key)
    },


    /*
    |--------------------------------------------------------------------------
    | Reset login
    |--------------------------------------------------------------------------
    */

    resetOnLogin(keys = null) {

        selectKeys(keys).forEach(key => {

            const item =
                getItemConfig(key)

            if (
                item.resetOnLogin === true
            ) {
                this.reset(key)
            }
        })
    },


    /*
    |--------------------------------------------------------------------------
    | Reset logout
    |--------------------------------------------------------------------------
    */

    resetOnLogout(keys = null) {

        selectKeys(keys).forEach(key => {

            const item =
                getItemConfig(key)

            if (
                item.resetOnLogout === true ||
                item.lifetime === 'login'
            ) {
                this.reset(key)
            }
        })
    },


    /*
    |--------------------------------------------------------------------------
    | Clear user
    |--------------------------------------------------------------------------
    */

    clearUser(keys = null) {

        selectKeys(keys).forEach(key => {

            const item =
                getItemConfig(key)

            if (item.scope === 'user') {
                this.remove(key)
            }
        })
    },


    /*
    |--------------------------------------------------------------------------
    | Storage key
    |--------------------------------------------------------------------------
    */

    key(key) {
        return buildStorageKey(key)
    },


    /*
    |--------------------------------------------------------------------------
    | Configured keys
    |--------------------------------------------------------------------------
    |
    | Utile anche per debug.
    |--------------------------------------------------------------------------
    */

    keys() {
        return getConfiguredKeys()
    },
}

// Un watcher per ref condiviso, indipendente dal primo consumer. HMR conserva refs e namespace.
for (const [key, value] of state) trackPreference(key, value)
if (import.meta.hot) import.meta.hot.dispose(data => {
    persistenceScope.stop()
    data.preferences = { state, config, context }
})
