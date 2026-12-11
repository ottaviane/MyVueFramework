<!--
File: resources/js/Form/MyForm.vue
Versione componente: 1.1.0
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/Form/MyForm.vue
Versione storica di riferimento: 1.0.0
Scopo: Wrapper standard per form CRUD.
Dipendenze: nessuna dipendenza di modulo esterna.
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File: resources/js/Form/MyForm.vue
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
|--------------------------------------------------------------------------
| Scopo:
|   Wrapper standard per form CRUD.
|--------------------------------------------------------------------------
-->

<script setup>
import { useMyBusy } from '../Busy/useMyBusy.js'
const props = defineProps({
    busyScope:{type:String,default:null},
    busyAction:{type:String,default:null},
    title: {
        type: String,
        default: '',
    },
    subtitle: {
        type: String,
        default: '',
    },
    saving: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    saveText: {
        type: String,
        default: 'Salva',
    },
    cancelText: {
        type: String,
        default: 'Annulla',
    },
    showFooter: {
        type: Boolean,
        default: true,
    },
    showCancel: {
        type: Boolean,
        default: true,
    },
    showSave: {
        type: Boolean,
        default: true,
    },
})

const operations=useMyBusy()
const isBusy=()=>props.saving||!!props.busyScope&&operations.operations.value.some(o=>o.scope===props.busyScope&&(!props.busyAction||o.action===props.busyAction))
const emit = defineEmits([
    'save',
    'cancel',
    'submit',
])

function submit() {
    if (isBusy() || props.disabled) return

    emit('submit')
    emit('save')
}
</script>

<template>
    <form
        :aria-busy="isBusy() || undefined"
        class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm"
        @submit.prevent="submit"
    >
        <div
            v-if="title || subtitle || $slots.header"
            class="border-b border-gray-100 px-6 py-5"
        >
            <slot name="header">
                <h2
                    v-if="title"
                    class="text-base font-semibold text-gray-900"
                >
                    {{ title }}
                </h2>

                <p
                    v-if="subtitle"
                    class="mt-1 text-sm text-gray-500"
                >
                    {{ subtitle }}
                </p>
            </slot>
        </div>

        <div class="space-y-4 px-6 py-5">
            <slot />
        </div>

        <div
            v-if="showFooter"
            class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50 px-6 py-4"
        >
            <slot name="footer">
                <button
                    v-if="showCancel"
                    type="button"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 disabled:opacity-50"
                    :disabled="isBusy() || disabled"
                    @click="emit('cancel')"
                >
                    {{ cancelText }}
                </button>

                <button
                    v-if="showSave"
                    type="submit"
                    class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-gray-800 disabled:opacity-50"
                    :disabled="isBusy() || disabled"
                >
                    <span v-if="isBusy()">
                        <i class="fa-solid fa-spinner fa-spin mr-2"></i>
                        Salvataggio...
                    </span>

                    <span v-else>
                        {{ saveText }}
                    </span>
                </button>
            </slot>
        </div>
    </form>
</template>
