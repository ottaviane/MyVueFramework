<!--
File: resources/js/Theme/MyThemeSelector.vue — Versione componente: 0.1.1 — Aggiornamento: 2026-12-04.
Editor amministrativo a miniature isolate. mode=draft: v-model/update/reset/apply/cancel delegano al form MyConfig.
mode=standalone: endpoint/httpClient HOST, snapshot/capacità/revisione, preview/conferma/CAS MyConfig originali.
Props: definition, modelValue, savedValue, defaultValue, readonly, busy, mode, endpoints, httpClient.
Anteprima autorizzata dal server e annullata a smontaggio/perdita permessi. Nessun dato amministrativo nel log.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
-->
<script setup>
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue'
import MyConfig from '../Config/MyConfig.js'
import MyModal from '../Modal/MyModal.js'
import MyButton from '../UI/MyButton.vue'
import { useMyTheme } from './useMyTheme.js'
import { themeVariables } from './catalog.js'
const props = defineProps({ definition: { type: Object, default: null }, modelValue: { type: String, default: 'classic' }, savedValue: { type: String, default: 'classic' }, defaultValue: { type: String, default: 'classic' }, readonly: Boolean, busy: Boolean, mode: { type: String, default: 'standalone' }, endpoints: { type: Object, default: () => ({}) }, httpClient: { type: [Object, Function], default: null } })
const emit = defineEmits(['update:modelValue', 'reset', 'apply', 'cancel', 'saved', 'error', 'conflict'])
const theme = useMyTheme(), snapshot = ref(null), selected = ref('classic'), pending = ref(false), error = ref(''), resetting = ref(false)
let active = true
onBeforeUnmount(() => { active = false })
const saved = computed(() => theme.state.saved)
const chosen = computed(() => props.mode === 'draft' ? props.modelValue : selected.value)
const writable = computed(() => !props.readonly && (props.mode === 'draft' || (snapshot.value?.status === 'ready' && snapshot.value?.capabilities?.manage && !snapshot.value?.locked.includes('theme.active'))))
const busy = computed(() => props.busy || pending.value || theme.state.loading)
watch(() => props.readonly, value => { if (value) theme.cancelPreview() })
watch(saved, () => { theme.cancelPreview(); resetting.value = false })
function choose(id) { if (!writable.value || busy.value) return; resetting.value = false; if (props.mode === 'draft') emit('update:modelValue', id); else selected.value = id }
function report(failure) {
    const forbidden = failure.httpStatus === 403 || failure.httpStatus === 401
    error.value = failure.reason === 'revision-conflict' ? 'Un altro amministratore ha modificato la configurazione. Rileggi prima di salvare; nessuna modifica è stata sovrascritta.' : forbidden ? 'Autorizzazione amministrativa non disponibile. L’anteprima è stata annullata.' : 'Operazione non completata. Verifica accesso e disponibilità del servizio, poi riprova.'
    if (forbidden && snapshot.value) snapshot.value.capabilities.manage = false
    theme.cancelPreview(); emit(failure.reason === 'revision-conflict' ? 'conflict' : 'error', { reason: failure.reason ?? 'request-failed' })
}
async function run(action) {
    if (busy.value) return
    pending.value = true; error.value = ''
    try { await action() } catch (failure) { if (active) report(failure) } finally { pending.value = false }
}
async function read() {
    const result = await MyConfig.loadAdmin()
    if (!active) return
    snapshot.value = result; selected.value = result.values['theme.active']; resetting.value = false; theme.cancelPreview()
}
function cancel() { theme.cancelPreview(); resetting.value = false; if (props.mode === 'draft') { emit('update:modelValue', saved.value); emit('cancel') } else selected.value = saved.value }
function reset() {
    const id = props.mode === 'draft' ? props.defaultValue : snapshot.value?.baseline['theme.active']
    if (!id) return
    if (props.mode === 'draft') { emit('update:modelValue', id); emit('reset') } else { selected.value = id; resetting.value = true }
}
async function save() {
    if (!writable.value) return
    if (props.mode === 'draft') { emit('apply'); return }
    await run(async () => {
        const changes = [resetting.value ? { key: 'theme.active', op: 'reset' } : { key: 'theme.active', op: 'set', value: chosen.value }]
        const revision = snapshot.value.revision
        const plan = await MyConfig.preview(changes, revision)
        if (!active) return
        if (!plan.changes.length) { cancel(); return }
        if (!await MyModal.confirm({ title: 'Applicare il tema a tutta l’applicazione?', message: 'Il tema generale sarà salvato per tutti gli utenti. Le altre sessioni lo riceveranno alla rilettura della configurazione.' })) { theme.cancelPreview(); return }
        if (!active) return
        const result = await MyConfig.apply(changes, revision)
        theme.cancelPreview(); await read(); emit('saved', { keys: result.keys, revision: result.token })
    })
}
onMounted(() => { if (props.mode === 'standalone') run(async () => { MyConfig.configure({ ...props.endpoints, ...(props.httpClient ? { httpClient: props.httpClient } : {}) }); await read() }) })
</script>
<template>
    <section aria-label="Selezione del tema grafico" class="space-y-4 bg-my-surface text-my-text">
        <p class="text-sm text-my-muted">Scegli una scheda, poi prova l’anteprima locale o conferma il salvataggio per tutti gli utenti. L’anteprima non modifica il tema degli altri utenti.</p>
        <p role="status" class="text-sm">Salvato: <strong>{{ theme.catalog.find(t => t.id === saved)?.name ?? saved }}</strong> · Selezionato: <strong>{{ theme.catalog.find(t => t.id === chosen)?.name ?? chosen }}</strong> · Anteprima: <strong>{{ theme.previewTheme.value?.name ?? 'nessuna' }}</strong><span v-if="resetting"> · Ripristino in attesa di conferma</span></p>
        <p v-if="busy" role="status" class="text-sm text-my-muted">Operazione in corso, attendi…</p>
        <p v-else-if="!writable" role="status" class="text-sm text-my-muted">Sola lettura: occorrono configurazione disponibile e autorizzazione amministrativa.</p>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <button v-for="item in theme.catalog" :key="item.id" type="button" :aria-pressed="chosen === item.id" :disabled="busy || !writable" class="overflow-hidden rounded-xl border-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-my-focus disabled:cursor-not-allowed" :class="chosen === item.id ? 'border-my-focus' : 'border-my-border-strong'" @click="choose(item.id)">
                <div :style="{ ...themeVariables(item), colorScheme: item.mode }" class="bg-my-background text-my-text">
                    <div class="flex items-center justify-between bg-my-header px-3 py-2 text-my-header-text"><strong class="text-sm">{{ item.name }}</strong><span class="text-xs">{{ item.mode === 'dark' ? 'Scuro' : 'Chiaro' }}</span></div>
                    <div class="grid grid-cols-[4.5rem_1fr] border-t border-my-border" aria-hidden="true">
                        <div class="space-y-2 bg-my-sidebar p-2 text-xs text-my-sidebar-text"><div class="rounded bg-my-navigation-active p-1 text-my-text">Home</div><div>Menu</div><div>Profilo</div></div>
                        <div class="space-y-2 p-3"><div class="rounded border border-my-border bg-my-surface p-3 text-my-text"><p class="text-sm font-semibold">La tua applicazione</p><p class="text-xs text-my-muted">Testo secondario leggibile</p><div class="mt-2 rounded border border-my-input-border bg-my-input-background p-1 text-xs text-my-input-text">Campo di inserimento</div><div class="mt-2 flex gap-2"><span class="rounded bg-my-primary px-2 py-1 text-xs text-my-on-primary">Azione</span><span class="rounded bg-my-success-surface px-2 py-1 text-xs text-my-on-success-surface">Badge</span></div></div></div>
                    </div>
                    <div class="flex gap-1 border-t border-my-border p-2" aria-hidden="true"><span v-for="token in ['primary','secondary','background','surface','success','warning','danger','info']" :key="token" class="h-3 flex-1 rounded border border-my-border-strong" :style="{ backgroundColor: item.tokens[token] }" /></div>
                </div>
                <span class="block bg-my-surface px-3 py-2 text-xs text-my-text">{{ saved === item.id ? 'Tema salvato · ' : '' }}{{ chosen === item.id ? 'Selezionato · ' : '' }}{{ theme.state.preview === item.id ? 'In anteprima' : 'Seleziona tema' }}</span>
            </button>
        </div>
        <div class="flex flex-wrap gap-3">
            <MyButton :disabled="busy || !writable" @click="run(() => theme.preview(chosen))">Anteprima</MyButton>
            <MyButton variant="primary" :disabled="busy || !writable" @click="save">{{ mode === 'draft' ? 'Applica tema e modifiche in attesa' : 'Applica tema' }}</MyButton>
            <MyButton :disabled="busy" @click="cancel">Annulla</MyButton>
            <MyButton :disabled="busy || !writable" @click="reset">Ripristina tema predefinito</MyButton>
            <MyButton v-if="mode === 'standalone'" :disabled="busy" @click="run(read)">Rileggi</MyButton>
        </div>
        <p v-if="mode === 'draft'" class="text-xs text-my-muted">Il salvataggio comprende le altre modifiche in attesa del configuratore. Annulla ripristina soltanto la scelta del tema.</p>
        <p v-if="error || theme.error.value" role="alert" class="rounded bg-my-danger-surface p-3 text-sm text-my-on-danger-surface">{{ error || 'Anteprima o configurazione non disponibile. Verifica le autorizzazioni e rileggi.' }}</p>
    </section>
</template>
