<!-- File: resources/js/Wiki/Components/MyWikiLibrary.vue — 0.5.0 — 2026-12-08.
Biblioteca library-json-v1: API per istanza, MySplit/MyTree/MyBusy/MyDataApp, bozze private.
Le capacità UI provengono dal backend; nessuna duplicazione di singleton. WIKI_API.md. -->
<script setup>
import { ref, computed, watch, nextTick, onMounted, onBeforeUnmount, defineAsyncComponent, getCurrentInstance } from 'vue'
import { wikiUuid } from '../Utilities/uuid.js'
import { createWikiClient } from '../Services/createWikiClient.js'
import { createGuideClient } from '../Services/createGuideClient.js'
import MySplit from '../../UI/MySplit.vue'
import MyTree from '../../UI/MyTree.vue'
import MyToolbar from '../../UI/MyToolbar.vue'
import { useWikiReading } from '../Composables/useWikiReading.js'
import MyButton from '../../UI/MyButton.vue'
import MyModal from '../../Modal/MyModal.vue'
import MyQuickHelp from '../../UI/MyQuickHelp.vue'
import MyContextMenu from '../../UI/MyContextMenu.vue'
import { createActionCatalog } from '../../UI/actionCatalog.js'
import MyBusy from '../../Busy/MyBusy.js'
import { MyDataApp } from '../../Data/MyDataApp.js'
import MyUnsavedChanges from '../../Navigation/MyUnsavedChanges.js'
import { useMyModal } from '../../Modal/useMyModal.js'
import MyWikiViewer from './MyWikiViewer.vue'
import MyPdfConfigurator from '../../Pdf/MyPdfConfigurator.vue'
import MySmartSelect from '../../Input/MySmartSelect.vue'
import MyFileUploader from '../../File/MyFileUploader.vue'
import '../wiki-library.css'
const Editor = defineAsyncComponent(()=>import('./MyWikiVisualEditor.vue'))
const props=defineProps({endpoint:String,http:Object,guide:Object,pdfEndpoint:String,preferencesKey:{type:String,default:'wiki.library'}})
const client=props.guide?createGuideClient(props.guide):createWikiClient({endpoint:props.endpoint,http:props.http})
const scope='wiki:'+wikiUuid(), modal=useMyModal()
let preferences=ref({book:null,join:null,expanded:[]})
if(MyDataApp.getContext().initialized){MyDataApp.init({items:{[props.preferencesKey]:{default:{book:null,join:null,expanded:[]},scope:'user',lifetime:'permanent',storage:'local'}}});preferences=MyDataApp.use(props.preferencesKey)}
const readingProfiles=[{id:'book',label:'Libro'},{id:'technical',label:'Manuale tecnico'},{id:'wide',label:'Esteso'}]
const readingProfile=computed({get:()=>readingProfiles.some(p=>p.id===preferences.value.readingProfile)?preferences.value.readingProfile:(props.guide?'technical':'book'),set:value=>{if(readingProfiles.some(p=>p.id===value))preferences.value={...preferences.value,readingProfile:value}}})
const readingWidth=computed(()=>readingProfile.value==='wide'?'100%':readingProfile.value==='technical'?'1200px':'calc(var(--wiki-measure,72ch) + 3.5rem)')
const printNodes=ref({}),printing=ref(false),readingRoot=ref(null),treeRoot=ref(null),continuous=ref(preferences.value.continuous??true)
let treeExploringUntil=0, revealEpoch=0
const books=ref([]),canCreate=ref(false),book=ref(null),nodes=ref([]),selected=ref(null),expanded=ref(new Set(Array.isArray(preferences.value.expanded)?preferences.value.expanded:[])),document=ref(null),editing=ref(false),drafts=ref([]),history=ref([]),query=ref(''),results=ref(null),error=ref(''),notice=ref(''),busy=ref(false),title=ref(''),content=ref(null),baseline=ref(''),state=ref('Pronto'),dialog=ref(null),form=ref({}),context=ref(null),editor=ref(null),uploader=ref(null),previews=ref({})
const operationForm=ref(null)
const recipients=ref([]),recipientQuery=ref(''),recipientNotice=ref('')
let saving=false,foregroundOperations=0,searchController=null,searchSequence=0,searchTask=null
function cancelSearch(){searchSequence++;searchController?.abort();searchController=null}
let generation=0,controller=null,timer=null,workspace=wikiUuid(),draftVersion=0,disposed=false
const stable=v=>JSON.stringify(v,(k,x)=>x&&typeof x==='object'&&!Array.isArray(x)?Object.fromEntries(Object.keys(x).sort().map(key=>[key,x[key]])):x)
const dirty=computed(()=>editing.value&&document.value&&stable({title:title.value,content:content.value})!==baseline.value)
const treeNodes=computed(()=>{const parents=new Set(nodes.value.map(n=>n.parentId).filter(Boolean));return nodes.value.map(n=>({...n,hasChildren:parents.has(n.id)}))})
const selectedRow=computed(()=>nodes.value.find(n=>n.id===selected.value)), abilities=computed(()=>document.value?.abilities??book.value?.abilities??{})
const messages={403:'Non hai l’autorizzazione per questa operazione.',404:'Il contenuto non è disponibile nel contesto corrente.',409:'Il documento è cambiato. Il tuo lavoro resta disponibile: rileggi o recupera la bozza prima di salvare.',413:'Il contenuto supera la dimensione consentita.',419:'Sessione scaduta. Ricarica la pagina e accedi nuovamente.',503:'MyWiki non è pronto: verificare schema, storage e configurazione HOST.'}
async function run(action,work,silent=false){error.value='';if(!silent){foregroundOperations++;busy.value=true;}try{return await MyBusy.run(work,{scope,action,mode:silent?'silent':'normal',write:!['load','select','search','history'].includes(action),message:silent?'':'Operazione MyWiki in corso…'})}catch(e){if(disposed||e.code==='ERR_CANCELED'||e.name==='AbortError')return;error.value=messages[e.response?.status]??'Operazione non confermata. Verifica lo stato prima di ripeterla.';state.value='Operazione non completata';throw e}finally{if(!silent){foregroundOperations--;busy.value=foregroundOperations>0;}}}
const path=s=>'/books/'+book.value.uuid+s
async function catalog(){const current=generation;const r=await client.call('get','/books');if(disposed||current!==generation)return;books.value=r.books;canCreate.value=r.can_create;if(!book.value&&books.value.length)await openBook(books.value.find(b=>b.uuid===preferences.value.book)?.uuid??books.value[0].uuid)}
async function tree(){const current=generation,id=book.value.uuid;const r=await client.call('get',path('/tree'));if(disposed||current!==generation||book.value?.uuid!==id)return;book.value=r.book;nodes.value=r.nodes}
async function openBook(id){
 if(saving)return
 if(dirty.value&&!await modal.confirm({title:'Modifiche non salvate',message:'Cambiare opera senza salvare il contenuto?',showCancel:true}))return
 const restore=preferences.value.book===id?{join:preferences.value.join,offset:preferences.value.offset??0}:null
 pdfOpen.value=false;pdfMeta.value=null;generation++;cancelSearch();controller?.abort();clearTimeout(timer);Object.values(previews.value).forEach(URL.revokeObjectURL);previews.value={};reader.reset();document.value=null;selected.value=null;editing.value=false;query.value='';results.value=null;book.value={uuid:id}
 const current=generation;await tree();if(current!==generation)return
 preferences.value={...preferences.value,book:id}
 if(nodes.value.length)await select(nodes.value.find(n=>n.id===restore?.join)??nodes.value[0],false,restore?.offset??0)
}
function navigateReference(id){const row=nodes.value.find(n=>n.id===id);if(!row){notice.value='Il riferimento non è disponibile tra i contenuti consultabili di questa opera.';return}void select(row).catch(()=>{})}
function acceptReading(r,explicit=false){
 if(editing.value)return
 document.value=r;selected.value=r.join_uuid;title.value=r.title;content.value=r.content;baseline.value=stable({title:r.title,content:r.content})
 void revealTree(r.join_uuid,explicit)
}
async function revealTree(id,force=false){
 const current=++revealEpoch,lookup=new Map(nodes.value.map(n=>[n.id,n])),next=new Set(expanded.value),seen=new Set();let row=lookup.get(id),changed=false
 while(row?.parentId&&!seen.has(row.parentId)){seen.add(row.parentId);if(!next.has(row.parentId)){next.add(row.parentId);changed=true}row=lookup.get(row.parentId)}
 if(changed){expanded.value=next;preferences.value={...preferences.value,expanded:[...next]}}
 await nextTick();if(current!==revealEpoch||!treeRoot.value||!force&&performance.now()<treeExploringUntil)return
 const el=treeRoot.value.querySelector('[data-tree-id="'+id+'"]');if(!el)return
 const panel=treeRoot.value.getBoundingClientRect(),rect=el.getBoundingClientRect()
 if(rect.top<panel.top)treeRoot.value.scrollTop+=rect.top-panel.top
 else if(rect.bottom>panel.bottom)treeRoot.value.scrollTop+=rect.bottom-panel.bottom
}
const reader=useWikiReading({root:readingRoot,rows:nodes,continuous,editing,
 fetchDocument:(id,signal)=>client.call('get',path('/nodes/'+id),null,{signal,myBusy:{mode:'silent'}}),
 onCurrent:acceptReading,
 onPosition:(id,offset)=>{preferences.value={...preferences.value,book:book.value?.uuid,join:id,offset}},
 onError:()=>{notice.value='Una sezione non è disponibile. Le altre restano consultabili; puoi riprovare dalla sezione interessata.'}
})
const readingSections=reader.sections
async function select(row,edit=false,offset=0){
 if(!row||saving)return
 if(row.kind==='link'){await openBook(row.target_book_uuid);const target=nodes.value.find(n=>n.id===row.target_join_uuid);if(target)await select(target);return}
 const selectionGeneration=generation
 if(!edit&&!editing.value&&continuous.value&&await reader.navigate(row.id,offset))return
 if(selectionGeneration!==generation)return
 if(dirty.value&&!await modal.confirm({title:'Modifiche non salvate',message:'La bozza privata non pubblica il documento. Vuoi lasciare questo contenuto senza salvarlo?',showCancel:true}))return
 clearTimeout(timer);controller?.abort();reader.reset();controller=new AbortController();const current=++generation
 await run('select',async()=>{
  const r=await client.call('get',path('/nodes/'+row.id)+(edit?'?editing=1':''),null,{signal:controller.signal});if(disposed||current!==generation)return
  editing.value=edit;document.value=r;selected.value=row.id;title.value=r.title;content.value=r.content;baseline.value=stable({title:r.title,content:r.content});drafts.value=[];history.value=[];workspace=wikiUuid();draftVersion=0;state.value='Documento caricato'
  preferences.value={...preferences.value,join:row.id,offset};await revealTree(row.id,true)
  if(edit){const d=await client.call('get',path('/nodes/'+row.id+'/drafts'));if(current===generation)drafts.value=d.items}
  else await reader.start(r,offset)
 })
}
const rowDepths=computed(()=>{
 const lookup=new Map(nodes.value.map(n=>[n.id,n]));return new Map(nodes.value.map(n=>{let depth=0,row=n;const seen=new Set();while(row?.parentId&&!seen.has(row.parentId)){seen.add(row.parentId);depth++;row=lookup.get(row.parentId)}return[n.id,depth]}))
})
function sectionContent(item){
 const value=item.content,blocks=value.document.content??[],first=blocks[0]
 const text=node=>node.type==='text'?node.text:(node.content??[]).map(text).join('')
 if(first?.type==='heading'&&text(first).trim().toLocaleLowerCase()===item.title.trim().toLocaleLowerCase())return {...value,document:{...value.document,content:blocks.slice(1)}}
 return value
}
function sectionTitleVisible(item,index){
 const previous=readingSections.value[index-1]
 return !(previous?.data&&!sectionHasBody(previous.data)&&nodes.value.find(n=>n.id===item.id)?.parentId===previous.id&&previous.data.title.trim().toLocaleLowerCase()===item.data.title.trim().toLocaleLowerCase())
}
function sectionHasBody(item){return (sectionContent(item).document.content??[]).some(n=>n.type!=='paragraph'||n.content?.length)}
function exploreTree(){treeExploringUntil=performance.now()+1600}
function toggle(row){const next=new Set(expanded.value);next.has(row.id)?next.delete(row.id):next.add(row.id);expanded.value=next;preferences.value={...preferences.value,expanded:[...next]}}
async function save(){if(!dirty.value||saving)return;saving=true;try{const current=generation;const payload={version:document.value.node_version,title:title.value,content:JSON.parse(JSON.stringify(content.value))};const sent=stable({title:payload.title,content:payload.content});await run('save',async()=>{const r=await client.call('put',path('/nodes/'+selected.value),payload);if(disposed||current!==generation)return;document.value={...document.value,node_version:r.node_version,revision_uuid:r.revision_uuid};book.value.version=r.book_version;baseline.value=sent;state.value=dirty.value?'Salvato il contenuto inviato; altre modifiche restano pendenti':'Salvato';notice.value=book.value.editorial_mode==='editorial'?'Salvato nel lavoro redazionale. Usa Pubblica per aggiornare i lettori.':'Contenuto salvato.';await tree()})}finally{saving=false}}
watch([title,content],()=>{clearTimeout(timer);if(!dirty.value)return;state.value='Modifiche da salvare';timer=setTimeout(async()=>{
 const current=generation,sent={base_version:document.value.node_version,draft_version:draftVersion,workspace_uuid:workspace,submission_id:wikiUuid(),title:title.value,content:JSON.parse(JSON.stringify(content.value))}
 try{await run('draft',async()=>{const r=await client.call('put',path('/nodes/'+selected.value+'/drafts'),sent);if(current===generation){draftVersion=r.draft_version;state.value='Bozza privata salvata automaticamente; Salva per confermare il documento'}},true)}catch{/* Messaggio già sicuro; nessun retry di scrittura. */}
 },Number(book.value?.settings?.autosave_delay_ms??1500))},{deep:true})
