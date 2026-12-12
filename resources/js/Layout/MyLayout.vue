<!--
File: resources/js/Layout/MyLayout.vue
Versione componente: 1.11.0
Aggiornamento: 2026-12-12
MyConfig: default generali reattivi; props esplicite e API originali preservati.
Provenienza: Legacy/3/MyFramework/1.1.4/Layout/MyLayout.vue
Versione storica di riferimento: 1.2.0
Scopo: Layout generico con accesso Admin nativo, showAdmin=true, da MyInertia/MyGroups.
Logout: protocollo frontend MyAuth verso rotte HOST, guard e feedback immediato, nessun backend imposto.
Dipendenze: vue, @inertiajs/vue3, ./ApplicationLogo.vue, ./Dropdown.vue, ./DropdownLink.vue, ./NavLink.vue, ./ResponsiveNavLink.vue, ../Session/MySession.js, ../Session/MySessionIndicator.vue, ../Alert/MyAlertContainer.vue, ../Modal/MyModalContainer.vue, ../DocumentViewer/MyDocumentViewer.vue, ../Events/useMyEvents.js, ../Auth/useMyAuth.js, ../Session/useMySession.js, ../Data/useMyDataApp.js
Adattamento: Rimossi import dei dropdown dell’host; aggiunti componenti locali e punti di sostituzione tramite props.
Adattamento: Conservati sottomenu desktop/mobile, transizioni, contenitori globali e alias AppLogo presente nelle versioni precedenti.
Nuove props: routeResolver=null, dropdownComponent=null, dropdownLinkComponent=null, AppLogo=null (alias storico).
Correzione 1.9.1: import useMyBusy nello script setup; montaggio browser e console verificati.
Correzione 1.3.2: un solo sottomenu desktop; chiusura su uscita dall’area, esterno, Escape e selezione.
Correzione 1.3.1: il timeout mobile legge expiresIn dal composable esistente, senza nuovo stato.
Le props, gli eventi e gli slot preesistenti sono conservati nel codice recuperato.
Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
MyTheme: colori semantici da token CSS; props/slot/classi HOST esplicite restano punti di personalizzazione.
Contrasto: foreground coerenti con le superfici; eredità intenzionale e stati senza opacità del testo.
API: LAYOUT_COMPONENTS_API.md#mylayout. manageSession=true preserva il monitor; false osserva soltanto e non avvia/ferma polling.
-->
<script setup>
import { useMyBusy } from '../Busy/useMyBusy.js'
import '../Theme/bootstrap.js'
import { useMyInertiaBridge } from '../Inertia/useMyInertiaBridge.js'
import { useMyConfigProps } from '../Config/useMyConfig.js'

/**
 * File: resources/js/Layout/MyLayout.vue
 * Versione storica: 1.2.0
 * Data: 2026-06-24
 * Scopo:
 * Layout generico del framework MyVueFramework.
 *
 * Integra:
 * - MyAuth per stato utente/logout
 * - MySession per monitor sessione
 * - MyEvents per eventi globali
 * - MyDataApp per dati browser/app
 *
 * Note:
 * - fixedLayout=true mantiene navbar, header e footer sempre visibili.
 * - Il contenuto pagina scorre solo dentro il main.
 */

import { ref, computed, watch, onMounted, onUnmounted, defineProps } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

import ApplicationLogo from './ApplicationLogo.vue'
import Dropdown from './Dropdown.vue'
import DropdownLink from './DropdownLink.vue'
import NavLink from './NavLink.vue'
import ResponsiveNavLink from './ResponsiveNavLink.vue'
import MyMenu from '../Navigation/MyMenu.vue'
import { useMyMenu } from '../Navigation/useNavigation.js'
import { useMyGroups } from '../Groups/useMyGroups.js'
import { adminDestination, containsAdminDestination } from './adminNavigation.js'
import MyConfig from '../Config/MyConfig.js'
import MySession from '../Session/MySession.js'
import MySessionIndicator from '../Session/MySessionIndicator.vue'
import MyAlertContainer from '../Alert/MyAlertContainer.vue'
import MyModalContainer from '../Modal/MyModalContainer.vue'
import MyDocumentViewer from '../DocumentViewer/MyDocumentViewer.vue'

