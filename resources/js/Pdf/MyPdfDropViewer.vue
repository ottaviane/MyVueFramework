<!--
File: resources/js/Pdf/MyPdfDropViewer.vue
Versione componente: 1.1.0
Aggiornamento: 2026-12-04
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Pdf/MyPdfDropViewer.vue
Versione storica di riferimento: 1.0.0
Scopo: Componente PDF combinato:
Dipendenze: vue, ./MyPdfViewer.vue, ../File/MyFileDropField.vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

/**
 * File: resources/js/Pdf/MyPdfDropViewer.vue
 * Versione storica: 1.0.0
 * Data: 2026-07-08
 * Scopo:
 * Componente PDF combinato:
 * - dropzone se il PDF non esiste;
 * - viewer se il PDF esiste;
 * - sostituzione file tramite drag & drop.
 */

import { computed, ref, watch } from 'vue'
import MyPdfViewer from './MyPdfViewer.vue'
import MyFileDropField from '../File/MyFileDropField.vue'

const model = defineModel({
    type: [File, null],
    default: null,
})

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
        default: '620px',
    },
    emptyText: {
        type: String,
        default: 'Nessun PDF caricato.',
    },
    dropTitle: {
        type: String,
        default: 'Trascina qui il PDF',
    },
    dropDescription: {
        type: String,
        default: 'Ammesso solo PDF.',
    },
    replaceText: {
        type: String,
        default: 'Sostituisci PDF',
    },
    cancelReplaceText: {
        type: String,
        default: 'Annulla sostituzione',
    },
    accept: {
        type: Array,
        default: () => ['application/pdf', '.pdf'],
    },
    maxSizeMb: {
        type: [Number, null],
        default: 20,
    },
    editable: {
        type: Boolean,
        default: true,
    },
    loading: {
        type: Boolean,
        default: false,
    },
    success: {
        type: Boolean,
        default: false,
    },
    error: {
        type: Boolean,
        default: false,
    },
})
const props = useMyConfigProps(rawProps, {"maxSizeMb":"files.drop_max_mib","height":"files.pdf_drop_viewer_height"})

const emit = defineEmits([
    'dropped',
    'rejected',
    'error',
    'replace-start',
    'replace-cancel',
])

const replacing = ref(false)

const hasPdf = computed(() => Boolean(props.src))

const showDrop = computed(() => {
    return !hasPdf.value || replacing.value
})

watch(
    () => props.src,
    (value) => {
        if (value) {
            replacing.value = false
        }
    }
)

function startReplace() {
    if (!props.editable || props.loading) {
        return
    }

    replacing.value = true
    emit('replace-start')
}

function cancelReplace() {
    if (props.loading) {
        return
    }

    replacing.value = false
    model.value = null
    emit('replace-cancel')
}

function onDropped(payload) {
    emit('dropped', payload)
}

function onRejected(payload) {
    emit('rejected', payload)
}

function onError(message) {
    emit('error', message)
}
</script>

<template>
    <div class="rounded-xl border bg-white p-4">
        <div class="mb-3 flex items-start justify-between gap-3">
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

            <div
                v-if="editable && hasPdf"
                class="flex shrink-0 gap-2"
            >
                <button
                    v-if="!replacing"
                    type="button"
                    class="rounded-lg border bg-white px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                    :disabled="loading"
                    @click="startReplace"
                >
                    {{ replaceText }}
                </button>

                <button
                    v-else
                    type="button"
                    class="rounded-lg border bg-white px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                    :disabled="loading"
                    @click="cancelReplace"
                >
                    {{ cancelReplaceText }}
                </button>
            </div>
        </div>

        <div
            v-if="showDrop"
            :style="{ minHeight: props.height }"
            class="flex items-stretch"
        >
            <MyFileDropField
                v-model="model"
                class="w-full"
                :title="dropTitle"
                :description="dropDescription"
                :empty-label="emptyText"
                :accept="accept"
                :multiple="false"
                :max-size-mb="props.maxSizeMb"
                :editable="editable"
                :loading="loading"
                :success="success"
                :error="error"
                @dropped="onDropped"
                @rejected="onRejected"
                @error="onError"
            />
        </div>

        <MyPdfViewer
            v-else
            :src="src"
            :title="title"
            :subtitle="subtitle"
            :height="props.height"
            :empty-text="emptyText"
        />
    </div>
</template>