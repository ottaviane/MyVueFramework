<!--
File: resources/js/Form/MyModalForm.vue
Versione componente: 1.0.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/Form/MyModalForm.vue
Versione storica di riferimento: 1.0.0
Scopo: Modale contenente una form standard.
Dipendenze: ./MyForm.vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File: resources/js/Form/MyModalForm.vue
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
|--------------------------------------------------------------------------
| Scopo:
|   Modale contenente una form standard.
|--------------------------------------------------------------------------
-->

<script setup>
import MyForm from './MyForm.vue'

const model = defineModel({
    type: Boolean,
    default: false,
})

const props = defineProps({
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
    persistent: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: 'max-w-2xl',
    },
})

const emit = defineEmits([
    'save',
    'cancel',
    'close',
    'submit',
])

function close() {
    if (props.persistent || props.saving) return

    model.value = false
    emit('close')
}

function cancel() {
    model.value = false
    emit('cancel')
}

function save() {
    emit('submit')
    emit('save')
}
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="model"
            class="fixed inset-0 z-[9997] flex items-center justify-center bg-black/40 px-4"
            @mousedown.self="close"
        >
            <div
                class="w-full"
                :class="maxWidth"
            >
                <MyForm
                    :title="title"
                    :subtitle="subtitle"
                    :saving="saving"
                    :disabled="disabled"
                    :save-text="saveText"
                    :cancel-text="cancelText"
                    @save="save"
                    @cancel="cancel"
                >
                    <template
                        v-if="$slots.header"
                        #header
                    >
                        <slot name="header" />
                    </template>

                    <slot />

                    <template
                        v-if="$slots.footer"
                        #footer
                    >
                        <slot name="footer" />
                    </template>
                </MyForm>
            </div>
        </div>
    </Transition>
</template>
