<!-- File: resources/js/Administration/AdminPrivileges.vue — 0.2.0 — 2026-12-07.
Matrice dal catalogo backend; persistenza, audit e CAS esclusivamente MyConfig.
Props endpoints {baseUrl}; nessuna autorizzazione locale, nessun catalogo duplicato. -->
<script setup>
import { getCurrentInstance, ref, computed, onMounted } from 'vue'
import axios from 'axios'
import MyToolbar from '../UI/MyToolbar.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import { createActionCatalog } from '../UI/actionCatalog.js'
import MyBusy from '../Busy/MyBusy.js'

import MyPanel from '../UI/MyPanel.vue'
import MyButton from '../UI/MyButton.vue'
import MyModal from '../Modal/MyModal.js'
import { useMyInertia } from '../Inertia/useMyInertia.js'
const props = defineProps({ endpoints: { type: Object, required: true } })
const inertia = useMyInertia(), model = ref(null), draft = ref({}), reset = ref(false), busy = ref(false), error = ref(''), message = ref('')
const changes = computed(() => (model.value?.rows ?? []).filter(row => row.delegable && (reset.value || draft.value[row.id] !== row.value)).map(row => reset.value ? { key: row.key, op: 'reset' } : { key: row.key, op: 'set', value: draft.value[row.id] }))
let initialRead=true
async function request(method, data) {
  const url = new URL(props.endpoints.baseUrl, window.location.href)
  if (url.origin !== window.location.origin) throw new Error('Endpoint non valido.')
  return MyBusy.run(async operation=>(await axios.request({ ...operation.request, method, url: url.href, data, timeout:15000, headers:{Accept:'application/json'} })).data,{scope:busyScope,action:'request',message:method==='get'?'Lettura prerogative…':'Salvataggio prerogative…',write:method!=='get',mode:initialRead?'silent':'normal'})
}
function accept(value) { model.value = value; draft.value = Object.fromEntries(value.rows.map(row => [row.id, row.value])); reset.value = false }
async function load() {
  if (busy.value) return
  busy.value = true; error.value = ''; message.value = ''
  try { accept(await request('get')) } catch { error.value = 'Matrice non disponibile. Verificare accesso DEVELOPER, catalogo MyConfig e connessione.' } finally { busy.value = false }
}
async function save() {
  if (busy.value || !changes.value.length) return
  if (!await MyModal.confirm({ title: 'Salvare le prerogative ADMIN?', message: 'Le modifiche saranno applicate alle successive richieste. DEVELOPER e le protezioni di sicurezza restano invariati.' })) return
  busy.value = true; error.value = ''; message.value = ''
  try {
    accept(await request('patch', { revision: model.value.revision, changes: changes.value }))
    message.value = 'Prerogative salvate nel motore MyConfig.'
    try { await inertia.reload(['groups', 'config', 'administration']) } catch { message.value += ' Aggiornare la pagina per riallineare la visualizzazione.' }
  } catch (failure) { error.value = failure.response?.status === 409 ? 'Configurazione modificata contemporaneamente. Rileggere la matrice prima di riprovare.' : !failure.response?.status||failure.response.status>=500?'Salvataggio non confermato. Rileggi le deleghe prima di ripetere l’operazione.':'Salvataggio rifiutato. Verifica autorizzazioni, catalogo e valori proposti.' } finally { busy.value = false }
}
async function defaults() {
  if (!await MyModal.confirm({ title: 'Ripristinare le deleghe predefinite?', message: 'Il ripristino resta in attesa di salvataggio; DEVELOPER rimane sempre autorizzato.' })) return
  reset.value = true
  for (const row of model.value.rows) draft.value[row.id] = row.default
}
onMounted(async()=>{try{await load()}finally{initialRead=false}})
const query=ref('')
const rows=computed(()=>(model.value?.rows??[]).filter(row=>(row.title+' '+row.description+' '+row.category).toLocaleLowerCase().includes(query.value.toLocaleLowerCase())))
const actions=createActionCatalog([
 {id:'refresh',label:'Rileggi prerogative',icon:'fa-rotate',toolbar:true,enabled:()=>!busy.value,reason:()=>'Attendi l’operazione in corso.',run:load},
 {id:'defaults',label:'Ripristina predefiniti…',icon:'fa-arrow-rotate-left',toolbar:true,enabled:()=>!busy.value&&!!model.value?.ready,reason:()=>'Sono necessari catalogo attivo e nessuna operazione in corso.',run:defaults,help:{description:'Il ripristino resta una bozza fino al salvataggio'}},
 {id:'save',label:'Salva deleghe…',icon:'fa-floppy-disk',tone:'success',toolbar:true,shortcut:'Ctrl+S',enabled:()=>!busy.value&&!!model.value?.ready&&changes.value.length>0,reason:()=>'Non ci sono modifiche da salvare o il catalogo non è pronto.',run:save,help:{description:'Conferma il riepilogo prima di applicare le deleghe'}},
],()=>null)

