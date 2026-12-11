<!--
File: resources/js/Alert/MyAlert.vue
Versione componente: 1.2.2
Aggiornamento: 2026-12-07
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Alert/MyAlert.vue
Versione storica di riferimento: 1.0.0
Scopo: Risorsa di supporto MyAlert.
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
-->
<!--
|--------------------------------------------------------------------------
| File: resources/js/Alert/MyAlert.vue
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
|--------------------------------------------------------------------------
-->

<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

import { computed } from 'vue'

const rawProps = defineProps({
    type: {
        type: String,
        default: 'alert',
    },
    title: {
        type: String,
        default: '',
    },
    message: {
        type: String,
        default: '',
    },
    closable: {
        type: Boolean,
        default: true,
    },
})
const props = useMyConfigProps(rawProps, {"closable":"notifications.closable"})

const emit = defineEmits(['close'])

const config = computed(() => {
    const map = {
        alert: {
            icon: 'fa-solid fa-bell',
            wrapper: 'border-my-border-strong bg-my-surface text-my-text',
            iconBox: 'bg-my-surface-alt text-my-text',
        },
        good: {
            icon: 'fa-solid fa-circle-check',
            wrapper: 'border-my-success bg-my-success-surface text-my-on-success-surface',
            iconBox: 'bg-my-success-surface text-my-on-success-surface',
        },
        error: {
            icon: 'fa-solid fa-triangle-exclamation',
            wrapper: 'border-my-danger bg-my-danger-surface text-my-on-danger-surface',
            iconBox: 'bg-my-danger-surface text-my-on-danger-surface',
        },
        info: {
            icon: 'fa-solid fa-circle-info',
            wrapper: 'border-my-info bg-my-info-surface text-my-on-info-surface',
            iconBox: 'bg-my-info-surface text-my-on-info-surface',
        },
        warning: {
            icon: 'fa-solid fa-triangle-exclamation',
            wrapper: 'border-my-warning bg-my-warning-surface text-my-on-warning-surface',
            iconBox: 'bg-my-warning-surface text-my-on-warning-surface',
        },
    }

    return map[props.type] ?? map.alert
})
</script>

<template>
    <div data-myvue-root
        class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-xl border px-4 py-3 shadow-lg"
        :class="config.wrapper"
        role="alert"
    >
        <div
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full"
            :class="config.iconBox"
        >
            <i :class="config.icon"></i>
        </div>

        <div class="min-w-0 flex-1">
            <div
                v-if="title"
                class="text-sm font-semibold"
            >
                {{ title }}
            </div>

            <div
                v-if="message"
                class="text-sm leading-5"
                :class="{ 'mt-0.5': title }"
            >
                {{ message }}
            </div>
        </div>

        <button
            v-if="props.closable"
            type="button"
            aria-label="Chiudi notifica"
            class="rounded-md p-1 text-current opacity-100 transition hover:bg-my-surface-hover hover:text-my-text hover:opacity-100"
            @click="emit('close')"
        >
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
</template>
