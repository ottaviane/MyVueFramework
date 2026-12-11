<!--
File: resources/js/Config/MyConfig.vue
Versione componente: 0.4.1 — Aggiornamento: 2026-12-08
Categorie: value esplicito mantiene l’identificativo del catalogo distinto dall’etichetta tradotta.
Editor specializzati estensibili tramite props editors {key: componente}; theme.active usa MyThemeSelector.
Scopo: Configuratore amministrativo riutilizzabile HOST; catalogo dinamico, draft RAM, preview/CAS/Gate backend.
Props: mailEndpoints {checkUrl,testUrl} opzionali, endpoints {publicUrl,adminUrl}, httpClient Axios HOST, categories [], initialCategory '', readonly false.
Eventi: loaded/saved/reset/error/conflict con metadati minimali; slot header/footer. Nessun is_admin o dipendenza Tester.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
-->
<script setup>
import { computed, onMounted, onBeforeUnmount, reactive, ref } from 'vue'
import MyConfig from './MyConfig.js'
import MyThemeSelector from '../Theme/MyThemeSelector.vue'
import MyTheme from '../Theme/MyTheme.js'
import MyModal from '../Modal/MyModal.js'
import MyButton from '../UI/MyButton.vue'
import MyPanel from '../UI/MyPanel.vue'
import MyMail from '../Mail/MyMail.vue'
import MyToolbar from '../UI/MyToolbar.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import { createActionCatalog } from '../UI/actionCatalog.js'

const props = defineProps({
    mailEndpoints: { type: Object, default: () => ({}) },
    editors: { type: Object, default: () => ({}) },
    endpoints: { type: Object, default: () => ({}) }, httpClient: { type: [Object, Function], default: null },
    categories: { type: Array, default: () => [] }, initialCategory: { type: String, default: '' }, readonly: { type: Boolean, default: false },
})
const editors = computed(() => ({ 'theme.active': MyThemeSelector, ...props.editors }))
const emit = defineEmits(['loaded', 'saved', 'reset', 'error', 'conflict'])
let active = true
onBeforeUnmount(() => { active = false })
const snapshot = ref(null), pending = ref(false), error = ref(''), category = ref(props.initialCategory)
const draft = reactive({}), resets = reactive(new Set()), query=ref(''), notice=ref('')
const categoryTitle=value=>({Auth:'Autenticazione',Session:'Sessioni',Mail:'Posta',Theme:'Tema',Layout:'Layout',Components:'Componenti',Pages:'Pagine',Groups:'Gruppi',Inertia:'Contesto Inertia',Notifications:'Notifiche',Modal:'Finestre di dialogo',Files:'File'}[value]??value)
const categories = computed(() => [...new Set((snapshot.value?.definitions ?? []).map(d => d.category))].filter(c => !props.categories.length || props.categories.includes(c)).sort())
const visible = computed(() => (snapshot.value?.definitions ?? []).filter(d => d.category === category.value && (d.key+' '+d.title+' '+d.description).toLocaleLowerCase().includes(query.value.toLocaleLowerCase())))
const writable = computed(() => !props.readonly && snapshot.value?.status === 'ready' && snapshot.value?.capabilities?.manage)
const locked = key => !writable.value || snapshot.value?.locked.includes(key)
const changes = () => (snapshot.value?.definitions ?? []).flatMap(d => resets.has(d.key) ? [{ key: d.key, op: 'reset' }]
    : JSON.stringify(draft[d.key]) !== JSON.stringify(snapshot.value.values[d.key]) ? [{ key: d.key, op: 'set', value: draft[d.key] }] : [])
