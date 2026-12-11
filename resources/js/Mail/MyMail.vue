<!--
File: resources/js/Mail/MyMail.vue — Versione componente: 0.2.0 — 2026-12-07.
Diagnostica SMTP senza credenziali e invio di prova confermato, autorizzazioni sempre backend.
Props: endpoints {checkUrl,testUrl}, httpClient Axios HOST opzionale. Eventi checked/sent/error senza destinatari.
Nessun campo password SMTP, nessuno storage, nessuna connessione durante la verifica statica.
-->
<script setup>
import { getCurrentInstance, ref, onBeforeUnmount } from 'vue'
import axios from 'axios'
import MyPanel from '../UI/MyPanel.vue'
import MyButton from '../UI/MyButton.vue'
import MyToolbar from '../UI/MyToolbar.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import { createActionCatalog } from '../UI/actionCatalog.js'
import MyBusy from '../Busy/MyBusy.js'
import Modal from '../Modal/MyModal.js'
import MyModal from '../Modal/MyModal.vue'
const props = defineProps({ endpoints: { type: Object, required: true }, httpClient: { type: [Object, Function], default: null } })
const emit = defineEmits(['checked','sent','error'])
const pending = ref(false), recipient = ref(''), result = ref(null), message = ref(''), error = ref('')
function url(key) {
    const value = props.endpoints[key], parsed = new URL(value || '', window.location.href)
    if (!value || parsed.origin !== window.location.origin || parsed.username || parsed.password) throw new Error()
    return parsed.href
}
async function run(send = false) {
    if(pending.value)return
    if(send&&!await Modal.confirm({title:'Invia email di prova',message:'Inviare ora un messaggio reale all’indirizzo indicato? La conferma SMTP non garantisce la consegna nella casella.'}))return
    pending.value = true; error.value = ''; message.value = ''
    try {
        const response=await MyBusy.run(operation=>(props.httpClient??axios).request({...operation.request,url:url(send?'testUrl':'checkUrl'),method:send?'post':'get',data:send?{recipient:recipient.value}:undefined,timeout:20000,headers:{Accept:'application/json'}}),{scope:busyScope,action:'request',message:send?'Invio della prova…':'Verifica della configurazione…',write:send})
        if(send){message.value=response.data.message;testing.value=false;recipient.value='';emit('sent',{accepted:response.data.accepted===true})}
        else { result.value = response.data; emit('checked', { ready: response.data.ready === true }) }
    } catch (failure) {
        const status = failure?.response?.status
        error.value = status === 403 ? 'Operazione non autorizzata.' : status === 419 ? 'Pagina scaduta: ricaricare prima di riprovare.' : status === 429 ? 'Troppi tentativi: attendere prima di riprovare.' : send?'Invio non confermato. Controlla configurazione privata, TLS e log del server prima di ripetere: il messaggio potrebbe essere già stato accettato.':'Configurazione non verificata. Controlla disponibilità del servizio e autorizzazioni.'
        emit('error', { httpStatus: status ?? null })
    } finally { pending.value = false }
}
const testing=ref(false)
onBeforeUnmount(()=>{recipient.value=''})
const actions=createActionCatalog([
 {id:'refresh',label:'Verifica configurazione',icon:'fa-rotate',toolbar:true,enabled:()=>!pending.value,reason:()=>'Attendi il completamento della richiesta.',run:()=>run(),help:{description:'Verifica la configurazione senza aprire connessioni SMTP'}},
 {id:'test',label:'Email di prova…',icon:'fa-paper-plane',toolbar:true,enabled:()=>!pending.value&&result.value?.ready===true,reason:()=>'Verifica prima che la configurazione SMTP sia pronta.',run:()=>{testing.value=true},help:{description:'Scegli un destinatario e conferma l’invio reale'}},
],()=>null)
function closeTest(){if(!pending.value){testing.value=false;recipient.value=''}}

const activeCommand=ref('refresh')
const busyScope='admin.mail.'+getCurrentInstance().uid
</script>
<template>
    <MyPanel @keydown="actions.keydown" title="Posta e notifiche" subtitle="Posta Laravel: verifica e prova di invio">
        <p class="mb-3 text-sm">Server, mittente e credenziali SMTP restano nella configurazione privata Laravel. La verifica qui sotto non apre connessioni SMTP e non certifica la consegna.</p>
        <MyToolbar class="!gap-2 !rounded-lg !px-2 !py-1.5"><template #left><MyButton v-for="a in actions.list(undefined,true)" :key="a.id" size="sm" variant="ghost" :disabled="!a.enabled" :loading="pending && activeCommand===a.id" :title="a.enabled?a.label:a.reason" :aria-label="a.label" @click="activeCommand=a.id;actions.execute(a.id)"><i class="fa-solid my-action-icon" :class="a.icon" :data-tone="a.tone" :data-disabled="!a.enabled" aria-hidden="true" /></MyButton></template></MyToolbar>
        <section v-if="result" class="my-3" aria-live="polite">
            <p>{{ result.ready ? 'Configurazione pronta per la prova.' : 'Configurazione da completare.' }}</p>
            <ul><li v-for="issue in result.issues" :key="issue">{{ issue }}</li></ul>
            <p class="text-sm">{{ result.instructions }}</p>
        </section>
        <MyModal v-if="testing" title="Email di prova" :persistent="pending" :show-confirm="false" :show-cancel="false" @close="closeTest" @cancel="closeTest"><template #body><form class="grid gap-3" @submit.prevent="run(true)"><label class="text-sm">Destinatario<input v-model="recipient" type="email" required maxlength="254" placeholder="nome@example.test" :disabled="pending" class="block w-full rounded border border-my-input-border bg-my-input-background p-2 text-my-input-text" /></label><p class="text-xs text-my-muted">L’invio è reale. Il destinatario rimane soltanto in memoria durante questa operazione.</p><div class="flex gap-2"><MyButton type="submit" :loading="pending" :disabled="pending">Invia dopo conferma…</MyButton><MyButton :disabled="pending" @click="closeTest">Annulla</MyButton></div></form></template></MyModal>
        <p v-if="message" role="status" class="mt-3">{{ message }}</p>
        <p v-if="error" role="alert" class="mt-3 text-my-danger">{{ error }}</p>
        <MyQuickHelp instance-id="administration.mail" :actions="actions" />
    </MyPanel>
</template>
