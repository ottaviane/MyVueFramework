/* File: resources/js/Groups/useMyGroups.js — Versione componente: 0.1.1 — 2026-12-07.
 * Proiezione reattiva Inertia: UUID espliciti e prerogative effettive, nessuna richiesta/store.
 * API has/hasAny/hasAll, uuids/isAdmin/isDeveloper computed; sola visibilità, backend autorevole.
 */
import { computed } from 'vue'
import { useMyInertia } from '../Inertia/useMyInertia.js'
export function useMyGroups() {
    const inertia = useMyInertia('groups')
    const context = computed(() => inertia.value.value ?? {})
    const uuids = computed(() => Array.isArray(context.value.uuids) ? context.value.uuids : [])
    const explicit = computed(() => new Set(uuids.value))
    const has = uuid => typeof uuid === 'string' && explicit.value.has(uuid.toLowerCase())
    return { uuids, has, hasAny: groups => groups.some(has), hasAll: groups => groups.every(has),
        isAdmin: computed(() => context.value.isAdmin === true), isDeveloper: computed(() => context.value.isDeveloper === true) }
}
