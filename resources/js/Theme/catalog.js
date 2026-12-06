/* File: resources/js/Theme/catalog.js — Versione componente: 0.1.0 — Aggiornamento: 2026-12-04.
 * JSON autorevole e cataloghi HOST validati da PHP nel bootstrap pubblico. Nessun import MyConfig. */
import builtin from './themes.json'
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
