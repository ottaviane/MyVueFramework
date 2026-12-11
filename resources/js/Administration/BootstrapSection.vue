<!-- File: resources/js/Administration/BootstrapSection.vue — 0.3.0 — 2026-12-07.
Procedura di sostituzione con disponibilità per account e continuità DEVELOPER backend. Nessun login simulato o disattivazione automatica.
Props endpoints {progressUrl,usersUrl}; API e limiti in ADMINISTRATION_API.md. -->
<script setup>
import { getCurrentInstance, onMounted, ref } from 'vue'
import axios from 'axios'
import MyPanel from '../UI/MyPanel.vue'
import MyButton from '../UI/MyButton.vue'
import MyToolbar from '../UI/MyToolbar.vue'
import MyQuickHelp from '../UI/MyQuickHelp.vue'
import { createActionCatalog } from '../UI/actionCatalog.js'
import MyBusy from '../Busy/MyBusy.js'
import Modal from '../Modal/MyModal.js'
import MyBadge from '../UI/MyBadge.vue'
const props = defineProps({ endpoints: { type: Object, required: true } })
const progress = ref(null), pending = ref(false), error = ref('')
function url(value) { const result = new URL(value ?? '', window.location.href); if (!value || result.origin !== window.location.origin || result.username || result.password) throw new Error(); return result.href }
async function read() { progress.value = (await axios.get(url(props.endpoints.progressUrl), {myBusy:false,headers:{Accept:'application/json'},timeout:15000})).data }
let initialRead=true
async function run(work = read) { if (pending.value) return; pending.value = true; error.value = ''; try { await MyBusy.run(work,{scope:busyScope,action:'request',mode:initialRead?'silent':'normal',message:'Verifica degli account iniziali…',write:work!==read}) } catch (failure) { error.value = failure?.response?.data?.errorFormat==='myvue.application' ? [failure.response.data.message,failure.response.data.resolution].filter(v=>typeof v==='string').join(' ') : 'Verifica non completata. Rileggi lo stato e controlla le autorizzazioni.' } finally { pending.value = false } }
async function retire(user) {
  if(!await Modal.confirm({title:'Disattiva account iniziale · '+user.label,message:'Deve rimanere almeno un DEVELOPER abilitato e utilizzabile. Non puoi disattivare il tuo account. La disattivazione modifica l’account reale.'}))return
  await run(async () => { await axios.post(url(props.endpoints.usersUrl.replace(/\/$/, '') + '/' + encodeURIComponent(user.id) + '/status'), { revision: progress.value.revision, enabled: false }, {myBusy:false,headers:{Accept:'application/json'},timeout:15000}); try { await read() } catch { error.value='Disattivazione confermata. La vista non è stata aggiornata: premi Rileggi le verifiche senza ripetere l’operazione.' } })
}
onMounted(async()=>{try{await run()}finally{initialRead=false}})
const actions=createActionCatalog([{id:'refresh',label:'Rileggi verifiche',icon:'fa-rotate',toolbar:true,enabled:()=>!pending.value,reason:()=>'Attendi il completamento della verifica.',run:()=>run(),help:{description:'La verifica non disattiva automaticamente alcun account'}}],()=>null)

const activeCommand=ref('refresh')
const busyScope='admin.bootstrap.'+getCurrentInstance().uid
</script>
<template>
  <MyPanel @keydown="actions.keydown" title="Account iniziali" subtitle="Cinque passaggi espliciti, senza disattivazioni automatiche">
    <details class="mb-3"><summary class="cursor-pointer text-sm font-medium">Come sostituire gli account iniziali in sicurezza</summary><ol class="mt-3 mb-5 list-inside list-decimal space-y-3"><li>Individua o crea gli utenti effettivi nella sezione Utenti.</li><li>Assegna esplicitamente ADMIN e DEVELOPER nella sezione Gruppi.</li><li>È consigliato verificare login e centro Developer dei sostituti. Deve rimanere almeno un DEVELOPER abilitato e utilizzabile; il gruppo ADMIN può restare vuoto.</li><li>LOCAL e LDAP possono coesistere. Gli account iniziali LOCAL continuano ad accedere con username e password abituali anche quando LDAP è attivo. I sostituti possono essere LOCAL oppure LDAP; per questi ultimi verifica il mapping con myvue:setup ldap-check.</li><li>Rileggi le verifiche e, quando i sostituti sono pronti, disattiva esplicitamente gli account iniziali. È fortemente consigliato, ma non necessario per attivare LDAP.</li></ol></details>
    <MyToolbar class="!gap-2 !rounded-lg !px-2 !py-1.5"><template #left><MyButton v-for="a in actions.list(undefined,true)" :key="a.id" size="sm" variant="ghost" :disabled="!a.enabled" :loading="pending && activeCommand===a.id" :title="a.enabled?a.label:a.reason" :aria-label="a.label" @click="activeCommand=a.id;actions.execute(a.id)"><i class="fa-solid my-action-icon" :class="a.icon" :data-tone="a.tone" :data-disabled="!a.enabled" aria-hidden="true" /></MyButton></template></MyToolbar><p v-if="error" role="alert" class="mt-3">{{ error }}</p>
    <p v-if="progress" class="my-3" role="status">La disponibilità è verificata per ciascun account, conservando almeno un DEVELOPER utilizzabile. Gli accessi recenti sono indicazioni per la sostituzione, non un obbligo aggiuntivo per gli account iniziali.</p>
    <div v-if="progress" class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr><th>Utente</th><th>Prerogative</th><th>Accessi verificati</th><th>Account iniziale</th></tr></thead><tbody><tr v-for="user in progress.accounts" :key="user.id" class="border-t border-my-border"><td class="py-3">{{ user.label }}<div>{{ user.mode }} · {{ user.enabled ? 'attivo' : 'disattivato' }}</div></td><td>{{ [user.admin ? 'ADMIN' : '', user.developer ? 'DEVELOPER' : ''].filter(Boolean).join(', ') }}</td><td>Login recente: {{ user.recentLogin ? 'sì' : 'no' }}<div>MyAdmin: {{ user.adminVisited ? 'visitato' : 'da verificare' }}</div><div>MyDeveloper: {{ user.developerVisited ? 'visitato' : 'da verificare' }}</div><div v-if="user.mode === 'LDAP'">LDAP: {{ user.ldapVerified ? 'verificato' : 'da verificare' }}</div></td><td><MyButton v-if="user.bootstrap && user.enabled" :disabled="pending || user.retirement?.allowed!==true" :title="[user.retirement?.message,user.retirement?.resolution].filter(Boolean).join(' ')" @click="retire(user)">Disattiva…</MyButton><span v-else>{{ user.bootstrap ? 'Già disattivato' : 'Identità effettiva' }}</span></td></tr></tbody></table></div>
    <MyQuickHelp instance-id="administration.bootstrap" :actions="actions" />
    <p class="mt-4 text-sm">Le prove di accesso sono informative e scadono quando cambia l’identità o trascorre il tempo previsto. La verifica del mapping LDAP durante il cambio di modalità resta una protezione distinta. Il recupero richiede un operatore sul terminale HOST: myvue:setup recover; nessuna password master o rotta di emergenza.</p>
  </MyPanel>
</template>
