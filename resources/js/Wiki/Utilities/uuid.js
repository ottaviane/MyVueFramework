/* File: resources/js/Wiki/Utilities/uuid.js — 0.1.0 — 2026-12-07.
 * UUID v4 Wiki con Web Crypto, anche su HTTP di sviluppo dove randomUUID non è esposto.
 * Nessun Math.random, storage o identificativo derivato dall'utente. */
export function wikiUuid() {
  const crypto = globalThis.crypto
  if (typeof crypto?.randomUUID === 'function') return crypto.randomUUID()
  if (typeof crypto?.getRandomValues !== 'function') throw new Error('Il browser non dispone della generazione sicura degli identificativi.')
  const bytes = crypto.getRandomValues(new Uint8Array(16))
  bytes[6] = (bytes[6] & 15) | 64; bytes[8] = (bytes[8] & 63) | 128
  const hex = [...bytes].map(value => value.toString(16).padStart(2, '0')).join('')
  return [hex.slice(0,8),hex.slice(8,12),hex.slice(12,16),hex.slice(16,20),hex.slice(20)].join('-')
}
