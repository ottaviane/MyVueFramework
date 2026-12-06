<!--
File: resources/js/Navigation/MyPages.vue
Versione componente: 2.1.1
Aggiornamento: 2026-12-05
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Navigation/MyPages.vue
Versione storica di riferimento: 2.0.0
Scopo: Componente generico per la navigazione tra pagine, sezioni, viste o azioni.
Dipendenze: vue, @inertiajs/vue3
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
API: LAYOUT_COMPONENTS_API.md#mypages. MyTheme: surface/text, selection/on-selection, disabled/text-disabled.
-->
<!--
|--------------------------------------------------------------------------
| File: resources/js/Navigation/MyPages.vue
|--------------------------------------------------------------------------
| Versione storica: 2.0.0
|--------------------------------------------------------------------------
| Scopo:
| Componente generico per la navigazione tra pagine, sezioni, viste o azioni.
|
| Supporta:
| - navigazione tramite route Ziggy/Inertia;
| - navigazione tramite URL diretto;
| - esecuzione di callback personalizzate;
| - route con parametri;
| - riconoscimento automatico della pagina attiva;
| - pattern di route, ad esempio "commesse.*";
| - icone Vue;
| - badge;
| - tooltip;
| - pagine disabilitate o nascoste;
| - separatori;
| - opzioni personalizzate per router.visit();
| - stato di caricamento durante la navigazione;
| - scroll automatico dell'elemento attivo;
| - navigazione tramite tastiera;
| - accessibilità tramite aria-current e aria-disabled.
|--------------------------------------------------------------------------
|
| Installazione:
|
| Il componente richiede:
|
|     npm install @inertiajs/vue3
|
| Per utilizzare le route nominate è necessario che Ziggy sia disponibile
| globalmente tramite la funzione:
|
|     route()
|
|--------------------------------------------------------------------------
|
| Utilizzo base:
|
| <script setup>
| import MyPages from '@MyVueFramework/Navigation/MyPages.vue'
|
| const pages = [
|     {
|         key: 'dashboard',
|         label: 'Dashboard',
|         route_name: 'dashboard',
|     },
|     {
|         key: 'utenti',
|         label: 'Utenti',
|         route_name: 'users.index',
|     },
| ]
| </script>
|
| <template>
|     <MyPages :pages="pages" />
| </template>
|--------------------------------------------------------------------------
|
| Proprietà del componente:
|
| pages
|     Tipo: Array
|     Default: []
|
|     Elenco degli elementi di navigazione.
|
| active
|     Tipo: String|null
|     Default: null
|
|     Forza manualmente la pagina attiva confrontando il valore con
|     page.key.
|
|     Esempio:
|
|         <MyPages
|             :pages="pages"
|             active="dashboard"
|         />
|
| ariaLabel
|     Tipo: String
|     Default: "Navigazione tra pagine"
|
|     Etichetta accessibile associata al tag <nav>.
|
| scrollActiveIntoView
|     Tipo: Boolean
|     Default: true
|
|     Porta automaticamente l'elemento attivo nell'area visibile
|     quando il componente viene montato o cambia la pagina attiva.
|--------------------------------------------------------------------------
|
| Struttura di una pagina:
|
| {
|     key: 'dashboard',
|     label: 'Dashboard',
|
|     route_name: 'dashboard',
|     route_params: {},
|
|     active_route: 'dashboard',
|
|     href: null,
|     external: false,
|
|     action: null,
|
|     icon: null,
|     badge: null,
|     tooltip: null,
|
|     visible: true,
|     enabled: true,
|
|     visit_options: {
|         preserveScroll: true,
|         preserveState: true,
|         replace: false,
|     },
| }
|--------------------------------------------------------------------------
|
| Proprietà delle pagine:
|
| key
|     Identificativo univoco dell'elemento.
|     È obbligatorio per gli elementi normali.
|
| label
|     Testo visualizzato nel pulsante.
|
| route_name
|     Nome della route Ziggy.
|
|     Esempio:
|
|         route_name: 'commesse.index'
|
| route_params
|     Parametri da passare alla route.
|
|     Esempio:
|
|         route_name: 'commesse.show',
|         route_params: {
|             commessa: 15,
|         }
|
| active_route
|     Route o pattern utilizzato per stabilire se l'elemento è attivo.
|
|     Esempi:
|
|         active_route: 'dashboard'
|         active_route: 'commesse.*'
|         active_route: [
|             'commesse.index',
|             'commesse.show',
|             'commesse.edit',
|         ]
|
|     Se active_route non è definito, viene utilizzato route_name.
|
| href
|     URL diretto.
|
|     Esempio:
|
|         href: '/documentazione'
|
| external
|     Se true, l'URL viene aperto tramite window.location oppure in una
|     nuova scheda se target è "_blank".
|
| action
|     Callback eseguita al click.
|
|     Esempio:
|
|         action: () => {
|             openModal()
|         }
|
|     La callback riceve come argomento la pagina selezionata:
|
|         action: page => {
|             console.log(page)
|         }
|
| icon
|     Componente Vue utilizzato come icona.
|
|     Esempio con lucide-vue-next:
|
|         import { Home } from 'lucide-vue-next'
|
|         {
|             key: 'home',
|             label: 'Home',
|             icon: Home,
|         }
|
| badge
|     Valore visualizzato accanto all'etichetta.
|
|     Esempi:
|
|         badge: 5
|         badge: 'Nuovo'
|
| tooltip
|     Testo mostrato tramite attributo title.
|
| visible
|     Se false, l'elemento non viene renderizzato.
|
| enabled
|     Se false, l'elemento viene mostrato ma non è selezionabile.
|
| visit_options
|     Opzioni inoltrate a router.visit().
|
|     Esempio:
|
|         visit_options: {
|             preserveScroll: true,
|             preserveState: true,
|             replace: false,
|             only: ['commesse'],
|         }
|--------------------------------------------------------------------------
|
| Separatori:
|
| È possibile inserire un separatore:
|
| const pages = [
|     {
|         key: 'dashboard',
|         label: 'Dashboard',
|         route_name: 'dashboard',
|     },
|     {
|         separator: true,
|     },
|     {
|         key: 'settings',
|         label: 'Impostazioni',
|         route_name: 'settings.index',
|     },
| ]
|--------------------------------------------------------------------------
|
| URL esterni:
|
| {
|     key: 'docs',
|     label: 'Documentazione',
|     href: 'https://example.com',
|     external: true,
|     target: '_blank',
| }
|--------------------------------------------------------------------------
|
| Callback personalizzate:
|
| {
|     key: 'new',
|     label: 'Nuovo elemento',
|     action: () => {
|         openCreateModal()
|     },
| }
|--------------------------------------------------------------------------
|
| Gestione manuale della pagina attiva:
|
| Quando viene valorizzata la prop active, il componente non utilizza
| Ziggy per determinare la pagina attiva.
|
| Esempio:
|
| <MyPages
|     :pages="pages"
|     active="utenti"
| />
|--------------------------------------------------------------------------
|
| Navigazione da tastiera:
|
| Freccia destra
|     Seleziona l'elemento successivo.
|
| Freccia sinistra
|     Seleziona l'elemento precedente.
|
| Home
|     Seleziona il primo elemento.
|
| End
|     Seleziona l'ultimo elemento.
|
| Invio o spazio
|     Attiva l'elemento selezionato.
|--------------------------------------------------------------------------
|
| Evento emesso:
|
| navigate
|     Emesso prima della navigazione o dell'esecuzione dell'azione.
|
|     Esempio:
|
|         <MyPages
|             :pages="pages"
|             @navigate="handleNavigate"
|         />
|
|         function handleNavigate(page) {
|             console.log(page)
|         }
|--------------------------------------------------------------------------
|
| Priorità dell'azione al click:
|
| 1. action
| 2. route_name
| 3. href
|
| Se una pagina contiene contemporaneamente action e route_name,
| viene eseguita action.
|--------------------------------------------------------------------------
|
| Note:
|
| - I separatori non partecipano alla navigazione da tastiera.
| - Gli elementi con enabled=false vengono ignorati dalla navigazione
|   tramite tastiera.
| - Durante router.visit() il pulsante selezionato viene disabilitato
|   fino al completamento o all'errore della richiesta.
| - Il componente non applica controlli autorizzativi direttamente:
|   le autorizzazioni devono essere trasformate dal chiamante nel valore
|   della proprietà visible.
|--------------------------------------------------------------------------
-->

