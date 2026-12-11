<!-- File: resources/js/Administration/SessionSection.vue — 0.2.0 — 2026-12-07.
Osservazione del singleton MySession; aggiornamento manuale con feedback MyBusy, nessun polling parallelo.
API: ADMINISTRATION_API.md, CORE_API.md. -->
<script setup>
import { getCurrentInstance, ref } from 'vue'
import { useMySession } from '../Session/useMySession.js'
import MyPanel from '../UI/MyPanel.vue'
import MyButton from '../UI/MyButton.vue'
import MyBadge from '../UI/MyBadge.vue'
import MyToolbar from '../UI/MyToolbar.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import { createActionCatalog } from '../UI/actionCatalog.js'
import MyBusy from '../Busy/MyBusy.js'
const session=useMySession({observeOnly:true,autoStart:false}),pending=ref(false),error=ref('')
async function refresh(){if(pending.value)return;pending.value=true;error.value='';try{await MyBusy.run(async()=>{await session.refresh();if(session.state.error)throw new Error('Session check failed')},{scope:busyScope,action:'refresh',message:'Aggiornamento della sessione…'});if(session.state.error)error.value='Sessione non verificata. Controlla la connessione o accedi nuovamente se è scaduta.'}catch{error.value='Verifica non completata. Controlla la connessione e lo stato dell’accesso.'}finally{pending.value=false}}
const actions=createActionCatalog([{id:'refresh',label:'Aggiorna stato',icon:'fa-rotate',toolbar:true,enabled:()=>!pending.value,reason:()=>'Verifica già in corso.',run:refresh,help:{description:'Interroga il servizio condiviso; non crea una nuova sessione'}}],()=>null)
const busyScope='admin.session.'+getCurrentInstance().uid
</script>
<template>
 <MyPanel title="Sessione corrente" subtitle="La stessa sessione Laravel osservata da MyLayout" @keydown="actions.keydown">
  <MyToolbar class="!gap-2 !rounded-lg !px-2 !py-1.5"><template #left><MyButton v-for="a in actions.list(undefined,true)" :key="a.id" size="sm" variant="ghost" :disabled="!a.enabled" :loading="pending" :title="a.reason||a.label" :aria-label="a.label" @click="actions.execute(a.id)"><i class="fa-solid fa-rotate" aria-hidden="true" /></MyButton></template><template #center><MyBadge :color="!session.state.initialized?'info':session.isExpired.value?'danger':'success'">{{ !session.state.initialized?'Da verificare':session.isExpired.value?'Scaduta':'Non scaduta' }}</MyBadge></template></MyToolbar>
  <p v-if="error" role="alert" class="my-3 rounded bg-my-danger-surface p-3 text-my-on-danger-surface">{{ error }}</p>
  <dl class="my-4 grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-6 gap-y-3 text-sm"><dt>Tempo residuo</dt><dd class="font-mono text-2xl">{{ session.formattedExpiresIn.value }}</dd><dt>Durata</dt><dd>{{ session.lifetime.value??'Non disponibile' }} secondi</dd><dt>Ultimo aggiornamento</dt><dd>{{ session.state.lastUpdate?new Date(session.state.lastUpdate).toLocaleString():'Non disponibile' }}</dd><dt>Accesso</dt><dd>{{ session.isAuthenticated.value?'Autenticato':'Non autenticato' }}</dd></dl>
  <p class="my-3 text-sm text-my-muted">I controlli automatici rimangono silenziosi. Questo pannello non cambia durata, polling o configurazione e non avvia un secondo monitor. Per configurare i comportamenti usa la categoria Sessioni.</p>
  <details class="my-3 text-sm"><summary>Limiti della gestione</summary><p>Le altre sessioni richiedono un adapter HOST dedicato. Nessuna revoca o operazione simulata.</p></details>
  <MyQuickHelp instance-id="administration.session" :actions="actions" />
 </MyPanel>
</template>
