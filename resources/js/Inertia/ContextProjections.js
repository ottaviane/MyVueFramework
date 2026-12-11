/* File: resources/js/Inertia/ContextProjections.js — 0.1.0 — 2026-12-07.
 * Solo callback di proiezione dei moduli frontend, non valori o copie delle props. */
import { shallowReactive } from 'vue'
export const projections = shallowReactive(new Map())
export function registerProjection(id, callback) {
  if (projections.has(id)) throw new Error('Proiezione MyInertia duplicata: ' + id)
  projections.set(id, callback)
  return () => { if (projections.get(id) === callback) projections.delete(id) }
}
