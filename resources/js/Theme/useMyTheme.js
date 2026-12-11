/* File: resources/js/Theme/useMyTheme.js — Versione componente: 0.2.0 — Aggiornamento: 2026-12-07.
 * Ref computed del singleton e scope anteprima ripulito allo smontaggio. Nessuno stato duplicato. */
import { computed, onScopeDispose } from 'vue'
import MyTheme from './MyTheme.js'
export function useMyTheme() {
    const scope = { active: true }
    MyTheme.init()
    onScopeDispose(() => { scope.active = false; MyTheme.cancelPreview(scope) })
    return {
        state: MyTheme.state, catalog: MyTheme.catalog, profiles: MyTheme.profiles,
        savePreference: (id, profile) => MyTheme.savePreference(id, profile), resetPreference: () => MyTheme.resetPreference(),
        activeTheme: computed(() => MyTheme.get()), savedTheme: computed(() => MyTheme.get(MyTheme.state.saved)),
        previewTheme: computed(() => MyTheme.state.preview ? MyTheme.get(MyTheme.state.preview) : null),
        tokens: computed(() => MyTheme.state.tokens), loading: computed(() => MyTheme.state.loading || MyTheme.state.configLoading),
        error: computed(() => MyTheme.state.error),
        preview: (id, options) => MyTheme.preview(id, scope, options), cancelPreview: () => MyTheme.cancelPreview(scope),
    }
}
