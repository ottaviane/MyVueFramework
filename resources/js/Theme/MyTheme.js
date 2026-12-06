/*
 * File: resources/js/Theme/MyTheme.js — Versione componente: 0.1.0 — Aggiornamento: 2026-12-04.
 * Singleton reattivo: token documentali, configurazione generale MyConfig, anteprime amministrative scoped.
 * Nessuna scrittura/storage/polling aggiuntivo; autorizzazione server a ogni anteprima e focus durante anteprima.
 * Eventi MyEvents my-theme:changed/preview/cancelled/error, solo ID e motivo; mai risposte amministrative.
 */
import { reactive, readonly, watch, effectScope } from 'vue'
import MyConfig from '../Config/MyConfig.js'
import MyEvents from '../Events/MyEvents.js'
import { themeCatalog, themeBootstrap, themeVariables } from './catalog.js'
const themes = new Map(themeCatalog.themes.map(theme => [theme.id, theme]))
const fallback = themeCatalog.default
const state = reactive({ saved: themes.has(themeBootstrap?.active) ? themeBootstrap.active : fallback, active: fallback, preview: null, tokens: {}, loading: false, configLoading: false, configStatus: MyConfig.state.status, error: null })
let stop = null, owner = null, pendingOwner = null, generation = 0
const defaultOwner = { active: true }
const lifecycle = effectScope(true)
const emit = (event, reason = null) => MyEvents.emit(`my-theme:${event}`, { active: state.active, saved: state.saved, preview: state.preview, reason })
function apply(id) {
    const theme = themes.get(id) ?? themes.get(fallback)
    state.active = theme.id; state.tokens = theme.tokens
    if (typeof document !== 'undefined') {
        for (const [key, value] of Object.entries(themeVariables(theme))) document.documentElement.style.setProperty(key, value)
        document.documentElement.style.colorScheme = theme.mode
        document.documentElement.dataset.myTheme = theme.id
    }
}
function cancel(scope, reason = null) {
    if (scope && owner !== scope && pendingOwner !== scope) return
    generation++; owner = null; pendingOwner = null
    const hadPreview = state.preview !== null; state.preview = null; apply(state.saved)
    if (hadPreview) emit('cancelled', reason)
}
async function recheck() {
    if (!state.preview || state.loading) return
    const version = generation
    try { const snapshot = await MyConfig.loadAdmin(); if (version === generation && (!snapshot.capabilities?.manage || snapshot.status !== 'ready')) { state.error = 'preview-permission-lost'; cancel(null, 'forbidden'); emit('error', state.error) } }
    catch { if (version === generation) { state.error = 'preview-permission-lost'; cancel(null, 'authorization-unverified'); emit('error', state.error) } }
}
const MyTheme = {
    state: readonly(state), catalog: readonly(themeCatalog.themes),
    init(options = {}) {
        if (options.config) MyConfig.configure(options.config)
        if (!stop) {
            stop = lifecycle.run(() => watch(() => [MyConfig.state.values['theme.active'], MyConfig.state.sources['theme.active'], MyConfig.state.status, MyConfig.state.loading], ([value, source, status, loading]) => {
                state.configStatus = status; state.configLoading = loading
                const previousError = state.error
                if (status === 'degraded' && (state.preview || pendingOwner)) cancel(null, 'configuration-unavailable')
                if (!source) {
                    state.error = status === 'degraded' ? 'config-unavailable' : null
                    apply(state.preview ?? state.saved)
                    if (state.error && state.error !== previousError) emit('error', state.error)
                    return
                }
                const next = themes.has(value) ? value : fallback
                if (!themes.has(value)) { state.error = 'unknown-theme' } else state.error = status === 'degraded' ? 'config-unavailable' : null
                const changed = next !== state.saved; state.saved = next
                if (changed) cancel(null, 'saved-theme-changed')
                else apply(state.preview ?? next)
                if (changed) emit('changed')
                if (state.error && state.error !== previousError) emit('error', state.error)
            }, { immediate: true }))
            if (typeof window !== 'undefined') window.addEventListener('focus', recheck)
        }
        return this
    },
    get(id = state.active) { return readonly(themes.get(id) ?? themes.get(fallback)) },
    async preview(id, scope = defaultOwner) {
        if (state.loading) throw new Error('Un’anteprima è già in preparazione.')
        if (!themes.has(id)) throw new Error('Tema non disponibile.')
        const version = ++generation; pendingOwner = scope; state.loading = true; state.error = null
        try {
            const snapshot = await MyConfig.loadAdmin()
            if (version !== generation || !scope.active) return false
            if (!snapshot.capabilities?.manage || snapshot.status !== 'ready') throw new Error('Anteprima non autorizzata.')
            owner = scope; pendingOwner = null; state.preview = id; apply(id); emit('preview'); return true
        } catch {
            if (version === generation) { state.error = 'preview-unavailable'; cancel(null, 'authorization-unverified'); emit('error', state.error) }
            throw new Error('Impossibile autorizzare l’anteprima. Verifica accesso e disponibilità del servizio.')
        } finally { state.loading = false; if (pendingOwner === scope) pendingOwner = null }
    },
    cancelPreview: scope => cancel(scope, 'cancelled'),
}
export default MyTheme
if (import.meta.hot) import.meta.hot.dispose(() => { cancel(); stop?.(); lifecycle.stop(); window.removeEventListener('focus', recheck) })
