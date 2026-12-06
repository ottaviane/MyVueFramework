/*
 * File: resources/js/DocumentViewer/MyDocumentViewerStore.js
 * Versione componente: 1.0.0
 * Aggiornamento: 2026-12-02
 * Provenienza: Legacy/3/MyFramework/1.1.4/DocumentViewer/MyDocumentViewerStore.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: Risorsa di supporto MyDocumentViewerStore.
 * Dipendenze: vue
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/*
|--------------------------------------------------------------------------
| File: resources/js/DocumentViewer/MyDocumentViewerStore.js
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
|--------------------------------------------------------------------------
|
| Store reattivo globale per MyDocumentViewer.
| Il container deve essere montato una sola volta nel layout principale.
|
*/

import { reactive } from 'vue'

export const MyDocumentViewerStore = reactive({
    visible: false,

    title: 'Documento',
    filename: '',
    url: '',
    downloadUrl: '',
    mime: '',

    allowDownload: true,
    loading: false,
    error: null,
})
