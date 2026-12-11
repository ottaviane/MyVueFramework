<!-- File: resources/js/Inertia/MyInertiaInspector.vue — 0.2.0 — 2026-12-07.
Inspector DEVELOPER, solo metadata e misure naturali; nessuna valutazione artificiale/payload completo. -->
<script setup>
import { getCurrentInstance, computed, onMounted, ref } from 'vue'
import axios from 'axios'
import MyPanel from '../UI/MyPanel.vue'
import MyButton from '../UI/MyButton.vue'
import MyToolbar from '../UI/MyToolbar.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import { createActionCatalog } from '../UI/actionCatalog.js'
import MyBusy from '../Busy/MyBusy.js'

import { useMyInertia } from './useMyInertia.js'
const props = defineProps({ endpoints: { type: Object, required: true } })
const data = ref(null), error = ref(''), busy = ref(false), measurement = ref(null), ids = ref('groups,config')
const inertia = useMyInertia()
let initialRead=true
async function load() { if(busy.value)return;busy.value = true; error.value = ''; try { data.value = await MyBusy.run(async operation=>(await axios.get(props.endpoints.inspectUrl,{...operation.request,timeout:15000})).data,{scope:busyScope,action:'inspect',mode:initialRead?'silent':'normal',message:'Lettura del contesto applicativo…'}) } catch { error.value = 'Diagnostica non disponibile: verificare accesso DEVELOPER e endpoint.' } finally { busy.value = false } }
async function measure(enabled) { if(busy.value)return;busy.value = true; error.value = ''; try { measurement.value = await MyBusy.run(async operation=>(await axios.post(props.endpoints.measureUrl,{enabled},{...operation.request,timeout:15000})).data,{scope:busyScope,action:'measure',message:enabled?'Attivazione delle misure…':'Arresto delle misure…',write:true}) } catch { error.value = 'Finestra non attivata. Verificare MyConfig e ambiente di sviluppo; in produzione le misure sono disabilitate.' } finally { busy.value = false } }
async function refresh(){if(busy.value)return;busy.value=true;error.value='';try{await inertia.reload(ids.value.split(',').map(s=>s.trim()).filter(Boolean),{fresh:true})}catch{error.value='Aggiornamento non completato. Verifica gli identificativi e la disponibilità dei provider autorizzati.'}finally{busy.value=false}}
onMounted(async()=>{try{await load()}finally{initialRead=false}})
const query=ref('')
const providers=computed(()=>(data.value?.providers??[]).filter(p=>(p.id+' '+p.description+' '+p.module).toLocaleLowerCase().includes(query.value.toLocaleLowerCase())))
const actions=createActionCatalog([
 {id:'refresh',label:'Rileggi informazioni',icon:'fa-rotate',toolbar:true,enabled:()=>!busy.value,run:load},
 {id:'measure',label:'Avvia misure temporanee',icon:'fa-stopwatch',toolbar:true,enabled:()=>!busy.value,run:()=>measure(true),help:{description:'Le misure sono temporanee, autorizzate e riferite a caricamenti reali'}},
 {id:'stop',label:'Interrompi misure',icon:'fa-stop',toolbar:true,enabled:()=>!busy.value,run:()=>measure(false)},
 {id:'reload',label:'Aggiorna provider selezionati',icon:'fa-arrows-rotate',toolbar:true,enabled:()=>!busy.value&&!!ids.value.trim(),run:refresh,help:{description:'Usa il partial reload nativo, senza rieseguire tutti i provider'}},
].map(a=>({...a,reason:()=>'Attendi il completamento o seleziona almeno un provider.'})),()=>null)

const activeCommand=ref('refresh')
const busyScope='admin.inertia.'+getCurrentInstance().uid
</script>
<template>
  <MyPanel @keydown="actions.keydown" title="Contesto applicativo · MyInertia" subtitle="Catalogo di distribuzione Laravel → Vue. Nessun provider eseguito soltanto per riempire questa tabella.">
    <p v-if="error" role="alert" class="my-2 rounded bg-my-danger p-2 text-my-on-danger">{{ error }}</p>
<MyToolbar class="!gap-2 !rounded-lg !px-2 !py-1.5"><template #left><MyButton v-for="a in actions.list(undefined,true)" :key="a.id" size="sm" variant="ghost" :disabled="!a.enabled" :loading="busy && activeCommand===a.id" :title="a.enabled?a.label:a.reason" :aria-label="a.label" @click="activeCommand=a.id;actions.execute(a.id)"><i class="fa-solid my-action-icon" :class="a.icon" :data-tone="a.tone" :data-disabled="!a.enabled" aria-hidden="true" /></MyButton></template><template #center><input v-model="query" type="search" aria-label="Cerca provider" placeholder="Cerca provider o modulo…" class="min-w-0 flex-1 rounded border border-my-input-border bg-my-input-background p-2 text-my-input-text" /></template></MyToolbar>
    <p v-if="measurement">{{ measurement.note }} Scadenza: {{ measurement.expiresAt ? new Date(measurement.expiresAt * 1000).toLocaleString() : 'disattivata' }}</p>
    <p class="text-sm">La diagnostica è disattivata per default. Abilitarla in MyConfig → Inertia; la finestra vale solo per questa sessione DEVELOPER e scade automaticamente. I callback HOST non vengono lanciati dalla dashboard.</p>
    <div v-if="data" class="my-3 overflow-auto"><table class="w-full text-left text-sm"><thead><tr><th>Provider / modulo</th><th>Stato / caricamento</th><th>Aggiornamento / invalidazione</th><th>Misure effettive</th></tr></thead><tbody><tr v-for="p in providers" :key="p.id" class="border-b border-my-border"><td class="p-2"><strong>{{ p.id }}</strong> · {{ p.module ?? 'HOST' }}<p>{{ p.description }}</p><code>{{ p.prop }}</code></td><td class="p-2">{{ p.available ? 'disponibile' : 'non disponibile/autorizzato' }} · {{ p.mode }}<p>Dipendenze: {{ p.depends.join(', ') || 'nessuna' }}</p><p>{{ p.authorization }}</p></td><td class="p-2">{{ p.refresh }}<p>{{ p.invalidate }}</p><p>Cache: {{ p.cache }}</p></td><td class="p-2"><template v-if="p.metrics">{{ p.metrics.milliseconds ?? 'n.d.' }} ms · {{ p.metrics.bytes ?? 'non misurati' }} B<p>Valutazioni: {{ p.metrics.evaluations }} · Query: non attribuite</p><p v-if="p.metrics.warning">Payload oltre soglia (stima quando indicato).</p><p v-if="p.metrics.error">Errore redatto, nessun payload.</p></template><template v-else>Non misurato entro la finestra attuale.</template></td></tr></tbody></table><p class="mt-3">{{ data.note }}</p><p v-if="data.collisions.length">Props HOST preservate: {{ data.collisions.join(', ') }}</p></div>
    <label class="block text-sm">Provider da aggiornare (ID separati da virgola)<input v-model="ids" class="mx-2 rounded border border-my-input-border bg-my-input-background p-2 text-my-input-text" /></label>
    <p class="mt-3 text-sm">INERTIA_API.md · La tabella mostra metadata, non valori personali. Le misure sono riferite a valutazioni naturali precedenti entro la finestra temporanea; nessuna valutazione retroattiva.</p>
    <MyQuickHelp instance-id="administration.inertia" :actions="actions" />
  </MyPanel>
</template>
