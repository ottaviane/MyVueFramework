<!-- File: resources/js/Users/MyUsers.vue — 0.4.0 — 2026-12-07.
Elenco/descrizione contestuali, azioni condivise e form MyModal su richiesta.
Props endpoints {baseUrl}, httpClient; eventi changed/error minimali, API HOST preservate.
Password soltanto in RAM e ripulita; MyBusy coordina HTTP e refresh, MySplit persiste le misure.
API: ADMINISTRATION_API.md. -->
<script setup>
import { computed, getCurrentInstance, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import axios from 'axios'
import MyButton from '../UI/MyButton.vue'
import MyBadge from '../UI/MyBadge.vue'
import MySplit from '../UI/MySplit.vue'
import MyToolbar from '../UI/MyToolbar.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import MyContextMenu from '../UI/MyContextMenu.vue'
import MyModal from '../Modal/MyModal.vue'
import Modal from '../Modal/MyModal.js'
import { createActionCatalog } from '../UI/actionCatalog.js'
import { useMyBusy } from '../Busy/useMyBusy.js'
import MyBusy from '../Busy/MyBusy.js'
import { useMyAuth } from '../Auth/useMyAuth.js'
const props = defineProps({ endpoints: { type: Object, required: true }, httpClient: { type: [Object, Function], default: null } })
const emit = defineEmits(['changed', 'error'])
const scope='admin.users.'+getCurrentInstance().uid, operations=useMyBusy(scope), auth=useMyAuth()
const data=ref(null), pending=ref(false), error=ref(''), message=ref(''), search=ref(''), page=ref(1), sort=ref(''), direction=ref('asc'), enabled=ref('')
const editing=ref(false), selected=ref(null), editTarget=ref(null), password=ref(''), confirmation=ref(''), fields=reactive({}), menu=ref(null)
const capabilities=computed(()=>data.value?.capabilities??{})
const current=computed(()=>data.value?.data?.find(u=>String(u.id)===String(selected.value))??null)
const fieldLabel=key=>({name:'Nome visualizzato',email:'Email',username:'Username'}[key]??key)
const blocked=computed(()=>pending.value?'Attendi la conclusione dell’operazione.':!current.value?'Seleziona un utente.':!current.value.canManage?'La gestione di questa identità è riservata dalle protezioni del server.':'')
function clearSecrets(){password.value='';confirmation.value=''}
onBeforeUnmount(clearSecrets)
function url(suffix=''){
 const base=props.endpoints.baseUrl
 if(!base)throw new Error('Endpoint mancante')
 const parsed=new URL(base.replace(/\/$/,'')+suffix,window.location.href)
 if(parsed.origin!==window.location.origin||parsed.username||parsed.password)throw new Error('Endpoint non valido')
 return parsed.href
}
async function request(method,suffix='',body){return (props.httpClient??axios).request({url:url(suffix),method,data:body,timeout:20000,myBusy:{operationId:operations.operations.value[0]?.id},headers:{Accept:'application/json'}})}
async function load(){
 const params=new URLSearchParams({search:search.value,page:String(page.value),sort:sort.value,direction:direction.value})
 if(enabled.value!=='')params.set('enabled',enabled.value)
 data.value=(await request('get','?'+params)).data
 if(current.value===null)selected.value=null
}
async function run(work,mode='normal',write=false){
 if(pending.value)return
 pending.value=true;error.value='';message.value=''
 const handle=operations.begin({action:'operation',mode,message:write?'Aggiornamento utente…':'Lettura utenti…'})
 if(!handle){pending.value=false;return}
 try{await work();handle.finish()}
 catch(failure){
  handle.finish(MyBusy.classify(failure,write))
  const status=failure?.response?.status,body=failure?.response?.data
  error.value=body?.errorFormat==='myvue.application'?[body.message,body.resolution].filter(v=>typeof v==='string').join(' '):status===409?'Dati cambiati o identità già presente. Rileggi prima di riprovare.':status===403?'Operazione non autorizzata per questa identità.':status===419?'Pagina scaduta: ricarica prima di riprovare.':write&&(!status||status>=500)?'Esito non verificabile. Rileggi gli utenti prima di ripetere la modifica.':'Elenco non disponibile. Controlla la connessione e la configurazione utenti HOST.'
  emit('error',{httpStatus:status??null})
 }finally{pending.value=false;clearSecrets()}
}
function edit(user=null){
 editTarget.value=user;Object.keys(fields).forEach(key=>delete fields[key])
 for(const key of capabilities.value.edit??[])fields[key]=user?.fields?.[key]??''
 clearSecrets();editing.value=true
}
function closeEditor(){if(pending.value)return;editing.value=false;clearSecrets()}
async function refreshAfterWrite(text){
 message.value=text
 try{await load()}catch{message.value+=' La vista non è aggiornata: usa Rileggi senza ripetere la modifica.'}
}
async function save(){await run(async()=>{
 const user=editTarget.value
 await request(user?'patch':'post',user?'/'+encodeURIComponent(user.id):'',{fields:{...fields},...(user?{}:{password:password.value,password_confirmation:confirmation.value}),revision:data.value.revision})
 editing.value=false;emit('changed',{operation:user?'update':'create'});await refreshAfterWrite('Dati salvati.')
},'normal',true)}
async function action(operation){
 const user=current.value;if(!user||blocked.value)return
 const title=operation==='status'?(user.enabled?'Disattiva account':'Attiva account'):operation==='reset'?'Invia recupero password':'Invia verifica email'
 if(!await Modal.confirm({title:title+' · '+user.label,message:'La richiesta modifica l’account reale o invia un’email. Le protezioni degli account privilegiati rimangono attive.'}))return
 await run(async()=>{await request('post','/'+encodeURIComponent(user.id)+(operation==='status'?'/status':'/notification'),{revision:data.value.revision,...(operation==='status'?{enabled:!user.enabled}:{operation})});emit('changed',{operation});await refreshAfterWrite('Operazione confermata dal server.')},'normal',true)
}
const actions=createActionCatalog([
 {id:'refresh',label:'Rileggi utenti',icon:'fa-rotate',toolbar:true,shortcut:'Ctrl+R',enabled:()=>!pending.value,reason:()=>blocked.value,run:()=>run(load),help:{description:'Rileggi lo stato effettivo senza ripetere una modifica'}},
 {id:'create',label:'Nuovo utente LOCAL',icon:'fa-user-plus',tone:'success',toolbar:true,shortcut:'Insert',visible:()=>!!capabilities.value.create,enabled:()=>!pending.value,reason:()=>blocked.value,run:()=>edit(),help:{description:'Crea un’identità senza assegnare gruppi automaticamente'}},
 {id:'edit',label:'Modifica dati',icon:'fa-pen',toolbar:true,shortcut:'F2',enabled:()=>!blocked.value,reason:()=>blocked.value,run:()=>edit(current.value),help:{description:'Modifica soltanto i campi consentiti dall’applicativo'}},
 {id:'status',label:()=>current.value?.enabled?'Disattiva account…':'Attiva account…',icon:'fa-power-off',toolbar:true,visible:()=>!!capabilities.value.status,enabled:()=>!blocked.value&&String(current.value?.id)!==String(auth.userId.value),reason:()=>String(current.value?.id)===String(auth.userId.value)?'Non puoi cambiare lo stato del tuo account.':blocked.value,run:()=>action('status')},
 {id:'reset',label:'Recupero password…',icon:'fa-key',visible:()=>!!capabilities.value.passwordReset&&current.value?.mode==='LOCAL',enabled:()=>!blocked.value,reason:()=>blocked.value,run:()=>action('reset'),help:{description:'Invia un collegamento personale; nessuna password viene mostrata'}},
 {id:'verification',label:'Verifica email…',icon:'fa-envelope-circle-check',visible:()=>!!capabilities.value.verifyEmail&&current.value?.mode==='LOCAL'&&current.value?.emailVerified===false,enabled:()=>!blocked.value,reason:()=>blocked.value,run:()=>action('verification')},
],()=>current.value)
const toolbar=computed(()=>actions.list(undefined,true))
function context(event,user){selected.value=user.id;menu.value={x:event.clientX,y:event.clientY}}
onMounted(()=>run(load,'silent'))
const activeCommand=ref('refresh')
</script>
<template>
 <section class="my-users space-y-3 text-my-text" aria-label="Gestione utenti" @keydown="actions.keydown">
  <header><h2 class="text-xl font-semibold">Utenti</h2><p class="text-sm text-my-muted">Identità Laravel dell’applicativo. Seleziona un utente per consultarne stato e operazioni consentite.</p></header>
  <MyToolbar class="!gap-2 !rounded-lg !px-2 !py-1.5"><template #left><MyButton v-for="a in toolbar" :key="a.id" size="sm" variant="ghost" :disabled="!a.enabled" :loading="pending && activeCommand===a.id" :title="a.enabled?a.label:a.reason" :aria-label="a.label" @click="activeCommand=a.id;actions.execute(a.id)"><i class="fa-solid my-action-icon" :class="a.icon" :data-tone="a.tone" :data-disabled="!a.enabled" aria-hidden="true" /></MyButton></template><template #center><form class="flex min-w-0 flex-wrap items-center gap-2" @submit.prevent="page=1;run(load)"><input v-model="search" type="search" maxlength="100" placeholder="Cerca nome, username o email…" aria-label="Cerca utenti" class="min-w-0 flex-1 rounded border p-2 text-sm" /><MyButton type="submit" size="sm" :disabled="pending">Cerca</MyButton><details><summary class="cursor-pointer text-xs">Filtri e ordine</summary><div class="flex flex-wrap gap-2 p-2"><label>Ordina per<select v-model="sort"><option value="">Identificativo</option><option v-for="key in capabilities.edit" :key="key" :value="key">{{ fieldLabel(key) }}</option></select></label><label>Ordine<select v-model="direction"><option value="asc">Crescente</option><option value="desc">Decrescente</option></select></label><label v-if="capabilities.status">Stato<select v-model="enabled"><option value="">Tutti</option><option value="1">Attivi</option><option value="0">Disattivati</option></select></label></div></details></form></template></MyToolbar>
  <p v-if="error" role="alert" class="rounded bg-my-danger-surface p-3 text-sm text-my-on-danger-surface">{{ error }}</p><p v-if="message" role="status" class="rounded bg-my-success-surface p-3 text-sm text-my-on-success-surface">{{ message }}</p>
  <MySplit persistence-key="administration.users.workspace" resizable first-size="55%" :min-first-size="220" :min-second-size="240" :gap="12" class="h-[max(28rem,60dvh)]">
   <template #first><div class="h-full overflow-auto"><table class="w-full text-left text-sm"><thead><tr><th class="p-2">Utente</th><th class="p-2">Stato</th></tr></thead><tbody><tr v-for="user in data?.data??[]" :key="user.id" class="my-selectable border-t border-my-border" :data-selected="String(selected)===String(user.id)" @contextmenu.prevent="context($event,user)"><td class="p-2"><button type="button" class="flex w-full flex-col items-start text-left focus-visible:outline focus-visible:outline-my-focus" :aria-pressed="String(selected)===String(user.id)" @click="selected=user.id" @dblclick="user.canManage && !pending && edit(user)"><strong>{{ user.label }}</strong><span class="block text-xs">{{ user.fields?.username || user.fields?.email }}</span></button></td><td class="p-2"><MyBadge :color="user.enabled?'success':'secondary'" size="sm">{{ user.enabled?'Attivo':'Disattivato' }}</MyBadge></td></tr></tbody></table><p v-if="data && !data.data.length" class="p-4 text-sm">Nessun utente corrisponde alla ricerca.</p></div></template>
   <template #second><div class="flex h-full min-h-0 flex-col"><article class="min-h-0 flex-1 overflow-auto p-3"><template v-if="current"><div class="mb-4 flex items-center gap-2"><i class="fa-solid fa-user my-semantic-icon" aria-hidden="true" /><h3 class="font-semibold">{{ current.label }}</h3><MyBadge v-if="current.bootstrap" size="sm">Account iniziale</MyBadge></div><dl class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-3 text-sm"><template v-for="(value,key) in current.fields" :key="key"><dt class="text-my-muted">{{ fieldLabel(key) }}</dt><dd class="break-words">{{ value || 'Non indicato' }}</dd></template><dt>Autenticazione</dt><dd>{{ current.mode }}</dd><dt>Email verificata</dt><dd>{{ current.emailVerified===null?'Non disponibile':current.emailVerified?'Sì':'No' }}</dd><dt>Secondo fattore</dt><dd>{{ current.twoFactorEnabled===null?'Non disponibile':current.twoFactorEnabled?'Attivo':'Non attivo' }}</dd><dt>Appartenenze esplicite</dt><dd>{{ current.groups?.length??0 }} · Gestione nella sezione Gruppi</dd></dl><div class="mt-4 flex flex-wrap gap-2"><MyButton v-for="a in actions.list().filter(a=>!a.toolbar)" :key="a.id" size="sm" :disabled="!a.enabled" :title="a.reason||a.label" @click="activeCommand=a.id;actions.execute(a.id)"><i class="fa-solid" :class="a.icon" aria-hidden="true" /> {{ a.label }}</MyButton></div><details class="mt-4 text-xs"><summary>Riferimenti tecnici</summary><p>ID: {{ current.id }}</p><ul><li v-for="group in current.groups" :key="group">{{ group }}</li></ul></details></template><p v-else class="text-sm text-my-muted">Seleziona un utente dall’elenco. Il menu contestuale offre le operazioni pertinenti.</p></article><MyQuickHelp instance-id="administration.users" :actions="actions" :context="current" /></div></template>
  </MySplit>
  <nav class="flex items-center justify-between text-sm" aria-label="Pagine utenti"><MyButton size="sm" :disabled="pending||page<=1" @click="page--;run(load)">Precedente</MyButton><span>Pagina {{ page }}</span><MyButton size="sm" :disabled="pending||!data?.hasMore" @click="page++;run(load)">Successiva</MyButton></nav>
  <MyContextMenu :open="!!menu" :position="menu??{x:0,y:0}" :actions="actions.list()" :label="current?.label??'Utenti'" @close="menu=null" @action="actions.execute($event)" />
  <MyModal v-if="editing" :title="editTarget?'Modifica · '+editTarget.label:'Nuovo utente LOCAL'" :persistent="pending" :show-confirm="false" :show-cancel="false" @close="closeEditor" @cancel="closeEditor"><template #body><form class="grid max-h-[65dvh] gap-3 overflow-auto" @submit.prevent="save"><label v-for="(_,key) in fields" :key="key" class="text-sm">{{ fieldLabel(key) }}<input v-model="fields[key]" :type="key==='email'?'email':'text'" required maxlength="255" :disabled="pending" class="block w-full rounded border p-2" /></label><template v-if="!editTarget"><label>Password iniziale<input v-model="password" type="password" autocomplete="new-password" minlength="12" required :disabled="pending" class="block w-full rounded border p-2" /></label><label>Ripeti password<input v-model="confirmation" type="password" autocomplete="new-password" required :disabled="pending" class="block w-full rounded border p-2" /></label><p class="text-xs text-my-muted">Nessuna appartenenza automatica. In modalità LDAP gli account LOCAL devono avere prerogative amministrative esplicite. Usa una password robusta e abilita 2FA.</p></template><div class="flex gap-2"><MyButton type="submit" :loading="pending" :disabled="pending">Salva</MyButton><MyButton :disabled="pending" @click="closeEditor">Annulla</MyButton></div></form></template></MyModal>
 </section>
</template>
<style scoped>
input,select {background:var(--my-input-background);color:var(--my-input-text);border-color:var(--my-input-border);}
label select {display:block;padding:.4rem;border:1px solid var(--my-input-border);border-radius:.3rem;}
</style>