import { useMyEvents } from '../Events/useMyEvents.js'
import { useMyAuth } from '../Auth/useMyAuth.js'
import { useMySession, provideMySessionOwner, bindMySessionConfig } from '../Session/useMySession.js'
import { useMyDataApp } from '../Data/useMyDataApp.js'

/************************ PAGE **********************************/

const page = usePage()
const inertia = useMyInertiaBridge()
provideMySessionOwner()
const route = (...args) => (props.routeResolver ?? globalThis.route)(...args)

/************************ PROPS **********************************/

const rawProps = defineProps({
    appName: {
        type: String,
        default: null,
    },

    homeRoute: {
        type: String,
        default: 'home',
    },

    loginRoute: {
        type: String,
        default: 'login',
    },

    logoutRoute: {
        type: String,
        default: 'logout',
    },

    profileRoute: {
        type: String,
        default: 'profile.edit',
    },

    sessionRoute: {
        type: String,
        default: 'api.user-activity.show',
    },

    // Opt-out HOST utile quando il layout è usato senza gestione della sessione (es. anteprima isolata).
    manageSession: { type: Boolean, default: true },

    sessionInterval: {
        type: Number,
        default: 10000,
    },

    debug: {
        type: Boolean,
        default: false,
    },

    fixedLayout: {
        type: Boolean,
        default: true,
    },

    // Modalità pubblica HOST: solo navigazione pubblica, anche con una sessione attiva.
    publicMode: { type: Boolean, default: false },
    publicAction: { type: Object, default: null }, // { href, label, fullReload? } oppure null

    // Controllo presentazionale: non attribuisce mai autorizzazioni.
    showAdmin: { type: Boolean, default: true },

    showSessionTimeout: {
        type: Boolean,
        default: false,
    },

    resetDataOnLogout: {
        type: Array,
        default: () => [],
    },

    // Alias storico mantenuto per chi usava la prop AppLogo.
    AppLogo: { type: Object, default: null },
    dropdownComponent: { type: [Object, Function], default: null },
    dropdownLinkComponent: { type: [Object, Function], default: null },
    routeResolver: { type: Function, default: null },

    appLogo: {
        type: Object,
        default: null,
    },

    backgroundImage: {
        type: String,
        default: null,
    },

    backgroundOverlay: {
        type: Boolean,
        default: false,
    },

    menu: { type: [String, Array], default: null },
    sidebarMenu: { type: [String, Array], default: null },
    userMenu: { type: [String, Array], default: null },
    vociDiMenu: {
        type: Array,
        default: () => [
            {
                route_name: 'home',
                active_when: ['dashboard', 'home'],
                label: 'Home',
                visible: true,
            },
            {
                route_href: '/help',
                active_when: ['help'],
                label: 'Guida',
                visible: true,
            },
            {
                route_name: 'about',
                active_when: ['about'],
                label: 'About',
                visible: true,
            },
        ],
    },
})
const props = useMyConfigProps(rawProps, {"showAdmin":"layout.show_admin","fixedLayout":"layout.fixed","showSessionTimeout":"layout.show_session_timeout","backgroundOverlay":"layout.background_overlay","sessionInterval":"layout.session_interval_ms"})

/************************ EMITS **********************************/

const emit = defineEmits([
    'before-login',
    'login-success',
    'login-error',

    'before-logout',
    'logout-success',
    'logout-error',
    'logout',

    'session-expired',
    'session-checked',

    'change',
])

/************************ COMPOSABLES **********************************/

const myEvents = useMyEvents()
const myAuth = useMyAuth()
const logoutPending=ref(false)
const busyArea=ref(null), busyFocus=ref(null)
const operations=useMyBusy(null,null,{blockingScope:'application',areaRef:busyArea,focusRef:busyFocus})

const warningBelow = computed(() => MyConfig.resolve('session.warning_below_seconds', { fallback: 300 }))
bindMySessionConfig(() => props.manageSession && !props.publicMode ? { interval: props.sessionInterval, warningBelow: warningBelow.value } : {})
const mySession = useMySession({ observeOnly: true, autoStart: false })
let ownsSession = false
function startManagedSession() {
    if (props.publicMode || !props.manageSession || !isAuthenticated.value || ownsSession) return
    MySession.configure({ interval: props.sessionInterval, warningBelow: warningBelow.value,
        routeName: props.sessionRoute, routeResolver: route })
    MySession.start()
    ownsSession = true
}

