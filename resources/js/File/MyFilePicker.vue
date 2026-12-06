<!--
File: resources/js/File/MyFilePicker.vue
Versione componente: 1.0.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/File/MyFilePicker.vue
Versione storica di riferimento: 1.0.0
Scopo: Risorsa di supporto MyFilePicker.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
/**
 * File: resources/js/File/MyFilePicker.vue
 * Versione storica: 1.0.0
 * Data: 2026-06-18
 *
 * Differenza rispetto a MyFileUploader:
 *   Questo componente NON carica file verso il server.
 *   Si occupa solo di:
 *     - mostrare un pulsante/icona di selezione file;
 *     - aprire il file dialog;
 *     - validare estensioni/MIME se richiesto;
 *     - emettere il file selezionato al componente padre.
 *
 * Props:
 *   enabled          Boolean
 *   visible          Boolean
 *   icon_visible     Boolean
 *   caption          String|null
 *   title            String
 *   mime             String|Array
 *   multiple         Boolean
 *   error_message    String
 *   success_message  String
 *
 * Eventi:
 *   @file_selected(payload)
 *   @success(payload)
 *   @error(payload)
 *
 * Payload:
 *   {
 *      file: File|null,
 *      files: File[],
 *      message: String
 *   }
 */

import { computed, ref } from 'vue'

const props = defineProps({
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
        default: null,
    },
    title: {
        type: String,
        default: 'Seleziona file',
    },
    mime: {
        type: [String, Array],
        default: '',
    },
    multiple: {
        type: Boolean,
        default: false,
    },
    error_message: {
        type: String,
        default: 'File non valido.',
    },
    success_message: {
        type: String,
        default: 'File selezionato correttamente.',
    },
    disabled_message: {
        type: String,
        default: 'Selezione file disabilitata.',
    },
})

const emit = defineEmits([
    'file_selected',
    'success',
    'error',
])

const inputRef = ref(null)

const accept = computed(() => {
    if (Array.isArray(props.mime)) {
        return props.mime.join(',')
    }

    return props.mime || ''
})

function openFileDialog() {
    if (!props.visible) {
        return
    }

    if (!props.enabled) {
        emitError(props.disabled_message)
        return
    }

    inputRef.value?.click()
}

function onFileChange(event) {
    const files = Array.from(event.target.files || [])

    if (files.length === 0) {
        return
    }

    const payload = {
        file: files[0] ?? null,
        files,
        message: props.success_message,
    }

    emit('file_selected', payload)
    emit('success', payload)

    event.target.value = ''
}

function emitError(message = props.error_message) {
    emit('error', {
        file: null,
        files: [],
        message,
    })
}
</script>

<template>
    <button
        v-if="visible"
        type="button"
        :title="title"
        :disabled="!enabled"
        class="
            inline-flex
            items-center
            justify-center
            gap-2
            rounded-xl
            border
            border-dashed
            border-gray-400
            bg-white
            px-3
            py-2
            text-sm
            font-medium
            text-gray-700
            transition
            hover:border-gray-600
            hover:bg-gray-50
            hover:text-gray-950
            disabled:cursor-not-allowed
            disabled:opacity-50
        "
        @click="openFileDialog"
    >
        <input
            ref="inputRef"
            type="file"
            class="hidden"
            :accept="accept"
            :multiple="multiple"
            @change="onFileChange"
        >

        <i
            v-if="icon_visible"
            class="fa-solid fa-cloud-arrow-up text-lg"
        />

        <span v-if="caption">
            {{ caption }}
        </span>
    </button>
</template>
