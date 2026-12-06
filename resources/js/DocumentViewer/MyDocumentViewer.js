/*
 * File: resources/js/DocumentViewer/MyDocumentViewer.js
 * Versione componente: 1.0.0
 * Aggiornamento: 2026-12-02
 * Provenienza: Legacy/3/MyFramework/1.1.4/DocumentViewer/MyDocumentViewer.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: Risorsa di supporto MyDocumentViewer.
 * Dipendenze: ./MyDocumentViewerStore.js
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/*
|--------------------------------------------------------------------------
| File: resources/js/DocumentViewer/MyDocumentViewer.js
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
|--------------------------------------------------------------------------
|
| Singleton globale per apertura/chiusura visualizzatore documenti.
|
*/

import { MyDocumentViewerStore as store } from './MyDocumentViewerStore.js'

function normalizePayload(payload = {}) {
    return {
        title: payload.title || 'Documento',
        filename: payload.filename || '',
        url: payload.url || '',
        downloadUrl: payload.downloadUrl || '',
        mime: payload.mime || '',
        allowDownload: payload.allowDownload !== false,
    }
}

export const MyDocumentViewer = {
    open(payload = {}) {
        const data = normalizePayload(payload)

        if (!data.url) {
            store.visible = false
            store.error = 'URL documento non disponibile.'
            return false
        }

        store.title = data.title
        store.filename = data.filename
        store.url = data.url
        store.downloadUrl = data.downloadUrl
        store.mime = data.mime
        store.allowDownload = data.allowDownload
        store.loading = true
        store.error = null
        store.visible = true

        return true
    },

    close() {
        store.visible = false
        store.loading = false
        store.error = null

        // Reset ritardabile non necessario: teniamo qui una pulizia netta.
        store.title = 'Documento'
        store.filename = ''
        store.url = ''
        store.downloadUrl = ''
        store.mime = ''
        store.allowDownload = true
    },

    setLoading(value) {
        store.loading = Boolean(value)
    },

    setError(message) {
        store.error = message || 'Errore visualizzazione documento.'
        store.loading = false
    },
}
