<!--
File: resources/js/Wiki/MyWikiLegacy.vue
Versione componente: 1.1.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/MyWiki.vue
Versione storica di riferimento: 1.0.0
Scopo: --------------------------------------------------------------------------
Dipendenze: vue, ./Components/MyWikiToolbar.vue, ./Components/MyWikiSidebar.vue, ./Components/MyWikiWorkspace.vue, ./Components/MyWikiInspector.vue, ./Components/MyWikiEmptyState.vue, ./Components/MyWikiNodeFormModal.vue, ./Components/MyWikiVersionCloneModal.vue, ./Composables/useMyWiki.js, ./Composables/useMyWikiLayout.js, ../Modal/useMyModal.js, ./wiki-content.css
Adattamento: Props additive preferencesKey e layoutKey per la configurazione MyDataApp dell’host.
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/Wiki/MyWiki.vue
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.0.0
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Workspace Wiki riutilizzabile per lettura e gestione editoriale.
-->

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import MyWikiToolbar from './Components/MyWikiToolbar.vue'
import MyWikiSidebar from './Components/MyWikiSidebar.vue'
import MyWikiWorkspace from './Components/MyWikiWorkspace.vue'
import MyWikiInspector from './Components/MyWikiInspector.vue'
import MyWikiEmptyState from './Components/MyWikiEmptyState.vue'
import MyWikiNodeFormModal from './Components/MyWikiNodeFormModal.vue'
import MyWikiVersionCloneModal from './Components/MyWikiVersionCloneModal.vue'
import { useMyWiki } from './Composables/useMyWiki.js'
import { useMyWikiLayout } from './Composables/useMyWikiLayout.js'
import { useMyModal } from '../Modal/useMyModal.js'
import './wiki-content.css'

const props = defineProps({
    editor: { type: Boolean, default: false },
    preferencesKey: { type: String, default: 'wiki_preferences' },
    layoutKey: { type: String, default: 'wiki_layout' },
    versionId: { type: [Number, String], default: null },
    onlyVisible: { type: Boolean, default: true },
    showRoleSimulator: { type: Boolean, default: false },
})

const emit = defineEmits(['node-action', 'node-drop', 'loaded', 'error'])
const simulatedRole = ref(props.editor ? 'editor' : 'viewer')
const editor = computed(() => {
    if (!props.showRoleSimulator) return props.editor

    return simulatedRole.value === 'editor'
})
const wiki = useMyWiki({ editor, preferencesKey: props.preferencesKey })
const panel = useMyWikiLayout({ storageKey: props.layoutKey })
const modal = useMyModal()
const search = defineModel('search', { type: String, default: '' })
const nodeModal = ref({ open: false, operation: null, node: null })
const cloneModalOpen = ref(false)
const orphanCheckDone = ref(false)
const maintenance = ref(false)
const restoreInput = ref(null)

const versionIsEditable = computed(() => {
    return editor.value
        && wiki.version.value?.stato === 'draft'
        && !wiki.version.value?.locked_at
})

const canEditContent = computed(() => versionIsEditable.value && wiki.selectedNode.value?.type === 'paragrafo')
const publishBlockedReason = computed(() => {
    const books = wiki.nodes.value
    const paragraphs = books.flatMap(book => book.children.flatMap(chapter => chapter.children))
    const visibleParagraphs = paragraphs.filter(node => node.join.visibile)

    if (!books.length) return 'Aggiungi almeno un libro prima di pubblicare.'
    if (!visibleParagraphs.length) return 'Aggiungi almeno un paragrafo visibile prima di pubblicare.'
    if (visibleParagraphs.some(node => !node.revision?.id)) return 'Salva almeno una revisione per ogni paragrafo visibile.'

    return null
})

