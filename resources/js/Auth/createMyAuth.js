/*
 * File: resources/js/Auth/createMyAuth.js
 * Versione componente: 0.7.0 — Aggiornamento: 2026-12-07
 * Scopo: Implementazione condivisa dei due entry point MyAuth; eventi di esito correlati e privi di segreti.
 * Conserva firme, fallback e timing legacy after-logout distinti. Nessun nuovo singleton di autenticazione.
 * Successo canonico: risposta Inertia con identità esplicitamente guest; senza prova, completamento unverified.
 * Logout: guard condiviso, risultato booleano di avvio, callback opzionale onComplete(detail) una sola volta.
 */
import MyBusy from '../Busy/MyBusy.js'
import { contextValue } from '../Inertia/useMyInertia.js'
import { useMyInertiaBridge } from '../Inertia/useMyInertiaBridge.js'
import MyConfig from '../Config/MyConfig.js'
import { computed } from 'vue'
import { performLogin, loginEvents } from './login.js'
import { router, usePage } from '@inertiajs/vue3'

let sequence = 0, logoutInFlight = false
const events = {
    ...loginEvents,
    EVENT_BEFORE_LOGOUT: 'my-auth:before-logout', EVENT_AFTER_LOGOUT: 'my-auth:after-logout',
    EVENT_LOGOUT_START: 'my-auth:logout-start', EVENT_LOGOUT_SUCCESS: 'my-auth:logout-success',
    EVENT_LOGOUT_FAILURE: 'my-auth:logout-failure', EVENT_LOGOUT_COMPLETE: 'my-auth:logout-complete',
}

