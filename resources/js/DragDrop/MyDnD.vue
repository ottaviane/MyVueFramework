<!--
File: resources/js/DragDrop/MyDnD.vue
Versione componente: 2.4.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/DragDrop/MyDnD.vue
Versione storica di riferimento: 2.4.0
Scopo: Componente headless per Drag & Drop.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<script setup>
/**
 * File: resources/js/DragDrop/MyDnD.vue
 * Versione storica: 2.4.0
 * Data: 2026-07-18
 *
 * Scopo:
 *   Componente headless per Drag & Drop.
 *
 * Compatibilità:
 *   Mantiene:
 *   - drop
 *   - drag
 *   - state
 *   - isDragging
 *   - canDrop
 *   - @dropped
 *   - @rejected
 *
 * Nuovo:
 *   - loading esterno
 *   - success/error esterni
 *   - validazione MIME/estensione più robusta
 *   - validazione dimensione file
 *   - classi UI pronte ma opzionali
 *   - overlay state per animazioni nel componente padre
 *   - drop di dati generici senza alterare il comportamento file esistente
 *   - modalità files | data | auto
 *   - filtro dragType e validazione personalizzata dei dati
 */

import { computed, ref } from 'vue'

const props = defineProps({
    disabled: { type: Boolean, default: false },

    accept: {
        type: Array,
        default: () => [],
    },

    multiple: { type: Boolean, default: true },

    dropMode: {
        type: String,
        default: 'files',
        validator: value => ['files', 'data', 'auto'].includes(value),
    },

    acceptDragTypes: {
        type: Array,
        default: () => [],
    },

    validateDragData: {
        type: Function,
        default: null,
    },

    maxSizeMb: {
        type: [Number, null],
        default: null,
    },

    preventDefault: { type: Boolean, default: true },
    stopPropagation: { type: Boolean, default: true },

    dropEffect: {
        type: String,
        default: 'copy',
    },

    draggable: { type: Boolean, default: false },

    dragData: {
        type: [String, Number, Object, Array, Boolean, null],
        default: null,
    },

    dragType: {
        type: String,
        default: 'text/plain',
    },

    effectAllowed: {
        type: String,
        default: 'copyMove',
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

    useDefaultClasses: {
        type: Boolean,
        default: true,
    },
})

const emit = defineEmits([
    'drag-enter',
    'drag-over',
    'dragged',
    'drag-leave',
    'dropped',
    'rejected',
    'drag-start',
    'drag-end',
])

const isDragging = ref(false)
const isDraggingSource = ref(false)
const dragDepth = ref(0)
const canDrop = ref(false)
const rejectReason = ref(null)

const extensionMimeMap = {
    '.pdf': ['application/pdf'],
    '.jpg': ['image/jpeg'],
    '.jpeg': ['image/jpeg'],
    '.png': ['image/png'],
    '.gif': ['image/gif'],
    '.webp': ['image/webp'],
    '.txt': ['text/plain'],
    '.csv': ['text/csv', 'application/vnd.ms-excel'],
    '.json': ['application/json'],
    '.xml': ['application/xml', 'text/xml'],
    '.zip': ['application/zip', 'application/x-zip-compressed'],
    '.odt': ['application/vnd.oasis.opendocument.text'],
    '.ods': ['application/vnd.oasis.opendocument.spreadsheet'],
    '.odp': ['application/vnd.oasis.opendocument.presentation'],
    '.doc': ['application/msword'],
    '.docx': ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    '.xls': ['application/vnd.ms-excel'],
    '.xlsx': ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
}

const state = computed(() => ({
    isDragging: isDragging.value,
    isDraggingSource: isDraggingSource.value,
    canDrop: canDrop.value,
    disabled: props.disabled,
    draggable: props.draggable,
    loading: props.loading,
    success: props.success,
    error: props.error,
    rejectReason: rejectReason.value,
    dropMode: props.dropMode,
    status: status.value,
}))

const status = computed(() => {
    if (props.disabled) return 'disabled'
    if (props.loading) return 'loading'
    if (props.success) return 'success'
    if (props.error) return 'error'
    if (isDragging.value && canDrop.value) return 'drag-valid'
    if (isDragging.value && !canDrop.value) return 'drag-invalid'

    return 'idle'
})

const overlayVisible = computed(() => {
    return [
        'loading',
        'drag-valid',
        'drag-invalid',
        'success',
        'error',
    ].includes(status.value)
})

const overlayText = computed(() => {
    if (status.value === 'loading') return 'Caricamento in corso...'
    if (status.value === 'drag-valid') {
        return props.dropMode === 'files'
            ? 'Rilascia per caricare'
            : 'Rilascia qui'
    }
    if (status.value === 'drag-invalid') {
        return props.dropMode === 'files'
            ? 'File non valido'
            : 'Elemento non valido'
    }
    if (status.value === 'success') return 'Caricamento completato'
    if (status.value === 'error') return 'Errore caricamento'

    return ''
})

const dropZoneClass = computed(() => {
    if (!props.useDefaultClasses) return ''

    return {
        'transition-all duration-200': true,
        'scale-[1.01] border-blue-500 bg-blue-50 shadow-md ring-2 ring-blue-200':
            status.value === 'drag-valid',
        'scale-[1.01] border-red-500 bg-red-50 shadow-md ring-2 ring-red-200':
            status.value === 'drag-invalid',
        'border-blue-300 bg-blue-50 opacity-80':
            status.value === 'loading',
        'border-green-400 bg-green-50 ring-2 ring-green-200':
            status.value === 'success',
        'border-red-400 bg-red-50 ring-2 ring-red-200':
            status.value === 'error',
        'opacity-60 pointer-events-none':
            props.disabled,
    }
})

const overlayClass = computed(() => {
    if (!props.useDefaultClasses) return ''

    return {
        'pointer-events-none absolute inset-0 z-20 flex items-center justify-center bg-white/80 text-xs font-bold uppercase':
            true,
        'text-blue-800':
            ['loading', 'drag-valid'].includes(status.value),
        'text-red-800':
            ['drag-invalid', 'error'].includes(status.value),
        'text-green-800':
            status.value === 'success',
    }
})

function normalizeEvent(event) {
    if (props.preventDefault) event.preventDefault()
    if (props.stopPropagation) event.stopPropagation()
}

function getFiles(event) {
    return Array.from(event.dataTransfer?.files ?? [])
}

function getItems(event) {
    return Array.from(event.dataTransfer?.items ?? [])
}

function getTypes(event) {
    return Array.from(event.dataTransfer?.types ?? [])
}

function getText(event) {
    return event.dataTransfer?.getData('text/plain') ?? ''
}

function getUri(event) {
    return event.dataTransfer?.getData('text/uri-list') ?? ''
}

function getCustomData(event) {
    return event.dataTransfer?.getData(props.dragType) ?? ''
}

function getJson(event) {
    const raw = getCustomData(event)

    if (!raw) return null

    try {
        return JSON.parse(raw)
    } catch {
        return null
    }
}

function hasFileTransfer(event) {
    if (getFiles(event).length) return true

    return getItems(event).some(item => item.kind === 'file')
}

function resolveDropMode(event) {
    if (props.dropMode !== 'auto') return props.dropMode

    return hasFileTransfer(event) ? 'files' : 'data'
}

function normalizeDragType(value) {
    return String(value ?? '').trim().toLowerCase()
}

function acceptsDragType(event) {
    if (!props.acceptDragTypes.length) return true

    const transferTypes = getTypes(event).map(normalizeDragType)
    const acceptedTypes = props.acceptDragTypes.map(normalizeDragType)

    return acceptedTypes.some(type => transferTypes.includes(type))
}

function hasGenericData(payload) {
    return Boolean(
        payload.customData ||
        payload.text ||
        payload.uri ||
        payload.json !== null ||
        payload.types.length
    )
}

function validateGenericData(payload) {
    if (!acceptsDragType(payload.event)) {
        return {
            valid: false,
            reason: 'type',
        }
    }

    if (!hasGenericData(payload)) {
        return {
            valid: false,
            reason: 'data',
        }
    }

    if (typeof props.validateDragData !== 'function') {
        return {
            valid: true,
            reason: null,
        }
    }

    try {
        const validation = props.validateDragData(payload)

        if (validation === true || validation === undefined) {
            return {
                valid: true,
                reason: null,
            }
        }

        if (validation && typeof validation === 'object') {
            return {
                valid: validation.valid !== false,
                reason: validation.reason ?? null,
            }
        }

        return {
            valid: false,
            reason: typeof validation === 'string'
                ? validation
                : 'data',
        }
    } catch {
        return {
            valid: false,
            reason: 'validation',
        }
    }
}

function serializeDragData() {
    if (props.dragData === null || props.dragData === undefined) return ''
    if (typeof props.dragData === 'string') return props.dragData

    return JSON.stringify(props.dragData)
}

function normalizeAccept(value) {
    return String(value ?? '').trim().toLowerCase()
}

function getFileExtension(file) {
    const name = file?.name ?? ''
    const index = name.lastIndexOf('.')

    if (index === -1) return ''

    return name.substring(index).toLowerCase()
}

function mimeMatches(accept, mime) {
    accept = normalizeAccept(accept)
    mime = normalizeAccept(mime)

    if (!accept || !mime) return false

    if (accept.endsWith('/*')) {
        return mime.startsWith(accept.replace('/*', '/'))
    }

    return mime === accept
}

function extensionMatches(accept, file) {
    accept = normalizeAccept(accept)

    if (!accept.startsWith('.')) return false

    return getFileExtension(file) === accept
}

function acceptedByMappedMime(accept, mime) {
    accept = normalizeAccept(accept)
    mime = normalizeAccept(mime)

    if (!accept.startsWith('.') || !mime) return false

    return extensionMimeMap[accept]?.includes(mime) ?? false
}

function isAccepted(file) {
    if (!props.accept.length) return true

    return props.accept.some((rule) => {
        const accept = normalizeAccept(rule)

        return (
            extensionMatches(accept, file) ||
            mimeMatches(accept, file.type) ||
            acceptedByMappedMime(accept, file.type)
        )
    })
}

function isSizeAccepted(file) {
    if (!props.maxSizeMb) return true

    const maxBytes = props.maxSizeMb * 1024 * 1024

    return file.size <= maxBytes
}

function validateFiles(files) {
    const acceptedFiles = []
    const rejectedFiles = []

    files.forEach((file) => {
        if (!isAccepted(file)) {
            rejectedFiles.push({
                file,
                reason: 'type',
            })

            return
        }

        if (!isSizeAccepted(file)) {
            rejectedFiles.push({
                file,
                reason: 'size',
            })

            return
        }

        acceptedFiles.push(file)
    })

    if (!props.multiple && acceptedFiles.length > 1) {
        const first = acceptedFiles.shift()

        rejectedFiles.push(
            ...acceptedFiles.map((file) => ({
                file,
                reason: 'multiple',
            }))
        )

        return {
            acceptedFiles: first ? [first] : [],
            rejectedFiles,
        }
    }

    return {
        acceptedFiles,
        rejectedFiles,
    }
}

function itemCanMatchAccept(item) {
    if (!props.accept.length) return true

    if (item.kind !== 'file') return true

    return props.accept.some((rule) => {
        const accept = normalizeAccept(rule)

        if (accept.startsWith('.')) {
            return acceptedByMappedMime(accept, item.type)
        }

        return mimeMatches(accept, item.type)
    })
}

function evaluateCanDrop(event) {
    if (props.disabled || props.loading) return false

    if (resolveDropMode(event) === 'data') {
        const valid = acceptsDragType(event)

        rejectReason.value = valid ? null : 'type'

        return valid
    }

    const files = getFiles(event)
    const items = getItems(event)

    rejectReason.value = null

    if (files.length) {
        const { acceptedFiles, rejectedFiles } = validateFiles(files)

        if (rejectedFiles.length) {
            rejectReason.value = rejectedFiles[0].reason
        }

        return acceptedFiles.length > 0 && rejectedFiles.length === 0
    }

    if (items.length) {
        const valid = items.every(itemCanMatchAccept)

        if (!valid) {
            rejectReason.value = 'type'
        }

        return valid
    }

    return true
}

function buildPayload(event, extra = {}) {
    const files = getFiles(event)
    const items = getItems(event)
    const types = getTypes(event)
    const text = getText(event)
    const uri = getUri(event)
    const customData = getCustomData(event)
    const json = getJson(event)

    return {
        event,
        files,
        items,
        types,
        text,
        uri,
        customData,
        json,
        hasFiles: files.length > 0,
        hasData: Boolean(
            customData ||
            text ||
            uri ||
            json !== null ||
            types.length
        ),
        dropMode: resolveDropMode(event),
        isDragging: isDragging.value,
        isDraggingSource: isDraggingSource.value,
        canDrop: canDrop.value,
        rejectReason: rejectReason.value,
        status: status.value,
        ...extra,
    }
}

function resetDropState() {
    dragDepth.value = 0
    isDragging.value = false
    canDrop.value = false
    rejectReason.value = null
}

function onDragEnter(event) {
    normalizeEvent(event)

    if (props.disabled || props.loading) return

    dragDepth.value++
    isDragging.value = true
    canDrop.value = evaluateCanDrop(event)

    emit('drag-enter', buildPayload(event))
}

function onDragOver(event) {
    normalizeEvent(event)

    if (props.disabled || props.loading) return

    canDrop.value = evaluateCanDrop(event)

    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = canDrop.value
            ? props.dropEffect
            : 'none'
    }

    const payload = buildPayload(event)

    emit('drag-over', payload)
    emit('dragged', payload)
}

