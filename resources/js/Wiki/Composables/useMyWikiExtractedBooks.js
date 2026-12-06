/*
 * File: resources/js/Wiki/Composables/useMyWikiExtractedBooks.js
 * Versione componente: 1.1.0
 * Aggiornamento: 2026-12-02
 * Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Composables/useMyWikiExtractedBooks.js
 * Versione storica di riferimento: 1.1.0
 * Scopo: --------------------------------------------------------------------------
 * Dipendenze: vue, ../Services/MyWikiApi.js, ../Utilities/wikiTree.js
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/*
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/Wiki/Composables/useMyWikiExtractedBooks.js
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.1.0
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Carica in sola lettura una selezione di libri dalla Wiki pubblicata.
|
*/

import { computed, ref } from 'vue'
import { MyWikiApi } from '../Services/MyWikiApi.js'
import { flattenWikiTree, normalizeWikiTree, wikiNodePath } from '../Utilities/wikiTree.js'

const normalizeTitle = value => String(value ?? '')
    .trim()
    .replace(/\s+/g, ' ')
    .toLocaleLowerCase('it-IT')

const errorMessage = reason => reason.response?.data?.message
    ?? reason.message
    ?? 'Caricamento dei libri Wiki non completato.'

export function useMyWikiExtractedBooks() {
    const version = ref(null)
    const nodes = ref([])
    const missingBooks = ref([])
    const selectedNode = ref(null)
    const chapterDocuments = ref([])
    const extractedBooks = ref([])
    const html = ref('')
    const loading = ref(false)
    const contentLoading = ref(false)
    const error = ref(null)

    const allNodes = computed(() => flattenWikiTree(nodes.value))
    const breadcrumbs = computed(() => wikiNodePath(nodes.value, selectedNode.value?.id))

    const chapterFor = node => {
        if (!node) return null
        if (node.type === 'capitolo') return node
        if (node.type !== 'paragrafo') return null

        return allNodes.value.find(candidate => candidate.type === 'capitolo'
            && candidate.join.wiki_libro_id === node.join.wiki_libro_id
            && candidate.data.id === node.join.wiki_capitolo_id) ?? null
    }

    const loadContent = async node => {
        chapterDocuments.value = []
        html.value = ''
        const chapter = chapterFor(node)

        if (!chapter) {
            if (node?.type === 'paragrafo' && node.revision?.id) {
                html.value = (await MyWikiApi.revisionContent(node.revision.id)).html ?? ''
            }
            return
        }

        const loadedChapter = extractedBooks.value
            .flatMap(book => book.chapters)
            .find(item => item.node.id === chapter.id)

        chapterDocuments.value = loadedChapter?.paragraphs
            ?? await Promise.all(chapter.children.map(async paragraph => ({
                node: paragraph,
                html: paragraph.revision?.id
                    ? (await MyWikiApi.revisionContent(paragraph.revision.id)).html ?? ''
                    : '',
            })))

        if (node?.type === 'paragrafo') {
            html.value = chapterDocuments.value.find(document => document.node.id === node.id)?.html ?? ''
        }
    }

    const loadExtractedBooks = async () => {
        extractedBooks.value = await Promise.all(nodes.value.map(async book => ({
            node: book,
            chapters: await Promise.all(book.children.map(async chapter => ({
                node: chapter,
                paragraphs: await Promise.all(chapter.children.map(async paragraph => ({
                    node: paragraph,
                    html: paragraph.revision?.id
                        ? (await MyWikiApi.revisionContent(paragraph.revision.id)).html ?? ''
                        : '',
                }))),
            }))),
        })))
    }

    const selectNode = async node => {
        selectedNode.value = node ?? null
        contentLoading.value = true
        error.value = null

        try {
            await loadContent(node)
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        } finally {
            contentLoading.value = false
        }
    }

    const activateVisibleNode = node => {
        if (!node || node.id === selectedNode.value?.id) return
        selectedNode.value = node
        html.value = chapterDocuments.value.find(document => document.node.id === node.id)?.html ?? ''
    }

    const load = async (books, treeSource = 'wiki') => {
        loading.value = true
        error.value = null
        version.value = null
        nodes.value = []
        missingBooks.value = []
        selectedNode.value = null
        chapterDocuments.value = []
        extractedBooks.value = []
        html.value = ''

        try {
            const requestedBooks = [...new Map(
                books
                    .map(title => ({ title: String(title ?? '').trim(), normalized: normalizeTitle(title) }))
                    .filter(book => book.normalized)
                    .map(book => [book.normalized, book]),
            ).values()]
            const payload = treeSource === 'guida'
                ? await MyWikiApi.guideTree()
                : await MyWikiApi.currentTree()
            const availableBooks = normalizeWikiTree(payload)

            if (treeSource === 'guida' && !requestedBooks.length) {
                version.value = payload.versione
                nodes.value = availableBooks

                await loadExtractedBooks()
                const firstChapter = allNodes.value.find(node => node.type === 'capitolo')
                const firstParagraph = allNodes.value.find(node => node.type === 'paragrafo')
                await selectNode(firstChapter ?? firstParagraph ?? nodes.value[0] ?? null)

                return
            }

            const booksByTitle = availableBooks.reduce((map, book) => {
                const title = normalizeTitle(book.data.titolo)
                map.set(title, [...(map.get(title) ?? []), book])
                return map
            }, new Map())

            const ambiguous = requestedBooks.filter(book => (booksByTitle.get(book.normalized)?.length ?? 0) > 1)
            if (ambiguous.length) {
                throw new Error(`Titolo libro Wiki ambiguo: ${ambiguous.map(book => book.title).join(', ')}.`)
            }

            version.value = payload.versione
            nodes.value = requestedBooks.flatMap(book => booksByTitle.get(book.normalized) ?? [])
            missingBooks.value = requestedBooks
                .filter(book => !booksByTitle.has(book.normalized))
                .map(book => book.title)

            await loadExtractedBooks()
            const firstChapter = allNodes.value.find(node => node.type === 'capitolo')
            const firstParagraph = allNodes.value.find(node => node.type === 'paragrafo')
            await selectNode(firstChapter ?? firstParagraph ?? nodes.value[0] ?? null)
        } catch (reason) {
            error.value = errorMessage(reason)
            throw reason
        } finally {
            loading.value = false
        }
    }

    return {
        version,
        nodes,
        missingBooks,
        selectedNode,
        chapterDocuments,
        extractedBooks,
        html,
        loading,
        contentLoading,
        error,
        breadcrumbs,
        load,
        selectNode,
        activateVisibleNode,
    }
}
