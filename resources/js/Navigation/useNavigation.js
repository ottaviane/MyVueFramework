/* File: resources/js/Navigation/useNavigation.js — 0.2.0 — 2026-12-12.
 * Proiezioni computed dei cataloghi HOST e contesto Inertia/MyGroups/MyConfig esistenti. */
import { computed, toValue } from 'vue'
import { useMyInertia } from '../Inertia/useMyInertia.js'
import { usePage } from '@inertiajs/vue3'
import { useMyGroups } from '../Groups/useMyGroups.js'
import { useMyConfig } from '../Config/useMyConfig.js'
import { navigation, visible, resolveMenu, breadcrumbs } from './Navigation.js'
export function useMyPages() {
  const page = usePage(), inertia = useMyInertia(), groups = useMyGroups(), config = useMyConfig()
  const context = computed(() => ({ authenticated: !!inertia.user.value, uuids: groups.uuids.value, isAdmin: groups.isAdmin.value, isDeveloper: groups.isDeveloper.value, route: inertia.navigation.value?.route, parameters: inertia.navigation.value?.parameters ?? {}, component: page.component }))
  const currentId = computed(() => inertia.page.value.id ?? null)
  return { context, currentId, current: computed(() => navigation.pages[currentId.value] ?? null), pages: computed(() => Object.fromEntries(Object.entries(navigation.pages).filter(([, p]) => visible(p.visibility, context.value)))), defaultLayout: config.value('pages.default_layout') }
}
export function useMyMenu(menu, routeResolver = null) {
  const pages = useMyPages()
  const items = computed(() => resolveMenu(toValue(menu), pages.context.value, navigation.pages, toValue(routeResolver) ?? navigation.routeResolver))
  return { ...pages, items, breadcrumbs: (preferred = []) => breadcrumbs(items.value, pages.currentId.value, preferred, pages.context.value.parameters) }
}