function onDragLeave(event) {
    normalizeEvent(event)

    if (props.disabled || props.loading) return

    dragDepth.value--

    if (dragDepth.value <= 0) {
        resetDropState()
    }

    emit('drag-leave', buildPayload(event))
}

function onDrop(event) {
    normalizeEvent(event)

    if (props.disabled || props.loading) return

    const resolvedMode = resolveDropMode(event)

    if (resolvedMode === 'data') {
        const payload = buildPayload(event, {
            dropMode: resolvedMode,
        })
        const validation = validateGenericData(payload)

        payload.hasData = hasGenericData(payload)
        payload.rejectReason = validation.reason
        rejectReason.value = validation.reason

        resetDropState()

        if (!validation.valid) {
            emit('rejected', payload)

            return
        }

        emit('dropped', payload)

        return
    }

    let files = getFiles(event)

    if (!props.multiple) {
        files = files.slice(0, 1)
    }

    const { acceptedFiles, rejectedFiles } = validateFiles(files)

    rejectReason.value = rejectedFiles[0]?.reason ?? null

    const payload = buildPayload(event, {
        files: acceptedFiles,
        rejectedFiles,
        hasFiles: acceptedFiles.length > 0,
        dropMode: resolvedMode,
        hasRejectedFiles: rejectedFiles.length > 0,
        rejectReason: rejectReason.value,
    })

    resetDropState()

    if (rejectedFiles.length || !acceptedFiles.length) {
        emit('rejected', payload)

        return
    }

    emit('dropped', payload)
}

