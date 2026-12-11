<!-- File: resources/js/Administration/MyAdministration.vue — 0.7.0 — 2026-12-08.
Dashboard MyAdmin/MyDeveloper condivisa. Props context (DTO autorizzato), sectionLoaders HOST opzionali, withLayout=true.
withLayout=false: solo contenuto; MyLayout antenato rilevato per evitarne la duplicazione. Misure delegate a MySplit.
Sezioni lazy, navigazione da catalogo backend; non autorizza operazioni, non esegue shell. API: ADMINISTRATION_API.md. -->
<script setup>
import { computed, defineAsyncComponent, ref, shallowRef, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { hasMySessionOwner } from '../Session/useMySession.js'
import MyLayout from '../Layout/MyLayout.vue'
import MyPanel from '../UI/MyPanel.vue'
import MyCard from '../UI/MyCard.vue'
import MyBadge from '../UI/MyBadge.vue'
import MyButton from '../UI/MyButton.vue'
import MySplit from '../UI/MySplit.vue'
import MyToolbar from '../UI/MyToolbar.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import { createActionCatalog } from '../UI/actionCatalog.js'
import { useMyInertia } from '../Inertia/useMyInertia.js'
import { MyDataApp } from '../Data/MyDataApp.js'
const props = defineProps({ context: { type: Object, required: true }, sectionLoaders: { type: Object, default: () => ({}) }, withLayout:{type:Boolean,default:true} })
const nestedLayout=hasMySessionOwner()
const hostLayout=computed(()=>props.withLayout&&!nestedLayout?MyLayout:'div')
const query = ref(''), helpOpen = ref(false), localCollapsed = ref(false), preference = shallowRef(null)
const shell = ref(null), shellHeight = ref(null), desktop = ref(true)
const preferenceKey = 'myvue.administration.sidebar_collapsed'
// Aggiunge soltanto la propria preferenza; non reinizializza il contesto applicativo/utente HOST.
watch(() => MyDataApp.getContext(), context => {
  preference.value = null
  if (!context.initialized || context.userKey === 'guest') return
  try {
    if (!MyDataApp.keys().includes(preferenceKey)) MyDataApp.init({ items: { [preferenceKey]: { default:false, scope:'user', lifetime:'permanent', storage:'local' } } })
    preference.value = MyDataApp.use(preferenceKey)
  } catch { /* HOST senza storage disponibile: sola preferenza volatile. */ }
}, { immediate:true })
const collapsed = computed({ get:() => preference.value ? preference.value.value === true : localCollapsed.value, set:value => { if(preference.value) preference.value.value=value; else localCollapsed.value=value } })
const workspace = computed(() => true)
const groupWorkspace = computed(() => ['groups','application-design'].includes(props.context.section.component))
const navigationSize = computed(() => collapsed.value?(desktop.value?60:48):desktop.value?216:240)
const sectionIcon = item => ({'application-design':'fa-sitemap',overview:'fa-house',users:'fa-users',groups:'fa-folder-tree',privileges:'fa-user-shield',routes:'fa-route',pages:'fa-file-lines',menus:'fa-bars',config:'fa-sliders',mail:'fa-envelope',session:'fa-clock',bootstrap:'fa-key',inertia:'fa-arrows-to-circle',modules:'fa-cubes',diagnostics:'fa-stethoscope'}[item.component] ?? 'fa-circle-dot')
let resizeObserver, frame
function measure() {
  cancelAnimationFrame(frame)
  frame=requestAnimationFrame(() => { desktop.value=window.innerWidth>=1024; if(shell.value) shellHeight.value=Math.max(0,(window.visualViewport?.height ?? window.innerHeight)-shell.value.getBoundingClientRect().top) })
}
watch(workspace, () => nextTick(measure))
onMounted(() => { measure(); window.addEventListener('resize',measure);window.visualViewport?.addEventListener('resize',measure);resizeObserver=new ResizeObserver(measure);resizeObserver.observe(shell.value) })
onBeforeUnmount(() => { cancelAnimationFrame(frame);resizeObserver?.disconnect();window.removeEventListener('resize',measure);window.visualViewport?.removeEventListener('resize',measure) })
const loaders = {
  'application-design': () => import('../ApplicationDesign/ApplicationDesign.vue'),
  privileges: () => import('./AdminPrivileges.vue'),
  inertia: () => import('../Inertia/MyInertiaInspector.vue'),
  pages: () => import('../Navigation/Administration/NavigationEditor.vue'), menus: () => import('../Navigation/Administration/NavigationEditor.vue'),
  routes: () => import('../Routes/MyRoutes.vue'),
  users: () => import('../Users/MyUsers.vue'), groups: () => import('../Groups/MyGroups.vue'),
  config: () => import('../Config/MyConfig.vue'), mail: () => import('../Mail/MyMail.vue'),
  session: () => import('./SessionSection.vue'), bootstrap: () => import('./BootstrapSection.vue'),
}
const components = new Map()
const component = computed(() => {
  const id = props.context.section.component, loader = props.sectionLoaders[id] ?? loaders[id]
  if (!loader) return null
  if (!components.has(id)) components.set(id, defineAsyncComponent(loader))
  return components.get(id)
})
const title = computed(() => props.context.section.component === 'overview' ? 'Admin' : props.context.dashboard === 'developer' ? 'MyDeveloper' : 'MyAdmin')
const navigation = computed(() => props.context.navigation.filter(item => !(props.context.navigation.some(n=>n.component==='application-design')&&['routes','pages','menus','inertia'].includes(item.component))).filter(item => `${item.title} ${item.description}`.toLocaleLowerCase().includes(query.value.toLocaleLowerCase())))
const settings = computed(() => query.value.trim() ? (props.context.settingsIndex ?? []).filter(item => `${item.title} ${item.key}`.toLocaleLowerCase().includes(query.value.toLocaleLowerCase())).slice(0, 15) : [])
const homeName = computed(() => 'myvue.' + props.context.dashboard)
const layout = computed(() => ({ ...props.context.layout, homeRoute: homeName.value, profileRoute: homeName.value, vociDiMenu: [] }))
const configCategories = computed(() => ['authentication','ldap'].includes(props.context.section.id) ? ['Auth'] : props.context.section.id === 'themes' ? ['Theme'] : [])
const cards = computed(() => (props.context.data.cards ?? []).filter(item=>!(props.context.navigation.some(n=>n.component==='application-design')&&['routes','pages','menus','inertia'].includes(item.component))).filter(item => item.id !== 'overview' && `${item.title} ${item.description}`.toLocaleLowerCase().includes(query.value.toLocaleLowerCase())))
const categories = computed(() => [...new Set(cards.value.map(item => item.category ?? 'Sistema'))])
const workspaceQuery=ref(''),statusFilter=ref(''),refreshing=ref(false),refreshError=ref(''),inertia=useMyInertia()
watch(()=>props.context.section.id,()=>{workspaceQuery.value='';statusFilter.value='';refreshError.value=''})
const matches=value=>String(value??'').toLocaleLowerCase().includes(workspaceQuery.value.toLocaleLowerCase())
const filteredCards=computed(()=>cards.value.filter(item=>matches(item.title+' '+item.description)))
const moduleRows=computed(()=>(props.context.data.modules??[]).filter(item=>matches(item.id+' '+item.instructions)&&(!statusFilter.value||(statusFilter.value==='active'?item.active:!item.active))))
const diagnosticRows=computed(()=>(props.context.data.diagnostics??[]).filter(item=>matches(item.item+' '+item.detail)&&(!statusFilter.value||item.status===statusFilter.value)))
const diagnosticStatuses=computed(()=>[...new Set((props.context.data.diagnostics??[]).map(row=>row.status))])
async function refreshWorkspace(){if(refreshing.value)return;refreshing.value=true;refreshError.value='';try{await inertia.reloadProps(['myvueAdministration'],{fresh:true})}catch{refreshError.value='Informazioni non aggiornate. Controlla la connessione e le autorizzazioni della sezione; nessuna riparazione è stata eseguita.'}finally{refreshing.value=false}}
const workspaceActions=createActionCatalog([
 {id:'refresh',label:'Aggiorna informazioni',icon:'fa-rotate',toolbar:true,enabled:()=>!refreshing.value,reason:()=>'Aggiornamento già in corso.',run:refreshWorkspace,help:{description:'Rilegge lo stato dal backend senza installare o riparare moduli'}},
 {id:'clear',label:'Azzera filtri',icon:'fa-filter-circle-xmark',toolbar:true,enabled:()=>!!workspaceQuery.value||!!statusFilter.value,reason:()=>'Nessun filtro attivo.',run:()=>{workspaceQuery.value='';statusFilter.value=''}},
],()=>null)

</script>
<template>
  <Head :title="title + ' · ' + context.section.title" />
  <component :is="hostLayout" v-bind="withLayout && !nestedLayout ? layout : {}">
    <div data-myvue-root ref="shell" class="my-administration admin-shell mx-auto max-w-[100rem] p-3 sm:px-5 sm:py-4" :class="workspace && 'is-workspace'" :style="workspace && shellHeight ? {height:shellHeight+'px'} : undefined" :data-admin-workspace="workspace">
      <header class="admin-heading mb-3 flex shrink-0 flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
          <span class="my-semantic-icon !h-10 !w-10 text-lg" :data-tone="context.dashboard==='developer'?'developer':'info'"><i class="fa-solid fa-shield-halved" aria-hidden="true" /></span>
          <div class="min-w-0"><nav aria-label="Percorso amministrativo" class="mb-0.5 flex items-center gap-2 text-xs text-my-muted"><Link :href="context.returnUrl ?? '/'" class="hover:underline">Applicativo</Link><span aria-hidden="true">/</span><Link :href="context.navigation.find(n=>n.component==='overview')?.url ?? context.returnUrl ?? '/'" class="hover:underline">{{ title }}</Link></nav><h1 class="truncate text-xl font-semibold tracking-tight">{{ context.section.title }}</h1></div>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-sm">
          <i class="fa-regular fa-user text-my-muted" aria-hidden="true" /><span>{{ context.user.label }}</span>
          <span v-if="context.groups?.isDeveloper" class="my-semantic-icon !h-auto !w-auto gap-1 px-2 py-1 text-[11px] font-semibold" data-tone="developer"><i class="fa-solid fa-code" aria-hidden="true" />DEVELOPER</span><MyBadge v-if="context.groups?.isAdmin" color="info" size="sm">ADMIN</MyBadge>
          <Link :href="context.returnUrl ?? '/'" class="ml-1 inline-flex items-center gap-1.5 rounded-md px-2 py-1.5 text-xs hover:bg-my-surface-alt focus-visible:outline focus-visible:outline-my-focus"><i class="fa-solid fa-arrow-left" aria-hidden="true" />Torna all’applicativo</Link>
          <MyButton variant="ghost" size="sm" title="Guida alla sezione" aria-label="Guida alla sezione" :aria-expanded="helpOpen" @click="helpOpen=!helpOpen"><i class="fa-regular fa-circle-question" aria-hidden="true" /></MyButton>
        </div>
      </header>
      <div v-if="helpOpen" class="mb-3 shrink-0 rounded-lg bg-my-info-surface px-3 py-2 text-sm text-my-on-info-surface" role="region" aria-label="Aiuto contestuale"><p class="font-medium">{{ context.section.title }}</p><p>{{ context.section.description }}</p><p class="mt-1 text-xs">Seleziona una voce nel menu per cambiare sezione. Le azioni disponibili dipendono dalle tue prerogative; la guida con il punto interrogativo nei singoli strumenti descrive le operazioni specifiche.</p></div>
      <details v-if="context.bootstrapNotice" class="mb-3 shrink-0 rounded-lg border border-my-border bg-my-warning-surface px-3 py-2 text-my-on-warning-surface">
        <summary class="my-notice-summary cursor-pointer text-xs font-medium"><i class="fa-solid my-icon fa-key" aria-hidden="true" />Account iniziali: verifica la sostituzione con le identità effettive</summary><p class="mt-2 text-sm">{{ context.bootstrapNotice }}</p><Link v-if="context.navigation.find(n=>n.component==='bootstrap')" :href="context.navigation.find(n=>n.component==='bootstrap').url" class="mt-2 inline-flex items-center gap-1 text-xs underline">Gestisci gli account iniziali<i class="fa-solid fa-arrow-right" aria-hidden="true" /></Link>
      </details>
      <MySplit class="admin-workarea min-h-0 flex-1" orientation="auto" :breakpoint="1024" :gap="0" :resizable="desktop && !collapsed" persistence-key="administration.navigation" :persistent="desktop && !collapsed" :first-size="navigationSize" :preserve-first-size="true" :min-first-size="collapsed?(desktop?60:48):(desktop?190:96)" :max-first-size="collapsed?(desktop?60:48):(desktop?'40%':'45%')" :min-second-size="desktop?320:160">
        <template #first>
        <aside class="admin-sidebar h-full overflow-auto rounded-lg border border-my-border bg-my-surface p-2 text-my-text" :data-collapsed="collapsed">
          <div class="flex items-center justify-between gap-1"><span class="admin-nav-label px-2 text-[11px] font-semibold uppercase tracking-wide text-my-muted">Navigazione</span><MyButton variant="ghost" size="sm" :title="collapsed?'Espandi menu':'Comprimi menu'" :aria-label="collapsed?'Espandi menu amministrativo':'Comprimi menu amministrativo'" :aria-expanded="!collapsed" aria-controls="myvue-administration-navigation" @click="collapsed=!collapsed"><i class="fa-solid" :class="collapsed?'fa-angles-right':'fa-angles-left'" aria-hidden="true" /></MyButton></div>
          <label class="admin-nav-search mt-2 block"><span class="sr-only">Cerca sezioni e impostazioni</span><input v-model="query" type="search" placeholder="Cerca una sezione…" class="w-full rounded-md border border-my-input-border bg-my-input-background p-2 text-xs text-my-input-text" /></label>
          <nav id="myvue-administration-navigation" class="admin-navigation mt-2 flex flex-wrap gap-0.5" aria-label="Sezioni amministrative"><Link v-for="item in navigation" :key="item.id" :href="item.url" class="my-selectable flex min-h-9 items-center gap-2 rounded-md px-2 text-sm" :data-selected="item.id===context.section.id" :aria-current="item.id===context.section.id?'page':undefined" :aria-label="item.title" :title="item.title+' · '+item.description"><i class="fa-solid my-icon !h-6 !w-6 text-[13px]" :data-tone="item.component==='groups'?'folder':item.component==='privileges'?'developer':item.id===context.section.id?'primary':undefined" :class="sectionIcon(item)" aria-hidden="true" /><span class="admin-nav-label min-w-0 flex-1 truncate">{{ item.title }}</span></Link></nav>
          <div v-if="settings.length" class="admin-nav-search mt-3 border-t border-my-border pt-2"><h2 class="px-2 text-xs font-semibold">Impostazioni</h2><Link v-for="item in settings" :key="item.key" :href="item.url" class="my-2 block px-2 text-xs underline">{{ item.title }}</Link></div>
          <p v-if="!navigation.length" class="mt-3 text-xs">Nessuna sezione corrispondente.</p>
        </aside>
        </template>
        <template #second>
        <section aria-label="Area operativa amministrativa" class="min-w-0" :class="groupWorkspace?'flex h-full min-h-0 flex-col overflow-hidden':'h-full min-h-0 space-y-4 overflow-auto'">
          <template v-if="['overview','modules','diagnostics'].includes(context.section.component)">
            <MyToolbar class="!gap-2 !rounded-lg !px-2 !py-1.5"><template #left><MyButton v-for="a in workspaceActions.list(undefined,true)" :key="a.id" size="sm" variant="ghost" :disabled="!a.enabled" :loading="refreshing && a.id==='refresh'" :title="a.enabled?a.label:a.reason" :aria-label="a.label" @click="workspaceActions.execute(a.id)"><i class="fa-solid my-action-icon" :class="a.icon" :data-disabled="!a.enabled" aria-hidden="true" /></MyButton></template><template #center><input v-model="workspaceQuery" type="search" placeholder="Cerca nella sezione…" aria-label="Cerca nella sezione amministrativa" class="min-w-0 flex-1 rounded border border-my-input-border bg-my-input-background p-2 text-sm text-my-input-text" /><select v-if="context.section.component==='modules'" v-model="statusFilter" aria-label="Stato del modulo" class="rounded border border-my-input-border bg-my-input-background p-2 text-sm text-my-input-text"><option value="">Tutti i moduli</option><option value="active">Attivi</option><option value="inactive">Non attivi</option></select><select v-if="context.section.component==='diagnostics'" v-model="statusFilter" aria-label="Esito della verifica" class="rounded border border-my-input-border bg-my-input-background p-2 text-sm text-my-input-text"><option value="">Tutti gli esiti</option><option v-for="status in diagnosticStatuses" :key="status">{{ status }}</option></select></template></MyToolbar>
            <p v-if="refreshError" role="alert" class="rounded bg-my-danger-surface p-3 text-my-on-danger-surface">{{ refreshError }}</p>
          </template>
          <component :is="component" v-if="component" :key="context.dashboard + ':' + context.section.id" :endpoints="context.endpoints" :categories="configCategories" :initial-category="context.initialCategory" />
          <template v-else-if="context.section.component === 'overview'">
            <MyPanel :title="context.data.appName" subtitle="Stato e collegamenti autorizzati">
              <div class="flex flex-wrap items-center gap-2"><MyBadge color="info">{{ context.data.status }}</MyBadge><span class="text-sm">Autenticazione {{ context.data.accounts.mode }}</span></div><details v-if="context.data.alerts.length" class="mt-3 rounded bg-my-warning-surface p-3 text-sm text-my-on-warning-surface" open><summary>Attenzioni da verificare · {{ context.data.alerts.length }}</summary><ul class="mt-2 list-inside list-disc"><li v-for="alert in context.data.alerts" :key="alert">{{ alert }}</li></ul></details>
              <details class="mt-3 text-sm"><summary>Versioni e distribuzione</summary><dl v-if="context.data.versions" class="mt-3 grid grid-cols-2 gap-2"><template v-for="(value, key) in context.data.versions" :key="key"><dt>{{ key }}</dt><dd>{{ value ?? 'non rilevata' }}</dd></template></dl>
              <p v-if="context.data.distribution" class="mt-3">Distribuzione: {{ context.data.distribution.declared }} · {{ context.data.distribution.observed }}</p></details>
            </MyPanel>
            <section v-for="category in categories.filter(category=>filteredCards.some(card=>(card.category??'Sistema')===category))" :key="category" class="space-y-3">
              <h2 class="text-lg font-semibold">{{ category }}</h2>
              <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <MyCard v-for="item in filteredCards.filter(card => (card.category ?? 'Sistema') === category)" :key="item.id" :aria-disabled="!item.enabled">
                  <div class="flex items-start gap-2"><i :class="item.category === 'Sviluppo' ? 'fa-solid fa-code' : item.category === 'Configurazione' ? 'fa-solid fa-sliders' : 'fa-solid fa-layer-group'" aria-hidden="true" /><h3 class="font-semibold"><Link v-if="item.enabled" :href="item.url" class="underline">{{ item.title }}</Link><span v-else>{{ item.title }}</span></h3></div>
                  <p class="my-2 text-sm">{{ item.description }}</p>
                  <MyBadge :color="item.enabled ? 'success' : 'secondary'" size="sm">{{ item.enabled ? 'Disponibile' : 'Non disponibile' }}</MyBadge>
                  <p class="mt-2 text-sm">{{ item.reason }}</p>
                </MyCard>
              </div>
            </section>
          </template>
          <MyPanel v-else-if="context.section.component === 'modules'" title="Moduli e prerequisiti" subtitle="Consultazione: nessun comando Composer o intervento automatico">
            <p class="mb-3 text-sm text-my-muted">Installato, selezionato e attivo sono stati distinti. L’attivazione avviene attraverso l’installer autorizzato; questa pagina non modifica il sistema.</p>
            <article v-for="module in moduleRows" :key="module.id" class="border-b border-my-border py-3"><div class="flex flex-wrap items-center gap-2"><i class="fa-solid fa-cubes my-icon" aria-hidden="true" /><h2 class="font-semibold">{{ module.id }}</h2><MyBadge :color="module.active?'success':module.selected?'warning':'secondary'" size="sm">{{ module.active?'Attivo':module.selected?'Selezionato, non attivo':module.available?'Disponibile':'Non disponibile' }}</MyBadge></div><p class="mt-2 text-sm">{{ module.instructions }}</p><details class="mt-2 text-xs"><summary>Dipendenze e prerequisiti · {{ module.requires.length }}</summary><p>{{ module.requires.join(', ')||'Nessuna dipendenza aggiuntiva' }}</p></details><ul v-if="module.issues.length" class="mt-2 rounded bg-my-warning-surface p-2 text-sm text-my-on-warning-surface"><li v-for="issue in module.issues" :key="issue">{{ issue }}</li></ul></article><p v-if="!moduleRows.length" class="py-4 text-sm">Nessun modulo corrisponde ai filtri.</p>
          </MyPanel>
          <MyPanel v-else-if="context.section.component === 'diagnostics'" title="Diagnostica" subtitle="Stessi servizi di myvue:doctor; verifiche statiche, nessuna riparazione">
            <p class="mb-3 text-sm text-my-muted">Le verifiche descrivono lo stato rilevato. Non eseguono riparazioni né certificano il collaudo funzionale.</p><div v-for="(row,index) in diagnosticRows" :key="index" class="flex items-start gap-3 border-b border-my-border py-3"><MyBadge :color="row.status==='OK'?'success':row.status==='ERROR'?'danger':row.status==='WARNING'?'warning':'info'" size="sm">{{ row.status }}</MyBadge><div class="min-w-0"><strong class="text-sm">{{ row.item }}</strong><p class="mt-1 break-words text-sm">{{ row.detail }}</p></div></div><p v-if="!diagnosticRows.length" class="py-4 text-sm">Nessuna verifica corrisponde ai filtri.</p>
          </MyPanel>
          <p v-else role="alert">Componente della sezione non registrato nel wrapper HOST.</p>
          <MyQuickHelp v-if="['overview','modules','diagnostics'].includes(context.section.component)" :instance-id="'administration.'+context.section.component" :actions="workspaceActions" />

        </section>
        </template>
      </MySplit>
    </div>
  </component>
</template>

<style scoped>
.admin-shell.is-workspace { display:flex; flex-direction:column; min-height:0; }
.admin-sidebar { min-width:0; overflow-x:hidden; }
.admin-navigation { min-width:0; width:100%; }
.admin-navigation a { min-width:0; width:100%; max-width:100%; padding-inline:.65rem; }
.admin-nav-label { line-height:1.25; }
@media (min-width:1024px) {
  .admin-navigation { flex-direction:column; }
  .admin-sidebar[data-collapsed="true"] .admin-nav-label { position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%); white-space:nowrap; }
  .admin-sidebar[data-collapsed="true"] .admin-nav-search { display:none; }
  .admin-sidebar[data-collapsed="true"] .admin-navigation a { justify-content:center; padding-inline:0; }
}
@media (max-width:1023px) {
  .admin-sidebar[data-collapsed="true"] .admin-navigation, .admin-sidebar[data-collapsed="true"] .admin-nav-search { display:none; }
  .admin-navigation a { flex:1 0 auto; width:auto; }
}
</style>