function report(failure) {
    const reason = failure.reason ?? 'request-failed'
    if ([401, 403].includes(failure.httpStatus)) { if (snapshot.value) snapshot.value.capabilities.manage = false; MyTheme.cancelPreview() }
    error.value = reason === 'revision-conflict' ? 'Configurazione modificata da un altro amministratore. Rileggi prima di applicare nuovamente.'
        : ({forbidden:'Non sei autorizzato a questa operazione.',locked:'Il parametro è vincolato dall’applicativo e non può essere modificato qui.','catalog-upgrade-required':'Il catalogo deve essere attivato da console prima di salvare.','invalid-value':'Il valore non rispetta le regole del parametro. Controlla limiti e valori ammessi.','http-client-required':'Il client HTTP fornito dall’applicativo non è compatibile. Predisporre un client Axios con il metodo create.', 'invalid-response':'Il server non ha restituito lo snapshot MyConfig previsto. Verifica endpoint, sessione e risposta HTTP.', 'endpoint-required':'L’integrazione HOST non ha fornito l’endpoint MyConfig. Controlla il wrapper e lo stato dell’installer.','storage-unavailable':'Archivio MyConfig non disponibile. Controlla schema e connessione.'}[reason]??'Operazione non confermata. Rileggi i valori dal server prima di ripetere una modifica.')
    emit(reason === 'revision-conflict' ? 'conflict' : 'error', { reason, httpStatus: failure.httpStatus ?? null })
}
async function read() {
    const value = await MyConfig.loadAdmin()
    if (!active) return
    MyTheme.cancelPreview()
    snapshot.value = value
    for (const key of Object.keys(draft)) delete draft[key]
    Object.assign(draft, value.values); resets.clear()
    if (!categories.value.includes(category.value)) category.value = categories.value[0] ?? ''
    emit('loaded', { revision: value.revision })
}
async function run(action) {
    if (pending.value) return
    pending.value = true; error.value = ''; notice.value=''
    try { await action() } catch (failure) { if (active) report(failure) } finally { pending.value = false }
}
async function save() {
    const batch = changes()
    if (!batch.length) return
    const plan = await MyConfig.preview(batch, snapshot.value.revision)
    if (!active) return
    if (!await MyModal.confirm({ title: 'Applicare MyConfig?', message: `Saranno modificate ${plan.changes.length} impostazioni. Le modifiche alla sessione reale valgono secondo la policy HOST.`, persistent: true })) { MyTheme.cancelPreview(); return }
    if (!active) return
    const result = await MyConfig.apply(batch, snapshot.value.revision)
    emit(batch.some(c => c.op === 'reset') ? 'reset' : 'saved', { keys: result.keys, revision: result.token })
    try { await read(); notice.value='Configurazione salvata.' } catch { notice.value='Salvataggio confermato. Rileggi la vista prima di effettuare altre modifiche.' }
}
async function exportConfig() {
    const exported = await MyConfig.export()
    if (!active) return
    const blob = new Blob([JSON.stringify(exported, null, 2)], { type: 'application/json' })
    const objectUrl = URL.createObjectURL(blob)
    try { const a = document.createElement('a'); a.href = objectUrl; a.download = 'myvue-config.json'; a.click() }
    finally { setTimeout(() => URL.revokeObjectURL(objectUrl), 1000) }
}
async function importConfig(event) {
    const file = event.target.files?.[0]; event.target.value = ''
    if (!file) return
    if (file.size > (snapshot.value?.maxImportBytes ?? 1048576)) throw Object.assign(new Error(), { reason: 'payload-too-large' })
    let document
    try { document = JSON.parse(await file.text()) } catch { throw Object.assign(new Error(), { reason: 'invalid-import' }) }
    const plan = await MyConfig.import(document, { dryRun: true, expectedRevision: snapshot.value.revision })
    if (!active) return
    if (!await MyModal.confirm({ title: 'Importare MyConfig?', message: `Applicare ${plan.changes.length} modifiche validate dal server?`, persistent: true })) return
    if (!active) return
    await MyConfig.import(document, { dryRun: false, expectedRevision: snapshot.value.revision }); await read()
    emit('saved', { keys: plan.changes.map(c => c.key), revision: snapshot.value.revision })
}
onMounted(() => run(async () => { MyConfig.configure({ ...props.endpoints, ...(props.httpClient ? { httpClient: props.httpClient } : {}) }); await read() }))
async function reload(){await run(async()=>{if(!changes().length||await MyModal.confirm({title:'Scartare le modifiche locali?',message:'Le modifiche non applicate verranno perse. I valori salvati rimangono invariati.'}))await read()})}
const actions=createActionCatalog([
 {id:'refresh',label:'Rileggi valori',icon:'fa-rotate',toolbar:true,enabled:()=>!pending.value,run:reload,help:{description:'Rileggi valori e revisione effettivi dal server'}},
 {id:'export',label:'Esporta configurazione',icon:'fa-download',toolbar:true,visible:()=>!!snapshot.value?.capabilities?.export,enabled:()=>!pending.value,run:()=>run(exportConfig)},
 {id:'save',label:'Confronta e applica…',icon:'fa-floppy-disk',tone:'success',toolbar:true,shortcut:'Ctrl+S',enabled:()=>!pending.value&&!!writable.value&&changes().length>0,reason:()=>'Occorrono modifiche valide e autorizzazione alla gestione.',run:()=>run(save),help:{description:'Confronta le modifiche e conferma prima del salvataggio'}},
],()=>null)
const categoryNote=computed(()=>category.value==='Auth'?'Autenticazione: LOCAL/LDAP, identificativo e funzionalità opzionali. L’origine dell’identità e le autorizzazioni restano controllate dal backend; nessuna password o credenziale LDAP è gestita qui.':category.value==='Session'?'Queste impostazioni riguardano la sessione reale Laravel. Controlla unità e momento di efficacia prima di applicare.':category.value==='Mail'?'Credenziali SMTP nella configurazione privata HOST. La verifica e l’invio di prova non garantiscono la consegna finale.':'Le modifiche sono generali; preferenze personali e props esplicite prevalgono soltanto dove consentito.')

