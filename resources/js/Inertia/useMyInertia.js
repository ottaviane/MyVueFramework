/* File: resources/js/Inertia/useMyInertia.js — 0.3.0 — 2026-12-07.
 * Proiezioni computed delle sole props native; nessuna copia/store dei dati.
 * Partial reload coalescenti, guardia history e adapter chiavi storiche. INERTIA_API.md. */
import MyBusy from '../Busy/MyBusy.js'
import { computed, ref } from 'vue'
import { projections } from './ContextProjections.js'
import { router, usePage } from '@inertiajs/vue3'
export const legacyProps = { app: 'app', user: 'auth', auth: 'myvueAuth', groups: 'myvueGroups', config: 'myvueConfig', session: 'myvueSession', navigation: 'myvueNavigation', administration: 'myvueAdministrationLinks', mail: 'myvueMail' }
const historyBlocked = ref(false)
let installed = false, running = null, pending = new Set(), pendingFresh = false, active = new Set()
export function contextValue(props, id, fallback = undefined) {
  const entry = props?.myvueContext?.providers?.[id]
  if (['unavailable', 'invalidated'].includes(entry?.state) || historyBlocked.value && entry?.identity !== false) return fallback
  const value = props?.[entry?.prop ?? legacyProps[id] ?? 'myvueHost_' + id]
  if (id === 'user') return Object.hasOwn(value ?? {}, 'user') ? value.user : props?.user ?? null
  return value === undefined ? fallback : value
}
function reload(props, names, options = {}) {
  if (!Array.isArray(names) || !names.length || names.some(name => !/^[a-z][a-z0-9_]*$/.test(name))) return Promise.reject(new Error('Indicare provider validi da aggiornare.'))
  if (historyBlocked.value) names = [...new Set([...names, 'user', 'auth', 'groups', ...Object.keys(props.myvueContext?.providers ?? {}).filter(id => props.myvueContext.providers[id].identity !== false)])]
  return reloadProps(props, names.map(id => props.myvueContext?.providers?.[id]?.prop ?? legacyProps[id] ?? 'myvueHost_' + id), options)
}
function reloadProps(props, keys, options = {}) {
  if (!Array.isArray(keys) || !keys.length || keys.some(key => typeof key !== 'string' || !/^[a-zA-Z][a-zA-Z0-9_]*$/.test(key))) return Promise.reject(new Error('Indicare props Inertia valide da aggiornare.'))
  if (historyBlocked.value) keys = [...keys, ...['user','auth','groups', ...Object.keys(props.myvueContext?.providers ?? {}).filter(id => props.myvueContext.providers[id].identity !== false)].map(id => props.myvueContext?.providers?.[id]?.prop ?? legacyProps[id] ?? 'myvueHost_' + id)]
  for (const key of keys) if (!active.has(key)) pending.add(key)
  pendingFresh ||= options.fresh === true
  if (running) return running
  running = MyBusy.run(operation => Promise.resolve().then(async () => {
    while (pending.size) {
      const only = [...pending, 'myvueContext'], fresh = pendingFresh; active = new Set(pending); pending = new Set(); pendingFresh = false
      await new Promise((resolve, reject) => router.reload({ only, fresh, showProgress:options.silent!==true, onBefore:visit=>MyBusy.bindVisit(visit,operation), onSuccess: resolve, onError: () => reject(new Error('Aggiornamento MyInertia non completato.')), onCancel: () => reject(Object.assign(new Error('Aggiornamento annullato.'),{code:'ERR_CANCELED'})), onNetworkError: () => reject(new Error('Rete non disponibile.')), onHttpException: () => reject(new Error('Risposta HTTP non valida.')), onFinish: () => reject(new Error('Aggiornamento non completato.')) }))
      active.clear()
    }
    historyBlocked.value = false
  }),{scope:'inertia',action:'reload',message:'Aggiornamento dei dati…',mode:options.silent?'silent':'normal'}).finally(() => { running = null; active.clear(); pending.clear(); pendingFresh = false })
  return running
}
function guardHistory(page) {
  if (installed || typeof window === 'undefined' || page.props?.myvueContext?.version !== 1) return
  installed = true
  const stop = router.on('navigate', event => {
    if (event.detail.type !== 'history') return
    historyBlocked.value = true
    reload(event.detail.page.props, ['user','auth','groups','config','administration','mail'], { fresh: true, silent:true }).then(() => { historyBlocked.value = false }).catch(() => {})
  })
  if (import.meta.hot) import.meta.hot.dispose(() => { stop(); installed = false })
}
export function useMyInertia(id = null) {
  const page = usePage(); guardHistory(page)
  const pageBase = () => ({ component: page.component, url: page.url, ...contextValue(page.props, 'navigation', {}) })
  const value = name => computed(() => projections.has(name) ? projections.get(name)(pageBase()) : contextValue(page.props, name))
  const state = name => computed(() => {
    if (historyBlocked.value) return 'revalidating'
    if (projections.has(name)) return 'derived'
    const entry = page.props?.myvueContext?.providers?.[name]
    if (entry?.state === 'unavailable') return 'unavailable'
    if (entry?.state === 'invalidated') return 'not-loaded'
    const key = entry?.prop ?? legacyProps[name] ?? 'myvueHost_' + name
    if (Object.hasOwn(page.props ?? {}, key)) return 'loaded'
    return entry ? entry.mode === 'DEFERRED' ? 'deferred' : 'not-loaded' : 'missing'
  })
  if (id) return { value: value(id), state: state(id), reload: options => reload(page.props, [id], options) }
  return { ...Object.fromEntries(Object.keys(legacyProps).map(name => [name, value(name)])),
    page: computed(() => projections.has('page') ? projections.get('page')(pageBase()) : pageBase()),
    theme: computed(() => contextValue(page.props, 'config')?.bootstrap?.values?.['theme.active']),
    providers: computed(() => page.props?.myvueContext?.providers ?? {}), state,
    reload: (names, options) => reload(page.props, names, options),
    reloadProps: (keys, options) => reloadProps(page.props, keys, options) }
}
