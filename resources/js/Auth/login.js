/*
 * File: resources/js/Auth/login.js
 * Versione componente: 0.3.0 — Aggiornamento: 2026-12-06
 * Scopo: Trasporto login JSON condiviso; un solo replay dopo rifiuto CSRF provato dal middleware Package.
 * Axios fornito dall’HOST (httpClient): nessuna nuova dipendenza agli utilizzatori del solo logout.
 * Credenziali/token solo in RAM; lock tra gli entry point, timeout finito, nessun interceptor globale o storage.
 * Errori ed eventi espongono esclusivamente metadati sicuri; nessun errore Axios originale viene restituito.
 */

import MyBusy from '../Busy/MyBusy.js'
export const loginEvents = {
    EVENT_LOGIN_START: 'my-auth:login-start', EVENT_LOGIN_SUCCESS: 'my-auth:login-success',
    EVENT_LOGIN_FAILURE: 'my-auth:login-failure', EVENT_LOGIN_COMPLETE: 'my-auth:login-complete',
    EVENT_LOGIN_CHALLENGE: 'my-auth:login-challenge',
    EVENT_LOGIN_CSRF_REFRESH: 'my-auth:login-csrf-refresh',
}
let active = false
let sequence = 0

function failure(reason, status = null) {
    const error = new Error('Autenticazione non completata.')
    error.name = 'MyAuthLoginError'
    error.reason = reason
    error.httpStatus = Number.isInteger(status) ? status : null
    // Compatibilità con i wrapper che selezionano un messaggio mediante response.status.
    error.response = error.httpStatus === null ? undefined : { status: error.httpStatus }
    return error
}
function sameOriginUrl(value) {
    if (typeof value !== 'string' || !value) throw failure('configuration')
    const url = new URL(value, window.location.href)
    if (url.origin !== window.location.origin || !['http:', 'https:'].includes(url.protocol) || url.username || url.password) {
        throw failure('configuration')
    }
    return url.href
}
function csrfRejection(error) {
    const headers = error?.response?.headers
    const marker = headers?.get?.('X-MyVue-CSRF-Rejected') ?? headers?.['x-myvue-csrf-rejected']
    return error?.response?.status === 419 && marker === 'login-v1'
        && error.response.data?.code === 'MYVUE_LOGIN_CSRF_REJECTED'
}

export function performLogin(credentials, resolveConfiguration, entryPoint) {
    if(active)return Promise.reject(failure('busy'))
    return MyBusy.run(operation=>loginAttempt(credentials,resolveConfiguration,entryPoint,operation),{scope:'auth',action:'login',message:'Accesso in corso…',write:true})
}
function loginAttempt(credentials, resolveConfiguration, entryPoint, operation) {
    if (active) return Promise.reject(failure('busy'))
    active = true // Prima di eventi sincroni o richieste: protegge anche da chiamate rientranti.
    const operationId = `login-${++sequence}`
    let outcome = null, reason = null, httpStatus = null, retried = false
    const emit = name => window.dispatchEvent(new CustomEvent(name, {
        detail: { operationId, entryPoint, outcome, reason, httpStatus, retried },
    }))
    return (async () => {
        let payload = null, token = null, stopBusy = null
        emit(loginEvents.EVENT_LOGIN_START)
        try {
            // Il contratto JSON del login usa campi piatti. Non conservare oggetti applicativi o proxy.
            if (!credentials || typeof credentials !== 'object' || Array.isArray(credentials)
                || Object.values(credentials).some(value => value !== null && !['string', 'boolean', 'number'].includes(typeof value))) {
                throw failure('configuration')
            }
            payload = { ...credentials }
            credentials = null
            let settings
            try { settings = resolveConfiguration() } catch { throw failure('configuration') }
            const loginUrl = sameOriginUrl(settings.loginUrl)
            const timeout = Number.isFinite(settings.timeoutMs) && settings.timeoutMs > 0 ? settings.timeoutMs : 15000
            // Eredita i default Axios HOST (cookie XSRF compresi), senza interceptor che possano duplicare i POST.
            const axios = settings.httpClient ?? globalThis.axios
            if (typeof axios?.create !== 'function') throw failure('configuration')
            const client = axios.create({ ...operation.request, timeout, validateStatus: status => status >= 200 && status < 300 })
            stopBusy=MyBusy.registerAxios(client)
            const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            let response
            try {
                response = await client.post(loginUrl, payload, { headers })
            } catch (error) {
                if (settings.allowCsrfRefresh === false || !csrfRejection(error)) throw error
                reason = 'csrf-rejected'; httpStatus = 419
                emit(loginEvents.EVENT_LOGIN_CSRF_REFRESH)
                // Non ritentare senza URL fornito dall'HOST/backend o dopo un rinnovo non confermato.
                try {
                    const renewal = await client.get(sameOriginUrl(settings.csrfRefreshUrl), {
                        headers: { ...headers, 'Cache-Control': 'no-store' },
                    })
                    if (renewal.data?.code !== 'MYVUE_LOGIN_CSRF_RENEWED'
                        || typeof renewal.data.csrfToken !== 'string' || !renewal.data.csrfToken.length
                        || renewal.data.csrfToken.length > 2048) throw failure('csrf-refresh-failed')
                    token = renewal.data.csrfToken
                } catch (renewalError) {
                    throw failure('csrf-refresh-failed', renewalError?.response?.status)
                }
                retried = true
                // Laravel privilegia _token e X-CSRF-TOKEN rispetto al cookie Axios: rimuovere ogni valore obsoleto.
                if (Object.prototype.hasOwnProperty.call(payload, '_token')) payload._token = token
                response = await client.post(loginUrl, payload, { headers: { ...headers, 'X-CSRF-TOKEN': token } })
            }
            if (response.data?.two_factor === true) {
                const target = sameOriginUrl(settings.challengeUrl)
                outcome = 'challenge'; reason = 'two-factor-required'; httpStatus = response.status
                emit(loginEvents.EVENT_LOGIN_CHALLENGE)
                return { esito: 'CHALLENGE', redirect: target }
            }
            if (response.data?.esito !== 'OK' || typeof response.data.redirect !== 'string') throw failure('invalid-response')
            sameOriginUrl(response.data.redirect)
            outcome = 'success'; reason = 'authenticated'; httpStatus = response.status
            emit(loginEvents.EVENT_LOGIN_SUCCESS)
            return { esito: 'OK', redirect: response.data.redirect }
        } catch (error) {
            outcome = 'failure'
            httpStatus = Number.isInteger(error?.response?.status) ? error.response.status : null
            reason = error?.name === 'MyAuthLoginError' ? error.reason
                : httpStatus !== null ? 'http' : ['ECONNABORTED', 'ETIMEDOUT'].includes(error?.code) ? 'timeout' : 'network'
            emit(loginEvents.EVENT_LOGIN_FAILURE)
            throw failure(reason, httpStatus)
        } finally {
            stopBusy?.()
            payload = null; token = null; credentials = null
            emit(loginEvents.EVENT_LOGIN_COMPLETE)
            active = false
        }
    })()
}
