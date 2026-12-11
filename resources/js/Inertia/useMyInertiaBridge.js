/* File: resources/js/Inertia/useMyInertiaBridge.js — 0.2.0 — 2026-12-07.
 * Un solo osservatore per MyConfig e identità, condiviso da MyLayout/MyAuth.
 * Mantiene i singleton operativi MySession/MyConfig/MyTheme; nessun polling proprio. */
import MyBusy from '../Busy/MyBusy.js'
import { getCurrentScope, onScopeDispose, watch } from 'vue'
import { useMyInertia } from './useMyInertia.js'
import MyConfig from '../Config/MyConfig.js'
import MySession from '../Session/MySession.js'
import MyTheme from '../Theme/MyTheme.js'
let consumers = 0, stop = null, previousIdentity = undefined, previousPermissions = 0
export function useMyInertiaBridge() {
  const inertia = useMyInertia()
  consumers++
  if (!stop) stop = watch(() => [inertia.user.value?.id ?? null, inertia.config.value, (inertia.groups.value?.isAdmin ? 1 : 0) | (inertia.groups.value?.isDeveloper ? 2 : 0)], ([identity, configuration, permissions], previous) => {
    const identityChanged = previousIdentity !== undefined && previousIdentity !== identity
    if (identityChanged) {
      MyBusy.reset()
      MyConfig.resetContext(); MySession.resetContext({ authenticated: identity !== null }); MyTheme.cancelPreview()
    }
    else if ((previousPermissions & ~permissions) !== 0) MyTheme.cancelPreview()
    previousIdentity = identity; previousPermissions = permissions
    if (configuration && (identityChanged || configuration !== previous?.[1])) MyConfig.configure({ ...configuration, personalEnabled: !!inertia.user.value })
  }, { immediate: true })
  if (getCurrentScope()) onScopeDispose(() => { if (--consumers === 0) { stop?.(); stop = null } })
  return inertia
}
if (import.meta.hot) import.meta.hot.dispose(() => { stop?.(); stop = null; consumers = 0; previousIdentity = undefined })
