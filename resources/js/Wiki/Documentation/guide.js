/* File: resources/js/Wiki/Documentation/guide.js — 0.1.0 — 2026-12-08.
 * Bundle Composer progressivo per capitoli; indice e caricatore chiusi, nessun DB.
 * Il JSON completo rimane disponibile per import/checksum e client precedenti.
 */
import index from '../../../../documentation/Wiki/index.json'
const chunks=import.meta.glob('../../../../documentation/Wiki/chapters/*.json')
export function createBundledGuide() {
 const pending=new Map()
 return {...index,async loadNode(id){
  const key=index.nodes[id]?.chunk;if(!key)return null
  if(!pending.has(key)){
   const loader=chunks['../../../../documentation/Wiki/chapters/'+key+'.json']
   if(!loader)return null
   pending.set(key,loader().then(module=>module.default).catch(error=>{pending.delete(key);throw error}))
  }
  return (await pending.get(key))[id]
 }}
}