const activeCommand=ref('refresh')
</script>

<template>
    <MyPanel @keydown="actions.keydown" title="Configurazione" subtitle="Personalizzazioni generali del framework">
        <slot name="header" />
        <p class="mb-4 text-sm text-my-muted">Le modifiche rimangono in memoria fino alla conferma. Le preferenze personali e le props esplicite possono prevalere sui valori generali ammessi.</p>
        <p v-if="error" role="alert" class="mb-4 rounded border border-my-danger bg-my-danger-surface p-3 text-my-on-danger-surface">{{ error }}</p>
        <p v-if="snapshot?.catalogMismatch" class="mb-4 rounded bg-my-warning-surface p-3 text-my-on-warning-surface">Catalogo aggiornato: attivare lo schema dalla console dopo la validazione. Le modifiche amministrative sono sospese.</p>
        <p v-if="snapshot && snapshot.status !== 'ready'" class="mb-4 rounded bg-my-warning-surface p-3 text-my-on-warning-surface">Configurazione persistente non disponibile o non inizializzata. Nessuna migration viene eseguita da questa interfaccia.</p>
        <MyToolbar class="!gap-2 !rounded-lg !px-2 !py-1.5"><template #left><MyButton v-for="a in actions.list(undefined,true)" :key="a.id" size="sm" variant="ghost" :disabled="!a.enabled" :loading="pending && activeCommand===a.id" :title="a.enabled?a.label:a.reason" :aria-label="a.label" @click="activeCommand=a.id;actions.execute(a.id)"><i class="fa-solid my-action-icon" :class="a.icon" :data-tone="a.tone" :data-disabled="!a.enabled" aria-hidden="true" /></MyButton></template><template #center><label class="text-sm">Categoria <select v-model="category" class="rounded border border-my-input-border bg-my-input-background p-2 text-my-input-text" :disabled="pending"><option v-for="item in categories" :key="item" :value="item">{{ categoryTitle(item) }}</option></select></label><input v-model="query" type="search" placeholder="Cerca parametro…" aria-label="Cerca nella categoria" class="min-w-0 flex-1 rounded border border-my-input-border bg-my-input-background p-2 text-sm text-my-input-text" /></template><template #right><label v-if="writable && snapshot?.capabilities?.import" class="cursor-pointer text-xs">Importa per confronto<input type="file" accept="application/json,.json" :disabled="pending" @change="event=>run(()=>importConfig(event))" /></label></template></MyToolbar>
        <p class="my-3 text-sm text-my-muted">{{ categoryNote }}</p>
        <p v-if="notice" role="status" class="my-3 rounded bg-my-success-surface p-3 text-my-on-success-surface">{{ notice }}</p>
        <details v-if="changes().length" class="my-3 rounded border border-my-border p-3" open><summary>{{ changes().length }} modifiche in attesa di salvataggio</summary><ul class="mt-2 space-y-1 text-sm"><li v-for="change in changes()" :key="change.key"><strong>{{ snapshot.definitions.find(d=>d.key===change.key)?.title||change.key }}</strong>: {{ JSON.stringify(snapshot.values[change.key]) }} → {{ JSON.stringify(change.op==='reset'?snapshot.baseline[change.key]:change.value) }}<span v-if="change.op==='reset'"> (predefinito)</span></li></ul></details>
        <p v-if="snapshot && !visible.length" role="status" class="py-4 text-sm text-my-muted">Nessun parametro corrisponde alla ricerca in questa categoria.</p>
        <div class="space-y-4">
            <section v-for="d in visible" :key="d.key" class="border-b border-my-border py-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <label :for="`config-${d.key}`" :title="d.tooltip || d.description" class="block font-semibold">{{ d.title || d.description }}</label>
                        <p v-if="d.title" class="mt-1 text-sm">{{ d.description }}</p>
                        <p v-if="d.examples?.length" class="mt-1 text-xs text-my-muted">Esempio: {{ d.examples.join(' · ') }}</p>
                        <details class="mt-1 text-xs text-my-muted"><summary>Riferimento tecnico</summary><code>{{ d.key }}</code></details>
                        <component v-if="editors[d.key]" :is="editors[d.key]" v-model="draft[d.key]" mode="draft" :definition="d" :saved-value="snapshot.values[d.key]" :default-value="snapshot.baseline[d.key]" :readonly="locked(d.key)" :busy="pending" @update:model-value="resets.delete(d.key)" @reset="resets.add(d.key); draft[d.key] = snapshot.baseline[d.key]" @cancel="resets.delete(d.key); draft[d.key] = snapshot.values[d.key]" @apply="run(save)" />
                        <select v-else-if="d.rules.enum" :id="`config-${d.key}`" v-model="draft[d.key]" :disabled="pending || locked(d.key)" class="mt-2 block w-full rounded border border-my-input-border bg-my-input-background p-2 text-my-input-text" @change="resets.delete(d.key)"><option v-for="value in d.rules.enum" :key="value">{{ value }}</option></select>
                        <input v-else-if="d.type === 'boolean'" :id="`config-${d.key}`" v-model="draft[d.key]" type="checkbox" :disabled="pending || locked(d.key)" class="mt-2" @change="resets.delete(d.key)">
                        <input v-else-if="['integer','number'].includes(d.type)" :id="`config-${d.key}`" v-model.number="draft[d.key]" type="number" :min="d.rules.min" :max="d.rules.max" :disabled="pending || locked(d.key)" class="mt-2 block w-full rounded border border-my-input-border bg-my-input-background p-2 text-my-input-text" @input="resets.delete(d.key)">
                        <input v-else :id="`config-${d.key}`" v-model="draft[d.key]" type="text" :disabled="pending || locked(d.key)" class="mt-2 block w-full rounded border border-my-input-border bg-my-input-background p-2 text-my-input-text" @input="resets.delete(d.key)">
                        <p class="mt-2 text-xs text-my-muted">Fonte: {{ snapshot.sources[d.key] }} · predefinito: {{ JSON.stringify(snapshot.baseline[d.key]) }} · unità: {{ d.unit }} · {{ d.apply_mode }}</p>
                        <p v-if="locked(d.key)" class="rounded bg-my-warning-surface p-2 text-xs text-my-on-warning-surface">Sola lettura: autorizzazione, lock o capacità HOST.</p>
                    </div>
                    <MyButton v-if="!editors[d.key]" size="sm" variant="ghost" :title="locked(d.key)?'Parametro vincolato o autorizzazione mancante':'Ripristina il valore predefinito nella bozza'" :disabled="pending || locked(d.key)" @click="resets.add(d.key); draft[d.key] = snapshot.baseline[d.key]">Ripristina predefinito</MyButton>
                </div>
            </section>
        </div>
        <MyMail v-if="category === 'Mail' && mailEndpoints.checkUrl && !readonly" class="mt-4" :endpoints="mailEndpoints" :http-client="httpClient" />
        <MyQuickHelp instance-id="administration.config" :actions="actions" />
        <slot name="footer" />
    </MyPanel>
</template>