<script setup>
import { useMyConfigProps } from '../Config/useMyConfig.js'

import {
    computed,
    nextTick,
    onMounted,
    ref,
    watch,
} from 'vue'

import { router, usePage } from '@inertiajs/vue3'
const inertiaPage = usePage()

const rawProps = defineProps({
    pages: {
        type: Array,
        default: () => [],
    },

    active: {
        type: String,
        default: null,
    },

    ariaLabel: {
        type: String,
        default: 'Navigazione tra pagine',
    },

    scrollActiveIntoView: {
        type: Boolean,
        default: true,
    },
})
const props = useMyConfigProps(rawProps, {"scrollActiveIntoView":"components.navigation.scroll_active"})

const emit = defineEmits([
    'navigate',
])

const loadingKey = ref(null)
const focusedIndex = ref(-1)
const pageElements = ref([])

const visiblePages = computed(() => {
    return props.pages.filter(page => page.visible !== false)
})

const navigablePages = computed(() => {
    return visiblePages.value.filter(page => {
        return page.separator !== true && !isDisabled(page)
    })
})

function getPageKey(page, index = null) {
    if (page.separator === true) {
        return `separator-${index}`
    }

    return page.key ?? `page-${index}`
}

function matchesCurrentRoute(routePattern) {
    // La posizione Inertia rende reattivo anche il riconoscimento Ziggy della rotta.
    void inertiaPage.url
    if (!routePattern) {
        return false
    }

    if (Array.isArray(routePattern)) {
        return routePattern.some(pattern => route().current(pattern))
    }

    return route().current(routePattern)
}

