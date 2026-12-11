/*
 * File: resources/js/Theme/MyTheme.js — Versione componente: 0.2.0 — Aggiornamento: 2026-12-07.
 * Singleton Design System: MyConfig governa, MyDataApp conserva, MyTheme risolve/applica.
 * init({target:'document'|'scoped',config?}); document resta il default retrocompatibile.
 * preview(id,scope?,{profile?,personal?}), savePreference(id,profile), resetPreference().
 * Anteprime volatili con proprietario; preferenze solo per contesto HOST autenticato e policy pubblica.
 * Eventi my-theme:changed/preview/cancelled/error; nessun polling o rimontaggio, token da JSON.
 */
import { reactive, readonly, watch, effectScope } from 'vue'
import MyConfig from '../Config/MyConfig.js'
import MyEvents from '../Events/MyEvents.js'
import { MyDataApp } from '../Data/MyDataApp.js'
import { themeCatalog, themeBootstrap, themeVariables, themeProfiles, applyScopedTheme } from './catalog.js'
const themes = new Map(themeCatalog.themes.map(theme => [theme.id, theme]))
const fallback = themeCatalog.default
const initialProfile = themeProfiles.some(profile => profile.id === themeBootstrap?.profile) ? themeBootstrap.profile : 'normal'
const state = reactive({ saved: themes.has(themeBootstrap?.active) ? themeBootstrap.active : fallback, active: fallback, preview: null, tokens: {}, profile: initialProfile, savedProfile: initialProfile, previewProfile: null, target: themeBootstrap?.target === 'scoped' ? 'scoped' : 'document', personalAllowed: false, provenance: 'general', loading: false, configLoading: false, configStatus: MyConfig.state.status, error: null })
let stop = null, stopContext = null, stopReset = null, owner = null, pendingOwner = null, generation = 0, preference = null, personalPreview = false
let storageFailed = false
let lastDocument = '', lastApplied = '', documentOriginal = null
const preferenceKey = 'mytheme.appearance'
const defaultOwner = { active: true }
const lifecycle = effectScope(true)
const validProfile = id => themeProfiles.some(profile => profile.id === id)
const emit = (event, reason = null) => MyEvents.emit(`my-theme:${event}`, { active: state.active, saved: state.saved, preview: state.preview, profile: state.profile, reason })
function allowed() {
    const context = MyDataApp.getContext()
    return MyConfig.state.status === 'ready' && MyConfig.get('theme.personal_enabled') === true
        && MyConfig.state.sources['theme.active'] !== 'host-locked'
        && MyConfig.state.sources['theme.profile'] !== 'host-locked'
        && context.initialized && !!context.userKey && context.userKey !== 'guest'
}
function personalRecord() {
    if (!allowed() || storageFailed) return null
    try {
        if (!preference) {
            MyDataApp.init({ items: { [preferenceKey]: { default: null, scope: 'user', lifetime: 'permanent', storage: 'local', resetOnLogout: false } } })
            preference = MyDataApp.use(preferenceKey)
        }
        const value = preference.value
        return themes.has(value?.theme) && validProfile(value?.profile) ? value : null
    } catch { storageFailed = true; state.error = 'preferences-unavailable'; state.personalAllowed = false; return null }
}
function apply() {
    state.personalAllowed = allowed() && !storageFailed
    const personal = personalRecord()
    state.active = state.preview ?? personal?.theme ?? state.saved
    state.profile = state.previewProfile ?? personal?.profile ?? state.savedProfile
    state.provenance = state.preview ? 'preview' : personal ? 'personal' : 'general'
    const theme = themes.get(state.active) ?? themes.get(fallback)
    state.active = theme.id; state.tokens = theme.tokens
    const signature = `${state.target}:${theme.id}:${state.profile}`
    if (signature === lastApplied || typeof document === 'undefined') return
    lastApplied = signature
    applyScopedTheme(theme, state.profile)
    const root = document.documentElement
    if (state.target === 'document') {
        const variables = { ...themeVariables(theme), ...Object.fromEntries(Object.entries(themeProfiles.find(p => p.id === state.profile).tokens).map(([k,v])=>['--my-'+k,v])) }
        if (!documentOriginal) documentOriginal = { variables: Object.fromEntries(Object.keys(variables).map(key=>[key,{value:root.style.getPropertyValue(key),priority:root.style.getPropertyPriority(key)}])), colorScheme: root.style.colorScheme }
        if (lastDocument !== `${theme.id}:${state.profile}`) {
            for (const [key,value] of Object.entries(variables)) root.style.setProperty(key,value)
            root.style.colorScheme = theme.mode; lastDocument = `${theme.id}:${state.profile}`
        }
        root.setAttribute('data-myvue-document',''); root.dataset.myTheme = theme.id
    } else {
        if (documentOriginal) {
            for (const [key,previous] of Object.entries(documentOriginal.variables)) {
                if (previous.value) root.style.setProperty(key,previous.value,previous.priority)
                else root.style.removeProperty(key)
            }
            root.style.colorScheme = documentOriginal.colorScheme; documentOriginal = null
        }
        root.removeAttribute('data-myvue-document'); root.removeAttribute('data-my-theme'); lastDocument = ''
    }
    // Neutralizza solo il bootstrap di nostra proprietà durante un cambio esplicito di target.
    const early = document.getElementById('myvue-theme-early')
    if (early && state.target === 'scoped' && themeBootstrap?.target !== 'scoped') early.remove()
}
function cancel(scope, reason = null) {
    if (scope && owner !== scope && pendingOwner !== scope) return
    generation++; owner = null; pendingOwner = null
    const hadPreview = state.preview !== null
    state.preview = null; state.previewProfile = null; personalPreview = false; apply()
    if (hadPreview) emit('cancelled', reason)
}
async function recheck() {
    if (!state.preview || state.loading) return
    if (personalPreview) { if (!allowed()) cancel(null,'personal-policy-changed'); return }
    const version = generation
    try { const snapshot = await MyConfig.loadAdmin(); if (version === generation && (!snapshot.capabilities?.manage || snapshot.status !== 'ready' || snapshot.locked?.includes('theme.active') || (snapshot.locked?.includes('theme.profile') && state.previewProfile !== state.savedProfile))) { state.error = 'preview-permission-lost'; cancel(null, 'forbidden'); emit('error', state.error) } }
    catch { if (version === generation) { state.error = 'preview-permission-lost'; cancel(null, 'authorization-unverified'); emit('error', state.error) } }
}
const MyTheme = {
    state: readonly(state), catalog: readonly(themeCatalog.themes), profiles: readonly(themeProfiles),
    init(options = {}) {
        if (options.target !== undefined) {
            if (!['document','scoped'].includes(options.target)) throw new Error('Modalità MyTheme non valida.')
            state.target = options.target
        }
        if (options.config) MyConfig.configure(options.config)
        if (!stop) {
            stopReset = MyEvents.on('my-config:context-reset', () => { storageFailed = false; state.saved = fallback; state.savedProfile = 'normal'; cancel(null,'context-reset') })
            stop = lifecycle.run(() => watch(() => [MyConfig.state.values['theme.active'], MyConfig.state.sources['theme.active'], MyConfig.state.values['theme.profile'], MyConfig.state.sources['theme.profile'], MyConfig.state.values['theme.personal_enabled'], MyConfig.state.status, MyConfig.state.loading], ([value, source, profile, , , status, loading]) => {
                state.configStatus = status; state.configLoading = loading
                const before = `${state.saved}:${state.savedProfile}`
                state.error = status === 'degraded' ? 'config-unavailable' : null
                if (source) {
                    state.saved = themes.has(value) ? value : fallback
                    if (!themes.has(value)) state.error = 'unknown-theme'
                    state.savedProfile = validProfile(profile) ? profile : 'normal'
                }
                if ((status !== 'ready' || source === 'host-locked' || (MyConfig.state.sources['theme.profile'] === 'host-locked' && state.previewProfile && state.previewProfile !== state.savedProfile) || (personalPreview && !allowed()) || before !== `${state.saved}:${state.savedProfile}`) && (state.preview || pendingOwner)) cancel(null,'configuration-changed')
                else apply()
                if (before !== `${state.saved}:${state.savedProfile}`) emit('changed')
            }, { immediate: true }))
            stopContext = lifecycle.run(() => watch(() => MyDataApp.getContext(), () => { storageFailed = false; cancel(null,'identity-context-changed') }, { flush:'sync' }))
            lifecycle.run(() => watch(() => personalRecord(), () => { apply(); emit('changed','personal-preference') }, { deep:true }))
            if (typeof window !== 'undefined') window.addEventListener('focus', recheck)
        }
        apply(); return this
    },
    get(id = state.active) { return readonly(themes.get(id) ?? themes.get(fallback)) },
    async preview(id, scope = defaultOwner, options = {}) {
        if (scope && (Object.hasOwn(scope,'personal') || Object.hasOwn(scope,'profile'))) { options = scope; scope = defaultOwner }
        if (state.loading) throw new Error('Un’anteprima è già in preparazione.')
        const profile = options.profile ?? state.profile
        if (!themes.has(id) || !validProfile(profile)) throw new Error('Tema o profilo non disponibile.')
        const version = ++generation; pendingOwner = scope; state.loading = true; state.error = null
        try {
            if (options.personal) { if (!allowed() || storageFailed) throw new Error('Personalizzazione non consentita.') }
            else {
                const snapshot = await MyConfig.loadAdmin()
                if (!snapshot.capabilities?.manage || snapshot.status !== 'ready' || snapshot.locked?.includes('theme.active') || (profile !== state.savedProfile && snapshot.locked?.includes('theme.profile'))) throw new Error('Anteprima non autorizzata.')
            }
            if (version !== generation || !scope.active) return false
            owner = scope; pendingOwner = null; personalPreview = options.personal === true
            state.preview = id; state.previewProfile = profile; apply(); emit('preview'); return true
        } catch {
            if (version === generation) { state.error = 'preview-unavailable'; cancel(null,'authorization-unverified'); emit('error',state.error) }
            throw new Error('Anteprima non disponibile: verifica autorizzazione e configurazione.')
        } finally { state.loading = false; if (pendingOwner === scope) pendingOwner = null }
    },
    savePreference(id, profile = state.profile) {
        if (!allowed() || storageFailed || !themes.has(id) || !validProfile(profile)) throw new Error('Preferenza personale non consentita.')
        personalRecord(); if (!preference || state.error === 'preferences-unavailable') throw new Error('Preferenze non disponibili nel browser.'); try { preference.value = { theme:id, profile } } catch { storageFailed = true; state.error = 'preferences-unavailable'; cancel(null,'personal-save-failed'); throw new Error('Impossibile conservare le preferenze nel browser.') }; cancel(null,'personal-saved'); emit('changed','personal-saved')
    },
    resetPreference() {
        if (!allowed() || storageFailed) throw new Error('Personalizzazione non consentita.')
        personalRecord(); if (!preference || state.error === 'preferences-unavailable') throw new Error('Preferenze non disponibili nel browser.'); MyDataApp.reset(preferenceKey); cancel(null,'personal-reset'); emit('changed','personal-reset')
    },
    cancelPreview: scope => cancel(scope,'cancelled'),
}
export default MyTheme
if (import.meta.hot) import.meta.hot.dispose(() => { cancel(); stop?.(); stopContext?.(); stopReset?.(); lifecycle.stop(); window.removeEventListener('focus',recheck) })
