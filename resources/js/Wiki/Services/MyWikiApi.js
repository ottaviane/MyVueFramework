/*
 * File: resources/js/Wiki/Services/MyWikiApi.js
 * Versione componente: 1.1.0
 * Aggiornamento: 2026-12-02
 * Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Services/MyWikiApi.js
 * Versione storica di riferimento: assente (inizializzazione a 0.1.0)
 * Scopo: Risorsa di supporto MyWikiApi.
 * Dipendenze: axios
 * Adattamento: Import Axios esplicito; configure({routeResolver, routeNames, adapter}) per scollegare il backend dall’applicazione storica.
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
import axios from 'axios'

const config = { routeResolver: null, routeNames: {} }

const resolveRoute = (name, params) => {
    const target = config.routeNames[name] ?? name
    if (typeof target === 'function') return target(params ?? {})
    const resolver = config.routeResolver ?? globalThis.route
    if (typeof resolver !== 'function') {
        throw new Error('[MyWikiApi] Configurare routeResolver o rendere disponibile Ziggy route().')
    }
    return resolver(target, params)
}

const request = async (config) => {
    const response = await axios({
        headers: { Accept: 'application/json' },
        ...config,
    })

    return response.data?.data ?? response.data
}

export const MyWikiApi = {
    configure(options = {}) {
        if (options.routeResolver !== undefined) config.routeResolver = options.routeResolver
        if (options.routeNames) Object.assign(config.routeNames, options.routeNames)
        // Sostituzione opzionale dei singoli metodi con adapter dell'applicazione.
        if (options.adapter) {
            for (const [name, method] of Object.entries(options.adapter)) {
                if (name !== 'configure' && typeof this[name] === 'function' && typeof method === 'function') {
                    this[name] = method
                }
            }
        }
        return this
    },
    backup() {
        return axios.get(resolveRoute('wiki.maintenance.backup'), {
            headers: { Accept: 'application/zip' },
            responseType: 'blob',
        })
    },

    restore(file) {
        const data = new FormData()
        data.append('backup', file)
        return request({ method: 'post', url: resolveRoute('wiki.maintenance.restore'), data })
    },

    orphanFiles() {
        return request({ method: 'get', url: resolveRoute('wiki.maintenance.orphan-files.index') })
    },

    deleteOrphanFiles(files) {
        return request({ method: 'delete', url: resolveRoute('wiki.maintenance.orphan-files.destroy'), data: { files } })
    },

    versions(params = {}) {
        return request({ method: 'get', url: resolveRoute('wiki.versioni.index'), params })
    },

    storeVersion(payload) {
        return request({ method: 'post', url: resolveRoute('wiki.versioni.store'), data: payload })
    },

    publishVersion(versionId, makeCurrent = true) {
        return request({
            method: 'post',
            url: resolveRoute('wiki.versioni.publish', { versione: versionId }),
            data: { is_current: makeCurrent },
        })
    },

    unpublishVersion(versionId) {
        return request({ method: 'post', url: resolveRoute('wiki.versioni.unpublish', { versione: versionId }) })
    },

    cloneVersion(versionId, payload) {
        return request({ method: 'post', url: resolveRoute('wiki.versioni.clone', { versione: versionId }), data: payload })
    },

    deleteVersion(versionId) {
        return request({ method: 'delete', url: resolveRoute('wiki.versioni.destroy', { versione: versionId }) })
    },

    storeBook(versionId, payload) {
        return request({
            method: 'post',
            url: resolveRoute('wiki.versioni.libri.store', { versione: versionId }),
            data: payload,
        })
    },

    duplicateNode(node, versionId, payload = {}) {
        const routeNames = {
            libro: 'wiki.gerarchia.libri.duplicate',
            capitolo: 'wiki.gerarchia.capitoli.duplicate',
            paragrafo: 'wiki.gerarchia.paragrafi.duplicate',
        }

        return request({
            method: 'post',
            url: resolveRoute(routeNames[node.type], { join: node.joinId }),
            data: {
                wiki_versione_destinazione_id: versionId,
                ...(node.type !== 'libro' ? { wiki_libro_destinazione_id: node.join.wiki_libro_id } : {}),
                ...(node.type === 'paragrafo' ? { wiki_capitolo_destinazione_id: node.join.wiki_capitolo_id } : {}),
                ...payload,
            },
        })
    },

    storeChild(versionId, parent, payload) {
        const isChapter = parent.type === 'libro'
        const routeName = isChapter ? 'wiki.versioni.capitoli.store' : 'wiki.versioni.paragrafi.store'
        const params = isChapter
            ? { versione: versionId, libro: parent.data.id }
            : { versione: versionId, libro: parent.join.wiki_libro_id, capitolo: parent.data.id }

        return request({ method: 'post', url: resolveRoute(routeName, params), data: payload })
    },

    updateNode(versionId, node, payload) {
        const routeNames = {
            libro: 'wiki.versioni.libri.update',
            capitolo: 'wiki.versioni.capitoli.update',
            paragrafo: 'wiki.versioni.paragrafi.update',
        }

        return request({
            method: 'patch',
            url: resolveRoute(routeNames[node.type], { versione: versionId, [node.type]: node.data.id }),
            data: payload,
        })
    },

    updateJoin(joinId, payload) {
        return request({ method: 'patch', url: resolveRoute('wiki.gerarchia.update', { join: joinId }), data: payload })
    },

    unlinkNode(joinId) {
        return request({ method: 'delete', url: resolveRoute('wiki.gerarchia.destroy', { join: joinId }) })
    },

    deleteNode(joinId) {
        return request({ method: 'delete', url: resolveRoute('wiki.gerarchia.destroy-permanent', { join: joinId }) })
    },

    reorder(versionId, joinIds) {
        return request({ method: 'put', url: resolveRoute('wiki.versioni.gerarchia.reorder', { versione: versionId }), data: { join_ids: joinIds } })
    },

    moveChapter(node, target, position = null) {
        return request({ method: 'put', url: resolveRoute('wiki.gerarchia.capitoli.move', { join: node.joinId }), data: { wiki_libro_destinazione_id: target, posizione: position } })
    },

    moveParagraph(node, bookId, chapterId, position = null) {
        return request({ method: 'put', url: resolveRoute('wiki.gerarchia.paragrafi.move', { join: node.joinId }), data: { wiki_libro_destinazione_id: bookId, wiki_capitolo_destinazione_id: chapterId, posizione: position } })
    },

    currentTree() {
        return request({ method: 'get', url: resolveRoute('wiki.tree.current') })
    },

    guideTree() {
        return request({ method: 'get', url: resolveRoute('guida.tree') })
    },

    versionTree(versionId, onlyVisible = true) {
        return request({
            method: 'get',
            url: resolveRoute('wiki.versioni.tree', { versione: versionId }),
            params: { solo_visibili: onlyVisible },
        })
    },

    revisionContent(revisionId) {
        return request({
            method: 'get',
            url: resolveRoute('wiki.revisioni.content', { revisione: revisionId }),
        })
    },

    storeRevision(versionId, paragraphId, payload) {
        return request({
            method: 'post',
            url: resolveRoute('wiki.versioni.revisioni.store', {
                versione: versionId,
                paragrafo: paragraphId,
            }),
            data: payload,
        })
    },
}
