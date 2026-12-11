<!--
File: resources/js/File/MyFileUploader.vue
Versione componente: 1.2.0
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/File/MyFileUploader.vue
Versione storica di riferimento: 1.0.0
Scopo: Risorsa di supporto MyFileUploader.
Dipendenze: vue, axios, ./MyFilePicker.vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
/**
 * File: resources/js/File/MyFileUploader.vue
 * Versione storica: 1.0.0
 * Data: 2026-06-18
 *
 * Differenza rispetto a MyFilePicker:
 *   Questo componente ESEGUE realmente l'upload HTTP verso il server.
 *   Internamente usa MyFilePicker per selezionare i file.
 *
 * Responsabilità:
 *   - selezione file tramite MyFilePicker;
 *   - costruzione FormData;
 *   - upload tramite Axios;
 *   - gestione loading/progress;
 *   - emissione eventi di successo/errore.
 *
 * Props principali:
 *   url              String    endpoint upload
 *   field_name       String    nome campo file nel FormData
 *   enabled          Boolean
 *   visible          Boolean
 *   icon_visible     Boolean
 *   caption          String|null
 *   title            String
 *   mime             String|Array
 *   multiple         Boolean
 *   extra_data       Object    dati extra da inviare nel FormData
 *   headers          Object    header Axios aggiuntivi
 *   error_message    String
 *   success_message  String
 *
 * Eventi:
 *   @file_selected(payload)
 *   @uploading(payload)
 *   @uploaded(payload)
 *   @success(payload)
 *   @error(payload)
 *
 * Payload uploaded/success:
 *   {
 *      file: File|null,
 *      files: File[],
 *      response: Object,
 *      data: Object,
 *      message: String
 *   }
 *
 * Esempio:
 *   <MyFileUploader
 *      url="/api/documenti/upload"
 *      field-name="documento"
 *      caption="Carica PDF"
 *      mime=".pdf,application/pdf"
 *      :extra-data="{ pratica_id: pratica.id }"
 *      @uploaded="onUploaded"
 *      @error="onError"
 *   />
 */

import MyBusy from '../Busy/MyBusy.js'
import { getCurrentInstance, computed, ref } from 'vue'
import axios from 'axios'

import MyFilePicker from './MyFilePicker.vue'

const props = defineProps({
    url: {
        type: String,
        required: true,
    },
    field_name: {
        type: String,
        default: 'file',
    },
    enabled: {
        type: Boolean,
        default: true,
    },
    visible: {
        type: Boolean,
        default: true,
    },
    icon_visible: {
        type: Boolean,
        default: true,
    },
    caption: {
        type: String,
        default: 'Carica file',
    },
    title: {
        type: String,
        default: 'Carica file',
    },
    mime: {
        type: [String, Array],
        default: '',
    },
    multiple: {
        type: Boolean,
        default: false,
    },
    extra_data: {
        type: Object,
        default: () => ({}),
    },
    headers: {
        type: Object,
        default: () => ({}),
    },
    error_message: {
        type: String,
        default: 'Errore durante il caricamento del file.',
    },
    success_message: {
        type: String,
        default: 'File caricato correttamente.',
    },
    show_progress: {
        type: Boolean,
        default: true,
    },
})

const emit = defineEmits([
    'file_selected',
    'uploading',
    'uploaded',
    'success',
    'error',
])

const busyScope='upload:'+getCurrentInstance().uid
MyBusy.registerAxios(axios)
const loading = ref(false)
const progress = ref(0)

const pickerEnabled = computed(() => {
    return props.enabled && !loading.value
})

async function onFileSelected(payload) {
    emit('file_selected', payload)

    if (!payload.files || payload.files.length === 0) {
        emitError(props.error_message, payload)
        return
    }

    await uploadFiles(payload.files)
}

async function uploadFiles(files) {
    if(loading.value || !props.enabled || !Array.isArray(files) || !files.length)return
    return MyBusy.run(operation=>performUpload(files,operation),{scope:busyScope,action:'upload',message:'Caricamento dei file…',write:true})
}
async function performUpload(files,operation) {
    loading.value = true
    progress.value = 0

    const formData = new FormData()

    files.forEach((file, index) => {
        if (props.multiple) {
            formData.append(`${props.field_name}[]`, file)
        } else if (index === 0) {
            formData.append(props.field_name, file)
        }
    })

    Object.entries(props.extra_data || {}).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
            formData.append(key, value)
        }
    })

    const uploadingPayload = {
        file: files[0] ?? null,
        files,
        message: 'Upload in corso.',
    }

    emit('uploading', uploadingPayload)

    try {
        const response = await axios.post(props.url, formData, {
            ...operation.request,
            headers: {
                'Content-Type': 'multipart/form-data',
                ...props.headers,
            },
            onUploadProgress: event => {
                if (!event.total) {
                    return
                }

                progress.value = Math.round((event.loaded * 100) / event.total)
                operation.update(progress.value===100?null:progress.value)
            },
        })

        const responseData = response.data ?? {}

        const successPayload = {
            file: files[0] ?? null,
            files,
            response,
            data: responseData,
            message: responseData.message ?? props.success_message,
        }

        emit('uploaded', successPayload)
        emit('success', successPayload)
    } catch (error) {
        operation.outcome(MyBusy.classify(error,true))
        emitError(
            error?.response?.data?.message ?? props.error_message,
            {
                file: files[0] ?? null,
                files,
                error,
                response: error?.response ?? null,
                data: error?.response?.data ?? null,
            }
        )
    } finally {
        loading.value = false
        progress.value = 0
    }
}

defineExpose({ uploadFiles, loading, progress })

function emitError(message, payload = {}) {
    emit('error', {
        file: payload.file ?? null,
        files: payload.files ?? [],
        error: payload.error ?? null,
        response: payload.response ?? null,
        data: payload.data ?? null,
        message,
    })
}
</script>

<template>
    <div
        v-if="visible"
        class="inline-flex flex-col items-start gap-2"
    >
        <MyFilePicker
            :enabled="pickerEnabled"
            :visible="visible"
            :icon_visible="icon_visible"
            :caption="loading ? 'Caricamento...' : caption"
            :title="title"
            :mime="mime"
            :multiple="multiple"
            :error_message="error_message"
            :success_message="success_message"
            @file_selected="onFileSelected"
            @error="emit('error', $event)"
        />

        <div
            v-if="show_progress && loading"
            class="w-full min-w-40"
        >
            <div class="h-2 overflow-hidden rounded-full bg-gray-200">
                <div
                    class="h-2 rounded-full bg-gray-700 transition-all"
                    :style="{ width: `${progress}%` }"
                />
            </div>

            <div class="mt-1 text-xs text-gray-500">
                {{ progress }}%
            </div>
        </div>
    </div>
</template>
