<!--
File: resources/js/Pdf/MyPdfViewer.vue
Versione componente: 1.1.0
Aggiornamento: 2026-12-04
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Pdf/MyPdfViewer.vue
Versione storica di riferimento: 1.0.0
Scopo: Viewer PDF riutilizzabile MyFramework.
Dipendenze: vue, ../Modal/useMyModal.js
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

/**
 * File: resources/js/Pdf/MyPdfViewer.vue
 * Versione storica: 1.0.0
 * Data: 2026-07-07
 * Scopo:
 * Viewer PDF riutilizzabile MyFramework.
 *
 * Gestisce:
 * - anteprima PDF embedded;
 * - apertura fullscreen su click;
 * - messaggio modale se il PDF non è disponibile.
 */

import { computed, ref } from 'vue'
import { useMyModal } from '../Modal/useMyModal.js'

const rawProps = defineProps({
    src: {
        type: String,
        default: null,
    },
    title: {
        type: String,
        default: 'Documento PDF',
    },
    subtitle: {
        type: String,
        default: null,
    },
    height: {
        type: String,
        default: '420px',
    },
    emptyText: {
        type: String,
        default: 'PDF non disponibile',
    },
})
const props = useMyConfigProps(rawProps, {"height":"files.pdf_viewer_height"})

const modal = useMyModal()

const fullscreen = ref(false)

const hasPdf = computed(() => Boolean(props.src))

async function openFullscreen() {
    if (!hasPdf.value) {
        await modal.info({
            title: 'PDF non disponibile',
            message: props.emptyText,
        })

        return
    }

    fullscreen.value = true
}
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-900">
                    {{ title }}
                </h3>

                <p
                    v-if="subtitle"
                    class="text-sm text-gray-500"
                >
                    {{ subtitle }}
                </p>
            </div>

            <button
                v-if="hasPdf"
                type="button"
                class="rounded-lg border bg-white px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                @click="openFullscreen"
            >
                Apri grande
            </button>
        </div>

        <div
            class="relative overflow-hidden rounded-xl border bg-gray-100"
            :style="{ height: props.height }"
            :class="hasPdf ? 'cursor-pointer' : ''"
            @click="openFullscreen"
        >
            <iframe
                v-if="hasPdf"
                :src="src"
                class="h-full w-full bg-white"
            />

            <div
                v-else
                class="flex h-full items-center justify-center p-6 text-center text-sm text-gray-500"
            >
                {{ emptyText }}
            </div>

            <div
                v-if="hasPdf"
                class="pointer-events-none absolute inset-x-0 bottom-0 bg-black/60 px-3 py-2 text-xs font-semibold text-white"
            >
                Clicca per aprire il PDF in visualizzazione grande
            </div>
        </div>

        <div
            v-if="fullscreen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4"
        >
            <div class="flex h-[92vh] w-full max-w-7xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b p-4">
                    <div>
                        <h3 class="font-bold text-gray-900">
                            {{ title }}
                        </h3>

                        <p
                            v-if="subtitle"
                            class="text-sm text-gray-500"
                        >
                            {{ subtitle }}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="rounded-lg border bg-white px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        @click="fullscreen = false"
                    >
                        Chiudi
                    </button>
                </div>

                <iframe
                    :src="src"
                    class="h-full w-full bg-white"
                />
            </div>
        </div>
    </div>
</template>