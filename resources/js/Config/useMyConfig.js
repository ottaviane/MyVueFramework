/*
 * File: resources/js/Config/useMyConfig.js
 * Versione componente: 0.2.0 — Aggiornamento: 2026-12-07
 * Composable condiviso e adapter props: distingue presenza, null, alias camel/kebab e default Vue.
 * Preferenze MyDataApp solo allowlist, schema additivo e contesto app/utente gestito dall'HOST.
 */
import { computed, getCurrentInstance, onBeforeUpdate, onScopeDispose, shallowRef } from 'vue'
import MyConfig, { validConfigValue } from './MyConfig.js'
import { MyDataApp } from '../Data/MyDataApp.js'

const prefix = 'myconfig.preferences.'
let registered = false
function preference(key) {
    const context = MyDataApp.getContext()
    if (!context.initialized || !context.userKey || context.userKey === 'guest') throw new Error('Inizializzare il contesto utente HOST di MyDataApp.')
    if (!registered) {
        const items = Object.fromEntries(MyConfig.definitions.filter(d => d.user_overridable).map(d => [prefix + d.key, {
            default: { present: false }, scope: 'user', lifetime: 'permanent', storage: 'local', resetOnLogout: false,
        }]))
        MyDataApp.init({ items }); registered = true
    }
    return MyDataApp.use(prefix + key)
}
function readPreference(key) {
    const record = preference(key).value
    return record?.present === true ? record.value : undefined
}
MyConfig.configure({ preferenceResolver: readPreference })

export function useMyConfig() {
    const releases = new Map()
    onScopeDispose(() => releases.forEach(stops => [...stops].forEach(stop => stop())))
    return {
        state: MyConfig.state,
        value: key => computed(() => MyConfig.resolve(key)),
        provenance: key => computed(() => MyConfig.explain(key)),
        setPreference(key, value) {
            if (MyConfig.state.sources[key] === 'host-locked' || !MyConfig.state.personalEnabled || !MyConfig.definitions.find(d => d.key === key)?.user_overridable || !validConfigValue(key, value)) throw new Error('Preferenza MyConfig non consentita.')
            preference(key).value = { present: true, value }
        },
        resetPreference(key) {
            if (!MyConfig.state.personalEnabled || !MyConfig.definitions.find(d => d.key === key)?.user_overridable) throw new Error('Preferenza MyConfig non consentita.')
            preference(key); MyDataApp.remove(prefix + key)
        },
        resolve: MyConfig.resolve.bind(MyConfig),
        setTemporary(key, value) {
            const release = MyConfig.setTemporary(key, value)
            if (!releases.has(key)) releases.set(key, new Set())
            const stop = () => { release(); releases.get(key)?.delete(stop); if (!releases.get(key)?.size) releases.delete(key) }
            releases.get(key).add(stop); return stop
        },
        clearTemporary(key) { [...(releases.get(key) ?? [])].forEach(stop => stop()) },
    }
}
// Metadati della medesima risoluzione: nessuna seconda precedenza ergonomica.
const propOrigins = new WeakMap()
export function hasMyConfigPropOverride(props, name) {
    return propOrigins.get(props)?.(name)?.source !== 'package'
}
export function useMyConfigProps(raw, bindings) {
    const instance = getCurrentInstance()
    const presence = shallowRef(Object.keys(instance?.vnode.props ?? {}).sort().join('|'))
    onBeforeUpdate(() => { presence.value = Object.keys(instance?.vnode.props ?? {}).sort().join('|') })
    const explain = prop => {
            const target = raw
            const key = Object.prototype.hasOwnProperty.call(bindings, prop) ? bindings[prop] : null
            if (!key || typeof window === 'undefined') return { value: Reflect.get(target, prop), source: 'package' }
            presence.value // Traccia anche passaggi assente ↔ esplicito con lo stesso valore del default.
            const input = instance?.vnode.props ?? {}
            const kebab = String(prop).replace(/[A-Z]/g, c => '-'+c.toLowerCase())
            const present = Object.prototype.hasOwnProperty.call(input, prop) || Object.prototype.hasOwnProperty.call(input, kebab)
            let personal
            if (MyConfig.state.personalEnabled && MyConfig.definitions.find(d => d.key === key)?.user_overridable) {
                try { personal = readPreference(key) } catch { /* Storage non disponibile: default/configurazione server. */ }
            }
            return MyConfig.explain(key, { present, instance: Reflect.get(target, prop), fallback: Reflect.get(target, prop), personal })
    }
    const proxy = new Proxy(raw, { get: (target, prop) => explain(prop).value })
    propOrigins.set(proxy, explain)
    return proxy
}
