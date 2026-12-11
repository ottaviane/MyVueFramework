/* File: resources/js/UI/treeModel.js — 0.2.0 — 2026-12-07.
 * Proiezione iterativa di nodi piatti, antenati della ricerca e ordine di visualizzazione.
 */
export function visibleTreeRows(nodes, expanded, search = '') {
  const byId = new Map(nodes.map(node => [node.id, node])), children = new Map(), needle = search.trim().toLocaleLowerCase(), keep = new Set()
  for (const node of nodes) {
    const parent = byId.has(node.parentId) ? node.parentId : null
    if (!children.has(parent)) children.set(parent, [])
    children.get(parent).push(node)
    if (needle && `${node.label} ${node.searchText ?? ''}`.toLocaleLowerCase().includes(needle)) {
      let item = node; const seen = new Set()
      while (item && !seen.has(item.id)) { seen.add(item.id); keep.add(item.id); item = byId.get(item.parentId) }
    }
  }
  const stack = [...(children.get(null) ?? [])].reverse().map((node,index,list) => ({ node, depth: 0, guides:[], last:index===0 })), result = [], seen = new Set()
  while (stack.length) {
    const item = stack.pop(), node = item.node
    if (seen.has(node.id)) continue
    seen.add(node.id)
    if (needle && !keep.has(node.id)) continue
    result.push({ ...node, depth: item.depth, guides:item.guides, last:item.last })
    if (needle || expanded.has(node.id)) {
      const kids=(children.get(node.id)??[]).filter(child=>!needle||keep.has(child.id))
      for(let i=kids.length-1;i>=0;i--)stack.push({ node:kids[i], depth:item.depth+1, guides:item.depth?[...item.guides,!item.last]:[],last:i===kids.length-1 })
    }
  }
  return result
}
