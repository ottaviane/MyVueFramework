<!-- File: resources/js/Pdf/MyPdfConfigurator.vue — 0.1.1 — 2026-12-08.
PDF First: composizione riutilizzabile, callback HOST e profili dal catalogo unico.
Nessun renderer/DB/Policy/store paralleli. API PDF_API.md; preview e download stesso artefatto. -->
<script setup>
import { computed, ref, watch, onBeforeUnmount } from 'vue'
import defaults from '../../pdf/profiles.json'
import MySplit from '../UI/MySplit.vue'
import MyToolbar from '../UI/MyToolbar.vue'
import MyButton from '../UI/MyButton.vue'
import MyInput from '../UI/MyInput.vue'
import MySmartSelect from '../Input/MySmartSelect.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import { createActionCatalog } from '../UI/actionCatalog.js'
import MyModal from '../Modal/MyModal.vue'
import MyPdfViewer from './MyPdfViewer.vue'
import { MyDocumentViewer } from '../DocumentViewer/MyDocumentViewer.js'
import MyBusy from '../Busy/MyBusy.js'
import { MyDataApp } from '../Data/MyDataApp.js'
const props=defineProps({catalog:{type:Object,default:()=>defaults},profiles:{type:Array,default:()=>[]},initialProfile:{type:String,default:null},initialOverrides:{type:Object,default:()=>({})},generatePreview:{type:Function,required:true},downloadArtifact:{type:Function,required:true},profileAdapter:{type:Object,default:null},saveAsDefault:{type:Function,default:null},logos:{type:Array,default:()=>[]},preferencesKey:{type:String,default:'pdf.configurator'},title:{type:String,default:'Configura il PDF'}})
const helpActions=createActionCatalog([{id:'preview',label:'Genera anteprima',help:{description:'Genera anteprima produce il PDF reale. Scarica riutilizza lo stesso documento.'}},{id:'profiles',label:'Profili',help:{description:'Gli originali sono immutabili: Salva con nome crea una copia personale.'}}],()=>({}))
const emit=defineEmits(['generated','error','profile-saved','change'])
const copy=v=>JSON.parse(JSON.stringify(v)), scope='pdf:'+Math.random().toString(36).slice(2)
const localProfiles=ref(copy(props.profiles.length?props.profiles:Object.values(props.catalog.profiles)))
let preference=null
if(MyDataApp.getContext().initialized){MyDataApp.init({items:{[props.preferencesKey]:{default:{},scope:'user',lifetime:'permanent',storage:'local'}}});preference=MyDataApp.use(props.preferencesKey)}
const selected=ref(props.initialProfile??preference?.value?.profile??'technical'), values=ref({}), artifact=ref(null), artifactInput=ref(''), busy=ref(false), message=ref(''), error=ref(''), dialog=ref(null), name=ref(''), importText=ref(''), grants=ref([]), recipients=ref([]), recipient=ref(null), permission=ref('use'), activeMobile=ref('settings'), now=ref(Date.now())
if(!localProfiles.value.some(p=>p.id===selected.value))selected.value='technical'
const clock=setInterval(()=>now.value=Date.now(),30000), controller=new AbortController()
const current=computed(()=>localProfiles.value.find(p=>p.id===selected.value)??Object.values(props.catalog.profiles)[0])
const canonical=v=>JSON.stringify(v,Object.keys(v??{}).sort())
const signature=computed(()=>selected.value+'|'+canonical(values.value))
const stale=computed(()=>!artifact.value||artifactInput.value!==signature.value||Number(artifact.value.expiresAt??Infinity)<=now.value)
const schema=computed(()=>props.catalog.fields), common=['paper','orientation','margin_top','margin_right','margin_bottom','margin_left','title','font_size']
const groups=[{title:'Tipografia',keys:['font','line_height','heading_scale']},{title:'Copertina e metadati',keys:['cover','logo','subtitle','author','date','version']},{title:'Indice e numerazione',keys:['toc','toc_depth','chapter_numbers','page_numbers','cover_number']},{title:'Intestazioni, interruzioni e filigrana',keys:['header','footer','chapter_break','watermark']}]
const items=computed(()=>localProfiles.value.map(p=>({id:p.id,label:p.label})))
const origin=key=>values.value[key]===current.value?.values?.[key]?'Profilo selezionato':'Personalizzazione per questa esportazione'
const options=key=>key==='logo'?[{id:'',label:'Nessun logo'},...props.logos]:(schema.value[key]?.values??[]).map(id=>({id,label:schema.value[key].labels?.[id]??id}))
function choose(){values.value={...copy(current.value?.values??{}),...copy(props.initialOverrides)};if(preference)preference.value={...preference.value,profile:selected.value};emit('change',copy(values.value))}
watch(selected,choose,{immediate:true})
watch(()=>props.profiles,v=>{localProfiles.value=copy(v.length?v:Object.values(props.catalog.profiles))})
watch(values,()=>emit('change',copy(values.value)),{deep:true})
function set(key,v){const f=schema.value[key];values.value[key]=f.type==='number'?(v===''?'':Number(v)):v}
function valid(){for(const [k,f] of Object.entries(schema.value)){const v=values.value[k];if(f.type==='number'&&(!Number.isFinite(Number(v))||v===''||v<f.min||v>f.max||f.integer&&!Number.isInteger(Number(v))))return 'Controlla «'+f.label+'»: valore ammesso '+f.min+'–'+f.max+'.';if(f.type==='string'&&String(v??'').length>f.max)return 'Il campo «'+f.label+'» è troppo lungo.'}return ''}
async function work(action,fn){if(busy.value)return;busy.value=true;error.value='';message.value='';try{return await MyBusy.run(fn,{scope,action,write:true,message:'Produzione documentale in corso…'})}catch(e){if(e.name!=='AbortError'&&e.code!=='ERR_CANCELED'){error.value=e.response?.data?.message??e.message??'Operazione non completata. Verifica lo stato prima di ripeterla.';emit('error',e)}}finally{busy.value=false}}
async function preview(){const problem=valid();if(problem){error.value=problem;return}const input=signature.value;await work('pdf-preview',async()=>{const result=await props.generatePreview({profile:selected.value,revision:current.value.revision,overrides:copy(values.value)},{signal:controller.signal});if(!result?.url)throw new Error('Il server non ha restituito un PDF disponibile.');if(controller.signal.aborted)return;artifact.value=result;artifactInput.value=input;now.value=Date.now();activeMobile.value='preview';emit('generated',result);message.value='Anteprima generata. Il download utilizza lo stesso documento.'})}
async function download(annex=false){if(stale.value){error.value='Genera una nuova anteprima prima di scaricare.';return}await work('pdf-download',()=>props.downloadArtifact(artifact.value,{annex,signal:controller.signal}))}
function restore(){const base=current.value.base_profile_id??selected.value;values.value=copy(props.catalog.profiles[base]?.values??current.value.values);message.value='Originale ripristinato per questa esportazione. Nessun profilo salvato è stato modificato.'}
async function saveProfile(duplicate=false){if(!props.profileAdapter?.save)return;name.value=duplicate?'Copia di '+current.value.label:current.value.label;dialog.value=duplicate?'duplicate':'save'}
async function confirm(){await work('pdf-profile',async()=>{let p
 if(dialog.value==='import'){p=await props.profileAdapter.import(JSON.parse(importText.value))}
 else if(dialog.value==='share'){const r=await props.profileAdapter.grants(current.value,grants.value.map(({type,key,permission})=>({type,key,permission})));current.value.version=r.version;dialog.value=null;message.value='Condivisione aggiornata. Le revoche sono immediate.';return}
 else{const original=!!props.catalog.profiles[selected.value];p=await props.profileAdapter.save({name:name.value,description:current.value.description??'',base_profile_id:current.value.base_profile_id??selected.value,values:copy(values.value)},dialog.value==='duplicate'||original?null:current.value)}
 localProfiles.value=localProfiles.value.filter(v=>v.id!==p.id).concat(p);selected.value=p.id;values.value=copy(p.values);emit('profile-saved',p);dialog.value=null;message.value='Profilo salvato. Nessun documento è stato modificato.'})}
