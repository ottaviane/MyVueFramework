<!--
File: resources/js/HeroIcons/HeroIcon.vue
Versione componente: 1.0.0
Aggiornamento: 2026-12-02
Provenienza: Legacy/3/MyFramework/1.1.4/HeroIcons/HeroIcon.vue
Versione storica di riferimento: 1.0.0
Scopo: --------------------------------------------------------------------------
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
| Wrapper unico per HeroIcons.
|
| Tutti i componenti dell'applicazione devono utilizzare questo
| componente invece di importare direttamente HeroIcons.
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