const load = async () => {
    await Promise.all([
        wiki.loadVersions(),
        wiki.load({
            versionId: props.versionId,
            onlyVisible: editor.value ? props.onlyVisible : true,
            allowDraftFallback: editor.value,
        }),
    ])

    if (!wiki.preferences.value.expandedNodes.length) {
        const expandable = []
        const visit = nodes => nodes.forEach(node => {
            if (node.children.length && (node.join.espanso_default || !expandable.length)) expandable.push(node.id)
            visit(node.children)
        })
        visit(wiki.nodes.value)
        wiki.preferences.value.expandedNodes = expandable
    }
    if (wiki.error.value) emit('error', wiki.error.value)
    else emit('loaded', { version: wiki.version.value, nodes: wiki.nodes.value })
}
const formatBytes = bytes => {
    if (bytes < 1024) return `${bytes} B`
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}
const checkOrphanFiles = async () => {
    if (!editor.value || orphanCheckDone.value) return
    orphanCheckDone.value = true

    try {
        const files = await wiki.orphanFiles()
        if (!files.length) return

        const list = files.map(file => `• ${file.path} (${formatBytes(file.dimensione)})`).join('\n')
        const confirmed = await modal.confirm({
            title: `${files.length} file Wiki orfani`,
            message: `I seguenti file non risultano collegati ad alcuna revisione o allegato:\n\n${list}\n\nVuoi eliminarli definitivamente?`,
            confirmText: 'Elimina file orfani',
            cancelText: 'Mantieni i file',
            type: 'warning',
            persistent: true,
        })
        if (!confirmed) return

        const result = await wiki.deleteOrphanFiles(files.map(file => file.path))
        await modal.good({
            title: 'Pulizia Wiki completata',
            message: `File eliminati: ${result.eliminati?.length ?? 0}.`,
        })
    } catch (reason) {
        wiki.error.value = reason.response?.data?.message ?? reason.message ?? 'Controllo dei file orfani non completato.'
        emit('error', wiki.error.value)
    }
}
const backupWiki = async () => {
    maintenance.value = true
    wiki.error.value = null
    try {
        await wiki.backup()
    } catch (reason) {
        wiki.error.value = reason.response?.data?.message ?? reason.message ?? 'Backup Wiki non completato.'
        emit('error', wiki.error.value)
    } finally {
        maintenance.value = false
    }
}
const chooseRestore = () => restoreInput.value?.click()
const restoreWiki = async event => {
    const file = event.target.files?.[0]
    event.target.value = ''
    if (!file) return

    const confirmed = await modal.confirm({
        title: 'Ripristina backup Wiki',
        message: `Vuoi ripristinare “${file.name}”? Tutte le versioni, i contenuti e i file Wiki attuali verranno sostituiti. Questa operazione non può essere annullata.`,
        confirmText: 'Ripristina backup',
        cancelText: 'Annulla',
        type: 'error',
        persistent: true,
    })
    if (!confirmed) return

    maintenance.value = true
    wiki.error.value = null
    try {
        const result = await wiki.restore(file)
        wiki.preferences.value.selectedNodeId = null
        orphanCheckDone.value = false
        await load()
        await modal.good({
            title: 'Wiki ripristinata',
            message: `Record ripristinati: ${result.record_ripristinati}. File ripristinati: ${result.file_ripristinati}.`,
        })
    } catch (reason) {
        wiki.error.value = reason.response?.data?.message ?? reason.message ?? 'Restore Wiki non completato.'
        emit('error', wiki.error.value)
        await modal.error({ title: 'Restore non completato', message: wiki.error.value })
    } finally {
        maintenance.value = false
    }
}
const switchVersion = async version => {
    try {
        const changed = await wiki.switchVersion(version)
        if (changed) emit('loaded', { version: wiki.version.value, nodes: wiki.nodes.value })
    } catch {
        emit('error', wiki.error.value)
    }
}

const handleMode = value => {
    if (!canEditContent.value && value !== 'view') return
    wiki.mode.value = value
}

