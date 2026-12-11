<!--
File: resources/js/Modal/MyModal.vue
Versione componente: 1.3.4
Aggiornamento: 2026-12-08
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Modal/MyModal.vue
Versione storica di riferimento: 1.1.0
Scopo: Componente grafico base per le modali MyFramework.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
-->
<!--
|--------------------------------------------------------------------------
| File: resources/js/Modal/MyModal.vue
|--------------------------------------------------------------------------
| Versione storica: 1.1.0
|--------------------------------------------------------------------------
| Scopo:
|   Componente grafico base per le modali MyFramework.
|--------------------------------------------------------------------------
-->

<script>
// Stack solo delle primitive montate: focus e tastiera appartengono al dialogo superiore.
const activeDialogs = []
</script>
<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

import { computed, ref, getCurrentInstance, onMounted, onBeforeUnmount, nextTick } from 'vue'

const rawProps = defineProps({
    type: {
        type: String,
        default: 'default',
    },

    title: {
        type: String,
        default: '',
    },

    message: {
        type: String,
        default: '',
    },

    links: {
        type: Array,
        default: () => [],
    },

    confirmText: {
        type: String,
        default: 'Conferma',
    },

    cancelText: {
        type: String,
        default: 'Annulla',
    },

    showCancel: {
        type: Boolean,
        default: false,
    },

    showConfirm: {
        type: Boolean,
        default: true,
    },

    closable: {
        type: Boolean,
        default: true,
    },

    persistent: {
        type: Boolean,
        default: false,
    },

    viewFull: {
        type: Boolean,
        default: false,
    },
})
const props = useMyConfigProps(rawProps, {"confirmText":"modal.confirm_text","cancelText":"modal.cancel_text","closable":"modal.closable","persistent":"modal.persistent"})

const emit = defineEmits([
    'confirm',
    'cancel',
    'close',
    'select',
])

const config = computed(() => {
    const map = {
        default: {
            icon: 'fa-solid fa-window-maximize',
            iconBox: 'bg-my-surface-alt text-my-text',
            confirm: 'bg-my-primary text-my-on-primary hover:bg-my-primary',
        },

        info: {
            icon: 'fa-solid fa-circle-info',
            iconBox: 'bg-my-info-surface text-my-on-info-surface',
            confirm: 'bg-my-info text-my-on-info hover:bg-my-info',
        },

        good: {
            icon: 'fa-solid fa-circle-check',
            iconBox: 'bg-my-success-surface text-my-on-success-surface',
            confirm: 'bg-my-success text-my-on-success hover:bg-my-success',
        },

        warning: {
            icon: 'fa-solid fa-triangle-exclamation',
            iconBox: 'bg-my-warning-surface text-my-on-warning-surface',
            confirm: 'bg-my-warning text-my-on-warning hover:bg-my-warning',
        },

        error: {
            icon: 'fa-solid fa-triangle-exclamation',
            iconBox: 'bg-my-danger-surface text-my-on-danger-surface',
            confirm: 'bg-my-danger text-my-on-danger hover:bg-my-danger',
        },
    }

    return map[props.type] ?? map.default
})

const modalClasses = computed(() => {
    if (props.viewFull) {
        return 'w-[90vw] h-[90vh] max-w-none overflow-hidden rounded-2xl bg-my-surface text-my-text shadow-2xl flex flex-col'
    }

    return 'w-full max-w-lg overflow-hidden rounded-2xl bg-my-surface text-my-text shadow-2xl'
})

const headerClasses = computed(() => {
    const base = 'flex items-start gap-4 border-b border-my-border px-6 py-5'

    if (props.viewFull) {
        return base + ' overflow-auto'
    }

    return base
})

const bodyClasses = computed(() => {
    if (props.viewFull) {
        return 'flex-1 overflow-hidden px-6 py-4'
    }

    return 'px-6 py-4'
})