export function createMyAuth(options = {}, entryPoint = 'composable') {
    const helper = entryPoint === 'helper'
    const page = usePage()
    const inertia = useMyInertiaBridge()
    const logoutUrl = () => options.logoutUrl ?? (options.routeResolver ?? globalThis.route)(options.logoutRoute ?? 'logout')
    const user = computed(() => inertia.user.value ?? null)
    const isAuthenticated = computed(() => !!user.value)
    const userId = computed(() => user.value?.id ?? null)
    const username = computed(() => user.value?.username ?? user.value?.email ?? (helper ? 'guest' : null))
    const userKey = computed(() => isAuthenticated.value ? String(userId.value ?? username.value ?? 'unknown') : 'guest')
    const emit = (name, detail) => window.dispatchEvent(new CustomEvent(name, detail === undefined ? {} : { detail }))
    const listen = (name, callback) => {
        window.addEventListener(name, callback)
        return () => window.removeEventListener(name, callback)
    }
    function emitBeforeLogout() {
        emit(events.EVENT_BEFORE_LOGOUT, helper ? { user: user.value, userKey: userKey.value }
            : { user: user.value, userId: userId.value, username: username.value, userKey: userKey.value })
    }
    function emitAfterLogout() {
        emit(events.EVENT_AFTER_LOGOUT, helper ? undefined : { userKey: userKey.value })
    }
    function performLogout(settings) {
        if(logoutInFlight)return false
        const busy=MyBusy.begin({scope:'auth',action:'logout',message:'Uscita in corso…'})
        if(!busy)return false
        logoutInFlight=true
        const operationId = `logout-${++sequence}`
        let outcome = null, reason = null, httpStatus = null, completed = false
        let pendingVisit = null, beforeEvent = null, stopBefore = null
        const detail = () => ({ operationId, entryPoint, outcome, reason, httpStatus })
        const settle = (result, why, status = null) => {
            if (outcome !== null) return
            outcome = result; reason = why; httpStatus = Number.isInteger(status) ? status : null
            if (result === 'success') emit(events.EVENT_LOGOUT_SUCCESS, detail())
            if (result === 'failure') emit(events.EVENT_LOGOUT_FAILURE, detail())
        }
        const finish = () => {
            if (completed) return
            completed = true
            logoutInFlight=false
            if (outcome === null) settle('unverified', 'no-confirmed-outcome')
            busy.finish(outcome==='success'?'completed':outcome==='unverified'?'uncertain':reason==='cancelled'?'cancelled':['validation','still-authenticated'].includes(reason)||httpStatus!==null&&httpStatus<500?'failed':'uncertain')
            emit(events.EVENT_LOGOUT_COMPLETE, detail())
            settings.onComplete?.(detail())
        }
        emit(events.EVENT_LOGOUT_START, detail())
        try {
            const { url = logoutUrl(), data = {}, preserveScroll = false, preserveState = false } = settings
            emitBeforeLogout()
            // Una cancellazione globale inertia:before non invoca onFinish: completare comunque il nuovo protocollo.
            stopBefore = router.on('before', event => { if (event.detail.visit === pendingVisit) beforeEvent = event })
            router.post(url, data, {
                preserveScroll,
                onBefore: visit => { pendingVisit = visit;MyBusy.bindVisit(visit,busy) },
                ...(helper ? {} : { preserveState }),
                onSuccess: response => {
                    const props = response?.props ?? {}
                    const primary = Object.prototype.hasOwnProperty.call(props.auth ?? {}, 'user')
                    const fallback = Object.prototype.hasOwnProperty.call(props, 'user')
                    const identity = contextValue(props, 'user') // stesso fallback dei computed legacy
                    if (identity) settle('failure', 'still-authenticated')
                    else if ((primary && props.auth.user === null) || (fallback && props.user === null)) settle('success', 'guest-confirmed')
                    else settle('unverified', 'identity-not-shared')
                    // Contratto legacy del composable: after si emette su onSuccess, senza cambiarne il significato.
                    if (!helper) emitAfterLogout()
                    return settings.onSuccess?.(response)
                },
                onError: errors => { settle('failure', 'validation'); return settings.onError?.(errors) },
                onCancel: visit => { settle('failure', 'cancelled'); return settings.onCancel?.(visit) },
                onHttpException: response => { settle('failure', 'http', response?.status); return settings.onHttpException?.(response) },
                onNetworkError: error => { settle('failure', 'network'); return settings.onNetworkError?.(error) },
                onFinish: visit => {
                    try {
                        if (helper) emitAfterLogout() // Contratto legacy helper: conclusione anche in caso di errore.
                        finish()
                    } finally { settings.onFinish?.(visit) }
                },
            })
            if (beforeEvent?.defaultPrevented) { settle('failure', 'cancelled'); finish() }
            return true
        } catch (error) {
            settle('failure', 'exception')
            finish()
            throw error // compatibilità del chiamante; nessun errore/payload riservato emesso o registrato
        } finally { stopBefore?.() }
    }
    function login(credentials, settings = {}) {
        return performLogin(credentials, () => ({
            httpClient: settings.httpClient ?? options.httpClient,
            loginUrl: settings.loginUrl ?? options.loginUrl ?? inertia.auth.value?.loginUrl
                ?? (options.routeResolver ?? globalThis.route)(options.loginRoute ?? 'login'),
            challengeUrl: settings.challengeUrl ?? options.challengeUrl ?? inertia.auth.value?.endpoints?.['two-factor.login'],
            csrfRefreshUrl: settings.csrfRefreshUrl ?? options.csrfRefreshUrl ?? inertia.auth.value?.csrfRefreshUrl,
            timeoutMs: settings.timeoutMs ?? options.timeoutMs ?? MyConfig.resolve('auth.login_timeout_ms', { fallback: inertia.auth.value?.timeoutMs }),
        }), entryPoint)
    }
    function completeTwoFactor(credentials, settings = {}) {
        return performLogin(credentials, () => ({
            httpClient: settings.httpClient ?? options.httpClient,
            loginUrl: settings.challengeUrl ?? inertia.auth.value?.endpoints?.['two-factor.login.store'],
            timeoutMs: settings.timeoutMs ?? options.timeoutMs ?? 15000,
            allowCsrfRefresh: false,
        }), entryPoint)
    }
    function logout(argument) {
        return performLogout(helper ? { url: argument } : (argument ?? {}))
    }
    return {
        capabilities: computed(() => inertia.auth.value ?? null),
        user, userId, username, userKey, isAuthenticated, login, completeTwoFactor, logout, emitBeforeLogout, emitAfterLogout,
        onBeforeLogout: callback => listen(events.EVENT_BEFORE_LOGOUT, callback),
        onAfterLogout: callback => listen(events.EVENT_AFTER_LOGOUT, callback),
        onLogoutStart: callback => listen(events.EVENT_LOGOUT_START, callback),
        onLogoutSuccess: callback => listen(events.EVENT_LOGOUT_SUCCESS, callback),
        onLogoutFailure: callback => listen(events.EVENT_LOGOUT_FAILURE, callback),
        onLogoutComplete: callback => listen(events.EVENT_LOGOUT_COMPLETE, callback),
        onLoginStart: callback => listen(events.EVENT_LOGIN_START, callback),
        onLoginSuccess: callback => listen(events.EVENT_LOGIN_SUCCESS, callback),
        onLoginFailure: callback => listen(events.EVENT_LOGIN_FAILURE, callback),
        onLoginComplete: callback => listen(events.EVENT_LOGIN_COMPLETE, callback),
        onLoginChallenge: callback => listen(events.EVENT_LOGIN_CHALLENGE, callback),
        onLoginCsrfRefresh: callback => listen(events.EVENT_LOGIN_CSRF_REFRESH, callback),
        ...events,
    }
}
