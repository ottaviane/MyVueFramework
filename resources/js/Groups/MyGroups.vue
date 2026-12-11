<!-- File: resources/js/Groups/MyGroups.vue — Versione componente: 0.7.1 — 2026-12-07.
Esploratore contestuale gruppi/utenti; MySplit, MyToolbar, MyTree, MyContextMenu e MyModal.
Props endpoints {baseUrl}, httpClient opzionale; eventi loaded/changed/error preservati.
Misure persistenti delegate a MySplit (groups.workspace), nessuno storage consumer.
Motore e autorizzazioni esclusivamente backend. Interazioni: GROUPS_API.md. -->
<script setup>
import { themePortal } from '../Theme/catalog.js'
const portalTarget = themePortal()

import { computed, ref, shallowRef, nextTick, watch, onMounted, onBeforeUnmount } from 'vue'
import MySplit from '../UI/MySplit.vue'
import MyToolbar from '../UI/MyToolbar.vue'
import MyButton from '../UI/MyButton.vue'
import MyTree from '../UI/MyTree.vue'
import MyContextMenu from '../UI/MyContextMenu.vue'
import MyModal from '../Modal/MyModal.vue'
import MyBadge from '../UI/MyBadge.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import { useMyBusy } from '../Busy/useMyBusy.js'
import { useGroupsExplorer } from './useGroupsExplorer.js'
const props=defineProps({endpoints:{type:Object,required:true},httpClient:{type:[Object,Function],default:null}})
const emit=defineEmits(['loaded','changed','error'])
const {busyScope,model,groups,caps,nodes,current,chosen,detail,selected,expanded,busy,stale,error,notice,search,dragHint,modal,menu,form,association,picked,associationSearch,importPreview,actions,execute,select,toggle,context,activate,drop,dragover,keydown,save,read,findUsers,closeModal,answer,dragstart,dragend}=useGroupsExplorer(props,emit)
const busyArea=ref(null),busyFocus=ref(null)
const operationView=useMyBusy(busyScope,null,{areaRef:busyArea,focusRef:busyFocus})
const toolbar=computed(()=>actions.list(current.value,true)), contextActions=computed(()=>actions.list(menu.node??current.value))
const dialog=ref(null), parentPath=computed(()=>groups.value.find(g=>g.uuid===form.parent_uuid)?.path??'/')
const pathPreview=computed(()=>parentPath.value.replace(/\/$/,'')+'/'+(form.slug!==form.originalSlug&&form.slug?form.slug:form.name?.normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim().toUpperCase().replace(/[^A-Z0-9]+/g,'_').replace(/^_|_$/g,'')||'NUOVO_GRUPPO'))
const enumChanged=computed(()=>!!form.uuid&&form.enum_key!==form.originalEnum)
const explorer = ref(null), standaloneHeight = ref(null)
const groupTone = computed(() => chosen.value?.is_system ? chosen.value.enum_key==='DEVELOPER'?'developer':'info' : 'folder')
let heightObserver, resizeFrame
function measureExplorer() {
  cancelAnimationFrame(resizeFrame)
  resizeFrame=requestAnimationFrame(() => {
    if(!explorer.value)return
    const administration=explorer.value.closest('[data-admin-workspace="true"]')
    // Il layout condiviso assegna l'altezza; fuori da esso misurare il viewport reale.
    standaloneHeight.value=administration&&window.matchMedia('(min-width:1024px)').matches?null:Math.max(1,(window.visualViewport?.height??window.innerHeight)-explorer.value.getBoundingClientRect().top-12)
  })
}
onMounted(() => { measureExplorer();window.addEventListener('resize',measureExplorer);window.visualViewport?.addEventListener('resize',measureExplorer);heightObserver=new ResizeObserver(measureExplorer);heightObserver.observe(explorer.value.parentElement) })
onBeforeUnmount(() => { cancelAnimationFrame(resizeFrame);heightObserver?.disconnect();window.removeEventListener('resize',measureExplorer);window.visualViewport?.removeEventListener('resize',measureExplorer) })
let previousFocus
watch(modal,async value=>{if(value){previousFocus=document.activeElement;await nextTick();dialog.value?.querySelector('input,textarea,button')?.focus()}else previousFocus?.focus?.()})
function modalKey(event){
  if(event.key==='Escape'){event.preventDefault();if(!busy.value)closeModal()}
  if(event.key==='Tab'){const list=[...(dialog.value?.querySelectorAll('button:not(:disabled),input:not(:disabled),select:not(:disabled),textarea:not(:disabled),summary,[tabindex="0"]')??[])].filter(el=>el.getClientRects().length);const first=list[0],last=list.at(-1);if(event.shiftKey&&document.activeElement===first){event.preventDefault();last?.focus()}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first?.focus()}}
}
async function copyUuid(){try{await navigator.clipboard.writeText(chosen.value.uuid);notice.value='UUID copiato.'}catch{error.value='Copia non disponibile nel browser: seleziona l’UUID e usa Copia.'}}
async function importFile(event){const file=event.target.files?.[0];if(!file)return;if(file.size>1048576){error.value='Il file supera 1 MiB.';return}form.document=await file.text();importPreview.value=null}
</script>
<template>
  <section data-myvue-root ref="explorer" :style="standaloneHeight?{height:standaloneHeight+'px'}:undefined" class="groups-explorer relative flex h-full min-h-0 flex-col overflow-hidden rounded-xl border border-my-border bg-my-surface text-my-text" aria-label="Gruppi e utenti" :aria-busy="busy" @keydown="keydown">
    <div v-if="operationView.blocking.value" ref="busyFocus" role="status" tabindex="-1" class="absolute inset-0 z-40 grid place-items-center bg-my-overlay"><span class="rounded bg-my-surface px-4 py-3 text-my-text">{{ operationView.message.value }}</span></div>
    <div ref="busyArea" class="contents" :inert="operationView.blocking.value || undefined">
    <MyToolbar class="shrink-0 !gap-1 !rounded-none !border-x-0 !border-t-0 !px-2 !py-1.5 !shadow-none" aria-label="Azioni gruppi e utenti">
      <template #left>
        <div class="flex flex-wrap items-center gap-1">
          <template v-for="(action,index) in toolbar" :key="action.id">
            <span v-if="index && toolbar[index-1].group!==action.group" aria-hidden="true" class="mx-1 h-5 border-l border-my-border" />
            <span class="my-toolbar-icon-wrap" :title="action.enabled?action.label:action.label+' · '+action.reason">
              <MyButton variant="ghost" size="sm" :disabled="!action.enabled" :loading="action.running" :aria-label="action.label" :title="action.label+(action.shortcut?' ('+action.shortcut+')':'')" class="!h-8 !min-h-0 !w-8 !gap-0 !border-transparent !bg-transparent !p-0 hover:!bg-my-surface-hover disabled:hover:!bg-transparent" @click="execute(action.id)"><i v-if="!action.running" class="fa-solid my-action-icon text-[13px]" :data-tone="action.tone" :data-disabled="!action.enabled" :class="action.icon" aria-hidden="true" /></MyButton>
            </span>
          </template>
        </div>
      </template>
      <template #right><label class="relative block"><i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-my-muted" aria-hidden="true" /><input v-model="search" type="search" maxlength="100" aria-label="Cerca gruppi e utenti" placeholder="Cerca gruppi o utenti…" class="w-full max-w-64 rounded-lg border border-my-input-border bg-my-input-background py-2 pl-9 pr-2 text-sm text-my-input-text" /></label></template>
    </MyToolbar>
    <p v-if="error" role="alert" class="border-b border-my-border bg-my-danger-surface px-4 py-2 text-sm text-my-on-danger-surface">{{ error }}<button v-if="stale" type="button" class="ml-2 underline" :disabled="busy" @click="execute('refresh')">Aggiorna</button></p>
    <p v-else-if="notice" role="status" class="border-b border-my-border bg-my-success-surface px-4 py-2 text-sm text-my-on-success-surface">{{ notice }}</p>
    <p v-if="dragHint" role="status" class="bg-my-info-surface px-4 py-1 text-sm text-my-on-info-surface">{{ dragHint }}</p>
    <MySplit orientation="auto" :breakpoint="820" :gap="0" resizable left-width="42%" persistence-key="groups.workspace" :min-first-size="220" :min-second-size="260" class="min-h-0 w-full flex-1">
      <template #first>
        <div class="h-full overflow-auto p-2">
          <MyTree :nodes="nodes" :expanded="expanded" :selected="selected" :search="search" :disabled="busy||stale" label="Gruppi e utenti" @select="select" @toggle="toggle" @activate="activate" @context="context" @drop="drop" @dragover="dragover" @dragstart="dragstart" @dragend="dragend" />
        </div>
      </template>
      <template #second>
        <div class="groups-detail-panel flex h-full min-h-0 flex-col overflow-hidden">
        <article class="min-h-0 flex-1 overflow-auto border-l border-my-border p-4 sm:p-5" aria-live="polite">
          <template v-if="chosen">
            <header class="flex items-center gap-3"><span class="my-semantic-icon !h-11 !w-11 text-xl" :data-tone="groupTone"><i class="fa-solid" :class="chosen.is_system?'fa-shield-halved':'fa-folder-open'" aria-hidden="true" /></span><div class="min-w-0"><p class="text-[11px] font-medium uppercase tracking-wide text-my-muted">{{ chosen.is_system?'Gruppo di sistema':'Gruppo' }}</p><h1 class="break-words text-xl font-semibold tracking-tight">{{ chosen.name }}</h1></div><MyBadge v-if="chosen.is_system" color="info" size="sm" class="ml-auto"><i class="fa-solid fa-lock mr-1" aria-hidden="true" />Protetto</MyBadge></header>
            <h2 class="mt-5 border-b border-my-border pb-2 text-[11px] font-semibold uppercase tracking-wide text-my-muted">Informazioni generali</h2>
            <dl class="my-detail-list mt-3"><dt>Percorso</dt><dd>{{ chosen.path }}</dd><dt>Descrizione</dt><dd class="whitespace-pre-wrap">{{ chosen.description||'Nessuna descrizione.' }}</dd><dt>Utenti associati</dt><dd class="font-semibold">{{ chosen.users_count }}</dd><dt>Sottogruppi diretti</dt><dd class="font-semibold">{{ chosen.children_count }}</dd></dl>
            <details v-if="chosen.is_system" class="mt-4 rounded-md bg-my-warning-surface px-3 py-2 text-xs text-my-on-warning-surface"><summary class="cursor-pointer"><i class="fa-solid fa-shield-halved mr-1" aria-hidden="true" />Struttura protetta e appartenenze privilegiate</summary><p class="mt-2">La struttura non è modificabile; le appartenenze cambiano le prerogative amministrative. Restano attive tutte le verifiche di sicurezza.</p></details>
            <p class="mt-4 text-xs leading-relaxed text-my-muted">Le appartenenze sono esplicite: non si ereditano dai gruppi padre o figli.</p>
            <details class="mt-5 border-t border-my-border pt-3 text-xs"><summary class="cursor-pointer font-medium">Informazioni tecniche</summary><dl class="my-detail-list mt-3"><dt>UUID immutabile</dt><dd class="font-mono text-xs">{{ chosen.uuid }} <button type="button" title="Copia UUID" aria-label="Copia UUID" @click="copyUuid"><i class="fa-regular fa-copy" /></button></dd><dt>Enum nel codice</dt><dd class="font-mono">{{ chosen.enum_key }}</dd></dl><p class="mt-3">Esempi: <code>Groups::{{ chosen.enum_key }}-&gt;value</code> (PHP), <code>Groups.{{ chosen.enum_key }}</code> (JavaScript). Usa namespace e percorso configurati dall’applicazione.</p><p class="mt-2">UUID ed Enum restano stabili durante rinomina e spostamento.</p><button v-if="caps.portability" type="button" class="mt-3 underline" :disabled="busy" @click="execute('enums')">Come sincronizzare gli Enum</button></details>
          </template>
          <template v-else-if="current.kind==='user'">
            <header class="flex items-center gap-3"><span class="my-semantic-icon !h-11 !w-11 text-xl" :data-tone="!current.user.enabled?'danger':current.user.isDeveloper?'developer':'info'"><i class="fa-solid" :class="current.user.privileged?'fa-user-shield':'fa-user'" aria-hidden="true" /></span><div class="min-w-0"><h1 class="break-words text-xl font-semibold tracking-tight">{{ current.label }}</h1><MyBadge :color="current.user.enabled?'success':'danger'" size="sm" class="mt-1"><i class="fa-solid fa-circle mr-1 text-[6px]" aria-hidden="true" />{{ current.user.enabled?'Account attivo':'Account disabilitato' }}</MyBadge></div></header>
            <p v-if="!detail" role="status" class="mt-4 text-sm">Caricamento della scheda…</p>
            <template v-else>
              <h2 class="mt-5 border-b border-my-border pb-2 text-[11px] font-semibold uppercase tracking-wide text-my-muted">Informazioni generali</h2>
              <dl class="my-detail-list mt-3"><dt>Username</dt><dd>{{ detail.username||'Non configurato' }}</dd><dt>Email</dt><dd>{{ detail.email||'Non configurata' }}</dd><dt>Autenticazione</dt><dd>{{ detail.mode==='LOCAL'?'Locale':detail.mode==='LDAP'?'Directory LDAP':'Gestita dall’applicazione' }}</dd><dt>Prerogative</dt><dd class="flex flex-wrap gap-1"><span v-if="detail.isDeveloper" class="my-semantic-icon !h-auto !w-auto px-2 py-0.5 text-xs font-medium" data-tone="developer">DEVELOPER</span><MyBadge v-if="detail.isAdmin" color="info" size="sm">ADMIN</MyBadge><span v-if="!detail.isAdmin&&!detail.isDeveloper">Utente ordinario</span></dd></dl>
              <h2 class="mt-5 border-b border-my-border pb-2 text-[11px] font-semibold uppercase tracking-wide text-my-muted">Appartenenze</h2><ul class="mt-2 space-y-0.5 text-sm"><li v-for="g in detail.memberships" :key="g.uuid"><button type="button" class="flex w-full items-center gap-2 rounded-md p-1.5 text-left hover:bg-my-surface-hover focus-visible:outline focus-visible:outline-my-focus" @click="select(nodes.find(n=>n.id===g.uuid))"><i class="fa-solid my-semantic-icon !h-6 !w-6 text-xs" :data-tone="g.is_system?'info':'folder'" :class="g.is_system?'fa-shield-halved':'fa-folder'" aria-hidden="true" /><span class="min-w-0 break-all">{{ g.path }}</span></button></li><li v-if="!detail.memberships.length" class="py-2 text-my-muted">Nessun gruppo.</li></ul>
              <details v-if="detail.protected" class="mt-4 rounded-md bg-my-warning-surface px-3 py-2 text-xs text-my-on-warning-surface"><summary class="cursor-pointer"><i class="fa-solid fa-lock mr-1" aria-hidden="true" />Account protetto</summary><p class="mt-2">Restano attivi i controlli contro l’escalation e la perdita dell’ultimo sviluppatore utilizzabile.</p></details>
              <p class="mt-4 text-xs leading-relaxed text-my-muted">Lo stesso account può comparire in più rami. Rimuovere un’appartenenza non elimina l’utente.</p>
            </template>
          </template>
          <template v-else>
            <header class="flex items-center gap-3"><i class="fa-solid my-semantic-icon !h-11 !w-11 fa-layer-group text-xl" data-tone="folder" aria-hidden="true" /><div><p class="text-[11px] uppercase tracking-wide text-my-muted">Organizzazione</p><h1 class="text-xl font-semibold tracking-tight">{{ current.kind==='unassigned'?'Utenti senza gruppo':'Gruppi e utenti' }}</h1></div></header>
            <p class="mt-4 max-w-prose text-sm leading-relaxed text-my-muted">Seleziona un elemento per consultarne la scheda. Usa il tasto destro, i tre puntini o la toolbar per le azioni disponibili.</p>
            <h2 class="mt-5 border-b border-my-border pb-2 text-[11px] font-semibold uppercase tracking-wide text-my-muted">Riepilogo</h2><dl class="my-detail-list mt-3"><dt>Gruppi</dt><dd class="font-semibold">{{ model?.summary.groups??'—' }}</dd><dt>Appartenenze esplicite</dt><dd class="font-semibold">{{ model?.summary.memberships??'—' }}</dd></dl>
            <p class="mt-5 text-xs leading-relaxed text-my-muted">Trascina per spostare. Tieni premuto Ctrl per aggiungere un’appartenenza senza rimuovere quella di origine. Gli utenti vengono caricati a pagine quando apri i rami.</p>
          </template>
        </article>
        <MyQuickHelp instance-id="groups.details" :actions="actions" :context="current" />
        </div>
      </template>
    </MySplit>
    <MyContextMenu :open="menu.open" :position="{x:menu.x,y:menu.y}" :actions="contextActions" :label="menu.node?.label??'Azioni disponibili'" @close="menu.open=false" @action="execute($event,menu.node)" />
    <Teleport :to="portalTarget">
      <div v-if="modal" ref="dialog" data-groups-dialog role="dialog" aria-modal="true" :aria-label="modal.title" @keydown.stop="modalKey">
        <MyModal :title="modal.title" :show-confirm="false" :show-cancel="false" :persistent="busy" @close="closeModal" @cancel="closeModal">
          <template #body>
            <p v-if="error" role="alert" class="mb-4 rounded-lg bg-my-danger-surface p-3 text-sm text-my-on-danger-surface">{{ error }}</p>
            <form v-if="modal.kind==='group'" class="space-y-4" @submit.prevent="save">
              <label class="block text-sm font-medium">Nome del gruppo *<input v-model="form.name" required maxlength="255" autofocus placeholder="Operatori" class="groups-field" /></label>
              <label class="block text-sm">Descrizione (facoltativa)<textarea v-model="form.description" maxlength="2000" rows="3" class="groups-field" /></label>
              <p class="text-sm text-my-muted">Posizione: {{ parentPath }}<br />{{ form.uuid?'Percorso risultante':'Nuovo gruppo' }}: {{ pathPreview }}</p>
              <details class="text-sm"><summary class="cursor-pointer">Impostazioni avanzate</summary><div class="mt-3 space-y-3">
                <label class="block">Nome utilizzato nel percorso<input v-model="form.slug" maxlength="64" placeholder="Automatico dal nome" class="groups-field" /><small>Per esempio OPERATORI nel percorso /AUTORIMESSA/OPERATORI. Lascia il valore automatico per l’uso ordinario.</small></label>
                <label class="block">Identificativo nel codice (Enum)<input v-model="form.enum_key" maxlength="100" placeholder="Generato automaticamente" class="groups-field" /><small>Esempi: Groups::OPERATORI-&gt;value in PHP, Groups.OPERATORI in JavaScript.</small></label>
                <label v-if="enumChanged" class="block rounded-lg bg-my-warning-surface p-3 text-my-on-warning-surface"><input v-model="form.acknowledgeEnumChange" type="checkbox" required /> Confermo di adeguare il codice che utilizza il precedente identificativo.</label>
              </div></details>
              <div class="flex justify-end gap-2"><MyButton type="button" :disabled="busy" @click="closeModal">Annulla</MyButton><MyButton variant="success" :busy-scope="busyScope" busy-text="Operazione in corso…" type="submit" :disabled="busy">{{ form.uuid?'Salva modifiche':'Crea gruppo' }}</MyButton></div>
            </form>
            <form v-else-if="modal.kind==='user'" class="space-y-3" @submit.prevent="save">
              <p class="text-sm text-my-muted">Account locale{{ form.group?' nel gruppo '+groups.find(g=>g.uuid===form.group)?.path:'' }}. Non vengono assegnati altri gruppi.</p>
              <label v-for="field in model.userFields" :key="field.key" class="block text-sm">{{ field.label }}<input v-model="form.fields[field.key]" :type="field.key==='email'?'email':'text'" :required="!form.id" maxlength="255" class="groups-field" /></label>
              <template v-if="!form.id"><label class="block text-sm">Password robusta<input v-model="form.password" type="password" required autocomplete="new-password" class="groups-field" /></label><label class="block text-sm">Ripeti la password<input v-model="form.password_confirmation" type="password" required autocomplete="new-password" class="groups-field" /></label></template>
              <div class="flex justify-end gap-2"><MyButton type="button" :disabled="busy" @click="closeModal">Annulla</MyButton><MyButton variant="success" :busy-scope="busyScope" busy-text="Operazione in corso…" type="submit" :disabled="busy">{{ form.id?'Salva modifiche':'Crea utente' }}</MyButton></div>
            </form>
            <form v-else-if="modal.kind==='associate'" class="space-y-3" @submit.prevent="save">
              <label class="block text-sm">Gruppo di destinazione<select v-model="form.group" required class="groups-field"><option :value="null" disabled>Scegli un gruppo</option><option v-for="g in groups.filter(g=>!g.is_system||caps.systemMemberships)" :key="g.uuid" :value="g.uuid">{{ g.path }}</option></select></label>
              <div class="flex items-end gap-2"><label class="block flex-1 text-sm">Cerca utenti<input v-model="associationSearch" type="search" class="groups-field" @keydown.enter.prevent="read(()=>findUsers())" /></label><MyButton type="button" :disabled="busy" @click="read(()=>findUsers())">Cerca</MyButton></div>
              <ul class="max-h-60 overflow-auto rounded-lg border border-my-border p-2"><li v-for="u in association.data" :key="u.id" class="py-1"><label><input v-model="picked" type="checkbox" :value="String(u.id)" :disabled="!u.enabled||u.privileged&&!caps.systemMemberships" /> {{ u.label }}{{ !u.enabled?' · Disabilitato':'' }}</label></li></ul>
              <div class="flex justify-between text-sm"><button type="button" :disabled="busy||association.page<=1" @click="read(()=>findUsers(association.page-1))">Precedenti</button><span>{{ picked.length }} selezionati</span><button type="button" :disabled="busy||!association.hasMore" @click="read(()=>findUsers(association.page+1))">Successivi</button></div>
              <div class="flex justify-end gap-2"><MyButton type="button" :disabled="busy" @click="closeModal">Annulla</MyButton><MyButton :busy-scope="busyScope" busy-text="Operazione in corso…" type="submit" :disabled="busy||!picked.length">Associa utenti</MyButton></div>
            </form>
            <form v-else-if="modal.kind==='import'" class="space-y-3" @submit.prevent="save">
              <p class="text-sm">Importa solo la struttura dei gruppi, senza account, password o appartenenze. Prima del salvataggio viene mostrata un’anteprima.</p><input type="file" accept=".json,application/json" @change="importFile" /><label class="block text-sm">Documento JSON<textarea v-model="form.document" rows="8" class="groups-field font-mono" @input="importPreview=null" /></label>
              <details class="text-sm"><summary>Opzioni avanzate</summary><label><input v-model="form.acknowledgeEnumChange" type="checkbox" @change="importPreview=null" /> Autorizzo eventuali cambiamenti degli identificativi nel codice.</label></details>
              <pre v-if="importPreview" class="max-h-56 overflow-auto whitespace-pre-wrap text-xs">{{ JSON.stringify(importPreview.diff,null,2) }}</pre><div class="flex justify-end gap-2"><MyButton type="button" :disabled="busy" @click="closeModal">Annulla</MyButton><MyButton :busy-scope="busyScope" busy-text="Operazione in corso…" type="submit" :disabled="busy||!form.document">{{ importPreview?'Applica modifiche…':'Mostra anteprima' }}</MyButton></div>
            </form>
            <div v-else-if="modal.kind==='confirm'" class="space-y-5"><p>{{ form.message }}</p><div class="flex justify-end gap-2"><MyButton @click="answer(false)">Annulla</MyButton><MyButton variant="primary" @click="answer(true)">Conferma</MyButton></div></div>
            <div v-else class="space-y-4 text-sm"><p>Seleziona un gruppo o un utente. Il menu con i tre puntini, il tasto destro e la toolbar offrono le stesse azioni; quelle non disponibili spiegano il motivo nel suggerimento.</p><p>Crea un gruppo inserendo solo il nome. Il padre è la selezione corrente. Fai doppio clic per modificare; trascina un gruppo per spostarlo o riordinarlo.</p><p>Trascina un utente per spostare soltanto l’appartenenza selezionata. Con Ctrl ne aggiungi un’altra. Le altre appartenenze restano invariate.</p><p>Frecce: navigazione · Invio: modifica · F2: rinomina · Canc: eliminazione · Ctrl+C/X/V: copia, taglia, incolla · F5: aggiorna · Esc: annulla · Maiusc+F10: menu contestuale.</p><p>Gli utenti sono caricati a pagine. La ricerca cerca anche utenti non ancora caricati, nel ramo Utenti trovati. I gruppi protetti e l’ultimo DEVELOPER utilizzabile non possono essere rimossi.</p><MyButton @click="closeModal">Chiudi</MyButton></div>
          </template>
        </MyModal>
      </div>
    </Teleport>
    </div>
  </section>
</template>
<style scoped>
.groups-explorer { min-height:0; }

.groups-field { display:block; width:100%; margin-top:.3rem; padding:.55rem .65rem; border:1px solid var(--my-input-border); border-radius:.5rem; color:var(--my-input-text); background:var(--my-input-background); }
.groups-field:focus-visible { outline:2px solid var(--my-primary); outline-offset:2px; }
</style>
