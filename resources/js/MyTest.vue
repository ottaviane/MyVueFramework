<!--
File: resources/js/MyTest.vue (Package)
Versione componente: 0.1.0
Aggiornamento: 2026-12-02
Scopo: dimostrare l'importazione di un componente Vue dal pacchetto Composer.
Funzionalità: contatore locale inizializzato a 0, incrementato al clic.
Props, eventi emessi, slot e metodi pubblici: nessuno.
Dipendenze: Vue 3 (ref); Tailwind CSS dell'applicazione ospitante per gli stili.
Esempio in Tester: import MyTest from '@MyVueFramework/MyTest.vue'; <MyTest />.
Limitazioni: stato locale non persistente; componente dimostrativo.
-->
<script setup>
import { ref } from 'vue'

const counter = ref(0)
</script>

<template>
    <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-5">

        <h2 class="text-xl font-semibold text-indigo-800">
            MyVueFramework Package
        </h2>

        <p class="mt-2 text-indigo-600">
            Componente caricato dal pacchetto Composer.
        </p>

        <button
            class="mt-4 rounded-lg bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700"
            @click="counter++"
        >
            Package Counter: {{ counter }}
        </button>

    </div>
</template>
