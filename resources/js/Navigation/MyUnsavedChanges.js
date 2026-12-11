/*
 * File: resources/js/Navigation/MyUnsavedChanges.js
 * Versione componente: 1.0.1
 * Aggiornamento: 2026-12-07
 * Provenienza: Legacy/3/MyFramework/1.1.4/Navigation/MyUnsavedChanges.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: Guard globale per modifiche non salvate; API init/register/hasUnsavedChanges.
 * Documentazione autonoma: LAYOUT_COMPONENTS_API.md#myunsavedchanges. Nessun evento pubblico.
 * Dipendenze: @inertiajs/vue3, ../Modal/MyModal.js, ../Alert/MyAlert.js
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 * Consolidamento 1.0.1: dispose HMR libera router.before e beforeunload.
 */
/*
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/Navigation/MyUnsavedChanges.js
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.0.0
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Gestione globale delle modifiche non salvate.
|
| Il servizio:
| - permette agli editor di registrare uno stato "dirty";
| - intercetta le navigazioni Inertia;
| - consente Salva / Esci senza salvare / Annulla;
| - intercetta refresh e chiusura della pagina tramite beforeunload.
|--------------------------------------------------------------------------
*/

import { router } from '@inertiajs/vue3'

import MyModal from '../Modal/MyModal.js'
import MyAlert from '../Alert/MyAlert.js'

/*
|--------------------------------------------------------------------------
| Stato interno
|--------------------------------------------------------------------------
*/

const guards = new Map()

let counter = 0

let initialized = false

let dialogOpen = false

let bypassNextVisit = false

/*
|--------------------------------------------------------------------------
| Registrazione editor
|--------------------------------------------------------------------------
*/

function register(options = {}) {

    const id = ++counter

    guards.set(id, {

        label:
            options.label ??
            'Editor',

        isDirty:
            typeof options.isDirty === 'function'
                ? options.isDirty
                : () => false,

        save:
            typeof options.save === 'function'
                ? options.save
                : null,

        discard:
            typeof options.discard === 'function'
                ? options.discard
                : null,

    })

    /*
    |--------------------------------------------------------------------------
    | Restituisce la funzione di unregister.
    |--------------------------------------------------------------------------
    */

    return () => {

        guards.delete(id)

    }

}

/*
|--------------------------------------------------------------------------
| Guard dirty
|--------------------------------------------------------------------------
*/

function getDirtyGuards() {

    return [...guards.values()].filter(guard => {

        try {

            return guard.isDirty() === true

        } catch (error) {

            console.error(
                'MyUnsavedChanges.isDirty:',
                error
            )

            return false

        }

    })

}

function hasUnsavedChanges() {

    return getDirtyGuards().length > 0

}

/*
|--------------------------------------------------------------------------
| Salvataggio
|--------------------------------------------------------------------------
*/

async function saveAll() {

    const dirtyGuards = getDirtyGuards()

    for (const guard of dirtyGuards) {

        if (!guard.save) {
            continue
        }

        await guard.save()

    }

}

/*
|--------------------------------------------------------------------------
| Abbandono modifiche
|--------------------------------------------------------------------------
*/

function discardAll() {

    const dirtyGuards = getDirtyGuards()

    for (const guard of dirtyGuards) {

        if (!guard.discard) {
            continue
        }

        guard.discard()

    }

}

/*
|--------------------------------------------------------------------------
| Dialog
|--------------------------------------------------------------------------
*/

async function askAction() {

    const result = await MyModal.open({

        type: 'warning',

        title: 'Modifiche non salvate',

        message: 'Sono presenti modifiche non salvate. Come vuoi procedere?',

        links: [

            {
                key: 'save',
                label: 'Salva le modifiche e continua',
                shortcut: 's',
            },

            {
                key: 'discard',
                label: 'Esci senza salvare',
                shortcut: 'e',
            },

        ],

        showConfirm: false,

        showCancel: true,

        cancelText: 'Annulla',

        persistent: true,

        closable: false,

    })

    if (!result) {
        return 'cancel'
    }

    return result.key ?? 'cancel'

}

/*
|--------------------------------------------------------------------------
| Opzioni visita Inertia
|--------------------------------------------------------------------------
|
| Ricostruiamo soltanto le opzioni necessarie per ripetere la visita.
|--------------------------------------------------------------------------
*/

function makeVisitOptions(visit) {

    return {

        method:
            visit.method ??
            'get',

        data:
            visit.data ??
            {},

        replace:
            visit.replace ??
            false,

        preserveState:
            visit.preserveState ??
            false,

        preserveScroll:
            visit.preserveScroll ??
            false,

        only:
            visit.only ??
            [],

        except:
            visit.except ??
            [],

        headers:
            visit.headers ??
            {},

        errorBag:
            visit.errorBag ??
            null,

        forceFormData:
            visit.forceFormData ??
            false,

        queryStringArrayFormat:
            visit.queryStringArrayFormat ??
            'brackets',

    }

}

