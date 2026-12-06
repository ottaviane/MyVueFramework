<!--
File: resources/js/Auth/MyLogin.vue
Versione componente: 1.1.1
Aggiornamento: 2026-12-04
Provenienza: Legacy/3/MyFramework/1.1.4/Auth/MyLogin.vue
Versione storica di riferimento: 1.0.2
Scopo: --------------------------------------------------------------------------
Dipendenze: vue
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
-->
<script setup>
import '../Theme/bootstrap.js'
/*
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/Auth/MyLogin.vue
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.0.2
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Componente UI generico per la pagina di autenticazione.
|
| Il componente:
| - gestisce username e password tramite v-model;
| - gestisce visualizzazione/nascondimento password;
| - visualizza stato di caricamento;
| - visualizza eventuale errore;
| - può rimuovere il dominio dalla username al commit;
| - normalizza la username PRIMA dell'evento submit;
| - emette submit al componente padre.
|
| NON contiene:
| - store Pinia;
| - chiamate API;
| - logica di autenticazione;
| - dipendenze da Inertia.
|--------------------------------------------------------------------------
*/

import { ref } from 'vue'


/*
|--------------------------------------------------------------------------
| Props
|--------------------------------------------------------------------------
*/

const props = defineProps({

    appName: {
        type: String,
        default: '',
    },

    appSubName: {
        type: String,
        default: '',
    },

    logging: {
        type: Boolean,
        default: false,
    },

    error: {
        type: String,
        default: '',
    },

    usernamePlaceholder: {
        type: String,
        default: 'es: nome.cognome',
    },

    passwordPlaceholder: {
        type: String,
        default: '*******',
    },

    /*
    |--------------------------------------------------------------------------
    | Pulizia dominio username
    |--------------------------------------------------------------------------
    |
    | Se true:
    |
    |   mario.rossi@vigilfuoco.it
    |
    | diventa al commit:
    |
    |   mario.rossi
    |
    | Durante la digitazione il valore NON viene modificato.
    |
    */

    cleanUsernameDomain: {
        type: Boolean,
        default: true,
    },

})


/*
|--------------------------------------------------------------------------
| Models
|--------------------------------------------------------------------------
*/

const username = defineModel(
    'username',
    {
        type: String,
        default: '',
    }
)


const password = defineModel(
    'password',
    {
        type: String,
        default: '',
    }
)


/*
|--------------------------------------------------------------------------
| Emits
|--------------------------------------------------------------------------
*/

const emit = defineEmits([
    'submit',
])


/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const showPass = ref(false)

const usernameInput = ref(null)


/*
|--------------------------------------------------------------------------
| Preparazione username
|--------------------------------------------------------------------------
|
| Questa funzione viene eseguita PRIMA del submit:
|
| - click sul pulsante Login;
| - pressione del tasto Enter.
|
| È importante che il valore DOM venga aggiornato prima della generazione
| dell'evento submit, così anche il password manager del browser vede
| la username già normalizzata.
|--------------------------------------------------------------------------
*/

function prepareUsername() {

    let value = username.value?.trim() ?? ''


    if (props.cleanUsernameDomain) {

        value = value
            .split('@')[0]
            .trim()
    }


    /*
    |--------------------------------------------------------------------------
    | Aggiornamento model
    |--------------------------------------------------------------------------
    */

    username.value = value


    /*
    |--------------------------------------------------------------------------
    | Aggiornamento immediato input DOM
    |--------------------------------------------------------------------------
    */

    if (usernameInput.value) {
        usernameInput.value.value = value
    }
}


/*
|--------------------------------------------------------------------------
| Submit
|--------------------------------------------------------------------------
*/

function submit() {

    if (props.logging) {
        return
    }

    emit('submit')
}
</script>


