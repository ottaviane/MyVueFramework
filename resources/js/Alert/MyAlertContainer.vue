<!--
File: resources/js/Alert/MyAlertContainer.vue
Versione componente: 1.0.1
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/Alert/MyAlertContainer.vue
Versione storica di riferimento: 1.0.0
Scopo: Risorsa di supporto MyAlertContainer.
Dipendenze: ./MyAlert.vue, ./MyAlert.js, ./MyAlertStore.js
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File: resources/js/Alert/MyAlertContainer.vue
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
|--------------------------------------------------------------------------
-->

<script setup>
import { themePortal } from '../Theme/catalog.js'
const portalTarget = themePortal()

import MyAlert from './MyAlert.vue'
import MyAlertApi from './MyAlert.js'
import { MyAlertStore } from './MyAlertStore.js'
</script>

<template>
    <Teleport :to="portalTarget">
    <div data-myvue-root class="pointer-events-none fixed right-4 top-4 z-[9999] flex flex-col gap-3">
        <TransitionGroup
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-x-4 opacity-0"
            enter-to-class="translate-x-0 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="translate-x-0 opacity-100"
            leave-to-class="translate-x-4 opacity-0"
        >
            <MyAlert
                v-for="item in MyAlertStore.items"
                :key="item.id"
                :type="item.type"
                :title="item.title"
                :message="item.message"
                :closable="item.closable"
                @close="MyAlertApi.close(item.id)"
            />
        </TransitionGroup>
    </div>
    </Teleport>
</template>