function recover(d){if(d.base_node_version!==document.value.node_version){error.value='La bozza parte da una revisione diversa. È conservata: confrontala prima di applicare le modifiche, senza sovrascrivere il lavoro corrente.';return}title.value=d.title;content.value=JSON.parse(d.content_json);draftVersion=0;workspace=wikiUuid();state.value='Bozza recuperata: verifica e premi Salva'}
async function submitted(){
 if(busy.value)return
 if(operationForm.value&&!operationForm.value.reportValidity())return
 const op=dialog.value,data={...form.value};await run(op,async()=>{
  if(op==='book'){const r=await client.call('post','/books',{title:data.title});book.value=null;await catalog();await openBook(r.uuid)}
  else if(op==='node'){await client.call('post',path('/nodes'),{title:data.title,version:book.value.version,parent_uuid:data.child?selected.value:null});await tree()}
  else if(op==='link'){await client.call('post',path('/link'),{version:book.value.version,target_book_uuid:book.value.uuid,target_join_uuid:selected.value,parent_uuid:data.parent||null});await tree()}
  else if(op==='import'){const r=await client.call('post','/imports/commit',{operation_uuid:data.plan.operation_uuid,confirmed:true});book.value=null;await catalog();await openBook(r.book_uuid)}
  else if(op==='share'){await client.call('post',path('/share'),{version:book.value.version,join_uuid:selected.value,parent_uuid:data.parent||null});await tree()}
  else if(op==='publish'){await client.call('post',path('/publish'),{version:book.value.version,label:data.title,idempotency_key:wikiUuid()});await tree();notice.value='Edizione pubblicata.'}
  else if(op==='visibility'){await client.call('patch',path('/visibility'),{version:book.value.version,visibility:data.visibility,confirmed:true});await tree();notice.value='Visibilità aggiornata senza duplicare l’opera.'}
  else if(op==='metadata'){await client.call('patch',path('/metadata'),{version:book.value.version,title:data.title,editorial_mode:data.mode,typography:{font:data.font,font_size:Number(data.size),line_height:Number(data.lineHeight),measure:72},print_profile:{...book.value.print_profile,paper:data.paper,margin_mm:Number(data.margin)}});await tree()}
  else if(op==='permissions'){await client.call('put',path('/permissions'),{version:book.value.version,rules:data.rules});await tree()}
  else if(op==='owner'){await client.call('post',path('/owner'),{version:book.value.version,target_type:data.alias,target_key:data.key,reason:data.reason,recovery:false});document.value=null;book.value=null;await catalog()}
  dialog.value=null
 })
}
async function openDialog(kind){dialog.value=kind;form.value={title:kind==='metadata'?book.value.title:'',visibility:book.value?.visibility??'restricted',mode:book.value?.editorial_mode??'simple',font:book.value?.typography?.font??'serif',size:book.value?.typography?.font_size??17,lineHeight:book.value?.typography?.line_height??1.7,paper:book.value?.print_profile?.paper??'A4',margin:book.value?.print_profile?.margin_mm??20,rules:[],alias:'',key:'',reason:'',child:false,parent:''};if(kind==='owner'){await findRecipients()}if(kind==='permissions'){form.value.rules=(await client.call('get',path('/permissions'))).items;await findRecipients()}}
async function remove(){if(!await modal.confirm({title:'Rimuovi posizione',message:'La posizione e le posizioni figlie saranno rimosse. Il contenuto e lo storico non vengono cancellati definitivamente.',type:'warning',showCancel:true}))return;await run('remove',async()=>{await client.call('delete',path('/nodes/'+selected.value),{version:book.value.version});selected.value=null;document.value=null;await tree()})}
async function drop({source,target,placement}){if(!source?.id||!book.value?.abilities?.organize)return;const parent=placement==='inside'?target.id:target.parentId;const peers=nodes.value.filter(n=>n.parentId===parent&&n.id!==source.id);const order=placement==='inside'?peers.length:Math.max(0,peers.findIndex(n=>n.id===target.id))+(placement==='after'?1:0);const request=confirmed=>run('move',async()=>{await client.call('post',path('/move'),{version:book.value.version,join_uuid:source.id,parent_uuid:parent,order,confirmed});await tree()});try{await request(false)}catch(e){if(e.response?.data?.reason==='spostamento-modifica-autorizzazioni'&&await modal.confirm({title:'Cambiano le autorizzazioni',message:'Lo spostamento modifica il confine di accesso del ramo e dei contenuti figli. Conferma soltanto se desideri applicare le autorizzazioni della destinazione.',showCancel:true}))await request(true)}}