const myDataApp = useMyDataApp()

/************************ STATE **********************************/

const showingNavigationDropdown = ref(false)
const desktopMenuKey = ref(null)
const desktopMenuElement = ref(null)
const mobileMenuKey = ref(null)

/************************ COMPUTED **********************************/

const effectiveLogo = computed(() => props.appLogo ?? props.AppLogo)

const appVersion = computed(() => {
    return page.props?.app?.version || '0.0.0'
})

const appTitle = computed(() => {
    return props.appName || page.props?.app?.name || 'MyApp'
})

const user = computed(() => {
    return inertia.user.value ?? null
})

const isAuthenticated = computed(() => {
    return !!user.value
})

watch(() => [props.manageSession, props.publicMode, isAuthenticated.value], ([enabled, publicMode, authenticated]) => {
    if (enabled && !publicMode && authenticated) startManagedSession()
    else if (ownsSession) { mySession.stop(); ownsSession = false }
})

const remainingSeconds = computed(() => {
    return mySession.expiresIn.value
})

const groups = useMyGroups()
const mainMenu = useMyMenu(() => props.menu, () => props.routeResolver)
const sideMenu = useMyMenu(() => props.sidebarMenu, () => props.routeResolver)
const accountMenu = useMyMenu(() => props.userMenu, () => props.routeResolver)
const adminHref = computed(() => adminDestination(inertia.administration.value, groups))
const showNativeAdmin = computed(() => !props.publicMode && isAuthenticated.value && props.showAdmin && adminHref.value && !containsAdminDestination([
    ...(props.menu === null ? visibleMenuItems.value : mainMenu.items.value),
    ...sideMenu.items.value, ...accountMenu.items.value,
], adminHref.value, route))
const hasMobileNavigation = computed(() => !props.publicMode || (props.menu === null ? visibleMenuItems.value.length > 0 : mainMenu.items.value.length > 0))
const adminActive = computed(() => adminHref.value && page.url.split('?')[0].replace(/\/$/,'') === adminHref.value.replace(/\/$/,''))

const visibleMenuItems = computed(() => {
    return props.vociDiMenu.filter(item => item.visible !== false)
})

function menuKey(item) {
    return item.route_name || item.route_href || item.label
}

function visibleSubmenuItems(item) {
    return Array.isArray(item.submenu)
        ? item.submenu.filter(subitem => subitem.visible !== false)
        : []
}

function hasSubmenu(item) {
    return visibleSubmenuItems(item).length > 0
}

function isMenuOpen(item) {
    return desktopMenuKey.value === menuKey(item)
}

function isMenuActive(item) {
    return isActive(item)
        || visibleSubmenuItems(item).some(subitem => isActive(subitem))
}

function closeDesktopMenu() {
    desktopMenuKey.value = null
    desktopMenuElement.value = null
}

function openDesktopMenu(item, element) {
    desktopMenuKey.value = menuKey(item)
    desktopMenuElement.value = element
}

function handleMenuPointerEnter(item, event) {
    // Touch/pen continuano ad aprire tramite click, senza hover sintetico.
    if (event.pointerType !== 'mouse') return

    if (hasSubmenu(item)) {
        openDesktopMenu(item, event.currentTarget)
    }
}

function handleMenuPointerLeave(item, event) {
    if (event.pointerType !== 'mouse' || desktopMenuKey.value !== menuKey(item)) return

    // Il contenitore comprende anche il pannello assoluto: attraversarlo non chiude il menu.
    if (event.relatedTarget instanceof Node && event.currentTarget.contains(event.relatedTarget)) return
    closeDesktopMenu()
}

function handleMenuClick(item, event = null) {
    if (!hasSubmenu(item)) {
        closeDesktopMenu()
        return
    }

    if (!item.route_name && !item.route_href) event?.preventDefault()

    openDesktopMenu(item, event?.currentTarget?.closest('[data-myvue-desktop-menu]') ?? null)
}

