/*
 * File: resources/js/Wiki/Composables/useMyWiki.js
 * Versione componente: 1.1.0
 * Aggiornamento: 2026-12-02
 * Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Composables/useMyWiki.js
 * Versione storica di riferimento: assente (inizializzazione a 0.1.0)
 * Scopo: Risorsa di supporto useMyWiki.
 * Dipendenze: vue, ../../Data/useMyDataApp.js, ../../Modal/useMyModal.js, ../Services/MyWikiApi.js, ../Utilities/wikiTree.js
 * Adattamento: Chiave delle preferenze configurabile, default wiki_preferences invariato.
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
import { computed, ref } from 'vue'
import { useMyDataApp } from '../../Data/useMyDataApp.js'
import { useMyModal } from '../../Modal/useMyModal.js'
import { MyWikiApi } from '../Services/MyWikiApi.js'
import { flattenWikiTree, normalizeWikiTree, wikiNodePath } from '../Utilities/wikiTree.js'

const errorMessage = reason => {
    const errors = reason.response?.data?.errors
    const firstError = errors && typeof errors === 'object'
        ? Object.values(errors).flat().find(Boolean)
        : null

    return firstError
        ?? reason.response?.data?.message
        ?? reason.message
        ?? 'Operazione non completata.'
}

export function useMyWiki({ editor, preferencesKey = 'wiki_preferences' }) {
    const { use } = useMyDataApp()
    const modal = useMyModal()
    const preferences = use(preferencesKey)
    const version = ref(null)
    const versions = ref([])
    const nodes = ref([])
    const selectedNode = ref(null)
    const html = ref('')
    const originalHtml = ref('')
    const loading = ref(false)
    const contentLoading = ref(false)
    const chapterDocuments = ref([])
    const saving = ref(false)
    const error = ref(null)

    const mode = computed({
        get: () => editor.value ? preferences.value.mode : 'view',
        set: value => { preferences.value.mode = editor.value ? value : 'view' },
    })
    const dirty = computed(() => html.value !== originalHtml.value)
    const discardChanges = () => { originalHtml.value = html.value }
    const allNodes = computed(() => flattenWikiTree(nodes.value))
    const breadcrumbs = computed(() => wikiNodePath(nodes.value, selectedNode.value?.id))

    const loadContent = async node => {
        html.value = ''
        originalHtml.value = ''
        if (node?.type !== 'paragrafo' || !node.revision?.id) return
        contentLoading.value = true
        try {
            const content = await MyWikiApi.revisionContent(node.revision.id)
            html.value = content.html ?? ''
            originalHtml.value = html.value
        } finally {
            contentLoading.value = false
        }
    }

    const chapterFor = node => {
        if (!node) return null
        if (node.type === 'capitolo') return node
        if (node.type !== 'paragrafo') return null

        return allNodes.value.find(candidate => candidate.type === 'capitolo'
            && candidate.join.wiki_libro_id === node.join.wiki_libro_id
            && candidate.data.id === node.join.wiki_capitolo_id) ?? null
    }

    const loadChapter = async node => {
        const chapter = chapterFor(node)
        chapterDocuments.value = []

        if (!chapter) {
            await loadContent(node)
            return
        }

        contentLoading.value = true
        try {
            chapterDocuments.value = await Promise.all(chapter.children.map(async paragraph => ({
                node: paragraph,
                html: paragraph.revision?.id
                    ? (await MyWikiApi.revisionContent(paragraph.revision.id)).html ?? ''
                    : '',
            })))

            const selected = chapterDocuments.value.find(document => document.node.id === node?.id)
            html.value = selected?.html ?? ''
            originalHtml.value = html.value
        } finally {
            contentLoading.value = false
        }
    }

    const selectNode = async node => {
        if (dirty.value) {
            const confirmed = await modal.confirm({
                title: 'Modifiche non salvate',
                message: 'Sono presenti modifiche non salvate. Vuoi scartarle e cambiare nodo?',
                confirmText: 'Scarta modifiche',
                cancelText: 'Continua a modificare',
                type: 'warning',
            })
            if (!confirmed) return false
            discardChanges()
        }
        selectedNode.value = node
        preferences.value.selectedNodeId = node?.id ?? null
        await loadChapter(node)
        return true
    }

    const activateVisibleNode = node => {
        if (!node || node.id === selectedNode.value?.id || dirty.value) return
        selectedNode.value = node
        preferences.value.selectedNodeId = node.id
        const document = chapterDocuments.value.find(item => item.node.id === node.id)
        html.value = document?.html ?? ''
        originalHtml.value = html.value
    }

    const load = async ({ versionId = null, onlyVisible = true, allowDraftFallback = false } = {}) => {
        loading.value = true
        error.value = null
        try {
            let payload

            if (versionId) {
                payload = await MyWikiApi.versionTree(versionId, onlyVisible)
            } else {
                if (allowDraftFallback) {
                    const drafts = await MyWikiApi.versions({ stato: 'draft', per_page: 100 })
                    const draft = drafts.items?.[0] ?? null

                    if (draft) payload = await MyWikiApi.versionTree(draft.id, false)
                }

                if (!payload) {
                    const published = await MyWikiApi.versions({ stato: 'published', per_page: 100 })
                    const current = published.items?.find(item => item.is_current) ?? null

                    if (current) payload = await MyWikiApi.versionTree(current.id, true)
                }

                if (!payload) {
                    version.value = null
                    nodes.value = []
                    selectedNode.value = null
                    html.value = ''
                    originalHtml.value = ''
                    return
                }
            }
            version.value = payload.versione
            nodes.value = normalizeWikiTree(payload)
            const preferred = allNodes.value.find(node => node.id === preferences.value.selectedNodeId)
            const firstParagraph = allNodes.value.find(node => node.type === 'paragrafo')
            await selectNode(preferred ?? firstParagraph ?? nodes.value[0] ?? null)
        } catch (reason) {
            error.value = errorMessage(reason)
        } finally {
            loading.value = false
        }
    }

    const loadVersions = async () => {
        try {
            const params = { per_page: 100 }
            if (!editor.value) params.stato = 'published'
            const payload = await MyWikiApi.versions(params)
            versions.value = payload.items ?? []
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        }
    }

    const switchVersion = async target => {
        if (!target || target.id === version.value?.id) return true
        if (dirty.value) {
            const confirmed = await modal.confirm({
                title: 'Cambia versione Wiki',
                message: 'Il cambio di versione scarterà le modifiche non salvate. Vuoi continuare?',
                confirmText: 'Cambia versione',
                cancelText: 'Resta in modifica',
                type: 'warning',
            })
            if (!confirmed) return false
        }

        mode.value = 'view'
        await load({ versionId: target.id, onlyVisible: !editor.value })
        return !error.value
    }

    const createFirstBook = async ({ version: versionPayload, book: bookPayload }) => {
        saving.value = true
        error.value = null
        try {
            let targetVersion = version.value

            if (!targetVersion) {
                targetVersion = await MyWikiApi.storeVersion(versionPayload)
                version.value = targetVersion
            }

            await MyWikiApi.storeBook(targetVersion.id, bookPayload)
            await load({ versionId: targetVersion.id, onlyVisible: false, allowDraftFallback: true })
            await loadVersions()
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        } finally {
            saving.value = false
        }
    }

    const createBook = async payload => {
        saving.value = true
        error.value = null
        try {
            await MyWikiApi.storeBook(version.value.id, payload)
            await load({ versionId: version.value.id, onlyVisible: false, allowDraftFallback: true })
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        } finally {
            saving.value = false
        }
    }

    const duplicateNode = async (node, payload) => {
        saving.value = true
        error.value = null
        try {
            await MyWikiApi.duplicateNode(node, version.value.id, payload)
            await load({ versionId: version.value.id, onlyVisible: false, allowDraftFallback: true })
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        } finally {
            saving.value = false
        }
    }

    const runTreeMutation = async callback => {
        saving.value = true
        error.value = null
        try {
            await callback()
            await load({ versionId: version.value.id, onlyVisible: false, allowDraftFallback: true })
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        } finally {
            saving.value = false
        }
    }

    const createChild = (parent, payload) => runTreeMutation(() => MyWikiApi.storeChild(version.value.id, parent, payload))
    const updateNode = (node, payload) => runTreeMutation(() => MyWikiApi.updateNode(version.value.id, node, payload))
    const toggleVisibility = node => runTreeMutation(() => MyWikiApi.updateJoin(node.joinId, { visibile: !node.join.visibile }))
    const unlinkNode = node => runTreeMutation(() => MyWikiApi.unlinkNode(node.joinId))
    const deleteNode = node => runTreeMutation(() => MyWikiApi.deleteNode(node.joinId))

    const moveNode = async ({ source: sourceData, target }) => {
        const source = allNodes.value.find(node => node.id === sourceData?.id)
        if (!source || !target || source.id === target.id) return

        await runTreeMutation(async () => {
            if (source.type === 'libro') {
                if (target.type !== 'libro') throw new Error('Un libro può essere riordinato soltanto tra gli altri libri.')
                const ids = nodes.value.map(node => node.joinId).filter(id => id !== source.joinId)
                ids.splice(nodes.value.findIndex(node => node.id === target.id), 0, source.joinId)
                return MyWikiApi.reorder(version.value.id, ids)
            }

            if (source.type === 'capitolo') {
                if (target.type === 'paragrafo') throw new Error('Un capitolo può essere spostato soltanto in un libro o vicino a un altro capitolo.')
                const bookId = target.type === 'libro' ? target.data.id : target.join.wiki_libro_id
                const position = target.type === 'capitolo' ? target.join.ordine : null
                return MyWikiApi.moveChapter(source, bookId, position)
            }

            if (target.type === 'libro') throw new Error('Trascina il paragrafo sopra un capitolo o un altro paragrafo.')
            const bookId = target.join.wiki_libro_id
            const chapterId = target.type === 'capitolo' ? target.data.id : target.join.wiki_capitolo_id
            const position = target.type === 'paragrafo' ? target.join.ordine : null
            return MyWikiApi.moveParagraph(source, bookId, chapterId, position)
        })
    }

    const publishVersion = async () => {
        saving.value = true
        error.value = null
        try {
            const published = await MyWikiApi.publishVersion(version.value.id, true)
            await load({ versionId: published.id, onlyVisible: true })
            mode.value = 'view'
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        } finally {
            saving.value = false
        }
    }

    const unpublishVersion = async () => {
        saving.value = true
        error.value = null
        try {
            const draft = await MyWikiApi.unpublishVersion(version.value.id)
            await load({ versionId: draft.id, onlyVisible: false, allowDraftFallback: true })
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        } finally {
            saving.value = false
        }
    }

    const cloneVersion = async payload => {
        saving.value = true
        error.value = null
        try {
            const draft = await MyWikiApi.cloneVersion(version.value.id, payload)
            await load({ versionId: draft.id, onlyVisible: false, allowDraftFallback: true })
            return draft
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        } finally {
            saving.value = false
        }
    }

    const deleteVersion = async () => {
        saving.value = true
        error.value = null
        try {
            await MyWikiApi.deleteVersion(version.value.id)
            await loadVersions()

            const target = versions.value.find(item => item.is_current)
                ?? versions.value[0]
                ?? null

            await load({
                versionId: target?.id ?? null,
                onlyVisible: !editor.value,
                allowDraftFallback: editor.value,
            })
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        } finally {
            saving.value = false
        }
    }

    const orphanFiles = async () => {
        const payload = await MyWikiApi.orphanFiles()
        return payload.items ?? []
    }

    const deleteOrphanFiles = files => MyWikiApi.deleteOrphanFiles(files)

    const backup = async () => {
        const response = await MyWikiApi.backup()
        const disposition = response.headers['content-disposition'] ?? ''
        const encoded = disposition.match(/filename\*=UTF-8''([^;]+)/i)?.[1]
        const plain = disposition.match(/filename="?([^";]+)"?/i)?.[1]
        const filename = encoded ? decodeURIComponent(encoded) : plain ?? 'wiki_backup.zip'
        const url = URL.createObjectURL(response.data)
        const link = document.createElement('a')
        link.href = url
        link.download = filename
        document.body.appendChild(link)
        link.click()
        link.remove()
        URL.revokeObjectURL(url)
    }

    const restore = file => MyWikiApi.restore(file)

    const save = async ({ title, notes } = {}) => {
        if (!editor.value || selectedNode.value?.type !== 'paragrafo' || !dirty.value) return
        saving.value = true
        error.value = null
        try {
            const revision = await MyWikiApi.storeRevision(version.value.id, selectedNode.value.data.id, {
                titolo: title || selectedNode.value.data.titolo,
                contenuto_html: html.value,
                note: notes || null,
            })
            selectedNode.value.revision = revision
            const document = chapterDocuments.value.find(item => item.node.id === selectedNode.value.id)
            if (document) document.html = html.value
            originalHtml.value = html.value
            mode.value = 'view'
        } catch (reason) {
            error.value = errorMessage(reason)
        } finally {
            saving.value = false
        }
    }

    return { preferences, version, versions, nodes, selectedNode, chapterDocuments, html, loading, contentLoading, saving, error, mode, dirty, breadcrumbs, load, loadVersions, switchVersion, selectNode, activateVisibleNode, discardChanges, save, createFirstBook, createBook, duplicateNode, createChild, updateNode, toggleVisibility, unlinkNode, deleteNode, moveNode, publishVersion, unpublishVersion, cloneVersion, deleteVersion, orphanFiles, deleteOrphanFiles, backup, restore }
}
