/*
 * File: resources/js/Wiki/Utilities/wikiTree.js
 * Versione componente: 1.1.0
 * Aggiornamento: 2026-12-08
 * Provenienza: Legacy/3/MyFramework/1.1.4/Wiki/Utilities/wikiTree.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: --------------------------------------------------------------------------
 * Dipendenze: nessuna dipendenza di modulo esterna.
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/*
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/Wiki/Utilities/wikiTree.js
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.0.0
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Normalizza e attraversa gli alberi restituiti dalle API Wiki.
|
*/

export const normalizeWikiTree = payload => (payload?.libri ?? []).map(item => ({
    id: `libro-${item.join.id}`,
    joinId: item.join.id,
    type: 'libro',
    data: item.libro,
    join: item.join,
    children: (item.capitoli ?? []).map(chapter => ({
        id: `capitolo-${chapter.join.id}`,
        joinId: chapter.join.id,
        type: 'capitolo',
        data: chapter.capitolo,
        join: chapter.join,
        children: (chapter.paragrafi ?? []).map(paragraph => ({
            id: `paragrafo-${paragraph.join.id}`,
            joinId: paragraph.join.id,
            type: 'paragrafo',
            data: paragraph.paragrafo,
            join: paragraph.join,
            revision: paragraph.revisione,
            children: [],
        })),
    })),
}))

export const flattenWikiTree = nodes => nodes.flatMap(node => [node, ...flattenWikiTree(node.children ?? [])])

export const wikiNodePath = (nodes, selectedId) => {
    if (!selectedId) return []

    const path = []
    const find = list => list.some(node => {
        path.push(node)
        if (node.id === selectedId || find(node.children ?? [])) return true
        path.pop()
        return false
    })

    find(nodes)

    return path
}

/** Capitolo della stessa posizione libro: helper condiviso dei consumer HTML storici.
 * allNodes è l’elenco già appiattito dal consumer; nessuno stato/cache autonomo.
 */
export const wikiChapterFor = (node, allNodes) => {
    if (!node) return null
    if (node.type === 'capitolo') return node
    if (node.type !== 'paragrafo') return null
    return allNodes.find(candidate => candidate.type === 'capitolo'
        && candidate.join.wiki_libro_id === node.join.wiki_libro_id
        && candidate.data.id === node.join.wiki_capitolo_id) ?? null
}
