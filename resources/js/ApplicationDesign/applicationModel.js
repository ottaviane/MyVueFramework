/* File: resources/js/ApplicationDesign/applicationModel.js — 0.1.0 — 2026-12-08.
 * Proiezione e mutazioni pure della bozza: identità/occorrenze distinte, nessuna autorizzazione runtime.
 * APPLICATION_DESIGN_API.md. Nessun caricamento dati o dipendenza HOST.
 */
export const copy = value => JSON.parse(JSON.stringify(value))
export const slug = value => String(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')
export function locate(menus, id) {
  const stack = Object.entries(menus).map(([menu, items]) => ({ menu, items, parent: null }))
  while (stack.length) {
    const group = stack.pop()
    for (let i=0;i<group.items.length;i++) { const item=group.items[i]; if(item.id===id)return {...group,item,index:i}; if(item.children)stack.push({...group,items:item.children,parent:item}) }
  }return null
}
export function moveNode(menus,id,targetId,placement='inside') {
  const source=locate(menus,id), target=locate(menus,targetId)
  if(source&&typeof targetId==='string'&&targetId.startsWith('menu:')){
    const menu=targetId.slice(5);if(!Object.hasOwn(menus,menu)||placement!=='inside')throw new Error('Scegli un menu e la posizione Dentro il ramo.')
    source.items.splice(source.index,1);menus[menu].push(source.item);return source.item
  }
  if(!source||!target||id===targetId)throw new Error('Scegli una destinazione differente e disponibile.')
  if(placement==='inside'&&!['GROUP','PAGE'].includes(target.item.type))throw new Error('Questa voce non può contenere sottovoci.')
  const descendants=[source.item];while(descendants.length){const n=descendants.pop();if(n.id===targetId)throw new Error('Un ramo non può essere spostato dentro sé stesso.');descendants.push(...(n.children??[]))}
  source.items.splice(source.index,1)
  const refreshed=locate(menus,targetId)
  if(placement==='inside'){refreshed.item.children??=[];refreshed.item.children.push(source.item)}else refreshed.items.splice(refreshed.index+(placement==='after'?1:0),0,source.item)
  return source.item
}
export function appTree(data,draft,creations=[],branchRules={}) {
  if(!data)return []
  const nodes=[{id:'root:menus',label:'Menu e navigazione',kind:'group',icon:'fa-bars'},{id:'root:pages',label:'Pagine fuori menu',kind:'group',icon:'fa-file-lines'},{id:'root:routes',label:'Rotte di servizio e API',kind:'group',icon:'fa-route'},{id:'root:host',label:'Elementi HOST da verificare',kind:'group',icon:'fa-magnifying-glass'}], usedPages=new Set(),usedRoutes=new Set()
  for(const [menu,items] of Object.entries(draft.menus)) {
    const parentId='menu:'+menu;nodes.push({id:parentId,parentId:'root:menus',label:menu==='MAIN'?'Menu principale':menu==='USER'?'Menu utente':menu,kind:'group',icon:'fa-bars',menu,editable:true})
    const stack=items.map(item=>({item,parentId}))
    while(stack.length){const {item,parentId}=stack.shift(),pageId=item.page?.$page??item.page,page=draft.pages[pageId],route=page?.route??item.route
      if(pageId)usedPages.add(pageId);if(route)usedRoutes.add(route)
      const created=creations.some(c=>c.id===pageId), changed=JSON.stringify(item)!==JSON.stringify(locate(data.sources.menus.items,item.id)?.item)||(page&&JSON.stringify(page)!==JSON.stringify(data.sources.pages.items[pageId]))||!!branchRules[item.id]
      nodes.push({id:'item:'+item.id,parentId,label:item.title||page?.title||item.id,kind:item.children?.length||item.type==='GROUP'?'group':'item',icon:item.icon||({GROUP:'fa-folder',URL:'fa-arrow-up-right-from-square',ROUTE:'fa-link',DIVIDER:'fa-minus',LABEL:'fa-font'}[item.type]??(item.children?.length?'fa-folder-open':'fa-file-lines')),tone:item.type==='GROUP'?'folder':undefined,badge:created||changed?'Bozza':branchRules[item.id]||data.branchBindings[item.id]?'Accesso':(!page||!page.route)&&item.type==='PAGE'?'Incompleto':'',itemId:item.id,pageId,route,menu,editable:true,draggable:true,dragData:{id:item.id},source:item})
      stack.unshift(...(item.children??[]).map(child=>({item:child,parentId:'item:'+item.id})))
    }
  }
  for(const [pageId,p] of Object.entries(draft.pages))if(!usedPages.has(pageId)){nodes.push({id:'page:'+pageId,parentId:'root:pages',label:p.title||pageId,kind:'item',icon:'fa-file-lines',pageId,route:p.route,editable:true,badge:JSON.stringify(p)!==JSON.stringify(data.sources.pages.items[pageId])?'Bozza':!p.route?'Incompleto':''});if(p.route)usedRoutes.add(p.route)}
  for(const r of data.routeInventory.routes)if(!usedRoutes.has(r.name))nodes.push({id:'route:'+r.order,parentId:'root:routes',label:(r.name||r.uri)+' · '+r.methods.join('/'),kind:'route',icon:r.classification==='SYSTEM'?'fa-lock':'fa-route',route:r.name,routeRow:r,badge:({SYSTEM:'Protetto',READ_ONLY:'Non determinato',ACQUIRABLE:'Rilevato',MANAGED:'Gestito',CONFLICT:'Anomalia'}[r.classification]??r.classification),editable:false})
  const catalogComponents=new Set(Object.values(draft.pages).map(p=>p.component))
  for(const c of data.components)if(!catalogComponents.has(c.name))nodes.push({id:'host:'+c.path,parentId:'root:host',label:c.name,icon:'fa-file-code',kind:'host',component:c,badge:c.classification==='HOST_PROTECTED'?'Protetto':'Rilevato',editable:false})
  for(const artifact of [...data.components,...(data.layouts??[])]){
    const bindings=artifact.navigationBindings??[]
    if(bindings.length)nodes.push({id:'host-menu:'+artifact.path,parentId:'root:menus',label:'Navigazione HOST · '+artifact.name,kind:'host',icon:'fa-bars',badge:'Dinamico / da verificare',hostArtifact:artifact,editable:false})
    if((data.layouts??[]).includes(artifact))nodes.push({id:'host-layout:'+artifact.path,parentId:'root:host',label:'Layout · '+artifact.name,kind:'host',icon:'fa-window-maximize',badge:'HOST',hostArtifact:artifact,editable:false})
  }
  const counts=new Map()
  for(const n of nodes)if(n.parentId)counts.set(n.parentId,(counts.get(n.parentId)??0)+1)
  for(const n of nodes){n.hasChildren=counts.has(n.id)||n.kind==='group';if(n.id.startsWith('root:'))n.counter={value:counts.get(n.id)??0,label:'Elementi rilevati',icon:'fa-layer-group'}}
  return nodes
}