watch(()=>nodes.value.map(n=>n.id+':'+n.parentId).join('|'),()=>{if(reader.sections.value.length&&!editing.value&&document.value)void reader.start(document.value,preferences.value.offset??0)})
watch(continuous,async value=>{
 preferences.value={...preferences.value,continuous:value,offset:0}
 if(document.value&&!editing.value)await reader.start(document.value)
})
watch(query,()=>{cancelSearch();results.value=null},{flush:'sync'})
async function search(){
 const previous=searchTask;cancelSearch();const term=query.value.trim();if(!term||!book.value){results.value=null;return}
 const current=generation,id=book.value.uuid,sequence=searchSequence,request=new AbortController();searchController=request
 // Il precedente handle MyBusy deve essere concluso prima di riutilizzare la stessa azione.
 const task=(async()=>{
  if(previous)await previous.catch(()=>{})
  if(disposed||request.signal.aborted||sequence!==searchSequence||current!==generation)return
  await run('search',async()=>{const r=await client.call('get',path('/search')+'?q='+encodeURIComponent(term),null,{signal:request.signal});if(!disposed&&!request.signal.aborted&&sequence===searchSequence&&current===generation&&book.value?.uuid===id)results.value=r})
 })();searchTask=task
 try{await task}finally{if(searchController===request)searchController=null;if(searchTask===task)searchTask=null}
}