<template>

    <div
        class="
            relative
            flex
            min-h-[calc(100vh-4rem)]
            flex-col
            items-center
            pt-6
            sm:justify-center
            sm:pt-8
        "
    >

        <!-- ========================================================= -->
        <!-- OVERLAY WAITING -->
        <!-- ========================================================= -->

        <transition name="my-login-fade">

            <div
                v-if="logging"
                class="
                    absolute
                    inset-0
                    z-50
                    grid
                    place-items-center
                    bg-my-surface text-my-text
                    backdrop-blur-sm
                "
                role="status"
                aria-live="polite"
            >

                <div
                    class="
                        flex
                        flex-col
                        items-center
                        gap-3
                    "
                >

                    <svg
                        class="h-8 w-8 animate-spin"
                        viewBox="0 0 24 24"
                        fill="none"
                    >

                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4"
                        />

                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 0 1 8-8v4A4 4 0 0 0 8 12H4z"
                        />

                    </svg>


                    <span class="text-sm text-my-muted">
                        Accesso in corso…
                    </span>

                </div>

            </div>

        </transition>


        <!-- ========================================================= -->
        <!-- HEADER -->
        <!-- ========================================================= -->

        <div
            class="
                flex
                flex-col
                items-center
                gap-3
            "
        >

            <!-- ===================================================== -->
            <!-- LOGO -->
            <!-- ===================================================== -->

            <slot name="logo" />


            <!-- ===================================================== -->
            <!-- NOME APPLICAZIONE -->
            <!-- ===================================================== -->

            <h1
                v-if="appName"
                class="
                    text-center
                    text-3xl
                    font-bold
                    text-my-primary
                "
            >
                {{ appName }}
            </h1>


            <!-- ===================================================== -->
            <!-- SOTTOTITOLO -->
            <!-- ===================================================== -->

            <h5
                v-if="appSubName"
                class="
                    text-center
                    text-base
                    font-semibold
                    text-my-primary
                "
            >
                {{ appSubName }}
            </h5>

        </div>


        <!-- ========================================================= -->
        <!-- LOGIN BOX -->
        <!-- ========================================================= -->

        <div
            class="
                mt-6
                w-full
                overflow-hidden
                bg-my-surface
                text-my-text
                px-6
                py-4
                shadow-md
                sm:max-w-md
                sm:rounded-lg
            "
        >

            <form
                class="relative bg-my-surface text-my-text"
                @keydown.enter.capture="prepareUsername"
                @submit.prevent="submit"
            >

                <!-- ================================================= -->
                <!-- USERNAME -->
                <!-- ================================================= -->

                <div class="mb-5">

                    <label
                        class="
                            mb-2
                            block
                            text-sm
                            font-medium
                            text-current
                        "
                    >
                        Username
                    </label>


                    <div class="relative">

                        <span
                            class="
                                pointer-events-none
                                absolute
                                inset-y-0
                                left-0
                                flex
                                items-center
                                pl-3
                            "
                        >
                            <i
                                class="
                                    fa-solid
                                    fa-user
                                    text-my-input-placeholder
                                "
                            ></i>
                        </span>


                        <input
                            ref="usernameInput"
                            v-model="username"
                            type="text"
                            autocomplete="username"
                            required
                            autofocus
                            :placeholder="usernamePlaceholder"
                            :disabled="logging"
                            class="
                                block
                                w-full
                                rounded-lg
                                border
                                bg-my-input-background placeholder:text-my-input-placeholder border-my-input-border
                                py-2
                                pl-10
                                pr-3
                                text-my-input-text
                                placeholder-gray-400
                                focus:border-my-input-focus
                                focus:outline-none
                                focus:ring-2
                                focus:ring-my-focus
                                disabled:cursor-not-allowed
                                disabled:bg-my-input-disabled
                                disabled:text-my-input-text
                            "
                        />

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- PASSWORD -->
                <!-- ================================================= -->

                <div class="mb-6">

                    <label
                        class="
                            mb-2
                            block
                            text-sm
                            font-medium
                            text-current
                        "
                    >
                        Password
                    </label>


                    <div class="relative">

                        <span
                            class="
                                pointer-events-none
                                absolute
                                inset-y-0
                                left-0
                                flex
                                items-center
                                pl-3
                            "
                        >
                            <i
                                class="
                                    fa-solid
                                    fa-lock
                                    text-my-input-placeholder
                                "
                            ></i>
                        </span>


                        <input
                            v-model="password"
                            :type="showPass ? 'text' : 'password'"
                            autocomplete="current-password"
                            required
                            :placeholder="passwordPlaceholder"
                            :disabled="logging"
                            class="
                                block
                                w-full
                                rounded-lg
                                border
                                bg-my-input-background placeholder:text-my-input-placeholder border-my-input-border
                                py-2
                                pl-10
                                pr-10
                                text-my-input-text
                                placeholder-gray-400
                                focus:border-my-input-focus
                                focus:outline-none
                                focus:ring-2
                                focus:ring-my-focus
                                disabled:cursor-not-allowed
                                disabled:bg-my-input-disabled
                                disabled:text-my-input-text
                            "
                        />


                        <button
                            type="button"
                            :disabled="logging"
                            class="
                                absolute
                                inset-y-0
                                right-0
                                flex
                                items-center
                                pr-3
                                text-my-input-placeholder
                                hover:text-my-input-text
                                disabled:cursor-not-allowed
                                disabled:text-my-input-placeholder
                            "
                            :aria-label="
                                showPass
                                    ? 'Nascondi password'
                                    : 'Mostra password'
                            "
                            @click="showPass = !showPass"
                        >

                            <i
                                v-if="!showPass"
                                class="fa-regular fa-eye"
                            ></i>

                            <i
                                v-else
                                class="fa-regular fa-eye-slash"
                            ></i>

                        </button>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- SUBMIT -->
                <!-- ================================================= -->

                <button
                    type="submit"
                    :disabled="logging"
                    @click="prepareUsername"
                    class="
                        inline-flex
                        w-full
                        items-center
                        justify-center
                        gap-2
                        rounded-lg
                        bg-my-primary
                        px-4
                        py-2.5
                        font-medium
                        text-my-on-primary
                        enabled:hover:bg-my-primary-hover
                        focus:outline-none
                        focus:ring-2
                        focus:ring-my-focus
                        disabled:cursor-not-allowed
                        disabled:bg-my-disabled
                        disabled:text-my-text-disabled
                    "
                >

                    <svg
                        v-if="logging"
                        class="h-5 w-5 animate-spin"
                        viewBox="0 0 24 24"
                        fill="none"
                    >

                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4"
                        />

                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 0 1 8-8v4A4 4 0 0 0 8 12H4z"
                        />

                    </svg>


                    <span>
                        {{ logging ? 'Attendere…' : 'Login' }}
                    </span>

                </button>


                <!-- ================================================= -->
                <!-- ERRORE -->
                <!-- ================================================= -->

                <transition name="my-login-fade">

                    <p
                        v-if="error"
                        class="
                            mt-3
                            text-center
                            text-sm
                            text-my-danger
                        "
                    >
                        {{ error }}
                    </p>

                </transition>


                <!-- ================================================= -->
                <!-- FOOTER -->
                <!-- ================================================= -->

                <slot name="footer" />

            </form>

        </div>

    </div>

</template>


<style scoped>

.my-login-fade-enter-active,
.my-login-fade-leave-active {
    transition: opacity .2s ease;
}

.my-login-fade-enter-from,
.my-login-fade-leave-to {
    opacity: 0;
}

</style>