function isActive(page) {
    if (page.separator === true) {
        return false
    }

    if (props.active !== null) {
        return page.key === props.active
    }

    if (page.active_route) {
        return matchesCurrentRoute(page.active_route)
    }

    if (page.route_name) {
        return matchesCurrentRoute(page.route_name)
    }

    return false
}

function getPageUrl(page) {
    if (page.route_name) {
        return route(
            page.route_name,
            page.route_params ?? {},
        )
    }

    return page.href ?? null
}

function isLoading(page) {
    return loadingKey.value === page.key
}

function isDisabled(page) {
    return page.enabled === false || isLoading(page)
}

function setPageElement(element, index) {
    if (element) {
        pageElements.value[index] = element
        return
    }

    delete pageElements.value[index]
}

function getNavigableElementIndex(page) {
    return navigablePages.value.findIndex(item => item === page)
}

function focusPageByIndex(index) {
    const pages = navigablePages.value

    if (pages.length === 0) {
        focusedIndex.value = -1
        return
    }

    const normalizedIndex = Math.max(
        0,
        Math.min(index, pages.length - 1),
    )

    focusedIndex.value = normalizedIndex

    const page = pages[normalizedIndex]
    const visibleIndex = visiblePages.value.findIndex(item => item === page)
    const element = pageElements.value[visibleIndex]

    element?.focus()
    element?.scrollIntoView({
        behavior: 'smooth',
        block: 'nearest',
        inline: 'nearest',
    })
}

function focusNextPage(currentPage) {
    const currentIndex = getNavigableElementIndex(currentPage)

    if (currentIndex === -1) {
        focusPageByIndex(0)
        return
    }

    const nextIndex = currentIndex >= navigablePages.value.length - 1
        ? 0
        : currentIndex + 1

    focusPageByIndex(nextIndex)
}

function focusPreviousPage(currentPage) {
    const currentIndex = getNavigableElementIndex(currentPage)

    if (currentIndex === -1) {
        focusPageByIndex(0)
        return
    }

    const previousIndex = currentIndex <= 0
        ? navigablePages.value.length - 1
        : currentIndex - 1

    focusPageByIndex(previousIndex)
}

function handleKeydown(event, page) {
    switch (event.key) {
        case 'ArrowRight':
            event.preventDefault()
            focusNextPage(page)
            break

        case 'ArrowLeft':
            event.preventDefault()
            focusPreviousPage(page)
            break

        case 'Home':
            event.preventDefault()
            focusPageByIndex(0)
            break

        case 'End':
            event.preventDefault()
            focusPageByIndex(navigablePages.value.length - 1)
            break

        case 'Enter':
        case ' ':
            event.preventDefault()
            goToPage(page)
            break
    }
}