function selectFiles(selectedFiles = []) {
    if (props.disabled || props.loading) return

    let files = Array.from(selectedFiles)

    if (!props.multiple) {
        files = files.slice(0, 1)
    }

    const { acceptedFiles, rejectedFiles } = validateFiles(files)

    rejectReason.value = rejectedFiles[0]?.reason ?? null

    const payload = {
        event: null,
        files: acceptedFiles,
        rejectedFiles,
        items: [],
        types: [],
        hasFiles: acceptedFiles.length > 0,
        hasData: false,
        dropMode: 'files',
        hasRejectedFiles: rejectedFiles.length > 0,
        rejectReason: rejectReason.value,
        status: status.value,
    }

    if (rejectedFiles.length || !acceptedFiles.length) {
        emit('rejected', payload)

        return
    }

    emit('dropped', payload)
}

defineExpose({ selectFiles })

function onDragStart(event) {
    if (props.disabled || !props.draggable || props.loading) {
        event.preventDefault()

        return
    }

    isDraggingSource.value = true

    const serialized = serializeDragData()

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = props.effectAllowed
        event.dataTransfer.setData(props.dragType, serialized)

        if (props.dragType !== 'text/plain') {
            event.dataTransfer.setData('text/plain', serialized)
        }
    }

    emit('drag-start', {
        event,
        data: props.dragData,
        serialized,
        type: props.dragType,
        isDraggingSource: isDraggingSource.value,
    })
}

