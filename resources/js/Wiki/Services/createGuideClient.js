/* File: resources/js/Wiki/Services/createGuideClient.js — 0.2.1 — 2026-12-08.
 * Provider read-only dello stesso contratto biblioteca; nessun DB/import richiesto.
 * Indici e testo di ricerca per istanza, query vuote senza carichi; rispetta AbortSignal.
 * I moduli ESM già importati restano nella cache del browser; nessuna cache di dati HOST.
 */
export function createGuideClient(guide) {
 const readNode=async id=>guide.nodes[id]?.content?guide.nodes[id]:guide.loadNode?.(id)
 const abilities=Object.fromEntries(['read','download','contribute','edit','organize','publish','export','administer'].map(k=>[k,k==='read']))
 const book={uuid:guide.book.uuid,title:guide.book.title,version:1,visibility:'public',editorial_mode:'simple',typography:{font:'serif',font_size:17,line_height:1.7},print_profile:{paper:'A4',margin_mm:20},abilities}
 const positions=guide.positions.map(p=>({id:p.uuid,parentId:p.parent_uuid,label:guide.nodes[p.node_uuid].title,kind:'content',node_uuid:p.node_uuid,draggable:false}))
 const byPosition=new Map(positions.map(p=>[p.id,p])),searchText=new Map()
 const text=n=>n.type==='text'?n.text:(n.content??[]).map(text).join(' ')
 const check=signal=>{if(signal?.aborted){const error=new Error('Ricerca annullata.');error.code='ERR_CANCELED';throw error}}
 const load=async(id,signal)=>{try{return await readNode(id)}finally{check(signal)}}
 return {url:()=>'',asset:()=>null,async call(method,path,data,options={}){
  const {signal}=options;check(signal)
  if(method!=='get')throw new Error('La guida ufficiale è in sola lettura. Importala come opera indipendente per modificarla.')
  if(path==='/books')return {books:[book],count:1,can_create:false}
  if(path.endsWith('/tree'))return {book,nodes:positions}
  if(path.includes('/search?')){
   const q=(new URLSearchParams(path.split('?')[1]).get('q')??'').trim().toLocaleLowerCase()
   if(!q)return {items:[],count:0}
   const items=[]
   for(let i=0;i<positions.length;i++){
    // Restituisce il controllo al browser anche quando tutti i capitoli sono già importati.
    if(i>0&&i%64===0)await new Promise(resolve=>setTimeout(resolve,0))
    check(signal);const p=positions[i];let indexed=searchText.get(p.node_uuid)
    if(!indexed){const n=await load(p.node_uuid,signal);if(!n)continue;const body=text(n.content.document);indexed={title:n.title,excerpt:body.slice(0,180),normalized:(n.title+' '+body).toLocaleLowerCase()};searchText.set(p.node_uuid,indexed)}
    if(indexed.normalized.includes(q))items.push({join_uuid:p.id,title:indexed.title,excerpt:indexed.excerpt})
   }
   check(signal);return {items,count:items.length}
  }
  const id=path.split('/nodes/')[1]?.split('?')[0];const p=byPosition.get(id);if(!p)throw new Error('Contenuto non disponibile.')
  const n=await load(p.node_uuid,signal);if(!n)throw new Error('Capitolo non disponibile.');return {book_uuid:book.uuid,join_uuid:p.id,node_uuid:p.node_uuid,title:n.title,content:n.content,node_version:1,book_version:1,abilities}
 }}
}
