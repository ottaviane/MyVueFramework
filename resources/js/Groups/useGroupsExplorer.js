/* File: resources/js/Groups/useGroupsExplorer.js — 0.4.1 — 2026-12-07.
 * Stato effimero dell'esploratore, richieste seriali, catalogo azioni comune e CAS backend.
 * Nessuna password nello storage/log; esiti di scrittura distinti dal refresh. Prima lettura automatica silent. GROUPS_API.md.
 */
import MyBusy from '../Busy/MyBusy.js'
import { getCurrentInstance, computed, ref, reactive, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import axios from 'axios'
import { createActionCatalog } from '../UI/actionCatalog.js'

export function useGroupsExplorer(props, emit) {
  const model=ref(null), selected=ref('root'), expanded=ref(new Set(['root'])), branches=reactive({}), detail=ref(null)
  const authorizationDenied=ref(false)
  const busy=ref(false), stale=ref(false), error=ref(''), notice=ref(''), search=ref(''), dragHint=ref(''), clipboard=ref(null)
  const modal=ref(null), menu=reactive({open:false,x:0,y:0,node:null}), form=reactive({}), association=ref({data:[],page:1,hasMore:false}), picked=ref([]), associationSearch=ref(''), importPreview=ref(null)
  const groups=computed(()=>model.value?.groups??[]), caps=computed(()=>authorizationDenied.value?{}:model.value?.capabilities??{})
  let alive=true, queue=Promise.resolve(), timer, dragSource=null, selectionVersion=0, confirmResolve=null
  const controllers=new Set()
  const busyScope='groups:'+(getCurrentInstance()?.uid??'standalone')
  let activeOperation=null,executingAction=null
  function explain(e) {
    const status=e?.response?.status, reason=e?.response?.data?.reason??'richiesta-non-completata'
    if(status===403||status===401)authorizationDenied.value=true
    emit('error',{reason,httpStatus:status??null})
    const body=e?.response?.data
    if(body?.errorFormat==='myvue.application'&&typeof body.message==='string')return [body.message,body.resolution].filter(v=>typeof v==='string'&&v.length<=1500).join(' ')
    return (status===403?'Non hai l’autorizzazione necessaria.':status===419?'La pagina è scaduta. Ricaricala prima di continuare.':status===409?'I dati sono cambiati o un vincolo impedisce l’operazione. Aggiorna la vista.':status===422?'Il servizio ha rifiutato i dati inviati. Controlla i campi dell’operazione.':status===429?'Troppe richieste ravvicinate. Attendi prima di aggiornare.':'Il servizio non è disponibile. Aggiorna la vista prima di riprovare.')
  }
  function request(suffix='',method='get',data,params) {
    // Una sola richiesta dell'esploratore alla volta, comprese le letture successive al salvataggio.
    const owner=activeOperation?.id
    const work=async()=>{
      if(!alive)throw new Error('disposed')
      const base=props.endpoints?.baseUrl, url=new URL((base??'').replace(/\/$/,'')+suffix,window.location.href)
      if(!base||url.origin!==window.location.origin||url.username||url.password)throw new Error('endpoint-required')
      const controller=new AbortController();controllers.add(controller)
      try{const client=props.httpClient??globalThis.axios??axios;MyBusy.registerAxios(client);return (await client.request({myBusy:owner?{operationId:owner}:undefined,url:url.href,method,data,params,signal:controller.signal,timeout:20000,headers:{Accept:'application/json'}})).data}
      finally{controllers.delete(controller)}
    }
    const result=queue.then(work,work);queue=result.catch(()=>{});return result
  }
  const groupFor=id=>groups.value.find(g=>g.uuid===id)
  const canWrite=computed(()=>!busy.value&&!stale.value&&!authorizationDenied.value&&!!model.value)
  const nodes=computed(()=>{
    const result=[{id:'root',parentId:null,kind:'root',label:'Tutti i gruppi',tone:'folder',icon:'fa-layer-group',hasChildren:true,dragData:{kind:'root'}}]
    for(const g of [...groups.value].sort((a,b)=>a.position-b.position||a.name.localeCompare(b.name)))result.push({id:g.uuid,parentId:g.parent_uuid??'root',kind:'group',label:g.name,tone:g.is_system?(g.enum_key==='DEVELOPER'?'developer':'info'):'folder',icon:g.is_system?'fa-shield-halved':expanded.value.has(g.uuid)?'fa-folder-open':'fa-folder',counter:{value:g.users_count,icon:'fa-user',label:'Numero di utenti direttamente appartenenti al gruppo'},badge:g.is_system?'Protetto':'',hasChildren:!!(g.children_count||g.users_count),group:g,searchText:g.path+' '+g.enum_key,draggable:canWrite.value&&caps.value.structure&&!g.is_system,dragData:{kind:'group',uuid:g.uuid}})
    result.push({id:'unassigned',parentId:null,kind:'unassigned',label:'Utenti senza gruppo',tone:'info',icon:'fa-user-group',hasChildren:true})
    if(search.value.trim())result.push({id:'results',parentId:null,kind:'results',label:'Utenti trovati',tone:'info',icon:'fa-magnifying-glass',hasChildren:true,searchText:search.value})
    for(const [branch,value] of Object.entries(branches)){
      if(branch==='results'&&!search.value.trim())continue
      for(const u of value.data??[])result.push({id:'user:'+branch+':'+encodeURIComponent(u.id),parentId:branch,kind:'user',label:u.label,tone:!u.enabled?'danger':u.isDeveloper?'developer':'info',status:u.enabled?'success':'danger',user:u,from:groupFor(branch)?.uuid??null,icon:!u.enabled?'fa-user-slash':u.privileged?'fa-user-shield':'fa-user',badge:!u.enabled?'Disabilitato':u.isDeveloper?'DEVELOPER':u.isAdmin?'ADMIN':u.privileged?'Privilegiato':'',disabled:!u.enabled,searchText:branch==='results'?search.value:'',draggable:canWrite.value&&!!caps.value.memberships&&u.enabled&&(!u.privileged||caps.value.systemMemberships)&&(!groupFor(branch)?.is_system||caps.value.systemMemberships)&&branch!=='results',dragData:{kind:'user',userId:String(u.id),from:groupFor(branch)?.uuid??null,privileged:u.privileged}})
      if(value.hasMore)result.push({id:'more:'+branch,parentId:branch,kind:'more',branch,label:'Carica altri utenti…',icon:'fa-ellipsis',searchText:search.value})
    }
    return result
  })
  const current=computed(()=>nodes.value.find(n=>n.id===selected.value)??nodes.value[0])
  const chosen=computed(()=>current.value.kind==='group'?current.value.group:null)
  async function loadBranch(id,more=false){
    if(id==='root')return
    const result=await request('/explorer/users','get',undefined,{scope:id==='results'?'all':id==='unassigned'?'unassigned':'group',group:groupFor(id)?.uuid,search:id==='results'?search.value:'',page:more?(branches[id]?.page??0)+1:1})
    if(alive){if(result.revision!==model.value?.revision){stale.value=true;throw {response:{status:409,data:{reason:'revisione-modificata-rileggere'}}}}branches[id]={...result,data:more?[...(branches[id]?.data??[]),...result.data]:result.data}}
  }
  async function loadDetail(node){
    const version=++selectionVersion;detail.value=null
    if(node?.kind!=='user')return
    const result=await request('/explorer/users/'+encodeURIComponent(node.user.id))
    if(alive&&version===selectionVersion){if(result.revision!==model.value?.revision)stale.value=true;detail.value=result}
  }
  async function refresh(){
    const result=await request('/explorer');if(!alive)return
    model.value=result;authorizationDenied.value=false
    const valid=new Set(['root','unassigned','results',...result.groups.map(g=>g.uuid)])
    expanded.value=new Set([...expanded.value].filter(id=>valid.has(id)))
    for(const id of Object.keys(branches))delete branches[id]
    for(const id of expanded.value)if(id!=='root'&&(id!=='results'||search.value.trim()))await loadBranch(id)
    if(!nodes.value.some(n=>n.id===selected.value))selected.value='root'
    await loadDetail(current.value);stale.value=false;emit('loaded',{revision:result.revision})
  }
  async function read(work=refresh,mode='normal'){if(busy.value)return;busy.value=true;error.value='';const operation=MyBusy.begin({scope:busyScope,action:executingAction??'read',mode,message:'Aggiornamento dei gruppi…'});activeOperation=operation;try{await work()}catch(e){operation?.outcome(MyBusy.classify(e));if(alive)error.value=explain(e)}finally{operation?.finish();activeOperation=null;busy.value=false}}
  async function mutate(suffix,method,data){
    if(!canWrite.value)return false
    busy.value=true;error.value='';notice.value='';let acknowledged=false,changed=true
    const operation=MyBusy.begin({scope:busyScope,action:executingAction??'save',message:'Applicazione della modifica…'});activeOperation=operation
    try{
      const result=await request(suffix,method,{...data,revision:model.value.revision});acknowledged=true;changed=result?.changed!==false;operation?.outcome(changed?'completed':'unchanged')
      emit('changed',{revision:result?.revision??null});const createdGroup=method==='post'&&suffix===''?result?.uuids?.[0]:result?.created_uuid;if(createdGroup){selected.value=createdGroup;expanded.value.add(form.parent_uuid??'root')}closeModal();await refresh();notice.value=changed?'Modifica salvata.':'Nessuna modifica necessaria: l’operazione era già applicata.';return true
    }catch(e){
      if(alive){
        operation?.outcome(acknowledged?'saved-refresh-failed':MyBusy.classify(e,true))
        if(acknowledged){stale.value=true;error.value=(changed?'Modifica salvata.':'Nessuna modifica necessaria: l’operazione era già applicata.')+' La vista non è stata aggiornata. Premi Aggiorna; non ripetere l’operazione.'}
        else{error.value=explain(e);if(!e?.response||e.response.status>=500){stale.value=true;error.value+=' L’esito del salvataggio non è verificato: aggiorna prima di riprovare.'}else if(e.response.status===409)stale.value=true}
        if([401,403,419].includes(e?.response?.status)){clipboard.value=null;closeModal();if(e.response.status!==403){model.value=null;detail.value=null;for(const key of Object.keys(branches))delete branches[key]}}
      }return false
    }finally{operation?.finish();activeOperation=null;busy.value=false}
  }
  async function select(node){selected.value=node.id;try{await loadDetail(node)}catch(e){if(alive)error.value=explain(e)}}
  async function toggle(node){if(expanded.value.has(node.id)){expanded.value.delete(node.id);return}expanded.value.add(node.id);if(node.id!=='root'&&!branches[node.id]){try{await loadBranch(node.id)}catch(e){if(alive)error.value=explain(e)}}}
  function context({node,x,y}){selected.value=node.id;menu.node=node;menu.x=x;menu.y=y;menu.open=true;void select(node)}
  function closeModal(){if(busy.value&&modal.value?.kind==='confirm')return;if(confirmResolve){confirmResolve(false);confirmResolve=null}modal.value=null;for(const key of Object.keys(form))delete form[key];picked.value=[];association.value={data:[],page:1,hasMore:false};associationSearch.value='';importPreview.value=null}
  function open(kind,title,values={}){closeModal();Object.assign(form,values);modal.value={kind,title};nextTick(()=>document.querySelector('[data-groups-dialog] input,[data-groups-dialog] textarea,[data-groups-dialog] button')?.focus())}
  function confirm(title,message){return new Promise(resolve=>{open('confirm',title,{message});confirmResolve=resolve})}
  function answer(value){const resolve=confirmResolve;confirmResolve=null;closeModal();resolve?.(value)}
  function parentFor(node){return node.kind==='group'?node.group.uuid:null}
  function groupDialog(node,create=false){const g=node.group;open('group',create?'Nuovo gruppo':'Modifica gruppo',{uuid:create?null:g.uuid,name:create?'':g.name,description:create?'':g.description??'',parent_uuid:create?parentFor(node):g.parent_uuid,slug:create?'':g.slug,enum_key:create?'':g.enum_key,originalSlug:create?'':g.slug,originalEnum:create?'':g.enum_key,acknowledgeEnumChange:false})}
  async function userDialog(node,create=false){
    if(create)open('user','Nuovo utente',{id:null,fields:Object.fromEntries((model.value.userFields??[]).map(f=>[f.key,''])),password:'',password_confirmation:'',group:parentFor(node)})
    else{await select(node);if(detail.value)open('user','Modifica utente',{id:detail.value.id,fields:{...detail.value.fields},group:null})}
  }
  async function findUsers(page=1){const result=await request('/explorer/users','get',undefined,{scope:'all',search:associationSearch.value,page});association.value=result}
  async function associate(node){open('associate','Associa utenti esistenti',{group:parentFor(node),userId:node.kind==='user'?String(node.user.id):null});if(form.userId)picked.value=[form.userId];await read(()=>findUsers())}
  async function save(){
    if(!modal.value||!canWrite.value)return
    const kind=modal.value.kind
    if(kind==='group'){
      if(!form.name?.trim()){error.value='Inserisci il nome del gruppo.';return}
      const data={name:form.name,description:form.description,parent_uuid:form.parent_uuid}
      if(form.slug&&form.slug!==form.originalSlug)data.slug=form.slug
      if(form.enum_key&&form.enum_key!==form.originalEnum){data.enum_key=form.enum_key;data.acknowledgeEnumChange=!!form.acknowledgeEnumChange}
      await mutate(form.uuid?'/'+form.uuid:'',form.uuid?'patch':'post',data)
    }else if(kind==='user'){
      if(!form.id&&form.password!==form.password_confirmation){error.value='Le password non coincidono.';return}
      if(!form.id&&groupFor(form.group)?.is_system&&!await confirmProtected('Creare questo utente nel gruppo protetto?'))return
      await mutate('/explorer/users'+(form.id?'/'+encodeURIComponent(form.id):''),form.id?'patch':'post',form.id?{fields:form.fields}:{fields:form.fields,group:form.group,password:form.password,password_confirmation:form.password_confirmation})
    }else if(kind==='associate'){
      if(!form.group||!picked.value.length){error.value='Scegli un gruppo e almeno un utente.';return}
      // Conservare la selezione del dialogo; conferma nativa evita di sostituire i campi con un altro editor.
      if(groupFor(form.group)?.is_system&&!window.confirm('Questa associazione modifica prerogative amministrative reali. Confermi?'))return
      await mutate('/explorer/associate','post',{group:form.group,user_ids:[...picked.value]})
    }else if(kind==='import'){
      try{const document=JSON.parse(form.document);if(JSON.stringify(document).length>1048576)throw new Error('size')
        if(!importPreview.value)await read(async()=>{importPreview.value=await request('/import','post',{document,revision:model.value.revision,dryRun:true,acknowledgeEnumChange:!!form.acknowledgeEnumChange})})
        else if(window.confirm('Applicare la struttura mostrata? Utenti e appartenenze non vengono importati.'))await mutate('/import','post',{document,revision:importPreview.value.revision,dryRun:false,acknowledgeEnumChange:!!form.acknowledgeEnumChange})
      }catch{error.value='Il documento JSON non è valido o supera 1 MiB.'}
    }
  }
  const confirmProtected=message=>Promise.resolve(window.confirm(message+' Cambia le prerogative amministrative reali.'))
  function membershipAllowed(node){return node?.kind==='group'?(node.group.is_system?caps.value.systemMemberships:caps.value.memberships):node?.kind==='user'?(groupFor(node.from)?.is_system||node.user.privileged?caps.value.systemMemberships:caps.value.memberships):caps.value.memberships}
  async function remove(node){
    if(!await confirm(node.kind==='user'?'Elimina account':'Elimina gruppo',node.kind==='user'?'Eliminare definitivamente l’account e le sue appartenenze?':'Eliminare questo gruppo vuoto? L’applicazione verificherà i riferimenti.'))return
    await mutate(node.kind==='user'?'/explorer/users/'+encodeURIComponent(node.user.id):'/'+node.group.uuid,'delete',node.kind==='user'?{}:{confirmation:node.group.enum_key})
  }
  function canPaste(target){
    const source=dragSource??clipboard.value
    if(!canWrite.value||!source||!['root','group'].includes(target.kind))return false
    if(source.kind==='group') {
      if(!caps.value.structure||target.group?.is_system||source.uuid===target.group?.uuid)return false
      let parent=target.group?.uuid;const seen=new Set()
      while(parent){if(parent===source.uuid||seen.has(parent))return false;seen.add(parent);parent=groupFor(parent)?.parent_uuid}
      return true
    }
    if(source.kind==='user'&&detail.value?.id===String(source.userId)&&source.mode!=='copy'&&source.from&&detail.value.operations?.revoke?.[source.from]?.allowed===false)return false
    return source.kind==='user'&&target.kind==='group'&&target.group.uuid!==source.from&&membershipAllowed(target)&&(!(source.privileged||groupFor(source.from)?.is_system)||caps.value.systemMemberships)
  }
  async function paste(target,payload){
    const source=payload?.source??clipboard.value;if(!source)return
    const to=target.kind==='group'?target.group.uuid:target.kind==='root'?null:undefined
    if(to===undefined)return
    const placement=payload?.placement??'inside'
    if(source.kind==='group'){
      const g=groupFor(source.uuid);if(!g||g.is_system||!caps.value.structure)return
      let parent=placement==='inside'?to:target.group.parent_uuid,before=null
      if(placement==='before')before=target.group.uuid
      if(placement==='after'){const siblings=groups.value.filter(g=>g.parent_uuid===parent).sort((a,b)=>a.position-b.position);before=siblings[siblings.findIndex(g=>g.uuid===to)+1]?.uuid??null}
      const seen=new Set();let check=parent
      while(check){if(check===g.uuid||seen.has(check)){error.value='Un gruppo non può contenere sé stesso o un proprio antenato.';return}seen.add(check);check=groupFor(check)?.parent_uuid}
      if(target.group?.is_system){error.value='I gruppi protetti non possono contenere sottogruppi.';return}
      const copy=source.mode==='copy'
      if(await mutate('/'+g.uuid+(copy?'/duplicate':'/move'),'post',{parent_uuid:parent,before_uuid:before}))if(!copy)clipboard.value=null
    }else if(source.kind==='user'){
      if(!to||!membershipAllowed(target)||source.from===to)return
      if((groupFor(source.from)?.is_system||target.group.is_system||source.privileged)&&!caps.value.systemMemberships)return
      if((groupFor(source.from)?.is_system||target.group.is_system||source.privileged)&&!await confirm('Modifica appartenenza protetta','Questa operazione cambia prerogative amministrative reali. Confermi?'))return
      const copy=payload?.event?.ctrlKey||source.mode==='copy'
      if(await mutate('/explorer/transfer','post',{user_id:source.userId,from:source.from,to,copy:!!copy}))if(!copy)clipboard.value=null
    }
  }
  async function exportStructure(){await read(async()=>{const result=await request('/export'),url=URL.createObjectURL(new Blob([JSON.stringify(result,null,2)],{type:'application/json'}));const a=document.createElement('a');a.href=url;a.download='myvue-groups.json';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000)})}
  const editable=n=>n.kind==='group'?!n.group.is_system&&caps.value.structure:n.kind==='user'&&caps.value.manageUsers&&detail.value?.id===String(n.user.id)&&detail.value.canManage&&(!n.user.privileged||caps.value.systemMemberships)
  const safeMembership=n=>n.kind==='group'||memberOperation(n,true)
  const operation=n=>detail.value?.id===String(n.user?.id)?detail.value.operations:null
  const memberOperation=(n,copy=false)=>n.kind==='user'&&detail.value?.id===String(n.user.id)&&n.user.enabled&&detail.value.operations?.memberships?.allowed===true&&(copy||!n.from||detail.value.operations?.revoke?.[n.from]?.allowed===true)
  // Metadati della medesima fonte operativa: nessuna descrizione di shortcut nella vista.
  const quickHelp={
    'new-group':{priority:500},'new-user':{priority:350},associate:{priority:650,when:n=>n.kind!=='user'||detail.value?.id===String(n.user.id)&&(!detail.value.protected||caps.value.systemMemberships)},
    rename:{priority:850,group:'edit-properties'},edit:{priority:850,group:'edit-properties'},
    copy:{priority:800,when:n=>safeMembership(n)&&(n.kind==='group'||!!n.from)},
    cut:{priority:790,when:n=>safeMembership(n)&&(n.kind==='group'||!!n.from)},
    paste:{priority:810,when:()=>!(clipboard.value?.kind==='user'&&clipboard.value?.mode==='cut'&&(clipboard.value.privileged||clipboard.value.protected))},delete:{priority:35,when:n=>!n.user?.privileged&&!detail.value?.protected},
    refresh:{priority:30},import:{priority:20},
  }
  const standard=(id,label,icon,group,run,options={})=>({id,label,icon,group,run,help:quickHelp[id]??false,tone:['new-group','new-user','associate'].includes(id)?'success':['edit','rename','import','export','help'].includes(id)?'info':id==='delete'?'danger':null,toolbar:true,enabled:()=>canWrite.value,reason:()=>stale.value?'Aggiorna la vista prima di modificare.':'Operazione non disponibile per questa selezione o per le tue autorizzazioni.',...options})
  const definitions=[
    standard('new-group',n=>n.kind==='group'?'Nuovo sottogruppo':'Nuovo gruppo','fa-folder-plus','create',n=>groupDialog(n,true),{visible:n=>['root','group'].includes(n.kind),enabled:n=>canWrite.value&&caps.value.structure&&!n.group?.is_system}),
    standard('new-user','Nuovo utente','fa-user-plus','create',n=>userDialog(n,true),{visible:n=>['root','group','unassigned'].includes(n.kind),enabled:n=>canWrite.value&&caps.value.createUsers&&(!n.group?.is_system||caps.value.systemMemberships)}),
    standard('associate',n=>n.kind==='user'?'Associa ad altro gruppo':'Associa utenti esistenti','fa-link','create',associate,{visible:n=>['group','user'].includes(n.kind),enabled:n=>canWrite.value&&!!caps.value.memberships&&membershipAllowed(n)&&(n.kind!=='user'||memberOperation(n,true)),reason:n=>n.kind==='user'&&!n.user.enabled?'L’account è disabilitato: verifica prima se debba essere riabilitato.':'Associazione non disponibile per questa selezione o per le tue autorizzazioni.'}),
    standard('edit',n=>n.kind==='user'?'Modifica utente':'Modifica proprietà','fa-pen-to-square','edit',n=>n.kind==='group'?groupDialog(n):userDialog(n),{visible:n=>['group','user'].includes(n.kind),enabled:n=>canWrite.value&&editable(n)}),
    standard('rename','Rinomina','fa-i-cursor','edit',n=>n.kind==='group'?groupDialog(n):userDialog(n),{shortcut:'F2',visible:n=>['group','user'].includes(n.kind),enabled:n=>canWrite.value&&editable(n)}),
    standard('duplicate','Duplica struttura','fa-clone','edit',n=>mutate('/'+n.group.uuid+'/duplicate','post',{parent_uuid:n.group.parent_uuid}),{toolbar:false,visible:n=>n.kind==='group',enabled:n=>canWrite.value&&editable(n)}),
    standard('memberships','Visualizza appartenenze','fa-list','edit',select,{toolbar:false,visible:n=>n.kind==='user',enabled:()=>!busy.value}),
    standard('unlink','Rimuovi da questo gruppo','fa-link-slash','edit',async n=>{if(await confirm('Rimuovi appartenenza','L’account e le altre appartenenze saranno conservati. '+(groupFor(n.from)?.is_system?'Questa operazione cambia i privilegi.':'')))await mutate('/explorer/transfer','post',{user_id:String(n.user.id),from:n.from,to:null,copy:false})},{toolbar:false,visible:n=>n.kind==='user'&&!!n.from,enabled:n=>canWrite.value&&memberOperation(n),reason:n=>[operation(n)?.revoke?.[n.from]?.message,operation(n)?.revoke?.[n.from]?.resolution].filter(Boolean).join(' ')||'Rimozione non consentita per questa appartenenza.'}),
    standard('status',n=>detail.value?.id===String(n.user?.id)?detail.value.enabled?'Disattiva account':'Attiva account':'Cambia stato dell’account','fa-power-off','edit',async n=>{await select(n);const d=detail.value;if(d?.canManage&&await confirm(d.enabled?'Disattiva account':'Attiva account','Le sessioni e le prerogative saranno rivalutate. Le protezioni degli account restano attive.'))await mutate('/explorer/users/'+encodeURIComponent(n.user.id)+'/status','post',{enabled:!d.enabled})},{toolbar:false,visible:n=>n.kind==='user',enabled:n=>canWrite.value&&caps.value.statusUsers&&editable(n)&&operation(n)?.status?.allowed===true,reason:n=>[operation(n)?.status?.message,operation(n)?.status?.resolution].filter(Boolean).join(' ')||'Seleziona l’utente e attendi la verifica delle operazioni disponibili.'}),
    standard('delete',n=>n.kind==='user'?'Elimina account':'Elimina gruppo','fa-trash','edit',remove,{shortcut:'Delete',visible:n=>['group','user'].includes(n.kind),enabled:n=>canWrite.value&&editable(n)&&(n.kind==='user'?caps.value.deleteUsers&&operation(n)?.delete?.allowed===true:caps.value.deleteGroups&&!n.group.users_count&&!n.group.children_count),reason:n=>n.kind==='user'?[operation(n)?.delete?.message,operation(n)?.delete?.resolution].filter(Boolean).join(' ')||'L’eliminazione richiede il consenso e il controllo riferimenti dell’applicazione.':n.group?.is_system?'I gruppi di sistema sono protetti.':!caps.value.deleteGroups?'L’applicazione deve fornire il controllo dei riferimenti prima dell’eliminazione.':'Il gruppo deve essere vuoto; sono necessari i permessi di gestione.'}),
    ...['cut','copy'].map(id=>standard(id,n=>n.kind==='user'?(id==='cut'?'Taglia appartenenza':'Copia appartenenza'):(id==='cut'?'Taglia gruppo':'Copia struttura'),id==='cut'?'fa-scissors':'fa-copy','clipboard',n=>{clipboard.value={...n.dragData,protected:n.kind==='user'&&(detail.value?.id!==String(n.user.id)||detail.value.protected===true),mode:id==='copy'?'copy':'cut'};notice.value=id==='cut'?'Elemento pronto per lo spostamento.':'Elemento pronto per la copia.'},{shortcut:id==='cut'?'Ctrl+X':'Ctrl+C',visible:n=>['group','user'].includes(n.kind),enabled:n=>canWrite.value&&(n.kind==='group'?editable(n):!!n.draggable&&memberOperation(n,id==='copy')),reason:n=>id==='cut'&&n.kind==='user'?[operation(n)?.revoke?.[n.from]?.message,operation(n)?.revoke?.[n.from]?.resolution].filter(Boolean).join(' ')||'Spostamento non disponibile per questa appartenenza.':'Copia non disponibile per questa selezione o per le tue autorizzazioni.'})),
    standard('paste','Incolla','fa-paste','clipboard',paste,{shortcut:'Ctrl+V',visible:n=>['root','group'].includes(n.kind),enabled:canPaste}),
    standard('expand','Espandi tutto','fa-angles-down','view',async()=>{expanded.value=new Set(['root','unassigned',...groups.value.map(g=>g.uuid)]);await read(async()=>{for(const g of groups.value)if(g.users_count&&!branches[g.uuid])await loadBranch(g.uuid);if(!branches.unassigned)await loadBranch('unassigned')})},{enabled:()=>!busy.value}),
    standard('collapse','Comprimi tutto','fa-angles-up','view',()=>{expanded.value=new Set();selected.value='root';detail.value=null},{enabled:()=>!busy.value}),
    standard('refresh','Aggiorna','fa-rotate','view',()=>read(),{shortcut:'F5',enabled:()=>!busy.value}),
    standard('import','Importa struttura','fa-file-import','portability',()=>open('import','Importa struttura',{document:'',acknowledgeEnumChange:false}),{enabled:()=>canWrite.value&&caps.value.portability}),
    standard('export','Esporta struttura','fa-file-export','portability',exportStructure,{enabled:()=>!busy.value&&caps.value.portability}),
    standard('enums','Verifica sincronizzazione Enum','fa-code','portability',()=>read(async()=>{const result=await request('/enums');notice.value=result.synchronized?'Enum sincronizzati.':'Enum da generare o integrare dalla console: myvue:groups-enums --dry-run. Nessun sorgente è stato modificato.'}),{toolbar:false,visible:()=>!!caps.value.portability,enabled:()=>!busy.value}),
    standard('help','Guida','fa-circle-question','help',()=>open('help','Gruppi e utenti'),{enabled:()=>!busy.value}),
  ]
  const actions=createActionCatalog(definitions,()=>current.value,{busyScope,interactions:[
    {id:'double-click',requiresAction:'edit',command:'Doppio clic',input:'pointer',priority:850},
    {id:'move',requiresAction:'cut',command:'Trascina',description:n=>n.kind==='group'?'Sposta dentro un gruppo, tra fratelli o alla radice':'Sposta solo questa appartenenza',when:n=>n.kind==='group'||memberOperation(n),input:'pointer',priority:900},
    {id:'copy-membership',requiresAction:'copy',command:'Ctrl+trascina',description:'Aggiungi un’appartenenza mantenendo quella attuale',when:n=>n.kind==='user'&&!!n.from&&memberOperation(n,true),input:'pointer',priority:950},
    {id:'context-menu',command:'Tasto destro',description:'Mostra tutte le operazioni disponibili',group:'context-menu',input:'pointer',priority:1000},
    {id:'touch-menu',command:'Tre puntini',description:'Mostra tutte le operazioni disponibili',group:'context-menu',input:'touch',priority:1000},
  ]})
  function execute(id,node=current.value,payload){menu.open=false;executingAction=id;const result=actions.execute(id,node,payload);executingAction=null;return result.catch(e=>{if(alive)error.value=explain(e)})}
  function activate(node){if(node.kind==='more')return read(()=>loadBranch(node.branch,true));if(node.kind==='group'||node.kind==='user')return execute('edit',node);return toggle(node)}
  function drop(payload){const source=payload.source??dragSource;if(!source)return;dragSource={...source,mode:payload.event.ctrlKey?'copy':'cut'};return execute('paste',payload.target,{...payload,source:dragSource}).finally(()=>{dragSource=null;dragHint.value=''})}
  function dragover(payload){
    const source=payload.source??dragSource,target=payload.target
    dragSource=source?{...source,mode:payload.event.ctrlKey?'copy':'cut'}:null
    const invalid=!source||!canPaste(target)
    if(invalid){dragHint.value='Spostamento non disponibile in questa posizione.';if(payload.event.dataTransfer)payload.event.dataTransfer.dropEffect='none';return}
    dragHint.value=source.kind==='user'?(payload.event.ctrlKey?'Aggiungi un’appartenenza (Ctrl)':'Sposta solo questa appartenenza'):(payload.placement==='inside'?'Sposta nel gruppo':'Riordina i gruppi')
    if(payload.event.dataTransfer)payload.event.dataTransfer.dropEffect=payload.event.ctrlKey&&source.kind==='user'?'copy':'move'
  }

  function keydown(event){if(modal.value||menu.open)return;if(event.key==='Escape'){clipboard.value=null;dragHint.value='';return}actions.keydown(event)}
  function searchWhenReady(){if(!alive)return;if(busy.value){timer=setTimeout(searchWhenReady,100);return}if(search.value.trim()){expanded.value.add('results');void read(()=>loadBranch('results'))}else delete branches.results}
  watch(search,()=>{clearTimeout(timer);timer=setTimeout(searchWhenReady,350)})
  onMounted(()=>read(refresh,'silent'))
  onBeforeUnmount(()=>{alive=false;clearTimeout(timer);selectionVersion++;for(const c of controllers)c.abort();activeOperation?.finish('uncertain');clipboard.value=null;dragSource=null;closeModal()})
  return {busyScope,model,groups,caps,nodes,current,chosen,detail,selected,expanded,busy,stale,error,notice,search,dragHint,modal,menu,form,association,picked,associationSearch,importPreview,actions,execute,select,toggle,context,activate,drop,dragover,keydown,save,read,findUsers,closeModal,answer,dragstart:source=>{dragSource=source},dragend:()=>{dragHint.value='';dragSource=null}}
}