async function revisions(){await run('history',async()=>{history.value=(await client.call('get',path('/nodes/'+selected.value+'/history'))).items})}
async function restore(revision){if(!await modal.confirm({title:'Ripristina revisione',message:'Verrà creata una nuova revisione. Lo storico esistente sarà conservato.',showCancel:true}))return;await run('restore',async()=>{await client.call('post',path('/nodes/'+selected.value+'/restore'),{version:document.value.node_version,revision});editing.value=false;baseline.value=stable({title:title.value,content:content.value});await select(selectedRow.value,true)})}
function assetUrl(id){return client.asset?.(book.value.uuid,id,selected.value,document.value.revision_uuid)}
function uploadError(payload){error.value=payload?.data?.reason==='tipo-file-non-consentito'?'Tipo di file non consentito. Usa immagini PNG/JPEG/WebP, PDF o i formati multimediali previsti.':messages[payload?.response?.status]??'Caricamento non confermato. Verifica lo stato prima di ripeterlo.'}
function uploaded(payload){const asset=payload.data.asset??payload.data;if(asset.join_uuid&&asset.join_uuid!==selected.value){notice.value='File caricato per il contenuto precedente; nessun inserimento nel documento corrente.';return}const file=payload.file;if(file){if(previews.value[asset.asset_uuid])URL.revokeObjectURL(previews.value[asset.asset_uuid]);previews.value[asset.asset_uuid]=URL.createObjectURL(file)}editor.value?.insertAsset?.(asset)}
async function findRecipients(){const r=await client.call('get',path('/recipients')+'?q='+encodeURIComponent(recipientQuery.value));recipients.value=r.items;recipientNotice.value=r.message??''}
function addPermission(){form.value.rules.push({scope:'book',action:'read',subject_type:'authenticated',subject_alias:null,subject_key:null,join_uuid:null})}
function setRecipient(rule,index){const target=recipients.value[Number(index)];if(!target)return;rule.subject_type=target.type;rule.subject_alias=target.alias;rule.subject_key=target.key}
function importPlanned(payload){dialog.value='import';form.value={plan:payload.data}}
async function planGuide(){await run('import-plan',async()=>{importPlanned({data:await client.call('post','/imports/guide',{})})})}
async function duplicate(branch){if(!await modal.confirm({title:branch?'Copia ramo':'Duplica opera',message:'Verrà creata una nuova opera personale indipendente, con nuovi identificativi e copie degli allegati. L’originale e le sue autorizzazioni non cambiano.',showCancel:true}))return;await run('duplicate',async()=>{const r=await client.call('post',path('/duplicate'),{version:book.value.version,root_uuid:branch?selected.value:null});book.value=null;document.value=null;editing.value=false;await catalog();await openBook(r.book_uuid)})}
async function exportBook(){await run('export',async()=>{const r=await client.call('post',path('/export'),{version:book.value.version,idempotency_key:wikiUuid()});notice.value='Archivio pronto. Il download richiede ancora la tua autorizzazione.';window.location.assign(r.download_url)})}
async function printBook(){if(props.guide){await run('print',async()=>{const out={};for(const p of props.guide.positions)out[p.node_uuid]=props.guide.nodes[p.node_uuid].content?props.guide.nodes[p.node_uuid]:await props.guide.loadNode(p.node_uuid);printNodes.value=out;printing.value=true;await nextTick();window.print();printing.value=false;printNodes.value={}});return}if(dirty.value&&!await modal.confirm({title:'Stampa del contenuto salvato',message:'Le modifiche pendenti non saranno incluse nella stampa. Continuare?',showCancel:true}))return;window.open(client.url(path('/print')),'_blank','noopener')}
// Trasporto dedicato allo stesso motore PDF; nessun contenuto è estratto dal DOM.
const router=getCurrentInstance()?.appContext.config.globalProperties.route
const pdfBase=computed(()=>{if(props.pdfEndpoint)return props.pdfEndpoint.replace(/\/$/,'');try{if(router?.().has('myvue.pdf.catalog'))return router('myvue.pdf.catalog').replace(/\/catalog$/,'')}catch{}return book.value?.pdf_endpoint??null})
const pdfOpen=ref(false),pdfMeta=ref(null),pdfScope=ref('book'),pdfJoins=ref([]),pdfCandidate=ref(null),pdfSource=ref('saved'),pdfMixed=ref(false),pdfAttachments=ref(false),pdfDraft=ref('current')
const pdfChoices=computed(()=>nodes.value.filter(n=>n.kind!=='link').map(n=>({id:n.id,label:n.label})))
function pdfApi(){return createWikiClient({endpoint:pdfBase.value,http:props.http})}
async function openPdf(){await run('pdf-open',async()=>{pdfMeta.value=await pdfApi().call('get','/catalog');pdfScope.value=editing.value?'section':'book';pdfJoins.value=selected.value?[selected.value]:[];pdfCandidate.value=selected.value;pdfSource.value=props.guide?'published':editing.value?'draft':'saved';pdfOpen.value=true})}
const profileAdapter=computed(()=>!pdfMeta.value?.profile_storage?null:{
 save:(profile,p)=>pdfApi().call(p?'put':'post',p?'/profiles/'+p.id:'/profiles',{profile,version:p?.version}),
 remove:p=>pdfApi().call('delete','/profiles/'+p.id,{version:p.version}),
 export:p=>pdfApi().call('get','/profiles/'+p.id+'/export'),import:profile=>pdfApi().call('post','/profiles/import',{profile}),
 readGrants:p=>pdfApi().call('get','/profiles/'+p.id+'/grants'),grants:(p,grants)=>pdfApi().call('put','/profiles/'+p.id+'/grants',{grants,version:p.version}),
 recipients:q=>pdfApi().call('get','/recipients?q='+encodeURIComponent(q))})
