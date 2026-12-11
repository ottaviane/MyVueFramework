/* File: resources/js/Wiki/Services/createWikiClient.js — 0.1.0 — 2026-12-07.
 * Contratto library-json-v1 per istanza. Axios HOST; nessun singleton o retry delle scritture.
 */
import axios from 'axios'
export function createWikiClient({ endpoint, http = axios } = {}) {
  if (typeof endpoint !== 'string' || !endpoint.trim()) throw new Error('Configurare l’endpoint MyWiki dell’applicazione.')
  const base = endpoint.replace(/\/$/, '')
  const url = path => base + path
  return { url, async call(method, path, data, options = {}) {
    const response = await http.request({ method, url: url(path), data, headers: { Accept: 'application/json' }, ...options })
    return response.data
  }, asset(book, asset, join, revision, download = false) {
    return url(`/books/${encodeURIComponent(book)}/assets/${encodeURIComponent(asset)}`) + '?' + new URLSearchParams({ join, revision, download: download ? '1' : '0' })
  } }
}