function closeDesktopMenuOutside(event) {
    if (desktopMenuKey.value === null) return
    if (!(event.target instanceof Node) || !desktopMenuElement.value?.contains(event.target)) {
        closeDesktopMenu()
    }
}

function closeDesktopMenuOnEscape(event) {
    if (event.key === 'Escape' && desktopMenuKey.value !== null) {
        const trigger = desktopMenuElement.value?.querySelector('a, button')
        closeDesktopMenu()
        trigger?.focus()
    }
}

function toggleMobileMenu(item, event = null) {
    if (!hasSubmenu(item)) {
        return
    }

    if (!item.route_name && !item.route_href) {
        event?.preventDefault()
    }

    const key = menuKey(item)
    mobileMenuKey.value = mobileMenuKey.value === key ? null : key
}

/************************ FUNCTIONS **********************************/

function hrefFor(item) {
    if (item.route_href) {
        return item.route_href
    }

    if (item.route_name) {
        return route(item.route_name)
    }

    return '#'
}

function isActive(item) {
    const activeWhen = item.active_when ?? []

    if (Array.isArray(activeWhen)) {
        return activeWhen.some((routeName) => route().current(routeName))
    }

    return route().current(activeWhen)
}

function goToLogin() {
    router.visit(route(props.loginRoute))
}

async function logout() {
    if(logoutPending.value)return
    logoutPending.value=true
    emit('before-logout');myEvents.emit?.('my-layout:before-logout')
    try{
        for(const key of Array.isArray(props.resetDataOnLogout)?props.resetDataOnLogout:[])myDataApp.remove?.(key)
        // Lo stesso protocollo usa le rotte HOST: non richiede MyAuth backend né Fortify.
        const started=myAuth.logout({url:route(props.logoutRoute||'logout'),preserveScroll:false,
            onComplete:result=>{
                logoutPending.value=false
                if(result.outcome==='success'){emit('logout-success');emit('logout');myEvents.emit?.('my-layout:logout-success')}
                else{const error={reason:result.reason,outcome:result.outcome,httpStatus:result.httpStatus};emit('logout-error',error);myEvents.emit?.('my-layout:logout-error',error)}
            },
        })
        if(started===false)logoutPending.value=false
    }catch{logoutPending.value=false;const error={reason:'exception',outcome:'unverified'};emit('logout-error',error);myEvents.emit?.('my-layout:logout-error',error)}
}

function handleSessionExpired(payload = null) {
    emit('session-expired', payload)
    myEvents.emit?.('my-layout:session-expired', payload)

    goToLogin()
}

function handleSessionChecked(payload = null) {
    emit('session-checked', payload)
    myEvents.emit?.('my-layout:session-checked', payload)
}

/************************ LIFECYCLE **********************************/

onMounted(() => {
    window.addEventListener('click', closeDesktopMenuOutside, true)
    window.addEventListener('keydown', closeDesktopMenuOnEscape)

    startManagedSession()
})

onUnmounted(() => {
    window.removeEventListener('click', closeDesktopMenuOutside, true)
    window.removeEventListener('keydown', closeDesktopMenuOnEscape)
    closeDesktopMenu()
    if (ownsSession) mySession.stop?.()
})
</script>

