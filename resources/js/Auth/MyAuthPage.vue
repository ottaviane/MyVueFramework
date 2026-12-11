<!--
File: resources/js/Auth/MyAuthPage.vue — Versione componente: 0.3.0 — 2026-12-07.
Wrapper riutilizzabile dei flussi Fortify nativi; MyLogin unico per LOCAL/LDAP.
Props: authScreen, myvueAuth, passwordResetToken, email, httpClient Axios HOST opzionale. Nessuna credenziale nello storage.
Invii Axios same-origin, scadenze finite, errori comprensibili; password/2FA solo in RAM.
-->
<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import axios from 'axios'
import MyLogin from './MyLogin.vue'
import { useMyAuth } from './useMyAuth.js'
import MyButton from '../UI/MyButton.vue'
import MyCard from '../UI/MyCard.vue'
const props = defineProps({ httpClient: { type: [Object, Function], default: null }, authScreen: { type: String, default: 'login' }, myvueAuth: { type: Object, required: true }, passwordResetToken: { type: String, default: '' }, email: { type: String, default: '' } })
const auth = useMyAuth()
const http = computed(() => props.httpClient ?? globalThis.axios ?? axios)
const form = reactive({ username: '', password: '', password_confirmation: '', current_password: '', remember: false, name: '', email: props.email, code: '', recovery_code: '' })
const busy = ref(false), error = ref(''), status = ref(''), qr = ref(''), recovery = ref([])
const titles = { login: 'Accedi', register: 'Crea un account', 'forgot-password': 'Recupera password', 'reset-password': 'Scegli una nuova password', 'verify-email': 'Verifica il tuo indirizzo email', 'confirm-password': 'Conferma la password', 'two-factor': 'Verifica in due passaggi', security: 'Sicurezza del tuo account' }
const title = computed(() => titles[props.authScreen] ?? 'Autenticazione')
const needsPassword = computed(() => ['register','reset-password','confirm-password','security'].includes(props.authScreen))
function endpoint(name) {
    const value = props.myvueAuth.endpoints?.[name]
    const url = new URL(value || '', window.location.href)
    if (!value || url.origin !== window.location.origin) throw new Error('Endpoint HOST non disponibile.')
    return url.href
}
function clearSecrets() { for (const k of ['password','password_confirmation','current_password','code','recovery_code']) form[k] = '' }
onBeforeUnmount(() => { clearSecrets(); qr.value = ''; recovery.value = [] })
async function request(name, data = {}, method = 'post') {
    if (busy.value) return
    busy.value = true; error.value = ''; status.value = ''
    try {
        const result = await http.value.request({ url: endpoint(name), method, data, timeout: 15000, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        if (result.data?.esito === 'OK') { window.location.assign(result.data.redirect); return }
        if (name === 'two-factor.qr-code' && typeof result.data?.svg === 'string') qr.value = 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(result.data.svg)))
        else if (name === 'two-factor.recovery-codes') recovery.value = Array.isArray(result.data) ? result.data : []
        else status.value = 'Operazione completata. Segui le indicazioni ricevute via email, quando previste.'
    } catch (e) {
        error.value = e?.response?.status === 423 ? 'Conferma prima la password tramite il collegamento qui sotto, poi ripeti l’operazione.'
            : e?.response?.status === 419 ? 'La pagina è scaduta. Ricaricala prima di riprovare.'
            : e?.response?.status === 429 ? 'Troppi tentativi. Attendi prima di riprovare.'
            : e?.response?.status === 503 && props.authScreen === 'register' ? 'Registrazione o invio email non completato. L’account potrebbe essere già presente: verifica il servizio email e prova il login prima di ripetere la registrazione.'
            : e?.response?.status === 422 ? Object.values(e.response.data?.errors ?? {}).flat().join(' ') || 'Verifica i valori inseriti.'
            : 'Operazione non completata. Verifica abilitazione della funzione, configurazione HOST e disponibilità del servizio.'
    } finally { busy.value = false; clearSecrets() }
}
async function login() {
    if (busy.value) return
    busy.value = true; error.value = ''
    try {
        const result = await auth.login({ [props.myvueAuth.usernameInput ?? 'u']: form.username, [props.myvueAuth.passwordInput ?? 'p']: form.password, remember: form.remember }, { httpClient: http.value })
        window.location.assign(result.redirect)
    } catch { error.value = 'Accesso non completato. Verifica le credenziali o riprova fra poco.' }
    finally { busy.value = false; clearSecrets() }
}
async function challenge() {
    if (busy.value) return
    busy.value = true; error.value = ''
    try {
        const result = await auth.completeTwoFactor({ code: form.code || null, recovery_code: form.recovery_code || null }, { httpClient: http.value })
        window.location.assign(result.redirect)
    } catch { error.value = 'Codice non valido o verifica scaduta. Riprova oppure torna al login.' }
    finally { busy.value = false; clearSecrets() }
}
function disableTwoFactor() {
    if (window.confirm('Disattivare la verifica in due passaggi per questo account?')) return request('two-factor.disable', {}, 'delete')
}
function submit() {
    switch (props.authScreen) {
        case 'register': return request('register.store', { name: form.name, email: form.email, ...(props.myvueAuth.usernameAvailable ? { [props.myvueAuth.usernameColumn ?? 'username']: form.username } : {}), password: form.password, password_confirmation: form.password_confirmation })
        case 'forgot-password': return request('password.email', { email: form.email })
        case 'reset-password': return request('password.update', { email: form.email, token: props.passwordResetToken, password: form.password, password_confirmation: form.password_confirmation })
        case 'verify-email': return request('verification.send')
        case 'confirm-password': return request('password.confirm.store', { password: form.password })
        case 'two-factor': return challenge()
        case 'security': return request('user-password.update', { current_password: form.current_password, password: form.password, password_confirmation: form.password_confirmation }, 'put')
    }
}
</script>
<template>
    <MyLogin v-if="authScreen === 'login'" v-model:username="form.username" v-model:password="form.password" v-model:remember="form.remember" :capabilities="myvueAuth" :app-name="myvueAuth.appName || 'Accesso'" :logging="busy" :error="error" @submit="login" />
    <section v-else class="mx-auto max-w-lg p-6 text-my-text">
        <MyCard>
            <h1 class="text-xl font-semibold">{{ title }}</h1>
            <p class="my-3 text-sm text-my-muted">{{ myvueAuth.message }} Le modifiche sono verificate dal server.</p>
            <p v-if="authScreen === 'security' && myvueAuth.identityOrigin === 'LOCAL'" class="my-3 text-sm">La sicurezza dell’account LOCAL resta disponibile anche in modalità LDAP. Per gli account amministrativi raccomandiamo una password robusta e 2FA; i fattori già attivati rimangono obbligatori.</p>
            <p v-if="error" role="alert" class="my-3 text-my-danger">{{ error }}</p>
            <p v-if="status" role="status" class="my-3">{{ status }}</p>
            <form class="grid gap-3" @submit.prevent="submit">
                <label v-if="authScreen === 'register'">Nome<input v-model="form.name" required autocomplete="name" class="block w-full rounded border p-2 text-my-input-text bg-my-input-background" /></label>
                <label v-if="authScreen === 'register' && myvueAuth.usernameAvailable">Username<input v-model="form.username" :required="myvueAuth.loginIdentifier !== 'email'" type="text" autocomplete="username" autocapitalize="none" :spellcheck="false" class="block w-full rounded border p-2 text-my-input-text bg-my-input-background" /></label>
                <label v-if="['register','forgot-password','reset-password'].includes(authScreen)">Email<input v-model="form.email" required type="email" autocomplete="email" class="block w-full rounded border p-2 text-my-input-text bg-my-input-background" /></label>
                <template v-if="authScreen === 'security' && myvueAuth.changePassword"><label>Password attuale<input v-model="form.current_password" type="password" autocomplete="current-password" required class="block w-full rounded border p-2 text-my-input-text bg-my-input-background" /></label></template>
                <label v-if="needsPassword && (authScreen !== 'security' || myvueAuth.changePassword)">{{ ['register','reset-password','security'].includes(authScreen) ? 'Nuova password' : 'Password attuale' }}<input v-model="form.password" type="password" :autocomplete="authScreen === 'confirm-password' ? 'current-password' : 'new-password'" required class="block w-full rounded border p-2 text-my-input-text bg-my-input-background" /></label>
                <label v-if="['register','reset-password'].includes(authScreen) || (authScreen === 'security' && myvueAuth.changePassword)">Conferma nuova password<input v-model="form.password_confirmation" type="password" autocomplete="new-password" required class="block w-full rounded border p-2 text-my-input-text bg-my-input-background" /></label>
                <template v-if="authScreen === 'two-factor'">
                    <label>Codice dell’app di autenticazione<input v-model="form.code" autocomplete="one-time-code" inputmode="numeric" class="block w-full rounded border p-2 text-my-input-text bg-my-input-background" /></label>
                    <label>Oppure un codice di recupero<input v-model="form.recovery_code" autocomplete="off" class="block w-full rounded border p-2 text-my-input-text bg-my-input-background" /></label>
                </template>
                <MyButton v-if="authScreen !== 'security' || myvueAuth.changePassword" type="submit" :disabled="busy">{{ authScreen === 'verify-email' ? 'Invia di nuovo il messaggio' : 'Conferma' }}</MyButton>
            </form>
            <section v-if="authScreen === 'security' && myvueAuth.twoFactor" class="mt-6 grid gap-3">
                <h2 class="font-semibold">Autenticazione a due fattori</h2>
                <p class="text-sm">Conferma la password prima di modificare il secondo fattore. Conserva i codici di recupero in un luogo privato.</p>
                <MyButton :disabled="busy" @click="request('two-factor.enable')">Prepara attivazione 2FA</MyButton>
                <MyButton :disabled="busy" @click="request('two-factor.qr-code', {}, 'get')">Mostra QR di configurazione</MyButton>
                <img v-if="qr" :src="qr" alt="QR privato per configurare il secondo fattore" class="max-w-64" />
                <label>Codice di conferma<input v-model="form.code" autocomplete="one-time-code" inputmode="numeric" class="block w-full rounded border p-2 text-my-input-text bg-my-input-background" /></label>
                <MyButton :disabled="busy" @click="request('two-factor.confirm', { code: form.code })">Conferma attivazione</MyButton>
                <MyButton :disabled="busy" @click="request('two-factor.recovery-codes', {}, 'get')">Mostra codici di recupero</MyButton>
                <pre v-if="recovery.length" class="overflow-auto whitespace-pre-wrap">{{ recovery.join('\n') }}</pre>
                <MyButton :disabled="busy" @click="disableTwoFactor">Disattiva 2FA dopo conferma password</MyButton>
            </section>
            <nav class="mt-5 flex flex-wrap gap-3 text-sm">
                <a v-if="myvueAuth.endpoints?.['password.confirm']" :href="myvueAuth.endpoints['password.confirm']" class="underline">Conferma password</a>
                <a v-if="myvueAuth.endpoints?.['myvue.auth.account']" :href="myvueAuth.endpoints['myvue.auth.account']" class="underline">Sicurezza account</a>
                <MyButton v-if="auth.isAuthenticated.value" :disabled="busy" @click="auth.logout()">Esci</MyButton>
                <a :href="myvueAuth.loginUrl" class="underline">Torna al login</a>
            </nav>
        </MyCard>
    </section>
</template>