const dialog = ref(null)
const titleId = 'my-modal-title-' + getCurrentInstance().uid
let returnFocus = null, disposed = false
const isTop = () => activeDialogs.at(-1) === dialog.value
const focusables = () => [...(dialog.value?.querySelectorAll('a[href],button,input,textarea,select,[tabindex]') ?? [])]
    .filter(el => !el.matches(':disabled') && el.tabIndex >= 0 && !el.closest('[inert]') && el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden')
function focusDialog() { (focusables()[0] ?? dialog.value)?.focus() }
function keepFocus(event) {
    // Un dialogo indipendente HOST può sovrapporsi senza appartenere alla nostra pila.
    const external = event.target?.closest?.('[role="dialog"],dialog')
    if (external && !external.hasAttribute('data-my-modal-root') && !dialog.value?.contains(event.target)) return
    if (isTop() && !dialog.value.contains(event.target)) focusDialog()
}
function onDialogKey(event) {
    if (!isTop() || !dialog.value?.contains(event.target) || event.defaultPrevented || event.isComposing) return
    if (event.key === 'Escape') {
        // Stessa semantica del container storico, anche per MyModal usato direttamente.
        event.preventDefault(); event.stopPropagation()
        if (!event.repeat) {
            if (props.showCancel) emit('cancel')
            else if (props.closable && !props.persistent) emit('close')
        }
    } else if (event.key === 'Tab') {
        const list = focusables(), first = list[0], last = list.at(-1)
        if (!first) { event.preventDefault(); dialog.value.focus() }
        else if (event.shiftKey && (document.activeElement === first || document.activeElement === dialog.value)) { event.preventDefault(); last.focus() }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus() }
    }
}
onMounted(() => {
    returnFocus = document.activeElement
    activeDialogs.push(dialog.value)
    document.addEventListener('focusin', keepFocus)
    document.addEventListener('keydown', onDialogKey, true)
    nextTick(() => { if (!disposed && isTop()) focusDialog() })
})
onBeforeUnmount(() => {
    disposed = true
    const wasTop = isTop(), index = activeDialogs.indexOf(dialog.value)
    if (index >= 0) activeDialogs.splice(index, 1)
    document.removeEventListener('focusin', keepFocus)
    document.removeEventListener('keydown', onDialogKey, true)
    if (wasTop && returnFocus?.isConnected) returnFocus.focus()
})

function onBackdrop() {
    if (props.persistent) return

    emit('close')
}
</script>

<template>
    <div data-myvue-root
        class="fixed inset-0 z-[9998] flex items-center justify-center bg-my-overlay px-4"
        @mousedown.self="onBackdrop"
    >
        <div
            ref="dialog"
            data-my-modal-root
            tabindex="-1"
            :aria-labelledby="title ? titleId : undefined"
            :aria-label="title ? undefined : 'Finestra di dialogo'"
            :class="modalClasses"
            role="dialog"
            aria-modal="true"
        >
            <div :class="headerClasses">
                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
                    :class="config.iconBox"
                >
                    <i :class="config.icon"></i>
                </div>

                <div class="min-w-0 flex-1">
                    <h3
                        v-if="title"
                        :id="titleId"
                        class="text-base font-semibold text-my-text"
                    >
                        {{ title }}
                    </h3>

                    <p
                        v-if="message"
                        class="mt-1 max-h-[50vh] overflow-y-auto whitespace-pre-line pr-2 text-sm leading-6 text-my-muted"
                    >
                        {{ message }}
                    </p>

                    <div v-if="links.length" class="mt-4 space-y-2">
                        <button
                            v-for="(link, index) in links"
                            :key="link.key ?? index"
                            type="button"
                            class="flex w-full items-center justify-between gap-3 rounded-lg border border-my-primary bg-my-surface-active px-3 py-2 text-left text-sm font-semibold text-my-text transition hover:border-my-primary hover:bg-my-surface-active"
                            @click="emit('select', link)"
                        >
                            <span class="min-w-0 truncate">{{ link.label }}</span>
                            <i class="fa-solid fa-arrow-right shrink-0 text-xs"></i>
                        </button>
                    </div>

                    <div
                        v-if="$slots.default"
                        class="mt-3"
                    >
                        <slot />
                    </div>
                </div>

                <button
                    v-if="props.closable"
                    type="button"
                    class="rounded-lg p-2 text-my-muted transition hover:bg-my-surface-alt hover:text-my-text"
                    aria-label="Chiudi finestra"
                    @click="emit('close')"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div v-if="$slots.body" :class="bodyClasses">
                <div :class="props.viewFull ? 'h-full overflow-auto' : 'overflow-auto'">
                    <slot name="body" />
                </div>
            </div>

            <div class="flex justify-end gap-2 bg-my-surface px-6 py-4">
                <button
                    v-if="showCancel"
                    type="button"
                    class="rounded-lg border border-my-border-strong bg-my-surface px-4 py-2 text-sm font-medium text-my-text transition hover:bg-my-surface-alt"
                    @click="emit('cancel')"
                >
                    {{ props.cancelText }}
                </button>

                <button
                    v-if="showConfirm"
                    type="button"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition"
                    :class="config.confirm"
                    @click="emit('confirm')"
                >
                    {{ props.confirmText }}
                </button>
            </div>
        </div>
    </div>
</template>
