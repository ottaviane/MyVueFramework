<!-- File: resources/js/Routes/MyRoutes.vue — Versione 0.3.0 — 2026-12-07.
Editor nativo MyRoutes, props endpoints.baseUrl obbligatoria. MySplit, MyTheme, MyGroups.
Draft locale in memoria; nessun PHP arbitrario o scrittura sorgenti via browser. API: ROUTES_API.md. -->
<script setup>
import { getCurrentInstance, computed, onMounted, reactive, ref } from 'vue'
import axios from 'axios'
import MyToolbar from '../UI/MyToolbar.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import { createActionCatalog } from '../UI/actionCatalog.js'
import MyBusy from '../Busy/MyBusy.js'
import MyButton from '../UI/MyButton.vue'
import Modal from '../Modal/MyModal.js'
import MyContextMenu from '../UI/MyContextMenu.vue'
import MySplit from '../UI/MySplit.vue'
import MyPanel from '../UI/MyPanel.vue'
import RouteTree from './RouteTree.vue'
const props = defineProps({ endpoints: { type: Object, required: true } })
const data = ref(null), path = ref(''), nodes = ref([]), selected = ref([]), query = ref(''), busy = ref(false), error = ref(''), plan = ref(null), prepared = ref(null), tab = ref('editor'), context = ref(false)
const revision = ref(0), target = ref('routes/custom/application.php'), parent = ref('routes/web.php'), middlewareQuery = ref(''), middlewareParameters = ref(''), groupMode = ref('group'), groupValues = ref([]), enumMode = ref(false), throttleRate = ref(60), throttleMinutes = ref(1), selectedGuard = ref(''), selectedAbility = ref(''), relativeSignature = ref(false)
const inspector = reactive({ method: 'GET', uri: '/', host: globalThis.location?.hostname ?? 'localhost' }), inspection = ref(null)
const generator = reactive({ class: 'App\\Http\\Controllers\\ExampleController', type: 'simple', method: 'example' })
let nodeCounter = 0
const newId = () => 'new-' + Date.now().toString(36) + '-' + (++nodeCounter)
const drafts = new Map()
const copy = value => JSON.parse(JSON.stringify(value))
const file = computed(() => data.value?.files.find(item => item.path === path.value))
const flat = computed(() => { const result = []; const walk = list => list.forEach(node => { result.push(node); walk(node.children ?? []) }); walk(nodes.value); return result })
const node = computed(() => flat.value.find(item => item.id === selected.value[0]))
const files = computed(() => (data.value?.files ?? []).filter(item => item.path.toLowerCase().includes(query.value.toLowerCase())))
const routes = computed(() => (data.value?.routes ?? []).filter(item => JSON.stringify(item).toLowerCase().includes(query.value.toLowerCase())))
const editable = computed(() => data.value?.writeEnabled && file.value?.classification === 'MANAGED')
const controllers = computed(() => (data.value?.controllers ?? []).filter(c => c.class))
const aliases = computed(() => [...Object.keys(data.value?.middleware.aliases ?? {}), ...Object.keys(data.value?.middleware.groups ?? {})].filter(name => name.toLowerCase().includes(middlewareQuery.value.toLowerCase())))
const form = reactive({ type: 'get', uri: '/', methods: 'GET,POST', controller: '', method: 'index', destination: '/', status: 302, view: '', viewData: '{}', name: '', prefix: '', domain: '', middleware: '', without: '', where: '{}', defaults: '{}', only: '', except: '', names: '{}', parameters: '{}' })
const titles = { name: 'Nome / prefisso dei nomi', prefix: 'Prefisso URI', domain: 'Dominio', middleware: 'Middleware in ordine (uno per riga)', without: 'Middleware esclusi (uno per riga)', where: 'Vincoli parametri (JSON)', defaults: 'Valori predefiniti (JSON)', only: 'Solo azioni resource (virgole)', except: 'Escludi azioni resource (virgole)', names: 'Nomi resource (JSON)', parameters: 'Parametri resource (JSON)' }
function changed() { revision.value++; if (path.value) drafts.set(path.value, copy(nodes.value)); plan.value = null; prepared.value = null }
async function call(action, body) {
  if (busy.value) return null
  busy.value = true; error.value = ''
  try { if (!props.endpoints.baseUrl) throw new Error('Endpoint MyRoutes non configurato nel wrapper HOST.'); const url=props.endpoints.baseUrl.replace(/\/$/,''); return await MyBusy.run(async operation=>(await axios.request({...operation.request,method:body===undefined?'get':'post',url:body===undefined?url:url+'/'+action,data:body,timeout:20000})).data,{scope:busyScope,action:'request',message:'Verifica delle rotte…',mode:initialRead?'silent':'normal',write:action==='prepare'}) }
  catch (e) { error.value=e.response?.data?.errorFormat==='myvue.application'?[e.response.data.message,e.response.data.resolution].filter(v=>typeof v==='string').join(' '):e.response?.status===409?'I sorgenti sono cambiati. Rileggi prima di preparare un nuovo piano.':'Lettura o preparazione non confermata. Rileggi i sorgenti prima di ripetere l’operazione.'; return null }
  finally { busy.value = false }
}
let initialRead=true
async function load() { if (data.value && !await Modal.confirm({title:'Conferma operazione',message:'Rileggere i sorgenti e scartare le bozze locali non applicate? I file HOST non saranno modificati.'})) return; const result = await call(''); if (result) { drafts.clear(); data.value = result; choose(result.files.find(f => f.path === path.value)?.path ?? result.files[0]?.path ?? '') } }
function choose(value) { path.value = value; nodes.value = copy(drafts.get(value) ?? data.value?.files.find(f => f.path === value)?.nodes ?? []); selected.value = []; changed() }
function select({ id, multiple = false }) { selected.value = multiple ? selected.value.includes(id) ? selected.value.filter(x => x !== id) : [...selected.value, id] : [id]; context.value = false; readForm() }
function readForm() {
  const n = node.value; if (!n?.ops) return
  const op = name => n.ops.find(o => o.method === name)?.args
  const base = n.ops.find(o => ['get','post','put','patch','delete','options','match','any','resource','apiResource','redirect','permanentRedirect','view','inertia'].includes(o.method))
  form.type = base?.method ?? 'get'; form.uri = base?.args[form.type === 'match' ? 1 : 0] ?? '/'; form.methods = (form.type === 'match' ? base.args[0] : ['GET','POST']).join(',')
  const action = base?.args[form.type === 'match' ? 2 : 1]; form.controller = action?.[0]?.class ?? action?.class ?? (typeof action === 'string' && (action.includes('@') || action.includes('\\')) ? action.split('@')[0] : ''); form.method = action?.[1] ?? (typeof action === 'string' ? action.includes('@') ? action.split('@')[1] : action.includes('\\') ? '__invoke' : action : '__invoke') ?? '__invoke'
  form.destination = base?.args[1] ?? '/'; form.status = base?.args[2] ?? 302; form.view = typeof base?.args[1] === 'string' ? base.args[1] : ''
  for (const key of ['name','prefix','domain']) form[key] = op(key)?.[0] ?? ''
  form.viewData = JSON.stringify(['view','inertia'].includes(form.type) ? base?.args[2] ?? {} : {}, null, 2)
  const attrs = op('attributes')?.[0] ?? {}; if (attrs.as) form.name = attrs.as; for (const key of ['name','prefix','domain']) if (!form[key] && attrs[key]) form[key] = attrs[key]
  form.controller = n.kind === 'group' ? op('controller')?.[0]?.class ?? attrs.controller?.class ?? attrs.controller ?? '' : form.controller
  const middlewareOps = n.ops.filter(o => o.method === 'middleware'); const effectiveMiddleware = n.kind === 'group' && middlewareOps.length ? [middlewareOps.at(-1)] : middlewareOps
  form.middleware = [...(Array.isArray(attrs.middleware) ? attrs.middleware : attrs.middleware ? [attrs.middleware] : []), ...effectiveMiddleware.flatMap(o => [o.args[0]].flat())].map(item => typeof item === 'string' ? item : JSON.stringify(item)).join('\n')
  form.without = [op('withoutMiddleware')?.[0] ?? []].flat().join('\n')
  const where = { ...(attrs.where ?? {}) }; for (const o of n.ops.filter(o => o.method === 'where')) { if (typeof o.args[0] === 'string') where[o.args[0]] = o.args[1]; else Object.assign(where, o.args[0]) }; form.where = JSON.stringify(where, null, 2)
  const defaults = {}; for (const item of n.ops.filter(o => o.method === 'defaults')) defaults[item.args[0]] = item.args[1]; form.defaults = JSON.stringify(defaults, null, 2)
  for (const key of ['only','except']) form[key] = (op(key)?.[0] ?? []).toString()
  for (const key of ['names','parameters']) form[key] = JSON.stringify(op(key)?.[0] ?? {}, null, 2)
}
const list = value => value.split(',').map(s => s.trim()).filter(Boolean)
function update() {
  if (!editable.value || !node.value?.ops) return
  try {
    const n = node.value, ops = [], isGroup = n.kind === 'group'
    if (!isGroup) {
      let args
      if (['redirect','permanentRedirect'].includes(form.type)) args = [form.uri, form.destination, ...(form.type === 'redirect' ? [Number(form.status)] : [])]
      else if (['view','inertia'].includes(form.type)) args = [form.uri, form.view, JSON.parse(form.viewData)]
      else if (['resource','apiResource'].includes(form.type)) args = [form.uri, { class: form.controller }]
      else { const action = form.controller ? [{ class: form.controller }, form.method] : form.method; args = form.type === 'match' ? [list(form.methods), form.uri, action] : [form.uri, action] }
      ops.push({ method: form.type, args })
    }
    for (const key of ['prefix','name','domain']) if (form[key]) ops.push({ method: key, args: [form[key]] })
    if (isGroup && form.controller) ops.push({ method: 'controller', args: [{ class: form.controller }] })
    for (const [key, value] of [['middleware', form.middleware], ['withoutMiddleware', form.without]]) if (value.trim()) ops.push({ method: key, args: [value.split('\n').map(s => s.trim()).filter(Boolean).map(s => s.startsWith('{') ? JSON.parse(s) : s)] })
    const where = JSON.parse(form.where); if (Object.keys(where).length) ops.push({ method: 'where', args: [where] })
    for (const [key, value] of Object.entries(JSON.parse(form.defaults))) ops.push({ method: 'defaults', args: [key, value] })
    if (!isGroup && ['resource','apiResource'].includes(form.type)) {
      for (const key of ['only','except']) if (form[key]) ops.push({ method: key, args: [list(form[key])] })
      for (const key of ['names','parameters']) { const value = JSON.parse(form[key]); if (Object.keys(value).length) ops.push({ method: key, args: [value] }) }
    }
    // Preserve specialized modifiers that are not edited by this form (e.g. whereUuid/scopeBindings).
    const handled = new Set([...ops.map(o => o.method), 'attributes','prefix','name','domain','middleware','withoutMiddleware','where','defaults','controller','only','except','names','parameters', ...['get','post','put','patch','delete','options','match','any','resource','apiResource','redirect','permanentRedirect','view','inertia']])
    n.ops = [...ops, ...n.ops.filter(o => !handled.has(o.method))]; changed()
  } catch (e) { error.value = 'Valori non validi: ' + e.message }
}
function add(kind) { if (!editable.value) return; const n = { id: newId(), kind, ops: kind === 'group' ? [{ method: 'prefix', args: ['example'] }] : [{ method: 'get', args: ['/example', [{ class: controllers.value[0]?.class ?? 'App\\Http\\Controllers\\ExampleController' }, controllers.value[0]?.actions[0] ?? 'index']] }], ...(kind === 'group' ? { children: [] } : {}) }; (node.value?.kind === 'group' ? node.value.children : nodes.value).push(n); changed(); select({ id: n.id }) }
function locate(id, items = nodes.value, parentNode = null) { for (let i = 0; i < items.length; i++) { if (items[i].id === id) return { items, i, node: items[i], parentNode }; const found = locate(id, items[i].children ?? [], items[i]); if (found) return found } }
async function move({ id, target: to }) {
  if (!editable.value || id === to) return
  const source = locate(id), dest = locate(to); if (!source || !dest) return
  const contains = n => n.id === to || (n.children ?? []).some(contains); if (contains(source.node)) { error.value = 'Un gruppo non può contenere se stesso.'; return }
  source.items.splice(source.i, 1); const currentDest = locate(to); if (currentDest.node.kind === 'group') currentDest.node.children.push(source.node); else currentDest.items.splice(currentDest.i, 0, source.node); changed()
}
function reorder(delta) { for (const id of selected.value) { const found = locate(id); if (!found || found.i + delta < 0 || found.i + delta >= found.items.length) continue; const [n] = found.items.splice(found.i, 1); found.items.splice(found.i + delta, 0, n) } changed() }
function remove() { if (!editable.value) return; for (const id of selected.value) { const found = locate(id); if (found) found.items.splice(found.i, 1) } selected.value = []; changed() }
function duplicate() { if (!editable.value) return; const rename = n => { n.id = newId(); (n.children ?? []).forEach(rename) }; for (const id of selected.value) { const found = locate(id); if (!found) continue; const clone = copy(found.node); rename(clone); found.items.splice(found.i + 1, 0, clone) } changed() }
function addMiddleware() { if (!middlewareQuery.value) return; if (['auth', 'guest'].includes(middlewareQuery.value)) middlewareParameters.value = selectedGuard.value; else if (middlewareQuery.value === 'throttle') middlewareParameters.value = `${throttleRate.value},${throttleMinutes.value}`; else if (middlewareQuery.value === 'can') middlewareParameters.value = selectedAbility.value; else if (middlewareQuery.value === 'signed') middlewareParameters.value = relativeSignature.value ? 'relative' : '';  form.middleware += (form.middleware ? '\n' : '') + middlewareQuery.value + (middlewareParameters.value ? ':' + middlewareParameters.value : ''); update() }
function addGroups() {
  let value = 'myvue.groups:' + groupMode.value
  if (!['admin','developer'].includes(groupMode.value)) {
    if (!groupValues.value.length) { error.value = 'Selezionare almeno un gruppo.'; return }
    if (enumMode.value) {
      if (!data.value.enums.synchronized) { error.value = data.value.enums.message; return }
      let expression = value + ','
      let encoded = expression
      for (const [i, uuid] of groupValues.value.entries()) {
        const key = Object.keys(data.value.enums.values).find(k => data.value.enums.values[k] === uuid)
        if (!key) { error.value = 'Gruppo assente dall’enum sincronizzato.'; return }
        const [name, caseName] = key.split('::'); encoded = { concat: [encoded, { enum: name, case: caseName }] }; if (i < groupValues.value.length - 1) encoded = { concat: [encoded, ','] }
      }
      value = JSON.stringify(encoded)
    } else value += ',' + groupValues.value.join(',')
  }
  form.middleware += (form.middleware ? '\n' : '') + value; update()
}
const request = computed(() => ({ action: 'replace', path: path.value, nodes: nodes.value }))
async function preview(body = request.value) { const snapshot = copy(body), startedAt = revision.value; const result = await call('preview', { request: snapshot }); if (result) { if (revision.value !== startedAt) { error.value = 'La bozza è cambiata durante l’anteprima. Ripetere il confronto.'; return }; plan.value = result; prepared.value = null; lastRequest.value = snapshot; tab.value = 'preview' } }
const lastRequest = ref(null)
async function prepare() { if (!plan.value?.valid || !lastRequest.value) return; if (plan.value.securityChanged && !await Modal.confirm({title:'Conferma operazione',message:'Il piano modifica rotte, ordine o autorizzazioni. Hai confrontato valori precedenti e proposti? Non saranno ancora modificati i sorgenti.'})) return; prepared.value = await call('prepare', { request: lastRequest.value, digest: plan.value.digest }) }
async function inspect() { inspection.value = await call('inspect', inspector) }
function exportDraft() { const blob = new Blob([JSON.stringify(request.value, null, 2)], { type: 'application/json' }); const url = URL.createObjectURL(blob), a = document.createElement('a'); a.href = url; a.download = 'myvue-routes-request.json'; a.click(); URL.revokeObjectURL(url) }
async function importDraft(event) { try { const f = event.target.files?.[0]; if (!f || f.size > 1048576) throw new Error('File assente o oltre 1 MiB'); const doc = JSON.parse(await f.text()); await preview(doc) } catch (e) { error.value = e.message } }
onMounted(async()=>{try{await load()}finally{initialRead=false}})
const actions=createActionCatalog([
 {id:'refresh',label:'Rileggi sorgenti',icon:'fa-rotate',run:load,shortcut:'Ctrl+R'},
 ...[['editor','Editor','fa-diagram-project'],['catalog','Catalogo rotte','fa-list'],['inspect','Trova una rotta','fa-magnifying-glass'],['controllers','Controller e middleware','fa-code'],['preview','Piano e confronto','fa-code-compare']].map(([id,label,icon])=>({id,label,icon,run:()=>{tab.value=id}})),
 {id:'add',label:'Nuova rotta nella bozza',icon:'fa-plus',tone:'success',enabled:()=>!!editable.value,reason:()=>'Seleziona un file gestito con scritture HOST consentite.',run:()=>add('route'),help:{description:'Prepara una rotta; nessun sorgente viene modificato'}},
 {id:'duplicate',label:'Duplica selezione',icon:'fa-copy',enabled:()=>!!editable.value&&selected.value.length>0,reason:()=>'Seleziona una rotta modificabile.',run:duplicate,shortcut:'Ctrl+D'},
 {id:'remove',label:'Rimuovi dalla bozza',icon:'fa-trash',tone:'danger',enabled:()=>!!editable.value&&selected.value.length>0,reason:()=>'Seleziona una rotta modificabile.',run:remove,shortcut:'Delete'},
].map(a=>({...a,toolbar:true,enabled:()=>!busy.value&&(a.enabled?.()??true),reason:a.reason??(()=>'Attendi l’operazione in corso.')})),()=>node.value)
const contextPosition=ref({x:24,y:120})

