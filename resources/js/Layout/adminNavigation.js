/* File: resources/js/Layout/adminNavigation.js — 0.1.0 — 2026-12-07.
 * Voce infrastrutturale MyLayout: solo URL MyInertia autorizzato e prerogative MyGroups.
 * Deduplicazione di destinazioni effettive, nessuna autorizzazione tramite etichette.
 */
export function adminDestination(links, groups) {
  if (!(groups.isAdmin.value || groups.isDeveloper.value)) return null
  const href = links?.admin
  return typeof href === 'string' && href.startsWith('/') && !href.startsWith('//') && !/[\\\r\n]/.test(href) ? href : null
}
export function containsAdminDestination(items, destination, routeResolver) {
  const normalize = value => {
    try { const base = globalThis.location?.origin ?? 'http://localhost'; const url = new URL(String(value), base); return url.origin === base ? url.pathname.replace(/\/$/, '').replace(/\/admin\/overview$/, '/admin') : null } catch { return null }
  }
  const expected = normalize(destination), work = [...items], seen = new Set()
  while (work.length) {
    const item = work.pop()
    if (!item || seen.has(item) || item.visible === false || item.unavailable === true || item.disabled === true) continue
    seen.add(item)
    work.push(...(item.children ?? item.submenu ?? []))
    // Nei nodi MyMenu risolti href=null indica che non esiste un link utilizzabile.
    if (Object.hasOwn(item, 'href') && !item.href) continue
    let href = item.href ?? item.route_href ?? item.url
    const name = item.route_name ?? item.route
    if (!href && name) { try { href = routeResolver(name, item.parameters ?? item.route_params ?? {}) } catch {} }
    if (href && normalize(href) === expected) return true
  }
  return false
}