<template>
    <div data-myvue-root
        class="relative text-my-text"
        :class="[
            props.fixedLayout
                ? 'flex h-screen flex-col overflow-x-clip'
                : 'min-h-screen',
            backgroundImage ? '' : 'bg-my-background',
        ]"
        :style="backgroundImage
            ? {
                backgroundImage: `url(${backgroundImage})`,
                backgroundSize: 'cover',
                backgroundPosition: 'center',
                backgroundRepeat: 'no-repeat',
            }
            : null"
    >
        <!-- BACKGROUND OVERLAY -->
        <div
            v-if="backgroundImage && props.backgroundOverlay"
            class="absolute inset-0 z-0 bg-my-overlay"
        />

        <!-- GLOBAL CONTAINERS -->
        <p v-if="operations.state.enabled" role="status" aria-live="polite" class="sr-only">{{ operations.message.value }}{{ operations.state.longRunning ? ' L’operazione richiede più tempo; attendi senza ripetere il comando.' : '' }}</p>
        <p v-if="operations.state.longRunning" role="status" class="fixed right-3 top-3 z-[9997] max-w-sm rounded border border-my-border bg-my-surface px-3 py-2 text-sm text-my-text shadow">L’operazione richiede più tempo. Attendi senza ripetere il comando.</p>
        <MyAlertContainer />
        <MyModalContainer />
        <MyDocumentViewer />

        <!-- REAL LAYOUT -->
        <div
            class="relative z-10"
            :class="[
                props.fixedLayout
                    ? 'flex h-screen flex-col overflow-x-clip'
                    : 'min-h-screen'
            ]"
        >
            <!-- NAVBAR -->
            <nav class="relative z-20 shrink-0 border-b border-my-border bg-my-header text-my-header-text backdrop-blur">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 justify-between">
                        <!-- LEFT -->
                        <div class="flex">
                            <!-- LOGO -->
                            <div class="flex shrink-0 items-center">
                                <component
                                    :is="props.publicMode ? 'a' : Link"
                                    :href="route(homeRoute)"
                                    class="flex items-center"
                                >
                                    <slot name="logo">

                                        <img
                                            v-if="effectiveLogo?.src"
                                            :src="effectiveLogo.src"
                                            :alt="effectiveLogo.alt ?? appTitle"
                                            class="block h-11 w-auto object-contain"
                                        >

                                        <ApplicationLogo
                                            v-else
                                            :alt="appTitle"
                                            class="block h-9 w-auto fill-current text-my-text"
                                        />

                                    </slot>
                                </component>
                            </div>

                            <!-- MyMenu opt-in; configurazioni storiche vociDiMenu conservate. -->
                            <MyMenu v-if="menu !== null" :menu="menu" :resolved-items="mainMenu.items.value" orientation="horizontal" label="Navigazione principale" class="hidden sm:block" />
                            <div v-if="showNativeAdmin" class="hidden h-16 items-center sm:ms-6 sm:flex">
                                <NavLink :href="adminHref" :active="!!adminActive">Admin</NavLink>
                            </div>
                            <!-- DESKTOP NAV -->
                            <div v-if="menu === null" class="hidden h-16 space-x-8 sm:-my-px sm:ms-10 sm:flex sm:items-center">
                                <div
                                    v-for="item in visibleMenuItems"
                                    :key="item.label"
                                    class="relative flex h-full items-center"
                                    data-myvue-desktop-menu
                                    @pointerenter="handleMenuPointerEnter(item, $event)"
                                    @pointerleave="handleMenuPointerLeave(item, $event)"
                                >
                                    <NavLink
                                        :href="hrefFor(item)"
                                        :active="isMenuActive(item)"
                                        :aria-expanded="hasSubmenu(item) ? isMenuOpen(item) : undefined"
                                        :badge="Number(item.badge) || 0"
                                        :badge-color="item.badgeColor ?? 'bg-my-danger'"
                                        @click="handleMenuClick(item, $event)"
                                    >
                                        {{ item.label }}
                                    </NavLink>

                                    <Transition
                                        enter-active-class="transition duration-150 ease-out"
                                        enter-from-class="-translate-y-1 opacity-0"
                                        enter-to-class="translate-y-0 opacity-100"
                                        leave-active-class="transition duration-100 ease-in"
                                        leave-from-class="translate-y-0 opacity-100"
                                        leave-to-class="-translate-y-1 opacity-0"
                                    >
                                        <div
                                            v-if="hasSubmenu(item) && isMenuOpen(item)"
                                            class="absolute left-0 top-full z-50 min-w-56 rounded-md border border-my-border bg-my-surface text-my-text py-1 shadow-lg"
                                        >
                                            <Link
                                                v-for="subitem in visibleSubmenuItems(item)"
                                                :key="subitem.label"
                                                :href="hrefFor(subitem)"
                                                class="block whitespace-nowrap px-4 py-2 text-sm text-my-text transition hover:bg-my-navigation-hover hover:text-my-text"
                                                :aria-current="isActive(subitem) ? 'page' : undefined"
                                                :class="isActive(subitem) ? 'bg-my-navigation-active font-semibold text-my-text' : ''"
                                                @click="closeDesktopMenu"
                                            >
                                                {{ subitem.label }}
                                            </Link>
                                        </div>
                                    </Transition>
                                </div>
                            </div>
                        </div>

                        <!-- DESKTOP USER MENU -->
                        <div
                            v-if="isAuthenticated && !props.publicMode"
                            class="hidden gap-4 sm:ms-6 sm:flex sm:items-center"
                        >
                            <MySessionIndicator
                                v-if="props.showSessionTimeout"
                                :interval="props.sessionInterval"
                                :warning-below="warningBelow"
                                :status-url="route(sessionRoute)"
                                :logout-url="route(logoutRoute)"
                            />

                            <slot name="topbar-right" />

                            <div class="relative ms-3">
                                <component :is="dropdownComponent || Dropdown" align="right" width="48">
                                    <template #trigger="triggerState">
                                        <button
                                            type="button"
                                            :aria-expanded="triggerState?.open"
                                            aria-haspopup="true"
                                            class="inline-flex items-center rounded-md border border-transparent bg-my-surface px-3 py-2 text-sm font-medium leading-4 text-my-muted transition hover:text-my-text focus:outline-none"
                                        >
                                            {{ user.name }}

                                            <svg
                                                class="-me-0.5 ms-2 h-4 w-4"
                                                xmlns="http://www.w3.org/2000/svg"
                                                viewBox="0 0 20 20"
                                                fill="currentColor"
                                            >
                                                <path
                                                    fill-rule="evenodd"
                                                    clip-rule="evenodd"
                                                    d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                />
                                            </svg>
                                        </button>
                                    </template>

                                    <template #content>
                                        <MyMenu v-if="userMenu !== null" :menu="userMenu" :resolved-items="accountMenu.items.value" label="Menu utente" />
                                        <slot name="user-menu-before" />

                                        <component :is="dropdownLinkComponent || DropdownLink" :href="route(profileRoute)">
                                            Profilo
                                        </component>

                                        <component :is="dropdownLinkComponent || DropdownLink"
                                            as="button"
                                            :disabled="logoutPending" :aria-busy="logoutPending || undefined" @click="logout"
                                        >
                                            {{ logoutPending ? 'Uscita in corso…' : 'Logout' }}
                                        </component>

                                        <slot name="user-menu-after" />
                                    </template>
                                </component>
                            </div>
                        </div>

                        <!-- Azione pubblica unica, visibile anche su schermi piccoli. -->
                        <div v-else-if="props.publicMode" class="ms-auto flex items-center">
                            <a v-if="props.publicAction?.href && props.publicAction.fullReload"
                                :href="props.publicAction.href" class="px-2 py-3 text-sm font-medium hover:underline focus-visible:outline-2 focus-visible:outline-my-focus">
                                {{ props.publicAction.label }}
                            </a>
                            <NavLink v-else-if="props.publicAction?.href" :href="props.publicAction.href">
                                {{ props.publicAction.label }}
                            </NavLink>
                        </div>
                        <!-- LOGIN storico -->
                        <div
                            v-else
                            class="hidden sm:ms-6 sm:flex sm:items-center"
                        >
                            <NavLink
                                :href="route(loginRoute)"
                                :active="route().current(loginRoute)"
                            >
                                Login
                            </NavLink>
                        </div>

                        <!-- MOBILE HAMBURGER -->
                        <div v-if="hasMobileNavigation" class="-me-2 flex items-center sm:hidden">
                            <button
                                type="button"
                                :aria-expanded="showingNavigationDropdown"
                                aria-label="Apri o chiudi la navigazione"
                                class="inline-flex items-center justify-center rounded-md p-2 text-my-muted transition hover:bg-my-surface-alt hover:text-my-muted focus:bg-my-surface-alt focus:text-my-muted focus:outline-none"
                                @click="showingNavigationDropdown = !showingNavigationDropdown"
                            >
                                <svg
                                    class="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        v-if="!showingNavigationDropdown"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />

                                    <path
                                        v-else
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- MOBILE MENU -->
                <div
                    v-show="hasMobileNavigation && showingNavigationDropdown"
                    class="bg-my-surface text-my-text sm:hidden"
                >
                    <ResponsiveNavLink v-if="showNativeAdmin" :href="adminHref" :active="!!adminActive" @click="showingNavigationDropdown = false">Admin</ResponsiveNavLink>
                    <MyMenu v-if="menu !== null" :menu="menu" :resolved-items="mainMenu.items.value" label="Navigazione mobile" @navigate="showingNavigationDropdown = false" />
                    <div v-if="menu === null" class="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            v-for="item in visibleMenuItems"
                            :key="item.label"
                            :href="hrefFor(item)"
                            :active="isMenuActive(item)"
                            :badge="Number(item.badge) || 0"
                            :badge-color="item.badgeColor ?? 'bg-my-danger'"
                            @click="toggleMobileMenu(item, $event)"
                        >
                            {{ item.label }}
                        </ResponsiveNavLink>

                        <div
                            v-for="item in visibleMenuItems"
                            v-show="hasSubmenu(item) && mobileMenuKey === menuKey(item)"
                            :key="`${item.label}-submenu`"
                            class="space-y-1 bg-my-surface text-my-text py-1 ps-4"
                        >
                            <ResponsiveNavLink
                                v-for="subitem in visibleSubmenuItems(item)"
                                :key="subitem.label"
                                :href="hrefFor(subitem)"
                                :active="isActive(subitem)"
                            >
                                {{ subitem.label }}
                            </ResponsiveNavLink>
                        </div>
                    </div>

                    <div
                        v-if="isAuthenticated && !props.publicMode"
                        class="border-t border-my-border pb-1 pt-4"
                    >
                        <div class="px-4">
                            <div class="text-base font-medium text-my-text">
                                {{ user.name }}
                            </div>

                            <div class="text-sm font-medium text-my-muted">
                                {{ user.email }}
                            </div>

                            <div
                                v-if="props.showSessionTimeout && remainingSeconds !== null"
                                class="mt-2 inline-block rounded-md border border-my-border bg-my-surface px-3 py-1 font-mono text-xs text-my-muted"
                            >
                                Timeout: {{ remainingSeconds }}s
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <MyMenu v-if="userMenu !== null" :menu="userMenu" :resolved-items="accountMenu.items.value" label="Menu utente mobile" />
                            <slot name="mobile-user-menu-before" />

                            <ResponsiveNavLink :href="route(profileRoute)">
                                Profilo
                            </ResponsiveNavLink>

                            <ResponsiveNavLink
                                as="button"
                                :disabled="logoutPending" :aria-busy="logoutPending || undefined" @click="logout"
                            >
                                {{ logoutPending ? 'Uscita in corso…' : 'Logout' }}
                            </ResponsiveNavLink>

                            <slot name="mobile-user-menu-after" />
                        </div>
                    </div>
                </div>
            </nav>

            <!-- PAGE HEADING -->
            <header
                v-if="$slots.header"
                class="shrink-0 bg-my-header text-my-header-text shadow backdrop-blur"
            >
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- PAGE CONTENT -->
            <main
                :aria-busy="operations.state.operations.some(o=>o.mode!=='silent') || undefined"
                :class="[
                    props.fixedLayout
                        ? 'relative z-0 min-h-0 flex-1 overflow-y-auto'
                        : 'relative z-0 flex-1',
                    backgroundImage ? 'bg-transparent' : ''
                ]"
            >
                <div v-if="operations.blocking.value" ref="busyFocus" tabindex="-1" role="status" aria-live="polite" class="absolute inset-0 z-40 grid place-items-center bg-my-overlay text-my-text"><span class="rounded bg-my-surface px-4 py-3">{{ operations.message.value || 'Operazione in corso…' }}</span></div>
                <div ref="busyArea" class="contents" :inert="operations.blocking.value || undefined">
                <div v-if="sidebarMenu !== null" class="flex min-h-full flex-col gap-3 md:flex-row"><aside class="shrink-0 md:w-64"><MyMenu :menu="sidebarMenu" :resolved-items="sideMenu.items.value" label="Navigazione laterale" /></aside><div class="min-w-0 flex-1"><slot /></div></div>
                <slot v-else />
                </div>
            </main>

            <!-- FOOTER DEBUG -->
            <footer
                v-if="debug"
                class="shrink-0 border-t border-my-border bg-my-footer text-my-footer-text px-4 py-2 text-center text-xs backdrop-blur"
            >
                {{ appTitle }} - v{{ appVersion }}
            </footer>
        </div>
    </div>
</template>