/*
|--------------------------------------------------------------------------
| Riprende una visita precedentemente bloccata
|--------------------------------------------------------------------------
*/

function resumeVisit(visit) {

    bypassNextVisit = true

    router.visit(
        visit.url,
        makeVisitOptions(visit)
    )

}

/*
|--------------------------------------------------------------------------
| Gestione visita bloccata
|--------------------------------------------------------------------------
*/

async function handleBlockedVisit(visit) {

    if (dialogOpen) {
        return
    }

    dialogOpen = true

    try {

        const action = await askAction()

        /*
        |--------------------------------------------------------------------------
        | Annulla
        |--------------------------------------------------------------------------
        */

        if (action === 'cancel') {
            return
        }

        /*
        |--------------------------------------------------------------------------
        | Esci senza salvare
        |--------------------------------------------------------------------------
        */

        if (action === 'discard') {

            discardAll()

            resumeVisit(visit)

            return

        }

        /*
        |--------------------------------------------------------------------------
        | Salva e continua
        |--------------------------------------------------------------------------
        */

        if (action === 'save') {

            try {

                await saveAll()

                /*
                |--------------------------------------------------------------------------
                | Verifica finale
                |--------------------------------------------------------------------------
                |
                | Un save corretto deve aver riallineato lo snapshot.
                |--------------------------------------------------------------------------
                */

                if (hasUnsavedChanges()) {

                    MyAlert.warning({

                        title:
                            'Modifiche ancora presenti',

                        message:
                            'Non tutte le modifiche risultano salvate.',

                    })

                    return

                }

                resumeVisit(visit)

            } catch (error) {

                console.error(
                    'MyUnsavedChanges.save:',
                    error
                )

                MyAlert.error({

                    title:
                        'Salvataggio non riuscito',

                    message:
                        error?.response?.data?.message ??
                        'Non è stato possibile salvare le modifiche.',

                    timeout: 6000,

                })

            }

        }

    } finally {

        dialogOpen = false

    }

}

/*
|--------------------------------------------------------------------------
| Evento Inertia
|--------------------------------------------------------------------------
*/

function onBeforeVisit(event) {

    /*
    |--------------------------------------------------------------------------
    | Visita autorizzata dal servizio
    |--------------------------------------------------------------------------
    */

    if (bypassNextVisit) {

        bypassNextVisit = false

        return true

    }

    const visit = event.detail?.visit

    if (!visit) {
        return true
    }

    /*
    |--------------------------------------------------------------------------
    | Non blocchiamo il prefetch.
    |--------------------------------------------------------------------------
    */

    if (visit.prefetch) {
        return true
    }

    /*
    |--------------------------------------------------------------------------
    | Nessuna modifica pendente.
    |--------------------------------------------------------------------------
    */

    if (!hasUnsavedChanges()) {
        return true
    }

    /*
    |--------------------------------------------------------------------------
    | La visita va fermata immediatamente.
    |
    | Il MyModal è asincrono, quindi prima annulliamo la visita e poi,
    | eventualmente, la rilanciamo.
    |--------------------------------------------------------------------------
    */

    event.preventDefault()

    handleBlockedVisit(visit)

    return false

}

/*
|--------------------------------------------------------------------------
| beforeunload
|--------------------------------------------------------------------------
|
| Refresh, chiusura tab o navigazione esterna.
|
| I browser non consentono di usare una modale Vue in questo caso:
| viene mostrato l'avviso nativo del browser.
|--------------------------------------------------------------------------
*/

function onBeforeUnload(event) {

    if (!hasUnsavedChanges()) {
        return
    }

    event.preventDefault()

    event.returnValue = ''

}

/*
|--------------------------------------------------------------------------
| Init
|--------------------------------------------------------------------------
*/

let stopBeforeVisit = null
function init() {

    /*
    |--------------------------------------------------------------------------
    | Evita doppia inizializzazione.
    |--------------------------------------------------------------------------
    */

    if (initialized) {
        return
    }

    initialized = true

    stopBeforeVisit = router.on(
        'before',
        onBeforeVisit
    )

    window.addEventListener(
        'beforeunload',
        onBeforeUnload
    )

}

/*
|--------------------------------------------------------------------------
| Public API
|--------------------------------------------------------------------------
*/

export default {

    init,

    register,

    hasUnsavedChanges,

}
if (import.meta.hot) import.meta.hot.dispose(() => {
    stopBeforeVisit?.()
    if (typeof window !== 'undefined') window.removeEventListener('beforeunload', onBeforeUnload)
    initialized = false
})
