<!--
File: resources/js/DocumentViewer/MyDocumentViewer.vue
Versione componente: 1.0.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/DocumentViewer/MyDocumentViewer.vue
Versione storica di riferimento: 1.0.0
Scopo: Risorsa di supporto MyDocumentViewer.
Dipendenze: vue, ../Icon/MyIcon.vue, ../Alert/useMyAlert.js, ./MyDocumentViewerStore.js, ./MyDocumentViewer.js
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File: resources/js/DocumentViewer/MyDocumentViewer.vue
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
|--------------------------------------------------------------------------
|
| Visualizzatore documenti globale.
| Supporta preview PDF e immagini JPG/JPEG/PNG.
| Non usa alert()/confirm() nativi.
| Non espone link pubblici allo storage: riceve URL protette generate dal backend.
|
-->

<script setup>
import { computed, watch } from 'vue'
import MyIcon from '../Icon/MyIcon.vue'
import { useMyAlert } from '../Alert/useMyAlert.js'
import { MyDocumentViewerStore as viewer } from './MyDocumentViewerStore.js'
import { MyDocumentViewer } from './MyDocumentViewer.js'

const alert = useMyAlert()

const extension = computed(() => {
    const source = viewer.filename || viewer.url || ''
    const clean = source.split('?')[0].split('#')[0]
    return clean.includes('.')
        ? clean.split('.').pop().toLowerCase()
        : ''
})

const isPdf = computed(() => {
    return viewer.mime === 'application/pdf' || extension.value === 'pdf'
})

const isImage = computed(() => {
    return ['jpg', 'jpeg', 'png'].includes(extension.value)
        || ['image/jpeg', 'image/png'].includes(viewer.mime)
})

const canPreview = computed(() => isPdf.value || isImage.value)

function close() {
    MyDocumentViewer.close()
}

function handleLoaded() {
    MyDocumentViewer.setLoading(false)
}

function handleError() {
    MyDocumentViewer.setError('Anteprima documento non disponibile.')

    alert.error({
        title: 'Errore documento',
        message: 'Impossibile visualizzare il documento selezionato.',
    })
}

watch(
    () => viewer.visible,
    (visible) => {
        if (visible && !viewer.url) {
            handleError()
        }
    }
)
</script>

<template>
    <Teleport to="body">
        <div
            v-if="viewer.visible"
            class="fixed inset-0 z-[9998] flex items-center justify-center bg-black/60 p-4"
            @click.self="close"
        >
            <div class="flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
                <header class="flex items-center justify-between gap-4 border-b border-gray-200 px-5 py-3">
                    <div class="min-w-0">
                        <h3 class="truncate text-sm font-semibold text-gray-900">
                            {{ viewer.title }}
                        </h3>

                        <p
                            v-if="viewer.filename"
                            class="mt-0.5 truncate text-xs text-gray-500"
                        >
                            {{ viewer.filename }}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="rounded-md p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-800"
                        title="Chiudi"
                        @click="close"
                    >
                        <MyIcon name="x" class="h-5 w-5" />
                    </button>
                </header>

                <main class="relative min-h-[60vh] flex-1 overflow-auto bg-gray-100 p-4">
                    <div
                        v-if="viewer.loading"
                        class="absolute inset-0 z-10 flex items-center justify-center bg-white/70"
                    >
                        <div class="flex items-center gap-2 rounded-lg bg-white px-4 py-3 text-sm text-gray-700 shadow">
                            <MyIcon name="loader" class="h-4 w-4 animate-spin" />
                            Caricamento documento...
                        </div>
                    </div>

                    <iframe
                        v-if="isPdf && viewer.url"
                        :src="viewer.url"
                        class="h-[72vh] w-full rounded-lg border border-gray-300 bg-white"
                        title="Anteprima PDF"
                        @load="handleLoaded"
                        @error="handleError"
                    />

                    <div
                        v-else-if="isImage && viewer.url"
                        class="flex min-h-[60vh] items-center justify-center"
                    >
                        <img
                            :src="viewer.url"
                            :alt="viewer.filename || viewer.title"
                            class="max-h-[72vh] max-w-full rounded-lg border border-gray-300 bg-white object-contain"
                            @load="handleLoaded"
                            @error="handleError"
                        >
                    </div>

                    <div
                        v-else
                        class="flex min-h-[60vh] flex-col items-center justify-center text-center text-gray-500"
                    >
                        <MyIcon name="file" class="mb-3 h-10 w-10" />

                        <p class="text-sm font-semibold text-gray-700">
                            Anteprima non disponibile.
                        </p>

                        <p class="mt-1 max-w-md text-xs text-gray-500">
                            Il formato del file non è visualizzabile direttamente. Puoi scaricarlo se il download è abilitato.
                        </p>
                    </div>
                </main>

                <footer class="flex items-center justify-end gap-2 border-t border-gray-200 bg-white px-5 py-3">
                    <a
                        v-if="viewer.allowDownload && viewer.downloadUrl"
                        :href="viewer.downloadUrl"
                        class="inline-flex items-center gap-2 rounded-md bg-gray-800 px-3 py-2 text-xs font-semibold text-white hover:bg-gray-700"
                    >
                        <MyIcon name="download" class="h-4 w-4" />
                        Download
                    </a>

                    <button
                        type="button"
                        class="rounded-md border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                        @click="close"
                    >
                        Chiudi
                    </button>
                </footer>
            </div>
        </div>
    </Teleport>
</template>
