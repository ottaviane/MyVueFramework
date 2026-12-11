/* File: resources/js/Theme/catalog.js — Versione componente: 0.2.0 — Aggiornamento: 2026-12-07.
 * JSON autorevole e cataloghi HOST validati da PHP nel bootstrap pubblico. Nessun import MyConfig. */
import builtin from './themes.json'
import ergonomics from './profiles.json'
let bootstrap = null
try { bootstrap = typeof document === 'undefined' ? null : JSON.parse(document.getElementById('myvue-theme-bootstrap')?.textContent ?? 'null') } catch { /* Bootstrap assente: catalogo distribuito. */ }
const valid = value => value?.default === builtin.default && Array.isArray(value?.themes) && value.themes.length >= builtin.themes.length
    && new Set(value.themes.map(t => t.id)).size === value.themes.length
    && builtin.themes.every(b => value.themes.some(t => t.id === b.id))
    && value.themes.every(t => /^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/.test(t.id) && ['light', 'dark'].includes(t.mode)
        && typeof t.name === 'string' && builtin.requiredTokens.every(key => typeof t.tokens?.[key] === 'string' && (key === 'overlay' ? /^#[0-9a-f]{6}([0-9a-f]{2})?$/i : /^#[0-9a-f]{6}$/i).test(t.tokens[key])))
if (!valid(bootstrap?.catalog)) bootstrap = null
export const themeBootstrap = bootstrap
export const themeCatalog = bootstrap?.catalog ?? builtin
export function themeVariables(theme) { return Object.fromEntries(Object.entries(theme.tokens).map(([key, value]) => [`--my-${key}`, value])) }

// Unica fonte ergonomica JSON, indipendente dalle palette cromatiche.
export const themeProfiles = ergonomics.profiles
export const themeRootSelector = ':where([data-myvue-root]):not(:where([data-myvue-root] [data-myvue-root]))'
let appliedCSS = null
function styleElement(id) {
    let style = document.getElementById(id)
    if (!style) {
        style = document.createElement('style'); style.id = id
        const nonce = document.getElementById('myvue-theme-bootstrap')?.nonce
        if (nonce) style.nonce = nonce
        document.head.append(style)
    }
    return style
}
export function applyScopedTheme(theme, profile = 'normal') {
    if (typeof document === 'undefined') return
    const density = themeProfiles.find(item => item.id === profile) ?? themeProfiles[1]
    profile = density.id
    const variables = { ...themeVariables(theme), ...Object.fromEntries(Object.entries(density.tokens).map(([k,v]) => ['--my-'+k,v])) }
    const css = `${themeRootSelector},html[data-my-busy-owner] #nprogress{${Object.entries(variables).map(([k,v])=>`${k}:${v};`).join('')}color-scheme:${theme.mode};}`
    if (css !== appliedCSS) { styleElement('myvue-theme-scoped').textContent = css; appliedCSS = css }
    // Normale non sovrascrive le geometrie consolidate. Le misure esplicite restano escluse.
    const prefix = ':where([data-myvue-root])'
    const geometry = profile === 'normal' ? '' : `
${prefix}[data-my-ergonomic],${prefix} [data-my-ergonomic]{min-height:var(--my-control-height);padding-inline:var(--my-control-padding-x);padding-block:var(--my-control-padding-y);font-size:var(--my-ui-font-size)}
${prefix}.my-toolbar,${prefix} .my-toolbar,${prefix}.my-toolbar>div,${prefix} .my-toolbar>div,${prefix}.my-quick-help>div,${prefix} .my-quick-help>div{gap:var(--my-ui-gap)}
${prefix} [data-my-row]{min-height:var(--my-row-height)}
${prefix}[data-my-ergonomic] :is(svg,.my-action-icon),${prefix} [data-my-ergonomic] :is(svg,.my-action-icon){width:var(--my-icon-size);height:var(--my-icon-size)}
@media (pointer:coarse){${prefix}[data-my-ergonomic],${prefix} [data-my-ergonomic],${prefix} [data-my-row]{min-height:44px}}
`
    const style = styleElement('myvue-theme-ergonomics')
    if (style.textContent !== geometry) style.textContent = geometry
}
// Anche un singolo componente ha fallback circoscritti: nessuna colorazione dell'HOST.
applyScopedTheme(themeCatalog.themes.find(t => t.id === themeBootstrap?.active) ?? themeCatalog.themes.find(t => t.id === themeCatalog.default), themeBootstrap?.profile ?? 'normal')
export function themePortal() {
    if (typeof document === 'undefined') return 'body'
    let portal = document.getElementById('myvue-theme-portal')
    if (!portal) { portal = document.createElement('div'); portal.id = 'myvue-theme-portal'; portal.setAttribute('data-myvue-root',''); portal.style.color = 'var(--my-text)'; document.body.append(portal) }
    return portal
}
