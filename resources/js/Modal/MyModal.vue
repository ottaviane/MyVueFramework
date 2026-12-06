<!--
File: resources/js/Modal/MyModal.vue
Versione componente: 1.3.1
Aggiornamento: 2026-12-04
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

<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

import { computed } from 'vue'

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

function onBackdrop() {
    if (props.persistent) return

    emit('close')
}
</script>

<template>
    <div
        class="fixed inset-0 z-[9998] flex items-center justify-center bg-my-overlay px-4"
        @mousedown.self="onBackdrop"
    >
        <div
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
                    @click="emit('close')"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div :class="bodyClasses">
                <div class="h-full overflow-auto">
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
