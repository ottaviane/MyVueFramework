/* File: resources/js/Config/catalog.js
 * Versione componente: 0.4.1 — Aggiornamento: 2026-12-07
 * Catalogo pubblico condiviso con PHP; import eager, nessuna duplicazione dei default.
 */
import { themeCatalog } from '../Theme/catalog.js'

// Stesso insieme di JSON del glob PHP: le nuove definizioni entrano automaticamente.
// Eager per rendere il resolver sincrono anche prima del bootstrap MyConfig remoto.
const groups = import.meta.glob('./Definitions/*.json', { eager: true, import: 'default' })
export const definitions = Object.freeze(Object.keys(groups).sort().flatMap(path => groups[path].definitions).map(d => d.rules.enum_from === 'mytheme' ? { ...d, rules: { ...d.rules, enum: themeCatalog.themes.map(t => t.id) } } : d))