const handleNodeAction = async payload => {
    if (payload.action === 'add-root') {
        wiki.error.value = null
        nodeModal.value = { open: true, operation: 'create-book', node: null }
        return
    }

    if (payload.action === 'duplicate') {
        wiki.error.value = null
        nodeModal.value = { open: true, operation: 'duplicate', node: payload.node }
        return
    }

    if (payload.action === 'add') {
        wiki.error.value = null
        nodeModal.value = { open: true, operation: 'create-child', node: payload.node }
        return
    }

    if (payload.action === 'rename') {
        wiki.error.value = null
        nodeModal.value = { open: true, operation: 'edit', node: payload.node }
        return
    }

    if (payload.action === 'toggle-visibility') {
        wiki.toggleVisibility(payload.node).catch(() => emit('error', wiki.error.value))
        return
    }

    if (payload.action === 'unlink') {
        const descendants = payload.node.children?.length ? ' Verranno scollegati anche tutti i nodi contenuti.' : ''
        const confirmed = await modal.confirm({
            title: 'Scollega dalla versione',
            message: `Vuoi scollegare “${payload.node.data.titolo}” dalla versione?${descendants}`,
            confirmText: 'Scollega',
            cancelText: 'Annulla',
            type: 'error',
        })
        if (!confirmed) return
        wiki.unlinkNode(payload.node).catch(() => emit('error', wiki.error.value))
        return
    }

    if (payload.action === 'delete') {
        const content = payload.node.children?.length
            ? ' Verranno eliminati anche tutti i sottoelementi, le revisioni, gli allegati e i file appartenenti a questa versione.'
            : ' Verranno eliminate anche revisioni, allegati e file appartenenti a questa versione.'
        const confirmed = await modal.confirm({
            title: `Elimina definitivamente ${payload.node.type}`,
            message: `Vuoi eliminare definitivamente “${payload.node.data.titolo}”?${content} Questa operazione non può essere annullata.`,
            confirmText: 'Elimina definitivamente',
            cancelText: 'Annulla',
            type: 'error',
            persistent: true,
        })
        if (!confirmed) return
        wiki.deleteNode(payload.node).catch(() => emit('error', wiki.error.value))
        return
    }

    emit('node-action', payload)
}
const handleNodeDrop = payload => {
    wiki.moveNode(payload)
        .then(() => emit('node-drop', payload))
        .catch(() => emit('error', wiki.error.value))
}
const publishVersion = async () => {
    if (wiki.dirty.value) return
    const confirmed = await modal.confirm({
        title: 'Pubblica versione Wiki',
        message: `Vuoi pubblicare la versione “${wiki.version.value?.versione}” e renderla la Wiki corrente? Le altre versioni saranno depubblicate e questa versione non sarà più modificabile.`,
        confirmText: 'Pubblica',
        cancelText: 'Annulla',
        type: 'warning',
    })
    if (!confirmed) return

    try {
        await wiki.publishVersion()
        await wiki.loadVersions()
        emit('loaded', { version: wiki.version.value, nodes: wiki.nodes.value })
    } catch {
        emit('error', wiki.error.value)
    }
}
const unpublishVersion = async () => {
    const confirmed = await modal.confirm({
        title: 'Depubblica versione Wiki',
        message: `Vuoi depubblicare la versione “${wiki.version.value?.versione}”? La Wiki non sarà visibile ai viewer finché non verrà pubblicata una versione.`,
        confirmText: 'Depubblica',
        cancelText: 'Annulla',
        type: 'warning',
    })
    if (!confirmed) return

    try {
        await wiki.unpublishVersion()
        await wiki.loadVersions()
        emit('loaded', { version: wiki.version.value, nodes: wiki.nodes.value })
    } catch {
        emit('error', wiki.error.value)
    }
}
const cloneVersion = async payload => {
    try {
        await wiki.cloneVersion(payload)
        await wiki.loadVersions()
        cloneModalOpen.value = false
        emit('loaded', { version: wiki.version.value, nodes: wiki.nodes.value })
    } catch {
        emit('error', wiki.error.value)
    }
}
const deleteVersion = async () => {
    const confirmed = await modal.confirm({
        title: 'Elimina definitivamente la versione',
        message: `Vuoi eliminare definitivamente la versione “${wiki.version.value?.versione}”? Verranno rimossi struttura, revisioni, allegati e file associati. I cloni derivati resteranno disponibili. Questa operazione non può essere annullata.`,
        confirmText: 'Elimina definitivamente',
        cancelText: 'Annulla',
        type: 'error',
        persistent: true,
    })
    if (!confirmed) return

    try {
        await wiki.deleteVersion()
        emit('loaded', { version: wiki.version.value, nodes: wiki.nodes.value })
    } catch {
        emit('error', wiki.error.value)
    }
}
const handleVersionAction = async ({ action, version }) => {
    const changed = await wiki.switchVersion(version)
    if (!changed) return

    if (action === 'publish') {
        if (publishBlockedReason.value) {
            await modal.warning({
                title: 'Versione non pubblicabile',
                message: publishBlockedReason.value,
            })
            return
        }
        return publishVersion()
    }
    if (action === 'unpublish') return unpublishVersion()
    if (action === 'clone') {
        wiki.error.value = null
        cloneModalOpen.value = true
        return
    }
    if (action === 'delete') return deleteVersion()
}
const changeSimulatedRole = async role => {
    if (role === simulatedRole.value) return
    if (wiki.dirty.value) {
        const confirmed = await modal.confirm({
            title: 'Modifiche non salvate',
            message: 'Il cambio di ruolo scarterà le modifiche non salvate. Vuoi continuare?',
            confirmText: 'Cambia ruolo',
            cancelText: 'Resta in modifica',
            type: 'warning',
        })
        if (!confirmed) return
        wiki.discardChanges()
    }

    simulatedRole.value = role
    wiki.mode.value = 'view'
    await load()
    if (role === 'editor') {
        orphanCheckDone.value = false
        await checkOrphanFiles()
    }
}
const createFirstBook = async payload => {
    try {
        await wiki.createFirstBook(payload)
        emit('loaded', { version: wiki.version.value, nodes: wiki.nodes.value })
    } catch {
        emit('error', wiki.error.value)
    }
}
const submitNodeModal = async payload => {
    try {
        if (nodeModal.value.operation === 'duplicate') await wiki.duplicateNode(nodeModal.value.node, payload)
        else if (nodeModal.value.operation === 'create-child') await wiki.createChild(nodeModal.value.node, payload)
        else if (nodeModal.value.operation === 'edit') await wiki.updateNode(nodeModal.value.node, payload)
        else await wiki.createBook(payload)

        nodeModal.value = { open: false, operation: null, node: null }
        emit('loaded', { version: wiki.version.value, nodes: wiki.nodes.value })
    } catch {
        emit('error', wiki.error.value)
    }
}

