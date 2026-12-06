<!--
File: resources/js/File/MyFileDropField.vue
Versione componente: 1.1.0
Aggiornamento: 2026-12-04
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/File/MyFileDropField.vue
Versione storica di riferimento: 1.0.0
Scopo: Campo file drag & drop riutilizzabile basato su MyDnD.
Dipendenze: vue, ../DragDrop/MyDnD.vue, ./MyFilePicker.vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

/**
 * File: resources/js/File/MyFileDropField.vue
 * Versione storica: 1.0.0
 * Data: 2026-07-07
 * Scopo:
 * Campo file drag & drop riutilizzabile basato su MyDnD.
 */

import { computed, ref } from 'vue'
import MyDnD from '../DragDrop/MyDnD.vue'
import MyFilePicker from './MyFilePicker.vue'

const model = defineModel({
    type: [File, null],
    default: null,
})

const rawProps = defineProps({
    title: {
        type: String,
        default: 'Carica file',
    },
    description: {
        type: String,
        default: 'Trascina qui il file oppure selezionalo.',
    },
    emptyLabel: {
        type: String,
        default: 'Nessun file selezionato',
    },
    existingLabel: {
        type: String,
        default: null,
    },
    accept: {
        type: Array,
        default: () => [],
    },
    multiple: {
        type: Boolean,
        default: false,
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
const props = useMyConfigProps(rawProps, {"maxSizeMb":"files.drop_max_mib"})

const emit = defineEmits([
    'dropped',
    'rejected',
    'error',
])

const rejectMessage = ref(null)
const dndRef = ref(null)

const fileLabel = computed(() => {
    if (model.value) {
        return model.value.name
    }

    if (props.existingLabel) {
        return props.existingLabel
    }

    return props.emptyLabel
})

function onDropped(payload) {
    rejectMessage.value = null

    model.value = payload.files?.[0] ?? null

    emit('dropped', payload)
}

function onRejected(payload) {
    const reason = payload.rejectReason

    if (reason === 'type') {
        rejectMessage.value = 'Formato file non valido.'
    } else if (reason === 'size') {
        rejectMessage.value = 'File troppo grande.'
    } else if (reason === 'multiple') {
        rejectMessage.value = 'È ammesso un solo file.'
    } else {
        rejectMessage.value = 'File non accettato.'
    }

    emit('rejected', payload)
    emit('error', rejectMessage.value)
}

function clearFile() {
    if (!props.editable || props.loading) {
        return
    }

    model.value = null
    rejectMessage.value = null
}

function onFileSelected(payload) {
    dndRef.value?.selectFiles(payload.files)
}
</script>

<template>
    <div class="space-y-3">
        <MyDnD
            ref="dndRef"
            :disabled="!editable || loading"
            :accept="accept"
            :multiple="multiple"
            :max-size-mb="props.maxSizeMb"
            :loading="loading"
            :success="success"
            :error="error || Boolean(rejectMessage)"
            @dropped="onDropped"
            @rejected="onRejected"
        >
            <template #default="{ drop, ui, overlayVisible, overlayText }">
                <div
                    v-bind="drop"
                    class="relative flex min-h-40 items-center justify-center rounded-xl border-2 border-dashed p-6 text-center"
                    :class="[
                        ui.dropZoneClass,
                        editable ? 'cursor-pointer' : 'cursor-not-allowed opacity-70',
                    ]"
                >
                    <div>
                        <div class="text-sm font-semibold text-gray-800">
                            {{ title }}
                        </div>

                        <div class="mt-1 text-xs text-gray-500">
                            {{ description }}
                        </div>

                        <div class="mt-3 rounded-lg bg-gray-100 px-3 py-2 text-xs text-gray-700">
                            {{ fileLabel }}
                        </div>

                        <MyFilePicker
                            class="mt-3"
                            :enabled="editable && !loading"
                            caption="Seleziona file"
                            title="Seleziona file dal dispositivo"
                            :mime="accept"
                            :multiple="multiple"
                            @click.stop
                            @file_selected="onFileSelected"
                        />

                        <button
                            v-if="model && editable"
                            type="button"
                            class="mt-3 rounded-lg border bg-white px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                            :disabled="loading"
                            @click.stop="clearFile"
                        >
                            Rimuovi selezione
                        </button>
                    </div>

                    <div
                        v-if="overlayVisible"
                        :class="ui.overlayClass"
                    >
                        {{ overlayText }}
                    </div>
                </div>
            </template>
        </MyDnD>

        <div
            v-if="rejectMessage"
            class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800"
        >
            {{ rejectMessage }}
        </div>
    </div>
</template>
