/* File: resources/js/Navigation/Navigation.js — 0.2.0 — 2026-12-08.
 * Definizioni native HOST, visibilità pura condivisa, menu/breadcrumb/layout Inertia.
 * Nessun fetch/storage/router alternativo. API: PAGES_API.md, MENU_API.md. */
import { registerProjection } from '../Inertia/ContextProjections.js'
import { shallowReactive } from 'vue'
import MyConfig from '../Config/MyConfig.js'
const appliedLayouts = new WeakMap()
export const navigation = shallowReactive({ pages: {}, menus: {}, layouts: {}, routeResolver: null })
export function configureNavigation({ pages = {}, menus = {}, layouts = {}, routeResolver = globalThis.route } = {}) {
  navigation.pages = pages; navigation.menus = menus; navigation.layouts = layouts; navigation.routeResolver = routeResolver
}
export function visible(rule = { mode: 'ALWAYS' }, context = {}) {
  const groups = new Set(context.uuids ?? [])
  switch (rule?.mode ?? 'ALWAYS') {
    case 'ALWAYS': return true
    case 'NEVER': return false
    case 'AUTH': return context.authenticated === true
    case 'GUEST': return context.authenticated !== true
    case 'ADMIN': return context.authenticated === true && context.isAdmin === true
    case 'DEVELOPER': return context.authenticated === true && context.isDeveloper === true
    case 'GROUP_ANY': return context.authenticated === true && Array.isArray(rule.groups) && rule.groups.some(id => groups.has(id))
    case 'GROUP_ALL': return context.authenticated === true && Array.isArray(rule.groups) && rule.groups.length > 0 && rule.groups.every(id => groups.has(id))
    default: return false
  }
}
export function safeUrl(value) {
  return typeof value === 'string' && !/[\\\u0000-\u0020]/.test(value) && /^(\/(?!\/)|#|https?:\/\/|mailto:|tel:)/i.test(value)
}
const matchName = (pattern, name) => typeof pattern === 'string' && new RegExp('^' + pattern.split('*').map(s => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('.*') + '$').test(name ?? '')
export function activeItem(item, context) {
  const rules = item.active ?? {}, names = rules.routes ?? item.active_when ?? [item.route].filter(Boolean)
  const routeMatch = names.some(p => matchName(p, context.route))
  const componentMatch = (rules.components ?? []).includes(context.component)
  const parameters = rules.parameters ?? {}
  return (routeMatch || componentMatch) && Object.entries(parameters).every(([key, value]) => String(context.parameters?.[key]) === String(value))
}
export function adaptLegacy(items) {
  const output = [], work = [{ source: items, target: output }], seen = new WeakSet()
  while (work.length) {
    const { source, target } = work.pop()
    for (const [index, item] of source.entries()) {
      if (!item || typeof item !== 'object' || seen.has(item)) throw new Error('Riferimento ciclico o voce menu non valida.')
      seen.add(item)
      const n = { ...item, id: item.id ?? item.key ?? `legacy-${index}-${item.label}`, type: item.type ?? (item.submenu?.length ? 'GROUP' : item.route_name ? 'ROUTE' : item.route_href ? 'URL' : 'LABEL'), title: item.title ?? item.label, route: item.route ?? item.route_name, parameters: item.parameters ?? item.route_params ?? {}, url: item.url ?? item.route_href, visibility: item.visible === false ? { mode: 'NEVER' } : item.visibility, children: [] }
      target.push(n); if (item.submenu?.length) work.push({ source: item.submenu, target: n.children })
    }
  } return output
}
export function resolveMenu(definition, context = {}, pages = navigation.pages, routeResolver = navigation.routeResolver) {
  const source = typeof definition === 'string' ? navigation.menus[definition] ?? [] : definition ?? []
  const output = [], stack = [{ items: source, out: output, exit: false }], seen = new WeakSet(), ids = new Set()
  while (stack.length) {
    const frame = stack.pop()
    if (frame.exit) {
      const meaningful = frame.out.some(n => !['DIVIDER','LABEL'].includes(n.type))
      if (!meaningful) frame.out.length = 0
      else {
        while (frame.out[0]?.type === 'DIVIDER' || frame.out[0]?.type === 'LABEL' && frame.out[1]?.type === 'LABEL') frame.out.shift()
        while (['DIVIDER','LABEL'].includes(frame.out.at(-1)?.type)) frame.out.pop()
        for (let i = frame.out.length - 1; i > 0; i--) if (frame.out[i].type === 'DIVIDER' && ['DIVIDER','LABEL'].includes(frame.out[i-1].type)) frame.out.splice(i, 1)
      }
      if (frame.node) { frame.node.activeBranch = frame.node.active || frame.out.some(n => n.activeBranch); if (frame.node.type === 'GROUP' && !frame.out.length && !frame.node.href) frame.parent.splice(frame.parent.indexOf(frame.node), 1) }
      continue
    }
    stack.push({ ...frame, exit: true })
    const children = []
    for (const item of frame.items) {
      if (!item || typeof item !== 'object' || seen.has(item) || !item.id || ids.has(item.id)) throw new Error('Menu ciclico o identificativi duplicati.')
      seen.add(item); ids.add(item.id)
      const pageId = typeof item.page === 'string' ? item.page : Object.keys(pages).find(id => pages[id] === item.page)
      const page = item.type === 'PAGE' ? pages[pageId] : null
      if (item.type === 'PAGE' && !page) continue
      if (!visible(item.visibility, context) || page && !visible(page.visibility, context)) continue
      const n = { ...page, ...item, page: pageId, title: item.title || page?.title || '', icon: item.icon || page?.icon, route: item.route ?? page?.route, parameters: item.parameters ?? page?.parameters ?? {}, children: [] }
      n.active = activeItem(n, context); n.activeBranch = n.active; n.contextKey = `${context.route ?? ''}|${context.component ?? ''}|${JSON.stringify(context.parameters ?? {})}`
      n.href = null
      if (['PAGE','ROUTE','GROUP'].includes(n.type) && n.route && routeResolver) { try { n.href = String(routeResolver(n.route, n.parameters)) } catch { n.unavailable = true } }
      if (n.type === 'URL' || n.type === 'GROUP' && n.url) { n.href = safeUrl(n.url) ? n.url : null; n.external = true }
      if (n.href && !safeUrl(n.href)) { n.href = null; n.unavailable = true }
      frame.out.push(n)
      if (Array.isArray(item.children) && item.children.length) children.push({ items: item.children, out: n.children, node: n, parent: frame.out, exit: false })
      else if (n.type === 'GROUP' && !n.href) frame.out.pop()
    }
    for (let i = children.length - 1; i >= 0; i--) stack.push(children[i])
  } return output
}
export function breadcrumbs(tree, pageId, preferred = [], parameters = {}) {
  const work = tree.map(item => ({ item, path: [] })), candidates = []
  while (work.length) { const { item, path } = work.shift(), next = [...path, item]; if (item.page === pageId) candidates.push(next); for (const child of item.children ?? []) work.push({ item: child, path: next }) }
  const chosen = preferred.length ? candidates.find(path => preferred.every((id, i) => path[i]?.id === id)) : candidates.length === 1 ? candidates[0] : null
  if (chosen) return chosen.map(n => ({ id: n.id, title: n.title, href: n.href }))
  const p = navigation.pages[pageId]
  if (p?.breadcrumbs) return p.breadcrumbs.map(b => ({ ...b, href: b.route && navigation.routeResolver ? String(navigation.routeResolver(b.route, { ...parameters, ...b.parameters })) : null }))
  return p ? [{ id: pageId, title: p.title, href: null, ambiguous: candidates.length > 1 }] : []
}
export function applyPageLayout(module, componentName, defaultLayout = undefined, routeName = null) {
  const component = module.default ?? module
  const candidates = Object.values(navigation.pages).filter(p => p.component === componentName && (!routeName || p.route === routeName))
  const signatures = new Set(candidates.map(p => JSON.stringify([!!p.layoutManaged,p.layoutMode??'GLOBAL',p.layout??null])))
  // Un componente condiviso non identifica da solo una pagina: nessuna scelta del primo layout.
  if (signatures.size > 1) { if (appliedLayouts.has(component) && component.layout === appliedLayouts.get(component)) { delete component.layout; appliedLayouts.delete(component) } return module }
  const page = candidates[0]
  if (!page?.layoutManaged) return module
  if (Object.prototype.hasOwnProperty.call(component, 'layout') && (!appliedLayouts.has(component) || component.layout !== appliedLayouts.get(component))) return module
  const mode = page.layoutMode ?? 'GLOBAL'
  if (mode === 'NONE') component.layout = null
  else { const name = mode === 'SPECIFIC' ? page.layout : (defaultLayout === undefined ? MyConfig.resolve('pages.default_layout') ?? '' : defaultLayout); if (name && navigation.layouts[name]) component.layout = navigation.layouts[name]; else delete component.layout }
  appliedLayouts.set(component, component.layout)
  return module
}

// Unica risoluzione ID/layout usata da MyInertia e useMyPages, senza cataloghi trasferiti dal backend.
const stopPageProjection = registerProjection('page', base => {
  const id = Object.keys(navigation.pages).find(id => navigation.pages[id].component === base.component && (!navigation.pages[id].route || navigation.pages[id].route === base.route)) ?? null
  const definition = navigation.pages[id]
  const layout = definition?.layoutManaged ? definition.layoutMode === 'NONE' ? null : definition.layoutMode === 'SPECIFIC' ? definition.layout : MyConfig.resolve('pages.default_layout') : undefined
  return { ...base, id, layout, layoutManaged: definition?.layoutManaged === true }
})
if (import.meta.hot) import.meta.hot.dispose(stopPageProjection)
