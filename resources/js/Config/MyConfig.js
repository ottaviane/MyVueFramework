/*
 * File: resources/js/Config/MyConfig.js
 * Versione componente: 0.3.2 — Aggiornamento: 2026-12-08
 * Snapshot pubblica reattiva, trasporto HOST, operazioni admin serializzate e senza retry.
 * Le letture amministrative riallineano anche lo snapshot pubblico (solo campi del catalogo), senza GET aggiuntivi.
 * Nessuno storage per snapshot/draft; sicurezza autorevole solo backend. Dipendenze: Vue, Axios, MyEvents; client HOST esplicito, globale legacy o modulo Axios nativo.
 */
import MyBusy from '../Busy/MyBusy.js'
import defaultAxios from 'axios'
import { reactive, readonly } from 'vue'
import MyEvents from '../Events/MyEvents.js'
import { definitions } from './catalog.js'

const catalog = new Map(definitions.map(d => [d.key, d]))
const state = reactive({ values: Object.fromEntries(definitions.map(d => [d.key, d.default])), sources: {}, revision: null, status: 'defaults', loading: false, error: null, personalEnabled: false })
const settings = { publicUrl: null, adminUrl: null, httpClient: null }
const temporary = reactive(new Map())
let loading = null, controller = null, generation = 0, contextGeneration = 0, busy = false, stopObservation = null
function observe() {
    if (stopObservation || typeof window === 'undefined' || !settings.publicUrl) return
    const refresh = () => { if (document.visibilityState === 'visible') MyConfig.load({ force: true }) }
    window.addEventListener('focus', refresh); document.addEventListener('visibilitychange', refresh)
    stopObservation = () => { window.removeEventListener('focus', refresh); document.removeEventListener('visibilitychange', refresh); stopObservation = null }
}
const fail = (reason, status = null) => Object.assign(new Error('Operazione MyConfig non completata.'), { reason, httpStatus: status })
const emit = (event, reason = null, keys = []) => MyEvents.emit(`my-config:${event}`, { reason, keys: keys.filter(key => catalog.has(key)), revision: state.revision })
function url(value) {
    if (typeof value !== 'string' || !value) throw fail('endpoint-required')
    const result = new URL(value, window.location.href)
    if (result.origin !== window.location.origin || !['http:', 'https:'].includes(result.protocol) || result.username || result.password) throw fail('same-origin-required')
    return result.href
}
export function validConfigValue(key, value) {
    const d = catalog.get(key)
    if (!d) return false
    if (value === null) return d.nullable
    const r = d.rules
    if (d.type === 'boolean' && typeof value !== 'boolean') return false
    if (d.type === 'integer' && !Number.isSafeInteger(value)) return false
    if (d.type === 'number' && (typeof value !== 'number' || !Number.isFinite(value))) return false
    if (['string', 'enum', 'CSS length'].includes(d.type) && typeof value !== 'string') return false
    if (r.enum && !r.enum.includes(value)) return false
    if (typeof value === 'number' && (value < (r.min ?? -Infinity) || value > (r.max ?? Infinity) || (r.zero_or_min && value !== 0 && value < r.zero_or_min))) return false
    if (typeof value === 'string' && (Array.from(value).length < (r.min_length ?? 0) || Array.from(value).length > (r.max_length ?? 4096))) return false
    if (d.type === 'CSS length') {
        const m = /^(\d+(?:\.\d+)?)(px|rem|%|vh)$/.exec(value)
        if (!m || m[0] !== value || !r.units.includes(m[2]) || +m[1] <= 0 || +m[1] > (r.max_by_unit?.[m[2]] ?? r.max ?? 4096)) return false
    }
    return true
}
function accept(snapshot) {
    let invalid = definitions.some(d => !Object.prototype.hasOwnProperty.call(snapshot?.values ?? {}, d.key))
    for (const [key, value] of Object.entries(snapshot?.values ?? {})) {
        if (validConfigValue(key, value) || (catalog.get(key)?.security && value === null)) {
            state.values[key] = value
            state.sources[key] = ['package', 'host', 'host-locked', 'database', 'unverified'].includes(snapshot.sources?.[key]) ? snapshot.sources[key] : 'package'
        } else if (catalog.has(key)) invalid = true
    }
    state.revision = typeof snapshot?.revision === 'string' ? snapshot.revision : null
    state.status = !invalid && ['ready', 'defaults', 'degraded'].includes(snapshot?.status) ? snapshot.status : 'degraded'
    emit(state.status === 'degraded' ? 'degraded' : 'loaded')
}
async function admin(action, data = undefined, revision = undefined) {
    if(busy)throw fail('busy')
    return MyBusy.run(operation=>adminRequest(action,data,revision,operation),{scope:'config',action:'admin',message:'Aggiornamento della configurazione…',write:['apply','reset','import'].includes(action)})
}
async function adminRequest(action, data, revision, operation) {
    if (busy) throw fail('busy')
    busy = true
    let stopBusy=null
    const requestGeneration = contextGeneration
    try {
        const axios = settings.httpClient ?? globalThis.axios ?? defaultAxios
        if (typeof axios?.create !== 'function') throw fail('http-client-required')
        const endpoint = url(settings.adminUrl).replace(/\/$/, '')
        const suffix = { view: '', preview: '/preview', apply: '', reset: '/reset', export: '/export', importPreview: '/import/preview', import: '/import' }[action]
        const method = ['view', 'export'].includes(action) ? 'get' : action === 'apply' ? 'patch' : 'post'
        const client=axios.create({...operation.request,timeout:15000,validateStatus:status=>status>=200&&status<300});stopBusy=MyBusy.registerAxios(client)
        const response = await client.request({
            method, url: endpoint + suffix, data,
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(revision ? { 'If-Match': revision } : {}) },
        })
        if (!response.data || typeof response.data !== 'object' || Array.isArray(response.data)) throw fail('invalid-response')
        const body = response.data
        const valid = action === 'view' ? Array.isArray(body.definitions) && body.values && typeof body.values === 'object'
            : action === 'export' ? body.schema === 1 && Array.isArray(body.changes) && typeof body.catalog === 'string'
            : ['preview', 'importPreview'].includes(action) ? Array.isArray(body.changes) && typeof body.revision === 'string'
            : typeof body.changed === 'boolean' && typeof body.token === 'string' && Array.isArray(body.keys)
        if (!valid) throw fail('invalid-response')
        if (requestGeneration !== contextGeneration) throw fail('identity-context-changed')
        if (action === 'view') MyConfig.configure({ bootstrap: { values: body.values, sources: body.sources, revision: body.revision, status: body.status, catalog: body.catalog } })
        if (['apply', 'reset', 'import'].includes(action)) {
            generation++; controller?.abort(); loading = null
            await MyConfig.load({ force: true, operation })
            const hasReset = action === 'reset' || (data?.changes ?? data?.document?.changes ?? []).some(change => change.op === 'reset')
            if (response.data.changed) emit(hasReset ? 'reset' : 'updated', null, response.data.keys ?? [])
        }
        return response.data
    } catch (error) {
        const reasons = ['forbidden', 'revision-conflict', 'revision-required', 'invalid-type', 'invalid-value', 'host-limit', 'locked', 'invalid-import', 'warning-exceeds-lifetime', 'unsupported-ttl', 'ttl-increase-blocked', 'storage-unavailable', 'security-policy-unavailable', 'catalog-upgrade-required']
        const local = ['endpoint-required', 'same-origin-required', 'http-client-required', 'invalid-response', 'busy']
        const reason = local.includes(error.reason) ? error.reason : (reasons.includes(error.response?.data?.code) ? error.response.data.code : 'request-failed')
        state.error = reason; emit('error', reason)
        throw fail(reason, error.httpStatus ?? error.response?.status ?? null)
    } finally { stopBusy?.();busy = false }
}
const MyConfig = {
    state: readonly(state), definitions: readonly(definitions),
    resetContext() {
        generation++; contextGeneration++; controller?.abort(); loading = null; temporary.clear();
        Object.assign(state, { values: Object.fromEntries(definitions.map(d => [d.key, d.default])), sources: {}, revision: null, status: 'defaults', loading: false, error: null, personalEnabled: false });
        settings.publicUrl = null; settings.adminUrl = null; stopObservation?.(); emit('context-reset'); emit('loaded');
    },
    configure(options = {}) {
        for (const key of ['publicUrl', 'adminUrl', 'httpClient', 'preferenceResolver']) if (Object.prototype.hasOwnProperty.call(options, key)) settings[key] = options[key]
        if (typeof options.personalEnabled === 'boolean') state.personalEnabled = options.personalEnabled
        if (options.bootstrap) {
            const current = /^(.*):(\d+)$/.exec(state.revision ?? '')
            const incoming = /^(.*):(\d+)$/.exec(options.bootstrap.revision ?? '')
            const older = current && incoming && current[1] === incoming[1] && BigInt(incoming[2]) < BigInt(current[2])
            if (!older) { generation++; controller?.abort(); loading = null; state.loading = false; accept(options.bootstrap) }
        }
        observe()
        return this
    },
    load({ force = false, operation = null } = {}) {
        if (loading) return loading
        if (!force && state.status === 'ready') return Promise.resolve(this.state)
        const owned=!operation
        operation??=MyBusy.begin({scope:'config',action:'public',mode:'silent',message:'Aggiornamento automatico della configurazione…'})
        const version = generation
        const promise = Promise.resolve().then(async () => {
            state.loading = true; state.error = null; const abort = new AbortController(); controller = abort
            const timeout = setTimeout(() => abort.abort(), 15000)
            try {
                const response = await fetch(url(settings.publicUrl), { headers: { Accept: 'application/json' }, credentials: 'omit', signal: abort.signal, cache: 'no-store' })
                if (!response.ok) throw fail('request-failed', response.status)
                const data = await response.json()
                if (!data || !data.values || typeof data.values !== 'object') throw fail('invalid-response')
                if (version === generation) accept(data)
            } catch {
                if (version === generation) {
                    operation?.outcome(owned?'failed':'saved-refresh-failed')
                    state.status = 'degraded'; state.error = 'public-unavailable'
                    for (const d of definitions.filter(d => d.security)) { state.values[d.key] = null; state.sources[d.key] = 'unverified' }
                    emit('degraded', 'public-unavailable')
                }
            } finally { if(owned)operation?.finish();clearTimeout(timeout); if (version === generation) state.loading = false; if (loading === promise) loading = null }
            return this.state
        })
        loading = promise; return promise
    },
    get(key) { if (!catalog.has(key)) throw fail('unknown-key'); return state.values[key] },
    hasOverride(key) { return ['host', 'host-locked', 'database'].includes(state.sources[key]) },
    explain(key, { present = false, instance, fallback, personal } = {}) {
        const d = catalog.get(key)
        if (!d) throw fail('unknown-key')
        let source = state.sources[key] ?? 'package', value
        if (d.security || source === 'host-locked') value = this.get(key)
        else if (present && d.instance_overridable) { value = instance; source = 'instance' }
        else if (temporary.has(key) && d.temporary_overridable) { value = temporary.get(key).at(-1).value; source = 'temporary' }
        else {
            if (personal === undefined && state.personalEnabled && d.user_overridable) {
                try { personal = settings.preferenceResolver?.(key) } catch { /* Preferenze indisponibili: default server. */ }
            }
            if (state.personalEnabled && d.user_overridable && validConfigValue(key, personal)) { value = personal; source = 'personal' }
            else value = this.hasOverride(key) ? state.values[key] : (fallback !== undefined ? fallback : state.values[key])
        }
        return { key, value, source, present: true, revision: state.revision, locked: source === 'host-locked', applyMode: d.apply_mode }
    },
    resolve(key, options) { return this.explain(key, options).value },
    setTemporary(key, value) {
        if (!catalog.get(key)?.temporary_overridable || state.sources[key] === 'host-locked' || !validConfigValue(key, value)) throw fail('invalid-value')
        const token = Symbol(key)
        temporary.set(key, [...(temporary.get(key) ?? []), { token, value }])
        return () => {
            const rest = (temporary.get(key) ?? []).filter(entry => entry.token !== token)
            if (rest.length) temporary.set(key, rest); else temporary.delete(key)
        }
    },
    clearTemporary(key) { temporary.delete(key) },
    loadAdmin: () => admin('view'), preview: (changes, revision) => admin('preview', { changes }, revision),
    apply: (changes, revision) => admin('apply', { changes }, revision), reset: (keys, revision) => admin('reset', { keys }, revision),
    export: () => admin('export'), import: (document, { dryRun = true, expectedRevision } = {}) => admin(dryRun ? 'importPreview' : 'import', { document }, expectedRevision),
}
export default MyConfig

if (import.meta.hot) import.meta.hot.dispose(() => { stopObservation?.(); controller?.abort() })
