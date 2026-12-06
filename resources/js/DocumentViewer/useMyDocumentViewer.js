/*
 * File: resources/js/DocumentViewer/useMyDocumentViewer.js
 * Versione componente: 1.0.0
 * Aggiornamento: 2026-12-02
 * Provenienza: Legacy/3/MyFramework/1.1.4/DocumentViewer/useMyDocumentViewer.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: Risorsa di supporto useMyDocumentViewer.
 * Dipendenze: vue, ./MyDocumentViewer.js, ./MyDocumentViewerStore.js
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/*
|--------------------------------------------------------------------------
| File: resources/js/DocumentViewer/useMyDocumentViewer.js
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
|--------------------------------------------------------------------------
|
| Composable ufficiale MyFramework per aprire documenti in preview modale.
|
*/

import { readonly } from 'vue'
import { MyDocumentViewer } from './MyDocumentViewer.js'
import { MyDocumentViewerStore } from './MyDocumentViewerStore.js'

export function useMyDocumentViewer() {
    return {
        state: readonly(MyDocumentViewerStore),
        open: MyDocumentViewer.open,
        close: MyDocumentViewer.close,
    }
}