function executeExternalNavigation(page, url) {
    if (page.target === '_blank') {
        window.open(
            url,
            '_blank',
            'noopener,noreferrer',
        )

        return
    }

    window.location.href = url
}

function executeInertiaNavigation(page, url) {
    router.visit(url, {
        ...(page.visit_options ?? {}),

        // I guard possono annullare in before senza invocare onCancel/onFinish.
        // Loading inizia soltanto quando Inertia avvia realmente la visita.
        onStart: visit => {
            loadingKey.value = page.key
            page.visit_options?.onStart?.(visit)
        },

        onFinish: visit => {
            loadingKey.value = null

            page.visit_options?.onFinish?.(visit)
        },

        onError: errors => {
            loadingKey.value = null

            page.visit_options?.onError?.(errors)
        },

        onCancel: () => {
            loadingKey.value = null

            page.visit_options?.onCancel?.()
        },
    })
}

async function goToPage(page) {
    if (page.separator === true) {
        return
    }

    if (isDisabled(page)) {
        return
    }

    emit('navigate', page)

    if (typeof page.action === 'function') {
        await page.action(page)
        return
    }

    const url = getPageUrl(page)

    if (!url) {
        return
    }

    if (page.external === true) {
        executeExternalNavigation(page, url)
        return
    }

    executeInertiaNavigation(page, url)
}

async function scrollActivePageIntoView() {
    if (!props.scrollActiveIntoView) {
        return
    }

    await nextTick()

    const activeIndex = visiblePages.value.findIndex(page => isActive(page))

    if (activeIndex === -1) {
        return
    }

    const element = pageElements.value[activeIndex]

    element?.scrollIntoView({
        behavior: 'smooth',
        block: 'nearest',
        inline: 'center',
    })
}

watch(
    () => [
        props.active,
        props.pages,
        props.scrollActiveIntoView,
        inertiaPage.url,
    ],
    () => {
        scrollActivePageIntoView()
    },
    {
        deep: true,
    },
)

onMounted(() => {
    scrollActivePageIntoView()
})
</script>

<template>
    <div class="border-b border-my-border bg-my-surface text-my-text">
        <nav
            :aria-label="ariaLabel"
            class="flex items-center gap-2 overflow-x-auto px-4 py-3"
        >
            <template
                v-for="(page, index) in visiblePages"
                :key="getPageKey(page, index)"
            >
                <div
                    v-if="page.separator === true"
                    class="mx-1 h-6 w-px shrink-0 bg-my-border"
                    role="separator"
                    aria-orientation="vertical"
                />

                <button
                    v-else
                    :ref="element => setPageElement(element, index)"
                    type="button"
                    :disabled="isDisabled(page)"
                    :title="page.tooltip ?? undefined"
                    :aria-current="isActive(page) ? 'page' : undefined"
                    :aria-disabled="isDisabled(page) ? 'true' : 'false'"
                    :tabindex="isDisabled(page) ? -1 : 0"
                    class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-md px-4 py-2 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-my-focus"
                    :class="[
                        isDisabled(page)
                            ? 'bg-my-disabled text-my-text-disabled'
                            : isActive(page) ? 'bg-my-selection text-my-on-selection'
                            : 'bg-my-surface text-my-text hover:bg-my-navigation-hover hover:text-my-text',

                        isDisabled(page)
                            ? 'cursor-not-allowed'
                            : 'cursor-pointer',
                    ]"
                    @click="goToPage(page)"
                    @keydown="handleKeydown($event, page)"
                    @focus="focusedIndex = getNavigableElementIndex(page)"
                >
                    <component
                        :is="page.icon"
                        v-if="page.icon"
                        class="h-4 w-4 shrink-0"
                        aria-hidden="true"
                    />

                    <span>
                        {{ page.label }}
                    </span>

                    <span
                        v-if="page.badge !== null && page.badge !== undefined"
                        class="inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-semibold"
                        :class="[
                            isDisabled(page) ? 'bg-my-disabled text-my-text-disabled'
                                : 'bg-my-surface-active text-my-text',
                        ]"
                    >
                        {{ page.badge }}
                    </span>

                    <svg
                        v-if="isLoading(page)"
                        class="h-4 w-4 animate-spin"
                        viewBox="0 0 24 24"
                        fill="none"
                        aria-hidden="true"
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
                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                        />
                    </svg>
                </button>
            </template>
        </nav>
    </div>
</template>