onMounted(async () => {
    await load()
    await checkOrphanFiles()
})
watch(() => props.versionId, () => load())
</script>

<template>
    <section class="relative flex h-full min-h-0 min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <MyWikiToolbar
            :editor="canEditContent"
            :wiki-editor="editor"
            :can-publish="versionIsEditable"
            :publish-blocked-reason="publishBlockedReason"
            :mode="wiki.mode.value"
            :version="wiki.version.value"
            :dirty="wiki.dirty.value"
            :saving="wiki.saving.value"
            :maintenance="maintenance"
            :search="search"
            :show-role-simulator="showRoleSimulator"
            :simulated-role="simulatedRole"
            @update:mode="handleMode"
            @update:search="search = $event"
            @update:simulated-role="changeSimulatedRole"
            @refresh="load"
            @save="wiki.save()"
            @publish="publishVersion"
            @backup="backupWiki"
            @restore="chooseRestore"
        />
        <input ref="restoreInput" type="file" accept=".zip,application/zip" class="hidden" @change="restoreWiki" />

        <div v-if="wiki.error.value" class="shrink-0 border-b border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-700">
            <i class="fa-solid fa-triangle-exclamation mr-2" />{{ wiki.error.value }}
        </div>

        <div class="flex min-h-0 min-w-0 flex-1 overflow-hidden">
            <div v-if="panel.layout.value.leftOpen" class="hidden h-full min-h-0 shrink-0 md:block" :style="{ width: `${panel.leftWidth.value}px` }">
                <MyWikiSidebar
                    :nodes="wiki.nodes.value"
                    :selected-id="wiki.selectedNode.value?.id"
                    :editor="versionIsEditable"
                    :search="search"
                    :expanded-ids="wiki.preferences.value.expandedNodes"
                    @update:expanded-ids="wiki.preferences.value.expandedNodes = $event"
                    @select="wiki.selectNode"
                    @node-action="handleNodeAction"
                    @node-drop="handleNodeDrop"
                    @collapse="panel.toggle('left')"
                />
            </div>

            <div v-else class="hidden h-full w-10 shrink-0 border-r border-slate-200 bg-white md:flex md:flex-col md:items-center">
                <button class="mt-2 flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-cyan-50 hover:text-cyan-700" title="Apri navigazione" @click="panel.toggle('left')"><i class="fa-solid fa-angles-right" /></button>
                <span class="mt-4 [writing-mode:vertical-rl] text-[10px] font-bold uppercase tracking-widest text-slate-300">Navigazione</span>
            </div>

            <button
                v-if="panel.layout.value.leftOpen"
                class="group relative hidden h-full w-1 shrink-0 cursor-col-resize bg-slate-200 transition hover:bg-cyan-500 md:block"
                title="Trascina per ridimensionare; doppio click per ripristinare"
                @pointerdown.prevent="panel.startResize('left', $event)"
                @dblclick="panel.resetWidth('left')"
            ><span class="absolute left-1/2 top-1/2 h-10 w-1 -translate-x-1/2 -translate-y-1/2 rounded bg-slate-300 group-hover:bg-cyan-600" /></button>

            <MyWikiEmptyState
                v-if="!wiki.nodes.value.length"
                class="min-w-0 flex-1"
                :editor="editor"
                :version="wiki.version.value"
                :saving="wiki.saving.value"
                @create="createFirstBook"
            />

            <MyWikiWorkspace
                v-else
                class="min-w-0 flex-1"
                :node="wiki.selectedNode.value"
                :documents="wiki.chapterDocuments.value"
                :html="wiki.html.value"
                :mode="wiki.mode.value"
                :breadcrumbs="wiki.breadcrumbs.value"
                :loading="wiki.contentLoading.value"
                @update:html="wiki.html.value = $event"
                @select="wiki.selectNode"
                @activate="wiki.activateVisibleNode"
            />

            <button
                v-if="editor && panel.layout.value.rightOpen"
                class="group relative hidden h-full w-1 shrink-0 cursor-col-resize bg-slate-200 transition hover:bg-cyan-500 lg:block"
                title="Trascina per ridimensionare; doppio click per ripristinare"
                @pointerdown.prevent="panel.startResize('right', $event)"
                @dblclick="panel.resetWidth('right')"
            ><span class="absolute left-1/2 top-1/2 h-10 w-1 -translate-x-1/2 -translate-y-1/2 rounded bg-slate-300 group-hover:bg-cyan-600" /></button>

            <div v-if="editor && panel.layout.value.rightOpen" class="hidden h-full min-h-0 shrink-0 lg:block" :style="{ width: `${panel.rightWidth.value}px` }">
                <MyWikiInspector
                    :node="wiki.selectedNode.value"
                    :version="wiki.version.value"
                    :versions="wiki.versions.value"
                    :dirty="wiki.dirty.value"
                    :editor="editor"
                    :saving="wiki.saving.value"
                    :can-publish="versionIsEditable && !publishBlockedReason"
                    :publish-blocked-reason="publishBlockedReason"
                    :sections="wiki.preferences.value.inspectorSections"
                    @update:sections="wiki.preferences.value.inspectorSections = $event"
                    @select-version="switchVersion"
                    @version-action="handleVersionAction"
                    @collapse="panel.toggle('right')"
                />
            </div>

            <div v-else-if="editor" class="hidden h-full w-10 shrink-0 border-l border-slate-200 bg-white lg:flex lg:flex-col lg:items-center">
                <button class="mt-2 flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-cyan-50 hover:text-cyan-700" title="Apri dettagli" @click="panel.toggle('right')"><i class="fa-solid fa-angles-left" /></button>
                <span class="mt-4 [writing-mode:vertical-rl] text-[10px] font-bold uppercase tracking-widest text-slate-300">Dettagli</span>
            </div>
        </div>

        <div v-if="wiki.loading.value" class="absolute inset-0 z-40 flex items-center justify-center bg-white/80 backdrop-blur-sm">
            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-4 text-sm font-semibold text-slate-600 shadow-xl"><i class="fa-solid fa-spinner fa-spin mr-3 text-cyan-600" />Caricamento Wiki…</div>
        </div>

        <MyWikiNodeFormModal
            :open="nodeModal.open"
            :operation="nodeModal.operation"
            :node="nodeModal.node"
            :siblings="wiki.nodes.value"
            :loading="wiki.saving.value"
            :error="wiki.error.value"
            @close="nodeModal = { open: false, operation: null, node: null }"
            @submit="submitNodeModal"
        />

        <MyWikiVersionCloneModal
            :open="cloneModalOpen"
            :version="wiki.version.value"
            :loading="wiki.saving.value"
            :error="wiki.error.value"
            @close="cloneModalOpen = false"
            @submit="cloneVersion"
        />
    </section>
</template>
