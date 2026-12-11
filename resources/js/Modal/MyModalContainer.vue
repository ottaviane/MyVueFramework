<!--
File: resources/js/Modal/MyModalContainer.vue
Versione componente: 1.2.2
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/Modal/MyModalContainer.vue
Versione storica di riferimento: 1.2.0
Scopo: Container globale delle modali; shortcut e Promise preservati.
Dipendenze: vue, ./MyModal.vue, ./MyModal.js, ./MyModalStore.js
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/Modal/MyModalContainer.vue
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.2.0
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Container globale per visualizzare e gestire le modali MyFramework.
|
| Keyboard:
|
| - ENTER  -> conferma
| - ESC    -> annulla / chiude
| - 1..9   -> seleziona un link
| - shortcut definita nel link -> seleziona il link
|--------------------------------------------------------------------------
-->

<script setup>
import { themePortal } from '../Theme/catalog.js'
const portalTarget = themePortal()


import {
    onMounted,
    onUnmounted,
} from 'vue'

import MyModal from './MyModal.vue'

import MyModalApi from './MyModal.js'

import { MyModalStore } from './MyModalStore.js'

/*
|--------------------------------------------------------------------------
| Conferma
|--------------------------------------------------------------------------
*/

function confirm(item) {

    MyModalApi.close(
        item.id,
        true
    )

}

/*
|--------------------------------------------------------------------------
| Annulla
|--------------------------------------------------------------------------
*/

function cancel(item) {

    MyModalApi.close(
        item.id,
        false
    )

}

/*
|--------------------------------------------------------------------------
| Chiudi
|--------------------------------------------------------------------------
*/

function close(item) {

    MyModalApi.close(
        item.id,
        false
    )

}

/*
|--------------------------------------------------------------------------
| Selezione link
|--------------------------------------------------------------------------
*/

function select(item, link) {

    MyModalApi.close(
        item.id,
        link
    )

}

/*
|--------------------------------------------------------------------------
| Modale attiva
|--------------------------------------------------------------------------
|
| Se per qualsiasi motivo ci fossero più modali nello store,
| la tastiera deve agire soltanto sull'ultima aperta.
|--------------------------------------------------------------------------
*/

function activeModal() {

    if (!MyModalStore.items.length) {
        return null
    }

    return MyModalStore.items[
        MyModalStore.items.length - 1
    ]

}

/*
|--------------------------------------------------------------------------
| Normalizzazione shortcut
|--------------------------------------------------------------------------
*/

function normalizeKey(value) {

    return String(value ?? '')
        .trim()
        .toLowerCase()

}

/*
|--------------------------------------------------------------------------
| Keyboard
|--------------------------------------------------------------------------
*/

function onKeydown(event) {

    const item = activeModal()

    if (event.defaultPrevented) return
    const owner = event.target?.closest?.('[data-my-modal-id]')
    if (event.target?.closest?.('[role="dialog"]') && (!owner || owner.dataset.myModalId !== String(item?.id))) return
    if (!item) {
        return
    }

    /*
    |--------------------------------------------------------------------------
    | Evita ripetizioni mantenendo premuto un tasto
    |--------------------------------------------------------------------------
    */

    if (event.repeat) {
        return
    }

    /*
    |--------------------------------------------------------------------------
    | ESC
    |--------------------------------------------------------------------------
    |
    | Se esiste il pulsante Annulla, ESC equivale ad Annulla.
    |
    | Se non esiste Annulla ma la modale è chiudibile,
    | ESC equivale alla chiusura.
    |--------------------------------------------------------------------------
    */

    if (event.key === 'Escape') {

        if (item.showCancel) {

            event.preventDefault()
            event.stopPropagation()

            cancel(item)

            return
        }

        if (
            item.closable &&
            !item.persistent
        ) {

            event.preventDefault()
            event.stopPropagation()

            close(item)

        }

        return
    }

    /*
    |--------------------------------------------------------------------------
    | Shortcut dei links
    |--------------------------------------------------------------------------
    |
    | Esempio:
    |
    | {
    |     key: 'save',
    |     label: 'Salva',
    |     shortcut: 's',
    | }
    |--------------------------------------------------------------------------
    */

    if (Array.isArray(item.links)) {

        const pressedKey =
            normalizeKey(event.key)

        const shortcutLink =
            item.links.find(link => {

                if (!link.shortcut) {
                    return false
                }

                return (
                    normalizeKey(link.shortcut) ===
                    pressedKey
                )

            })

        if (shortcutLink) {

            event.preventDefault()
            event.stopPropagation()

            select(
                item,
                shortcutLink
            )

            return
        }

    }

    /*
    |--------------------------------------------------------------------------
    | Numeri 1..9
    |--------------------------------------------------------------------------
    |
    | Se la modale contiene links:
    |
    | 1 -> primo link
    | 2 -> secondo link
    | ...
    |--------------------------------------------------------------------------
    */

    if (
        Array.isArray(item.links) &&
        item.links.length
    ) {

        const number =
            Number(event.key)

        if (
            Number.isInteger(number) &&
            number >= 1 &&
            number <= 9
        ) {

            const link =
                item.links[number - 1]

            if (link) {

                event.preventDefault()
                event.stopPropagation()

                select(
                    item,
                    link
                )

                return
            }

        }

    }

    /*
    |--------------------------------------------------------------------------
    | ENTER
    |--------------------------------------------------------------------------
    |
    | Conferma la modale quando esiste il pulsante Conferma.
    |--------------------------------------------------------------------------
    */

    if (
        event.key === 'Enter' &&
        item.showConfirm
    ) {

        /*
        |--------------------------------------------------------------------------
        | Se ENTER è stato premuto direttamente su un pulsante,
        | lasciamo lavorare normalmente il browser.
        |--------------------------------------------------------------------------
        */

        const target = event.target

        if (
            target instanceof HTMLElement &&
            target.tagName === 'BUTTON'
        ) {
            return
        }

        event.preventDefault()
        event.stopPropagation()

        confirm(item)

    }

}

/*
|--------------------------------------------------------------------------
| Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(() => {

    /*
    |--------------------------------------------------------------------------
    | Capture = true
    |--------------------------------------------------------------------------
    |
    | La modale ha precedenza sui listener keyboard delle singole pagine.
    |
    | Questo è importante soprattutto per ESC.
    |--------------------------------------------------------------------------
    */

    window.addEventListener(
        'keydown',
        onKeydown,
        true
    )

})

onUnmounted(() => {

    window.removeEventListener(
        'keydown',
        onKeydown,
        true
    )

})

</script>

<template>
    <Teleport :to="portalTarget">

    <TransitionGroup

        enter-active-class="transition duration-200 ease-out"

        enter-from-class="opacity-0 scale-95"

        enter-to-class="opacity-100 scale-100"

        leave-active-class="transition duration-150 ease-in"

        leave-from-class="opacity-100 scale-100"

        leave-to-class="opacity-0 scale-95"

    >

        <MyModal

            v-for="item in MyModalStore.items"

            :key="item.id"

            :data-my-modal-id="item.id"

            :type="item.type"

            :title="item.title"

            :message="item.message"

            :links="item.links"

            :confirm-text="item.confirmText"

            :cancel-text="item.cancelText"

            :show-cancel="item.showCancel"

            :show-confirm="item.showConfirm"

            :closable="item.closable"

            :persistent="item.persistent"

            @confirm="confirm(item)"

            @cancel="cancel(item)"

            @close="close(item)"

            @select="select(item, $event)"

        />

    </TransitionGroup>

    </Teleport>
</template>
