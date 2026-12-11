<!--
File: resources/js/HeroIcons/HeroIcon.vue
Versione componente: 1.0.0
Aggiornamento: 2026-12-07
Provenienza: Legacy/3/MyFramework/1.1.4/HeroIcons/HeroIcon.vue
Versione storica di riferimento: 1.0.0
Scopo: Wrapper Heroicons per nome; attributi e classi inoltrati all’icona selezionata.
Dipendenze: vue, ./icons.js
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
-->
<!--
|--------------------------------------------------------------------------
| File
|--------------------------------------------------------------------------
| resources/js/HeroIcons/HeroIcon.vue
|
|--------------------------------------------------------------------------
| Versione storica
|--------------------------------------------------------------------------
| 1.0.0
|
|--------------------------------------------------------------------------
| Scopo
|--------------------------------------------------------------------------
| Wrapper opzionale delle icone censite in icons.js.
|
| API name; attributi e classi HOST sono inoltrati all'icona.
| Non impone il proprio utilizzo agli altri componenti del framework.
|
| Esempio:
|
| <HeroIcon
|     name="phone"
|     class="h-5 w-5 text-gray-500"
| />
|
|--------------------------------------------------------------------------
-->

<script setup>

import { computed } from 'vue'
import icons from './icons.js'

const props = defineProps({

    name: {
        type: String,
        required: true,
    },

})

const component = computed(() => {

    return icons[props.name] ?? null

})

</script>

<template>

    <component

        :is="component"

        v-if="component"

        aria-hidden="true"

        v-bind="$attrs"

    />

</template>