const activeCommand=ref('refresh')
const busyScope='admin.privileges.'+getCurrentInstance().uid
</script>
<template>
  <MyPanel @keydown="actions.keydown" title="Prerogative amministrative" subtitle="DEVELOPER è sempre autorizzato. Soltanto DEVELOPER può delegare ad ADMIN le operazioni indicate.">
    <p v-if="error" role="alert" class="my-3 rounded bg-my-danger-surface p-3 text-my-on-danger-surface">{{ error }}</p>
    <p v-if="message" role="status" class="my-3 rounded bg-my-success-surface p-3 text-my-on-success-surface">{{ message }}</p>
<MyToolbar class="!gap-2 !rounded-lg !px-2 !py-1.5"><template #left><MyButton v-for="a in actions.list(undefined,true)" :key="a.id" size="sm" variant="ghost" :disabled="!a.enabled" :loading="busy && activeCommand===a.id" :title="a.enabled?a.label:a.reason" :aria-label="a.label" @click="activeCommand=a.id;actions.execute(a.id)"><i class="fa-solid my-action-icon" :class="a.icon" :data-tone="a.tone" :data-disabled="!a.enabled" aria-hidden="true" /></MyButton></template><template #center><input v-model="query" type="search" aria-label="Cerca prerogative" placeholder="Cerca funzionalità…" class="min-w-0 flex-1 rounded border border-my-input-border bg-my-input-background p-2 text-sm text-my-input-text" /></template></MyToolbar>
    <div v-if="changes.length && model" class="my-3 rounded border border-my-border p-3 text-sm" role="status">
      <h3 class="font-semibold">Modifiche in attesa di salvataggio</h3>
      <ul><li v-for="change in changes" :key="change.key">{{ model.rows.find(row => row.key === change.key)?.title }}: {{ model.rows.find(row => row.key === change.key)?.value ? 'abilitata' : 'disabilitata' }} → {{ (change.op === 'reset' ? model.rows.find(row => row.key === change.key)?.default : change.value) ? 'abilitata' : 'disabilitata' }}</li></ul>
    </div>
    <p v-if="model && !model.ready" role="status">Attivare il catalogo MyConfig aggiornato da console prima di modificare le deleghe.</p>
    <div v-if="model" class="overflow-x-auto">
      <table class="w-full text-left text-sm"><thead><tr class="border-b border-my-border"><th class="p-2">Funzionalità</th><th class="p-2">DEVELOPER</th><th class="p-2">ADMIN</th><th class="p-2">Predefinito</th></tr></thead>
        <tbody><tr v-for="row in rows" :key="row.id" class="border-b border-my-border">
          <td class="p-2"><strong>{{ row.title }}</strong><p>{{ row.description }}</p><small>{{ row.category }} · {{ row.module }} · Origine: {{ row.source === 'database' ? 'personalizzazione salvata' : row.source === 'reserved' ? 'riservata' : 'predefinita HOST/Package' }}</small></td>
          <td class="p-2">Sempre</td>
          <td class="p-2"><label v-if="row.delegable"><input v-model="draft[row.id]" type="checkbox" :disabled="busy || !model.ready || reset" :aria-label="'Consenti ad ADMIN: ' + row.title" /> Abilitata</label><span v-else :title="row.restriction">Mai delegabile</span></td>
          <td class="p-2">{{ row.delegable ? row.default ? 'Abilitata' : 'Disabilitata' : 'Riservata' }}</td>
        </tr></tbody>
      </table>
    </div>
    <p class="mt-3 text-sm">Le deleghe non assegnano appartenenze ai gruppi. Le scritture di sorgenti e le operazioni capaci di alterare identità o autorizzazioni restano riservate. Le protezioni HOST e ambientali continuano ad applicarsi.</p>
    <MyQuickHelp instance-id="administration.privileges" :actions="actions" />
  </MyPanel>
</template>