const editorRoot=ref(null)
function openContext(id){const row=[...(editorRoot.value?.querySelectorAll('[data-route-id]')??[])].find(el=>el.dataset.routeId===id),r=row?.getBoundingClientRect();contextPosition.value={x:r?.left??24,y:r?.bottom??120};select({id});context.value=true}

const activeCommand=ref('refresh')
const busyScope='admin.routes.'+getCurrentInstance().uid
</script>
<template>
  <section @keydown="actions.keydown" ref="editorRoot" class="my-routes space-y-3" aria-label="Gestione delle rotte Laravel">
    <header><h2 class="text-xl font-semibold">Rotte Laravel</h2><p class="text-sm">Esplora, organizza e prepara PHP nativo. Il browser conserva soltanto una bozza; l’applicazione richiede la console di sviluppo.</p></header>
    <p v-if="error" role="alert" class="rounded bg-my-danger p-3 text-my-on-danger">{{ error }}</p>
    <MyToolbar class="!gap-2 !rounded-lg !px-2 !py-1.5"><template #left><MyButton v-for="a in actions.list(undefined,true)" :key="a.id" size="sm" variant="ghost" :disabled="!a.enabled" :loading="busy && activeCommand===a.id" :title="a.enabled?a.label:a.reason" :aria-label="a.label" @click="activeCommand=a.id;actions.execute(a.id)"><i class="fa-solid my-action-icon" :class="a.icon" :data-tone="a.tone" :data-disabled="!a.enabled" aria-hidden="true" /></MyButton></template><template #right><input v-model="query" type="search" aria-label="Cerca rotte" placeholder="Cerca file, URI, nome…" /></template></MyToolbar>
    <p v-if="busy" role="status">Operazione in corso…</p>
    <template v-if="data">
      <p v-if="!data.writeEnabled" class="rounded bg-my-warning p-2 text-sm text-my-on-warning">Sola lettura. Le modifiche richiedono un ambiente di sviluppo e il consenso HOST routes.write_enabled.</p>
      <MySplit v-if="tab === 'editor'" persistence-key="administration.routes.workspace" :resizable="true" :first-size="320" :min-first-size="220" :min-second-size="300" class="h-[max(32rem,65dvh)]">
        <template #first><div class="space-y-3 p-1">
          <h3 class="font-semibold">File e gruppi</h3>
          <MyButton v-for="item in files" :key="item.path" class="my-selectable block w-full rounded px-2 py-1.5 text-left text-xs" :data-selected="path===item.path" :aria-pressed="path === item.path" @click="choose(item.path)">{{ item.path }} · {{ item.classification }}{{ item.externallyChanged ? ' · modificato esternamente' : '' }}</MyButton>
          <RouteTree :nodes="nodes" :selected="selected" :disabled="!editable" @select="select" @drop="move" @context="openContext" />
          <div class="flex flex-wrap gap-1"><MyButton v-for="a in actions.list().filter(a=>['add','duplicate','remove'].includes(a.id))" :key="a.id" size="sm" variant="ghost" :disabled="!a.enabled" :title="a.enabled?a.label:a.reason" :aria-label="a.label" @click="activeCommand=a.id;actions.execute(a.id)"><i class="fa-solid my-action-icon" :class="a.icon" aria-hidden="true" /></MyButton><MyButton size="sm" :disabled="!editable||busy" @click="reorder(-1)">Prima</MyButton><MyButton size="sm" :disabled="!editable||busy" @click="reorder(1)">Dopo</MyButton><MyButton size="sm" :disabled="!editable||busy" @click="add('group')">Gruppo</MyButton></div>
          <label>Sposta selezione nel gruppo<select :disabled="!editable || !node" @change="move({ id: node.id, target: $event.target.value }); $event.target.value = ''"><option value="">Scegli gruppo…</option><option v-for="g in flat.filter(n => n.kind === 'group')" :key="g.id" :value="g.id">{{ g.ops.find(o => o.method === 'prefix')?.args[0] ?? g.id }}</option></select></label>
        </div></template>
        <template #second><div class="min-w-0 space-y-3 p-2">
          <p v-if="node?.readOnlyReason" class="text-sm">{{ node.readOnlyReason }}</p><h3 class="font-semibold">{{ path }} <span class="text-xs">· {{ file?.classification }}</span></h3>
          <p v-if="node?.kind === 'unknown'" class="text-sm">{{ node.reason }}<pre class="overflow-auto">{{ node.code }}</pre></p>
          <form v-else-if="node?.ops" class="grid gap-3 sm:grid-cols-2" @submit.prevent="update">
            <fieldset :disabled="!editable" class="contents">
              <template v-if="node.kind === 'route'"><label>Tipologia<select v-model="form.type" @change="update"><option v-for="type in ['get','post','put','patch','delete','options','match','any','resource','apiResource','redirect','permanentRedirect','view','inertia']" :key="type">{{ type }}</option></select></label><label>URI (parametri {id}, {slug?})<input v-model="form.uri" @input="update"></label><label v-if="form.type === 'match'">Metodi separati da virgola<input v-model="form.methods" @input="update"></label></template>
              <template v-if="node.kind === 'group' || !['redirect','permanentRedirect','view','inertia'].includes(form.type)"><label>Controller HOST<select v-model="form.controller" @change="update"><option value="">Ereditato / scegli controller</option><option v-for="c in controllers" :key="c.class" :value="c.class">{{ c.class }}</option></select></label><label v-if="node.kind === 'route' && !['resource','apiResource'].includes(form.type)">Azione<input v-model="form.method" list="myvue-route-actions" @input="update"><datalist id="myvue-route-actions"><option v-for="action in controllers.find(c => c.class === form.controller)?.actions ?? []" :key="action">{{ action }}</option></datalist></label></template>
              <template v-if="['redirect','permanentRedirect'].includes(form.type)"><label>Destinazione redirect<input v-model="form.destination" @input="update"></label><label v-if="form.type === 'redirect'">Codice HTTP<input v-model="form.status" type="number" @input="update"></label></template><label v-if="['view','inertia'].includes(form.type)">{{ form.type === 'inertia' ? 'Componente Inertia' : 'Vista Blade' }}<input v-model="form.view" @input="update"></label><label v-if="['view','inertia'].includes(form.type)">Dati pagina / vista (JSON)<textarea v-model="form.viewData" @change="update" /></label>
              <template v-for="key in ['name','prefix','domain','middleware','without','where','defaults', ...(['resource','apiResource'].includes(form.type) ? ['only','except','names','parameters'] : [])]" :key="key"><label :title="['where','defaults','names','parameters'].includes(key) ? 'Oggetto JSON: esempio {&quot;id&quot;:&quot;[0-9]+&quot;}. Nessun codice PHP.' : 'Valore direttamente dichiarato; eredità visibile nella tabella delle rotte proposte.'">{{ titles[key] }}<textarea v-if="['middleware','without','where','defaults','names','parameters'].includes(key)" v-model="form[key]" rows="2" @change="update" /><input v-else v-model="form[key]" @input="update"></label></template>
              <label>Middleware disponibile<input v-model="middlewareQuery" list="myvue-route-middleware" placeholder="auth, guest, verified, throttle, signed, can…"><datalist id="myvue-route-middleware"><option v-for="alias in aliases" :key="alias">{{ alias }}</option></datalist></label><label v-if="['auth','guest'].includes(middlewareQuery)">Guard Laravel<select v-model="selectedGuard"><option value="">Guard predefinito HOST</option><option v-for="guard in data.middleware.guards" :key="guard">{{ guard }}</option></select></label><label v-if="middlewareQuery === 'throttle'">Richieste / minuti<input v-model="throttleRate" type="number" min="1"><input v-model="throttleMinutes" type="number" min="1"></label><label v-if="middlewareQuery === 'can'">Gate / policy<input v-model="selectedAbility" list="myvue-route-abilities"><datalist id="myvue-route-abilities"><option v-for="ability in data.middleware.abilities" :key="ability">{{ ability }}</option></datalist></label><label v-if="middlewareQuery === 'signed'"><input v-model="relativeSignature" type="checkbox">Firma relativa</label><label>Parametri (guard, limite, ability…)<input v-model="middlewareParameters" placeholder="web oppure 60,1"><MyButton type="button" @click="addMiddleware">Aggiungi middleware</MyButton></label>
              <label>Autorizzazione MyGroups<select v-model="groupMode"><option v-for="mode in ['group','any','all','admin','developer']" :key="mode">{{ mode }}</option></select></label><label>Gruppi (appartenenze esplicite)<select v-model="groupValues" multiple><option v-for="g in data.groups.groups" :key="g.uuid" :value="g.uuid">{{ g.parent_uuid ? '↳ ' : '' }}{{ g.name }}</option></select></label><label><input v-model="enumMode" type="checkbox">Riferimenti enum PHP sincronizzati</label><MyButton type="button" @click="addGroups">Aggiungi autorizzazione</MyButton>
            </fieldset>
          </form>
          <p v-else class="text-sm">Seleziona una rotta o un gruppo. Le strutture non riconosciute restano protette.</p>
          <div class="flex flex-wrap gap-2"><MyButton :disabled="!editable || busy" @click="preview()">Confronta bozza e PHP proposto</MyButton><MyButton @click="exportDraft">Esporta richiesta JSON</MyButton><label>Importa per anteprima<input type="file" accept="application/json" :disabled="!data.writeEnabled" @change="importDraft"></label></div>
          <details><summary>File: acquisizione, creazione, spostamento</summary><p class="text-sm">Acquisizione esplicita di una dichiarazione radice statica. Il confronto precede ogni applicazione; nessuna modifica automatica ai file protetti.</p><label>Destinazione<input v-model="target" placeholder="routes/custom/application.php"></label><label>Genitore per nuovo file<input v-model="parent" placeholder="routes/web.php"></label><div class="flex flex-wrap gap-2"><MyButton :disabled="!data.writeEnabled || !node || node.kind === 'unknown'" @click="preview({ action: 'acquire', path, target, node: node.id })">Anteprima acquisizione</MyButton><MyButton :disabled="!data.writeEnabled" @click="preview({ action: 'create', path: target, parent, nodes: [] })">Anteprima nuovo file</MyButton><MyButton :disabled="!editable || !selected.length" @click="preview({ action: 'transfer', path, target, nodes: selected })">Anteprima trasferimento selezione</MyButton><MyButton :disabled="!editable" @click="preview({ action: 'move', path, target })">Anteprima rinomina/spostamento</MyButton><MyButton :disabled="!editable" @click="preview({ action: 'delete', path })">Anteprima elimina file vuoto</MyButton></div></details>
          <details><summary>Props native / struttura dichiarata</summary><pre class="max-h-80 overflow-auto text-xs">{{ node }}</pre></details>
        </div></template>
      </MySplit>
      <div v-if="tab === 'catalog'" class="overflow-auto"><table class="w-full text-left text-sm"><thead><tr><th>Ordine</th><th>Metodi / URI</th><th>Nome e azione</th><th>Middleware / origine</th></tr></thead><tbody><tr v-for="r in routes.slice(0, 500)" :key="r.order" class="border-b border-my-border"><td>{{ r.order }}</td><td>{{ r.methods.join('|') }} /{{ r.uri }}<br>{{ r.domain }}</td><td>{{ r.name }}<br>{{ r.action }}</td><td>{{ r.middleware }}<br>{{ r.classification }} · {{ r.source?.path ?? 'origine non dimostrata' }}</td></tr></tbody></table><p v-if="routes.length > 500">Mostrate 500 rotte: restringere la ricerca.</p></div>
      <MyPanel v-if="tab === 'inspect'" title="Route Inspector" subtitle="Match Laravel senza esecuzione HTTP, controller, middleware o model binding. Non certifica le autorizzazioni."><form class="flex flex-wrap gap-2" @submit.prevent="inspect"><select v-model="inspector.method"><option v-for="m in ['GET','HEAD','POST','PUT','PATCH','DELETE','OPTIONS']" :key="m">{{ m }}</option></select><input v-model="inspector.uri" aria-label="URI" placeholder="/example/123"><input v-model="inspector.host" aria-label="Hostname"><MyButton type="submit" :loading="busy" :disabled="busy">Individua rotta</MyButton></form><pre class="mt-3 max-h-96 overflow-auto text-xs">{{ inspection }}</pre></MyPanel>
      <MyPanel v-if="tab === 'controllers'" title="Controller e middleware" subtitle="Analisi statica su richiesta: i controller non vengono istanziati."><details open><summary>Controller HOST</summary><ul><li v-for="c in data.controllers" :key="c.path + c.class" class="border-b border-my-border p-2 text-sm">{{ c.class ?? c.path }} · {{ c.actions.join(', ') }} · {{ c.error ?? c.inherited }}</li></ul></details><details><summary>Alias, gruppi e priorità Laravel</summary><pre class="overflow-auto text-xs">{{ data.middleware }}</pre></details><fieldset :disabled="!data.writeEnabled" class="mt-3 grid gap-2 sm:grid-cols-2"><label>Classe completa<input v-model="generator.class"></label><label>Scheletro<select v-model="generator.type"><option v-for="type in ['simple','invokable','resource','apiResource']" :key="type">{{ type }}</option></select></label><MyButton @click="preview({ action: 'controller', ...generator })">Anteprima nuovo controller</MyButton><label>Nuova azione<input v-model="generator.method"></label><MyButton @click="preview({ action: 'action', ...generator })">Anteprima aggiunta azione</MyButton></fieldset><p class="mt-2 text-sm">Gli scheletri rispondono 501 finché non viene implementata la logica HOST; nessuna sovrascrittura di controller esistenti.</p></MyPanel>
      <MyPanel v-if="tab === 'preview'" title="Anteprima e conferma" subtitle="Le modifiche restano pendenti fino all’applicazione CLI del piano firmato."><template v-if="plan"><p>{{ plan.valid ? 'Piano valido nei limiti indicati' : 'Piano bloccato' }} · {{ plan.operations.length }} file · digest {{ plan.digest }}</p><ul class="my-2 text-sm"><li v-for="(issue, index) in plan.diagnostics" :key="index">{{ issue.level }} · {{ issue.message }}</li></ul><details v-for="o in plan.operations" :key="o.path" open><summary>{{ o.path }}</summary><pre class="max-h-96 overflow-auto text-xs">{{ o.diff }}</pre></details><details><summary>Prima / dopo: URI, nomi, azioni, middleware, autorizzazioni, domini, ordine</summary><pre class="max-h-96 overflow-auto text-xs">{{ { precedente: plan.previous, proposto: plan.proposed, routerNativo: plan.native } }}</pre></details><MyButton v-if="plan.diagnostics.some(i => i.level === 'warning')" :disabled="busy" @click="preview({ ...lastRequest, intentionalWarnings: plan.diagnostics.filter(i => i.level === 'warning').map(i => i.message) })">Dichiara intenzionali gli avvisi dopo averli verificati</MyButton><MyButton :disabled="!plan.valid || busy" @click="prepare">Conferma anteprima e prepara applicazione da console</MyButton><template v-if="prepared"><p class="mt-3">Piano preparato. Eseguire come DEVELOPER nel solo ambiente di sviluppo e confermare la modifica di sicurezza:</p><pre class="overflow-auto text-xs">clear
{{ prepared.command }} --acknowledge-security-change</pre></template></template><p v-else>Nessun piano. Le modifiche alla bozza invalidano l’anteprima precedente.</p></MyPanel>
      <details><summary>Note, limiti e documentazione</summary><p class="text-sm">ROUTES_API.md · PHP è l’unica fonte autorevole. Costrutti dinamici e contesti non dimostrabili restano in sola lettura. HEAD è implicito per GET. ADMIN effettivo è distinto dall’appartenenza esplicita al gruppo ADMIN. Cache e deploy sono responsabilità HOST. Dopo applicazione CLI rileggere i sorgenti; la verifica funzionale resta necessaria.</p><ul><li v-for="(issue, i) in data.issues" :key="i">{{ issue.path }} · {{ issue.message }}</li></ul></details>
    </template>
    <MyQuickHelp instance-id="administration.routes" :actions="actions" />
    <MyContextMenu :open="context" :position="contextPosition" :actions="actions.list().filter(a=>['add','duplicate','remove'].includes(a.id))" :label="'Azioni sulla selezione'" @close="context=false" @action="actions.execute($event)" />
  </section>
</template>
<style scoped>
.my-routes { color:var(--my-text); }
.my-routes label { display:flex; flex-direction:column; gap:.3rem; font-size:.875rem; }
.my-routes input:not([type=checkbox]), .my-routes textarea, .my-routes select { min-width:0; max-width:100%; border:1px solid var(--my-input-border); border-radius:.3rem; padding:.4rem; background:var(--my-input-background); color:var(--my-input-text); }
.my-routes button:disabled { cursor:not-allowed; color:var(--my-text-disabled); }
.my-routes button:focus-visible, .my-routes input:focus-visible, .my-routes select:focus-visible { outline:2px solid var(--my-primary); outline-offset:2px; }
.my-routes pre { white-space:pre; background:var(--my-surface); color:var(--my-text); padding:.75rem; }
</style>