function onDragEnd(event) {
    normalizeEvent(event)

    resetDropState()
    isDraggingSource.value = false

    emit('drag-end', buildPayload(event))
}

const drop = computed(() => ({
    onDragenter: onDragEnter,
    onDragover: onDragOver,
    onDragleave: onDragLeave,
    onDrop,
    onDragend: onDragEnd,
}))

const drag = computed(() => ({
    draggable: props.draggable && !props.disabled && !props.loading,
    onDragstart: onDragStart,
    onDragend: onDragEnd,
}))

const ui = computed(() => ({
    status: status.value,
    overlayVisible: overlayVisible.value,
    overlayText: overlayText.value,
    dropZoneClass: dropZoneClass.value,
    overlayClass: overlayClass.value,
    rejectReason: rejectReason.value,
}))
</script>

<template>
    <slot
        :drop="drop"
        :drag="drag"
        :state="state"
        :ui="ui"
        :status="status"
        :overlay-visible="overlayVisible"
        :overlay-text="overlayText"
        :drop-zone-class="dropZoneClass"
        :overlay-class="overlayClass"
        :is-dragging="isDragging"
        :is-dragging-source="isDraggingSource"
        :can-drop="canDrop"
        :is-loading="loading"
        :is-success="success"
        :is-error="error"
        :reject-reason="rejectReason"
        :disabled="disabled"
    />
</template>