async function pdfPreview(editorial,{signal}){
 const selection=pdfScope.value==='book'?{scope:'book'}:pdfScope.value==='multiple'?{scope:'multiple',items:pdfJoins.value.map(join=>({id:join,descendants:true}))}:{scope:pdfScope.value,id:pdfCandidate.value}
 const source={kind:pdfSource.value,mixed_confirmed:pdfMixed.value,overrides:{}}
 if(source.kind==='draft'){
  if(pdfDraft.value==='current'){if(!editing.value||!document.value)throw new Error('Apri l’editor della sezione per esportare la bozza corrente.');source.overrides[selected.value]={base_version:document.value.node_version,title:title.value,content:content.value,workspace}}
  else{const d=drafts.value.find(d=>d.uuid===pdfDraft.value);if(!d)throw new Error('Rileggi le bozze personali prima di continuare.');source.overrides[selected.value]={draft_uuid:d.uuid,draft_version:d.draft_version}}
 }
 const api=pdfApi();let result=await api.call('post','/plans',{book:props.guide?'guide':book.value.uuid,selection,source,editorial:{...editorial,include_attachments:pdfAttachments.value,idempotency_key:wikiUuid()}},{signal})
 result=await api.call('post','/plans/'+result.id+'/generate',{}, {signal})
 while(['queued','rendering','staging'].includes(result.status)){await new Promise((resolve,reject)=>{const abort=()=>{clearTimeout(t);reject(new DOMException('Annullato','AbortError'))};const t=setTimeout(()=>{signal.removeEventListener('abort',abort);resolve()},1500);signal.addEventListener('abort',abort,{once:true})});result=await api.call('get','/plans/'+result.id,undefined,{signal})}
 if(result.status!=='completed'||!result.artifact)throw new Error('PDF non disponibile: '+result.status+'. Verifica l’operazione prima di ripeterla.')
 const url=api.url('/plans/'+result.id+'/document');return {...result.artifact,url,downloadUrl:url+'?download=1',expiresAt:result.artifact.expires_at*1000,annex:result.annex}
}
async function pdfDefault(pdf){const r=await client.call('patch',path('/metadata'),{version:book.value.version,print_profile:{...book.value.print_profile,pdf}});book.value.version=r.book_version;book.value.print_profile={...book.value.print_profile,pdf}}
async function pdfDownload(artifact,{annex,signal}){const http=props.http??(await import('axios')).default;const r=await http.get(artifact.downloadUrl+(annex?'&annex=1':''),{responseType:'blob',signal});const u=URL.createObjectURL(r.data);const a=window.document.createElement('a');a.href=u;a.download=annex?'allegati.pdf':'documento.pdf';a.click();setTimeout(()=>URL.revokeObjectURL(u),1000)}
const actions=createActionCatalog([
 {id:'book',label:'Nuova opera',toolbar:true,enabled:()=>canCreate.value,reason:()=>canCreate.value?'':'Creazione non autorizzata dall’applicazione',run:()=>openDialog('book')},
 {id:'node',label:'Nuovo contenuto',toolbar:true,enabled:()=>!!book.value?.abilities?.organize,run:()=>openDialog('node')},
 {id:'save',label:'Salva',shortcut:'Ctrl+S',toolbar:true,enabled:()=>dirty.value,reason:()=>dirty.value?'':'Nessuna modifica da salvare',run:save,help:{description:'Conferma il documento; la bozza automatica resta privata.'}},
 {id:'edit',label:()=>editing.value?'Leggi':'Modifica',toolbar:true,enabled:()=>!!document.value?.abilities?.edit,run:async()=>{if(dirty.value){await save()}await select(selectedRow.value,!editing.value)}},
 {id:'publish',label:'Pubblica',toolbar:true,enabled:()=>!!book.value?.abilities?.publish,run:()=>openDialog('publish')},
 {id:'remove',label:'Rimuovi posizione',enabled:()=>!!selected.value&&!!abilities.value.organize,run:remove},
 {id:'link',label:'Crea collegamento',enabled:()=>!!document.value?.abilities?.read&&!!book.value?.abilities?.organize,run:()=>openDialog('link')},
 {id:'duplicate',label:'Duplica opera indipendente',enabled:()=>canCreate.value&&!!book.value?.abilities?.export,run:()=>duplicate(false)},
 {id:'duplicate-branch',label:'Copia ramo in una nuova opera',enabled:()=>canCreate.value&&!!document.value?.abilities?.export,run:()=>duplicate(true)},
 {id:'guide-import',label:'Importa la guida come opera personale',enabled:()=>canCreate.value,run:()=>planGuide()},
 {id:'share',label:'Riutilizza contenuto',enabled:()=>!!document.value?.abilities?.edit&&!!book.value?.abilities?.organize,run:()=>openDialog('share')},
 {id:'history',label:'Revisioni',enabled:()=>!!document.value?.abilities?.edit,run:revisions},
 {id:'metadata',label:'Proprietà e tipografia',enabled:()=>!!book.value?.abilities?.administer,run:()=>openDialog('metadata')},
 {id:'visibility',label:'Condivisione dell’opera',enabled:()=>!!book.value?.abilities?.administer,run:()=>openDialog('visibility')},
 {id:'permissions',label:'Autorizzazioni avanzate',enabled:()=>!!book.value?.abilities?.administer&&book.value.visibility!=='personal',run:()=>openDialog('permissions')},
 {id:'owner',label:'Trasferisci proprietà',enabled:()=>!!book.value?.abilities?.administer,run:()=>openDialog('owner')},
 {id:'export',label:'Esporta .mywiki',enabled:()=>!!book.value?.abilities?.export,run:exportBook},
 {id:'pdf',label:'Esporta PDF',toolbar:true,enabled:()=>!!pdfBase.value&&(!!props.guide||!!abilities.value.export),reason:()=>pdfBase.value?'':'Modulo PDF non attivo o endpoint non disponibile',run:openPdf,help:{description:'Esporta l’opera o una selezione dal server, con impaginazione e anteprima PDF.'}},
 {id:'print',label:'Stampa',enabled:()=>!!book.value?.abilities?.export||!!props.guide,run:printBook}
],()=>({book:book.value,document:document.value}),{busyScope:scope})
const unregister=MyUnsavedChanges.register({label:'MyWiki',isDirty:()=>dirty.value,save,discard:()=>{baseline.value=stable({title:title.value,content:content.value})}})
function keydown(event){if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='s'&&editing.value){event.preventDefault();if(dirty.value&&!busy.value)void save().catch(()=>{});return}actions.keydown(event)}
onMounted(()=>{void run('load',catalog).catch(()=>{})})
watch(()=>MyDataApp.getContext(),()=>{pdfOpen.value=false;pdfMeta.value=null;generation++;cancelSearch();controller?.abort();clearTimeout(timer);document.value=null;content.value=null;book.value=null;nodes.value=[];books.value=[];selected.value=null;canCreate.value=false;drafts.value=[];history.value=[];reader.reset();Object.values(previews.value).forEach(URL.revokeObjectURL);previews.value={};editing.value=false;expanded.value=new Set(Array.isArray(preferences.value.expanded)?preferences.value.expanded:[]);continuous.value=preferences.value.continuous??true;void run('load',catalog).catch(()=>{})})
onBeforeUnmount(()=>{disposed=true;generation++;cancelSearch();clearTimeout(timer);controller?.abort();unregister();reader.position();Object.values(previews.value).forEach(URL.revokeObjectURL)})
</script>
<template>
 <section data-myvue-root class="my-wiki-library" @keydown="keydown">
  <header class="wiki-header wiki-no-print">
   <div class="wiki-heading"><h1>{{ guide?'Guida MyVueFramework':'Biblioteca' }}</h1><label v-if="!editing" class="wiki-width-profile">Larghezza <select v-model="readingProfile" aria-label="Larghezza di lettura"><option v-for="profile in readingProfiles" :key="profile.id" :value="profile.id">{{ profile.label }}</option></select></label><label v-if="!editing" class="wiki-mode"><input v-model="continuous" type="checkbox"> Lettura continua</label><span role="status" class="wiki-status">{{ state }}</span></div>
   <MyToolbar class="wiki-toolbar" role="toolbar" aria-label="Azioni biblioteca">
    <template #left><MyButton v-for="action in actions.list().filter(a=>guide?['print','pdf'].includes(a.id):a.toolbar)" :key="action.id" size="sm" :disabled="busy||!action.enabled" :title="action.reason||action.label" @click="actions.execute(action.id).catch(()=>{})">{{ action.label }}</MyButton><MyButton v-if="book" size="sm" variant="ghost" @click="context={x:$event.clientX,y:$event.clientY}">Altre azioni</MyButton></template>
    <template #right><details v-if="canCreate&&!guide" class="wiki-import"><summary title="Importa un archivio .mywiki come copia indipendente">Importa</summary><div><MyFileUploader :url="client.url('/imports/plan')" mime=".mywiki,application/zip" caption="Scegli archivio .mywiki" :enabled="!busy" @uploaded="importPlanned" @error="uploadError" /></div></details><span v-if="selectedRow" class="wiki-current" :title="selectedRow.label">{{ selectedRow.label }}</span></template>
   </MyToolbar>
   <p v-if="error" role="alert" class="text-sm text-my-danger">{{ error }}</p><p v-if="notice" role="status" class="text-sm">{{ notice }}</p>
  </header>
  <MySplit orientation="auto" resizable :first-size="280" :min-first-size="140" :min-second-size="160" :breakpoint="720" :gap="0" :persistence-key="preferencesKey+'.split'" :inert="busy" class="wiki-split">
   <template #first><nav aria-label="Opere e contenuti" class="wiki-navigation wiki-no-print">
    <div class="wiki-navigation-tools">
     <label class="text-xs font-medium">Opera<select class="mt-1 w-full" :value="book?.uuid" @change="run('load',()=>openBook($event.target.value)).catch(()=>{})"><option v-if="!books.length" value="">Nessuna opera disponibile</option><option v-for="b in books" :key="b.uuid" :value="b.uuid">{{ b.title }}</option></select></label>
     <form v-if="book" class="wiki-search" @submit.prevent="search().catch(()=>{})"><input v-model="query" aria-label="Cerca nei contenuti autorizzati" placeholder="Cerca nell’opera…"><MyButton type="submit" size="sm">Cerca</MyButton></form>
    </div>
    <div ref="treeRoot" class="wiki-tree-scroll" @wheel.passive="exploreTree()" @pointerdown="exploreTree()" @keydown="exploreTree()">
     <div v-if="results" class="p-3"><p class="text-xs">{{ results.count }} risultati consultabili</p><button v-for="r in results.items" :key="r.join_uuid" type="button" class="block w-full py-2 text-left" @click="select(nodes.find(n=>n.id===r.join_uuid)).catch(()=>{})">{{ r.title }}<small class="block">{{ r.excerpt }}</small></button></div>
     <MyTree :nodes="treeNodes" :expanded="expanded" :selected="selected" :disabled="busy" :placement-resolver="({fraction})=>fraction<.22?'before':fraction>.78?'after':'inside'" @toggle="toggle" @select="select($event).catch(()=>{})" @activate="select($event).catch(()=>{})" @context="context=$event" @drop="drop($event).catch(()=>{})" />
    </div>
    <MyQuickHelp :default-expanded="false" :instance-id="preferencesKey+'.help'" :actions="actions" title="Usare la biblioteca" />
   </nav></template>
   <template #second><section class="wiki-document-pane" :class="guide&&'wiki-no-print'" aria-label="Contenuto dell’opera">
    <div ref="readingRoot" class="wiki-reading-scroll" tabindex="0" aria-label="Documento scorrevole">
     <template v-if="document">
      <template v-if="editing">
       <header class="wiki-edit-title"><input v-model="title" aria-label="Titolo del contenuto" class="w-full text-2xl font-semibold"></header>
       <div class="wiki-no-print p-3"><MyFileUploader ref="uploader" :url="client.url(path('/nodes/'+selected+'/assets'))" :enabled="!busy" caption="Immagine o allegato" @uploaded="uploaded" @error="uploadError" /><p class="mt-1 text-xs">Puoi anche incollare o trascinare un’immagine nell’editor.</p></div>
       <div v-if="drafts.length" class="wiki-no-print m-3 rounded border border-my-border p-3"><p>Bozze private recuperabili:</p><MyButton v-for="d in drafts" :key="d.uuid" size="sm" variant="ghost" @click="recover(d)">Recupera {{ d.saved_at }}</MyButton></div>
       <Editor ref="editor" v-model="content" contract="library-json-v1" :asset-url="assetUrl" :previews="previews" @upload-files="uploader?.uploadFiles($event)" />
      </template>
      <article v-else class="wiki-book-paper" :style="{fontFamily:book.typography?.font??'serif',fontSize:(book.typography?.font_size??17)+'px',lineHeight:book.typography?.line_height??1.7,'--wiki-measure':(book.typography?.measure??72)+'ch','--wiki-reading-width':readingWidth}">
       <span :ref="el=>reader.bindEdge('before',el)" data-wiki-edge="before" class="wiki-reading-edge" aria-hidden="true" />
       <section v-for="(item,index) in readingSections" :key="item.id" :ref="el=>reader.bindSection(item.id,el)" :data-wiki-join="item.id" :data-wiki-has-body="item.data&&sectionHasBody(item.data)?'true':'false'" class="wiki-reading-section" :style="!item.data?{minHeight:item.height+'px'}:undefined">
        <template v-if="item.data">
         <component v-if="sectionTitleVisible(item,index)" :is="'h'+Math.min(6,(rowDepths.get(item.id)??0)+1)" class="wiki-section-title" :data-depth="rowDepths.get(item.id)??0">{{ item.data.title }}</component>
         <MyWikiViewer @navigate="navigateReference" v-if="sectionHasBody(item.data)" contract="library-json-v1" :content="sectionContent(item.data)" :asset-url="asset=>client.asset?.(book.uuid,asset,item.id,item.data.revision_uuid)" :anchor-prefix="item.id" :typography="book.typography" />
        </template>
        <p v-else-if="item.failed" class="text-sm text-my-muted">Sezione non disponibile. Selezionala nell’albero per riprovare.</p>
       </section>
       <span :ref="el=>reader.bindEdge('after',el)" data-wiki-edge="after" class="wiki-reading-edge" aria-hidden="true" />
       <p v-if="reader.loading.value" class="wiki-loading text-sm text-my-muted" role="status">Caricamento…</p>
      </article>
      <details v-if="history.length" class="wiki-no-print m-4"><summary>Revisioni consultabili</summary><div v-for="r in history" :key="r.uuid" class="flex items-center gap-2 p-2"><span>{{ r.created_at }} · revisione {{ r.sequence }}</span><MyButton size="sm" @click="restore(r.uuid).catch(()=>{})">Ripristina</MyButton></div></details>
     </template><p v-else class="p-6 text-my-muted">Scegli un contenuto dall’albero oppure crea la prima opera.</p>
    </div>
   </section></template>
  </MySplit>
  <div v-if="printing&&guide" class="hidden print:block"><h1>{{ guide.book.title }}</h1><section v-for="p in guide.positions" :key="p.uuid"><h2>{{ guide.nodes[p.node_uuid].title }}</h2><MyWikiViewer contract="library-json-v1" :content="printNodes[p.node_uuid].content" :anchor-prefix="p.uuid" /></section></div>
  <MyModal v-if="pdfOpen" title="Esporta PDF" view-full :show-confirm="false" @close="pdfOpen=false">
   <div class="flex h-[80vh] min-h-0 flex-col gap-3">
    <div class="flex shrink-0 flex-wrap gap-3 rounded border border-my-border p-3">
     <label>Contenuti<MySmartSelect v-model="pdfScope" :options="[{id:'book',label:'Intera opera'},{id:'subtree',label:'Capitolo e discendenti'},{id:'section',label:'Singola sezione'},{id:'multiple',label:'Selezione multipla'}]" /></label>
     <label v-if="pdfScope!=='book'">Sezione<MySmartSelect v-model="pdfCandidate" :options="pdfChoices" /></label>
     <template v-if="pdfScope==='multiple'"><MyButton :disabled="!pdfCandidate||pdfJoins.includes(pdfCandidate)" @click="pdfJoins.push(pdfCandidate)">Aggiungi alla selezione</MyButton><MyButton v-for="id in pdfJoins" :key="id" variant="ghost" @click="pdfJoins=pdfJoins.filter(j=>j!==id)">{{ pdfChoices.find(p=>p.id===id)?.label }} ×</MyButton></template>
     <label v-if="!guide">Origine<MySmartSelect v-model="pdfSource" :options="[{id:'saved',label:'Salvata'},{id:'published',label:'Pubblicata'},{id:'draft',label:'Bozza personale'}]" /></label>
     <template v-if="pdfSource==='draft'"><label>Bozza<MySmartSelect v-model="pdfDraft" :options="[{id:'current',label:'Editor corrente, non salvato'},...drafts.map(d=>({id:d.uuid,label:'Bozza personale · '+d.updated_at}))]" /></label><label><input v-model="pdfMixed" type="checkbox"> Consento revisioni salvate nelle altre sezioni</label></template>
     <label><input v-model="pdfAttachments" type="checkbox"> Includi pagine degli allegati in un fascicolo PDF separato</label>
    </div>
    <MyPdfConfigurator :key="[pdfScope,pdfCandidate,pdfJoins.join(),pdfSource,pdfDraft,pdfMixed,pdfAttachments].join('|')" class="min-h-0 flex-1" :catalog="pdfMeta.schema" :profiles="pdfMeta.profiles" :logos="pdfMeta.logos" :initial-profile="book?.print_profile?.pdf?.profile??pdfMeta.default_profile" :save-as-default="!guide&&book?.abilities?.administer?pdfDefault:null" :initial-overrides="{...pdfMeta.default_overrides,...book?.print_profile?.pdf?.overrides,title:book?.print_profile?.pdf?.overrides?.title??pdfMeta.default_overrides?.title??book?.title??'Guida MyVueFramework'}" :generate-preview="pdfPreview" :download-artifact="pdfDownload" :profile-adapter="profileAdapter" :preferences-key="preferencesKey+'.pdf'" />
   </div>
  </MyModal>
  <MyContextMenu v-if="context" :open="true" :position="context" :actions="actions.list()" @action="actions.execute($event).catch(()=>{})" @close="context=null" />
  <MyModal v-if="dialog" :title="{book:'Nuova opera',node:'Nuovo contenuto',publish:'Pubblica edizione',visibility:'Condivisione',metadata:'Proprietà e tipografia',permissions:'Autorizzazioni avanzate',owner:'Trasferisci proprietà',share:'Riutilizza lo stesso contenuto',link:'Crea collegamento',import:'Conferma importazione'}[dialog]" confirm-text="Conferma" show-cancel @confirm="submitted().catch(()=>{})" @close="dialog=null" @cancel="dialog=null">
   <form ref="operationForm" class="grid gap-3" @submit.prevent="submitted().catch(()=>{})">
    <label v-if="['book','node','publish','metadata'].includes(dialog)">Titolo<input v-model="form.title" class="block w-full" maxlength="255" required></label>
    <label v-if="dialog==='node'&&selected"><input v-model="form.child" type="checkbox"> Inserisci sotto il contenuto selezionato</label>
    <template v-if="['share','link'].includes(dialog)"><p>Una nuova posizione userà lo stesso contenuto. Le modifiche saranno condivise; sono richieste autorizzazioni equivalenti.</p><label>Destinazione<select v-model="form.parent"><option value="">Radice dell’opera</option><option v-for="row in nodes.filter(n=>n.kind==='content'&&n.id!==selected)" :key="row.id" :value="row.id">{{ row.label }}</option></select></label></template>
    <template v-if="dialog==='import'"><p>{{ form.plan.title }}</p><p>{{ form.plan.nodes }} contenuti · {{ form.plan.assets }} allegati</p><ul><li v-for="change in form.plan.changes" :key="change">{{ change }}</li></ul></template>
    <template v-if="dialog==='visibility'"><p>Personale riserva l’opera al proprietario. Per condividerla con utenti o gruppi, scegli Riservata e assegna poi le autorizzazioni. Pubblica rende leggibili i contenuti senza login. Identità e revisioni sono conservate.</p><select v-model="form.visibility"><option value="personal">Personale</option><option value="restricted">Riservata a utenti o gruppi</option><option value="authenticated">Utenti autenticati</option><option value="public">Pubblica</option></select></template>
    <template v-if="dialog==='metadata'"><label>Modalità editoriale<select v-model="form.mode"><option value="simple">Semplice: Salva aggiorna i lettori</option><option value="editorial">Editoriale: Salva e Pubblica sono distinti</option></select></label><label>Carattere<select v-model="form.font"><option>serif</option><option>sans-serif</option><option>monospace</option></select></label><label>Dimensione (px)<input v-model="form.size" type="number" min="10" max="24"></label><label>Interlinea<input v-model="form.lineHeight" type="number" min="1" max="2.5" step="0.1"></label><label>Carta<select v-model="form.paper"><option>A4</option><option>A5</option><option>Letter</option></select></label><label>Margini (mm)<input v-model="form.margin" type="number" min="5" max="50"></label></template>
    <template v-if="dialog==='permissions'"><p>Concedi capacità sull’opera. Una restrizione di ramo limita le concessioni esistenti: non aggiunge nuovi diritti.</p>
     <div class="flex gap-2"><input v-model="recipientQuery" placeholder="Cerca destinatari nell’applicazione" aria-label="Cerca destinatari"><MyButton size="sm" @click="findRecipients().catch(()=>{})">Cerca</MyButton></div><p v-if="recipientNotice" class="text-sm">{{ recipientNotice }}</p>
     <fieldset v-for="(rule,index) in form.rules" :key="index" class="grid gap-2 rounded border border-my-border p-3"><legend>Regola {{ index+1 }}</legend>
      <label>Ambito<select v-model="rule.scope" @change="rule.join_uuid=rule.scope==='book'?null:selected"><option value="book">Opera: concede capacità</option><option value="join" :disabled="!selected">Ramo selezionato: limita l’accesso</option></select></label>
      <label>Capacità<select v-model="rule.action"><option v-for="(name,key) in {read:'Leggere',download:'Scaricare allegati',contribute:'Contribuire',edit:'Modificare',organize:'Organizzare',publish:'Pubblicare',export:'Esportare',administer:'Amministrare l’opera'}" :key="key" :value="key">{{ name }}</option></select></label>
      <label>Destinatario<select :value="rule.subject_type==='public'?'public':rule.subject_type==='authenticated'?'authenticated':'selected'" @change="$event.target.value==='public'||$event.target.value==='authenticated'?(rule.subject_type=$event.target.value,rule.subject_alias=null,rule.subject_key=null):null"><option value="authenticated">Utenti autenticati</option><option value="public">Chiunque</option><option value="selected" :disabled="!rule.subject_key">Utente o gruppo selezionato</option></select></label>
      <label v-if="recipients.length">Utente o gruppo<select @change="setRecipient(rule,$event.target.value)"><option value="">Scegli dall’elenco autorizzato</option><option v-for="(target,i) in recipients" :key="target.type+target.key" :value="i">{{ target.label }}</option></select></label>
      <p v-if="rule.subject_key" class="text-xs">Destinatario selezionato: {{ recipients.find(t=>t.key===rule.subject_key&&t.type===rule.subject_type)?.label??'Destinatario già configurato' }}</p>
      <MyButton size="sm" variant="danger" @click="form.rules.splice(index,1)">Rimuovi regola</MyButton>
     </fieldset><MyButton size="sm" @click="addPermission">Aggiungi regola</MyButton>
    </template>
    <template v-if="dialog==='owner'"><p>Il nuovo proprietario potrà accedere all’opera personale. Il trasferimento è esplicito e tracciato; non crea utenti né assegna gruppi.</p><div class="flex gap-2"><input v-model="recipientQuery" placeholder="Cerca il nuovo proprietario"><MyButton size="sm" @click="findRecipients().catch(()=>{})">Cerca</MyButton></div><p v-if="recipientNotice">{{ recipientNotice }}</p><label>Nuovo proprietario<select required @change="form.alias=recipients[$event.target.value]?.alias;form.key=recipients[$event.target.value]?.key"><option value="">Scegli un utente abilitato</option><option v-for="(target,i) in recipients" v-show="target.type==='user'" :key="target.type+target.key" :value="i">{{ target.label }}</option></select></label><label>Motivazione<textarea v-model="form.reason" required maxlength="1000" /></label></template>
   </form>
  </MyModal>
 </section>
</template>