async function exportProfile(){if(!props.profileAdapter?.export)return;await work('pdf-profile-export',async()=>{const p=await props.profileAdapter.export(current.value);const url=URL.createObjectURL(new Blob([JSON.stringify(p,null,2)],{type:'application/json'}));const a=document.createElement('a');a.href=url;a.download='profilo-pdf.json';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000)})}
async function deleteProfile(){await work('pdf-profile-delete',async()=>{await props.profileAdapter.remove(current.value);localProfiles.value=localProfiles.value.filter(p=>p.id!==selected.value);selected.value='technical';dialog.value=null;message.value='Profilo eliminato. Gli originali del framework sono conservati.'})}
async function share(){await work('pdf-profile-share-load',async()=>{grants.value=await props.profileAdapter.readGrants(current.value);dialog.value='share'})}
let searchEpoch=0
async function searchRecipient(q){const epoch=++searchEpoch;try{const list=await props.profileAdapter.recipients(q);if(epoch===searchEpoch)recipients.value=list}catch{error.value='Ricerca dei destinatari non disponibile: verificare l’adapter HOST.'}}
onBeforeUnmount(()=>{controller.abort();clearInterval(clock);searchEpoch++})
</script>
<template>
 <section data-myvue-root class="flex h-full min-h-0 flex-col gap-3 bg-my-surface text-my-text" aria-label="Configuratore PDF">
  <MyToolbar><template #left><div><h2 class="font-semibold">{{ title }}</h2><p class="text-sm text-my-muted">Scegli l’impaginazione, genera il PDF e verifica il risultato prima di scaricarlo.</p></div></template><template #right><MyQuickHelp :instance-id="preferencesKey+'.help'" title="Produzione PDF" :actions="helpActions" /></template></MyToolbar>
  <p v-if="error" role="alert" class="rounded border border-my-danger bg-my-danger-surface p-3 text-my-on-danger-surface">{{ error }}</p><p v-if="message" role="status" class="text-sm">{{ message }}</p>
  <div class="flex gap-2 lg:hidden"><MyButton size="sm" @click="activeMobile='settings'">Impostazioni</MyButton><MyButton size="sm" @click="activeMobile='preview'">Anteprima</MyButton></div>
  <MySplit class="pdf-configurator-split min-h-0 flex-1" :data-mobile-panel="activeMobile" :resizable="true" left-width="400px" :min-first-size="280" :min-second-size="280" :persistence-key="preferencesKey+'.split'">
   <template #first><div class="space-y-3 pr-3" :class="activeMobile!=='settings'&&'hidden lg:block'">
    <label class="block text-sm font-medium">Profilo editoriale<MySmartSelect v-model="selected" :options="items" :clearable="false" :disabled="busy" /></label>
    <div v-for="keys in [common]" :key="keys.join()" class="grid grid-cols-2 gap-3"><div v-for="key in keys" :key="key" :class="key==='title'&&'col-span-2'">
     <label v-if="schema[key].type==='enum'" class="block text-sm">{{ schema[key].label }}<MySmartSelect :model-value="values[key]" :options="options(key)" :clearable="false" :disabled="busy" @update:model-value="set(key,$event)" /></label>
     <MyInput v-else :model-value="values[key]" :label="schema[key].label" :type="schema[key].type==='number'?'number':'text'" :min="schema[key].min" :max="schema[key].max" step="any" :disabled="busy" @update:model-value="set(key,$event)" />
     <small class="text-my-muted">{{ origin(key) }}</small>
    </div></div>
    <details v-for="group in groups" :key="group.title" class="rounded border border-my-border p-3"><summary class="cursor-pointer font-medium">{{ group.title }}</summary><div class="mt-3 space-y-3"><div v-for="key in group.keys" :key="key">
     <MyButton v-if="schema[key].type==='boolean'" variant="ghost" :disabled="busy" :aria-pressed="values[key]" @click="set(key,!values[key])">{{ schema[key].label }}: {{ values[key]?'Sì':'No' }}</MyButton>
     <label v-else-if="schema[key].type==='enum'||key==='logo'" class="block text-sm">{{ schema[key].label }}<MySmartSelect :model-value="values[key]" :options="options(key)" :clearable="false" :disabled="busy" @update:model-value="set(key,$event??'')" /></label>
     <MyInput v-else :model-value="values[key]" :label="schema[key].label" :type="schema[key].type==='number'?'number':'text'" :min="schema[key].min" :max="schema[key].max" step="any" :disabled="busy" @update:model-value="set(key,$event)" />
     <small class="block text-my-muted">{{ origin(key) }}</small>
    </div></div></details>
    <MyButton v-if="saveAsDefault" :disabled="busy" variant="ghost" @click="work('pdf-default',async()=>{await saveAsDefault({profile:selected,revision:current.revision,overrides:copy(values)});message='Impostazioni predefinite dell’opera aggiornate.'})">Usa per questa opera</MyButton><MyButton variant="ghost" :disabled="busy" @click="restore">Ripristina originale</MyButton>
    <details v-if="profileAdapter" class="rounded border border-my-border p-3"><summary>Profili personali e condivisi</summary><div class="mt-2 flex flex-wrap gap-2"><MyButton size="sm" :disabled="busy||current.abilities?.edit===false" @click="saveProfile()">Salva profilo</MyButton><MyButton size="sm" :disabled="busy" @click="saveProfile(true)">Salva con nome</MyButton><MyButton size="sm" :disabled="busy" @click="exportProfile">Esporta configurazione</MyButton><MyButton size="sm" :disabled="busy" @click="dialog='import'">Importa configurazione</MyButton><MyButton v-if="!catalog.profiles[selected]&&current.abilities?.share!==false" size="sm" :disabled="busy" @click="share">Condividi</MyButton><MyButton v-if="current.owner" size="sm" variant="danger" :disabled="busy" @click="dialog='delete'">Elimina profilo</MyButton></div></details>
   </div></template>
   <template #second><div class="min-h-full space-y-3 p-1" :class="activeMobile!=='preview'&&'hidden lg:block'"><p role="status" class="font-medium">{{ artifact?(stale?'Anteprima da rigenerare':'Anteprima aggiornata'):'Nessuna anteprima generata' }}</p><p v-if="artifact" class="text-sm text-my-muted">{{ artifact.pages }} pagine · {{ Math.ceil((artifact.bytes??0)/1024) }} KiB</p><MyPdfViewer v-if="artifact" :src="artifact.url" title="PDF generato" height="500px" /><p v-else class="p-6 text-my-muted">Le impostazioni sono pronte. Genera l’anteprima per visualizzare il PDF effettivo.</p><MyButton v-if="artifact" variant="ghost" @click="MyDocumentViewer.open({url:artifact.url,downloadUrl:artifact.downloadUrl,mime:'application/pdf',title:'Anteprima PDF',allowDownload:!stale})">Apri nel visualizzatore documenti</MyButton><slot name="preview-notes" :artifact="artifact" :stale="stale" /></div></template>
  </MySplit>
  <MyToolbar class="shrink-0"><template #left><MyButton :disabled="busy" @click="preview">{{ busy?'Operazione in corso…':'Genera anteprima' }}</MyButton></template><template #right><MyButton :disabled="busy||stale" @click="download()">Scarica PDF</MyButton><MyButton v-if="artifact?.annex" :disabled="busy||stale" variant="ghost" @click="download(true)">Scarica fascicolo allegati</MyButton></template></MyToolbar>
  <MyModal v-if="dialog" :title="{save:'Salva profilo',duplicate:'Crea profilo personale',import:'Importa configurazione',share:'Condivisione del profilo',delete:'Elimina profilo personale'}[dialog]" show-cancel @cancel="dialog=null" @close="dialog=null" @confirm="dialog==='delete'?deleteProfile():confirm()">
   <p v-if="dialog==='delete'">Eliminare questo profilo? Gli originali e i documenti sorgente rimangono invariati.</p>
   <MyInput v-else-if="['save','duplicate'].includes(dialog)" v-model="name" label="Nome riconoscibile del profilo" />
   <label v-else-if="dialog==='import'">Configurazione esportata<textarea v-model="importText" class="block min-h-48 w-full rounded border border-my-border bg-my-input-background p-3 text-my-input-text" /></label>
   <div v-else-if="dialog==='share'" class="space-y-3"><p>Il profilo non concede accesso ai documenti. Le revoche si applicano ai successivi utilizzi.</p><MySmartSelect v-model="recipient" :options="recipients" placeholder="Cerca destinatario o gruppo" @search="searchRecipient" /><MySmartSelect v-model="permission" :options="[{id:'use',label:'Utilizzare'},{id:'edit',label:'Modificare'},{id:'share',label:'Condividere'}]" /><MyButton :disabled="!recipient" @click="grants.push({...recipients.find(r=>r.id===recipient),permission});recipient=null">Aggiungi</MyButton><div v-for="(grant,i) in grants" :key="i" class="flex items-center justify-between"><span>{{ grant.label??grant.key }} · {{ grant.permission }}</span><MyButton size="sm" variant="ghost" @click="grants.splice(i,1)">Revoca</MyButton></div></div>
  </MyModal>
 </section>
</template>

<style scoped>
/* Le schede mobili occupano il boundary già gestito da MySplit, senza riservare
   spazio al pannello nascosto; nessun secondo layout engine o stato di misura. */
@media (width < 1024px) {
 .pdf-configurator-split :deep(> .my-split-panel) { flex:1 1 0% !important; }
 .pdf-configurator-split :deep(> .my-split-resizer) { display:none; }
 .pdf-configurator-split[data-mobile-panel="preview"] :deep(> .my-split-panel:first-child),
 .pdf-configurator-split[data-mobile-panel="settings"] :deep(> .my-split-panel[id$="-second"]) { display:none; }
}
</style>
