/*
 * File: resources/js/Session/MySession.js
 * Versione componente: 1.4.1
 * Aggiornamento: 2026-12-07
 * Provenienza: Legacy/3/MyFramework/1.1.4/Session/MySession.js
 * Versione storica di riferimento: 1.0.1
 * Scopo: Gestione centralizzata della sessione lato frontend.
 * Dipendenze: axios
 * Adattamento: URL di redirect login/logout e risolutore delle rotte configurabili; conservati i default storici.
 * Correzione 1.1.1: errore logout registrato con il solo codice HTTP, senza oggetti Axios/header riservati.
 * Consolidamento 1.2.0: scadenza verificata/401, CSRF distinto, redirect singolo e logout concorrente deduplicato.
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 * Consolidamento 1.4.1: dispose HMR ferma polling/listener e invalida le letture precedenti.
 */
/*
|--------------------------------------------------------------------------
| MySession.js
|--------------------------------------------------------------------------
| Versione storica: 1.0.1
| Data: 2026-06-02
| Scopo:
|   Gestione centralizzata della sessione lato frontend.
|   Esegue polling verso Laravel, mantiene lo stato sessione,
|   emette eventi globali e consente logout controllato.
|--------------------------------------------------------------------------
*/

import MyBusy from '../Busy/MyBusy.js'
import axios from 'axios'
import MyConfig from '../Config/MyConfig.js'
import MyEvents from '../Events/MyEvents.js'

MyBusy.registerAxios(axios)

class MySessionCore {
    constructor() {
        this.config = {
            statusUrl: '/my-session/status', routeName: null, logoutUrl: '/logout', loginUrl: '/login',
            logoutRedirectUrl: '/', routeResolver: null, interval: 30000, warningBelow: 300,
            autoStart: true, autoLogout: true,
        }
        this.explicitOptions = new Set()
        this.configListeners = ['loaded', 'updated', 'reset'].map(name => MyEvents.on(`my-config:${name}`, () => {
            const previous = this.config.interval
            for (const [option, key] of Object.entries({ interval: 'session.poll_interval_ms', warningBelow: 'session.warning_below_seconds' })) {
                if (!this.explicitOptions.has(option)) this.config[option] = MyConfig.resolve(key, { fallback: option === 'interval' ? 30000 : 300 })
            }
            if (previous !== this.config.interval && this.isRunning()) this.start()
        }))
        this.timer = null
        this.refreshing = false
        this.redirecting = false
        this.logoutPromise = null
        this.generation = 0
        this.state = {
            initialized: false, loading: false, authenticated: true, expired: false,
            expiresIn: null, lifetime: null, userId: null, lastUpdate: null, error: null,
            failureReason: null,
        }
        this.listeners = new Set()
    }
    configure(options = {}) { Object.keys(options).forEach(key => this.explicitOptions.add(key)); this.config = { ...this.config, ...options }; return this }
    getUrl() {
        const resolver = this.config.routeResolver ?? globalThis.route
        return this.config.routeName && typeof resolver === 'function' ? resolver(this.config.routeName) : this.config.statusUrl
    }
    getState() { return { ...this.state } }
    subscribe(callback) {
        this.listeners.add(callback)
        callback(this.getState())
        return () => this.listeners.delete(callback)
    }
    notify() {
        const snapshot = this.getState()
        this.listeners.forEach(callback => {
            try { callback(snapshot) } catch { console.error('[MySession] Osservatore non completato; dettagli omessi.') }
        })
        this.emit('my-session:updated', snapshot)
    }
    emit(name, detail = {}) { window.dispatchEvent(new CustomEvent(name, { detail })) }
    _validPayload(payload) {
        return payload && typeof payload.expired === 'boolean'
            && [payload.remaining_seconds, payload.lifetime_seconds].every(value =>
                (typeof value === 'number' || (typeof value === 'string' && value.trim() !== ''))
                && Number.isFinite(Number(value)) && Number(value) >= 0)
    }
    _expire(reason) {
        const transition = !this.state.expired
        this.state.authenticated = false
        this.state.expired = true
        this.state.expiresIn = 0
        this.state.failureReason = reason
        this.stop()
        if (transition) this.emit('my-session:expired', this.getState())
        if (this.config.autoLogout) this.redirectToLogin()
    }
    async refresh() {
        if (this.refreshing || this.logoutPromise || this.redirecting) return this.getState()
        const generation = this.generation
        this.refreshing = true
        this.state.loading = true
        this.state.error = null
        this.state.failureReason = null
        this.notify()
        try {
            const response = await axios.get(this.getUrl(), { headers: { 'X-MySession-Polling': '1' } })
            if (generation !== this.generation) return this.getState() // ignora letture anteriori al logout
            const payload = response.data?.data ?? response.data ?? {}
            if (!this._validPayload(payload)) {
                this.state.failureReason = 'invalid-payload'
                this.state.error = { code: 'INVALID_SESSION_PAYLOAD' }
                this.state.initialized = true
                return this.getState()
            }
            this.state.initialized = true
            this.state.lifetime = Number(payload.lifetime_seconds)
            this.state.userId = payload.user_id ?? null
            this.state.lastUpdate = new Date()
            if (payload.expired) this._expire('expired')
            else {
                this.state.authenticated = true
                this.state.expired = false
                this.state.expiresIn = Number(payload.remaining_seconds)
                if (this.state.expiresIn <= this.config.warningBelow) this.emit('my-session:warning', this.getState())
            }
            return this.getState()
        } catch (error) {
            if (generation !== this.generation) return this.getState()
            this.state.error = error // contratto legacy: non serializzare questo oggetto nei log/UI
            this.state.initialized = true
            const status = error?.response?.status
            if (status === 401) this._expire('unauthenticated')
            else if (status === 419) {
                const payload = error.response?.data?.data ?? error.response?.data
                if (this._validPayload(payload) && payload.expired === true) this._expire('expired')
                else {
                    // CSRF non prova che l'utente sia guest. Nessun logout/redirect alla cieca.
                    this.state.failureReason = 'csrf'
                    this.stop()
                    this.emit('my-session:csrf-error', { reason: 'csrf', httpStatus: 419 })
                }
            } else this.state.failureReason = status ? 'http' : 'network'
            return this.getState()
        } finally {
            this.refreshing = false
            this.state.loading = false
            if (generation === this.generation) this.notify()
        }
    }
    redirectToLogin() {
        if (this.redirecting || typeof window === 'undefined') return
        const resolver = this.config.routeResolver ?? globalThis.route
        try {
            const target = this.config.loginRouteName && typeof resolver === 'function' ? resolver(this.config.loginRouteName) : this.config.loginUrl
            if (typeof target !== 'string' || target.trim() === '') throw new Error('Invalid login target')
            const destination = new URL(target, window.location.href)
            const current = new URL(window.location.href)
            this.stop()
            if (destination.origin === current.origin && destination.pathname === current.pathname && destination.search === current.search) return
            this.redirecting = true
            window.location.href = destination.href
        } catch {
            this.state.failureReason = 'configuration'
            this.state.error = { code: 'INVALID_LOGIN_CONFIGURATION' }
            this.stop()
        }
    }
    start() {
        this.stop()
        if (this.redirecting || this.logoutPromise) return this
        this.timer = window.setInterval(() => { this.refresh() }, this.config.interval)
        this.refresh()
        return this
    }
    stop() {
        if (this.timer !== null) { window.clearInterval(this.timer); this.timer = null }
        return this
    }
    resetContext({ authenticated = false } = {}) {
        const running = this.isRunning(); if (!authenticated) this.resumeOnIdentity = running; this.generation++; this.stop();
        Object.assign(this.state, { authenticated: false, expired: false, expiresIn: null, lifetime: null, userId: null, lastUpdate: null, error: null, loading: false });
        this.notify();
        if (authenticated && (running || this.resumeOnIdentity)) { this.resumeOnIdentity = false; this.start() }; return this;
    }
    isRunning() { return this.timer !== null }
    logout() {
        if (this.logoutPromise) return this.logoutPromise
        if (this.redirecting) return Promise.resolve()
        this.stop()
        this.generation++
        // Lock prima dell'evento, che resta sincrono come nel contratto storico.
        let resolve, reject
        this.logoutPromise = new Promise((done, fail) => { resolve = done; reject = fail })
        const perform = async () => {
            this.emit('my-session:before-logout', this.getState())
            try {
                await axios.post(this.config.logoutUrl)
                this.state.authenticated = false
                this.state.expired = true
                this.state.expiresIn = 0
                this.state.error = null
                this.state.failureReason = 'logout'
                this.emit('my-session:logout-success', { reason: 'logout' })
            } catch (error) {
                const status = Number.isInteger(error?.response?.status) ? error.response.status : null
                this.state.error = error
                if (status === 401) this._expire('unauthenticated')
                else this.state.failureReason = status === 419 ? 'csrf' : 'logout-failed'
                this.emit('my-session:logout-failure', { reason: this.state.failureReason, httpStatus: status })
                console.error('Errore logout MySession (codice HTTP):', status ?? 'non disponibile')
            } finally { this.notify() }
            // Politica esplicita legacy: logout() naviga anche dopo errore; non attesta successo.
            if (!this.redirecting) {
                if (typeof this.config.logoutRedirectUrl !== 'string' || this.config.logoutRedirectUrl.trim() === '') {
                    this.state.failureReason = 'configuration'
                    this.notify()
                    return
                }
                const destination = new URL(this.config.logoutRedirectUrl, window.location.href)
                this.redirecting = true
                window.location.href = destination.href
            }
        }
        const promise = this.logoutPromise
        perform().then(result => {
            if (!this.redirecting) this.logoutPromise = null
            resolve(result)
        }, failure => {
            if (!this.redirecting) this.logoutPromise = null
            reject(failure)
        })
        return promise
    }
}

export const MySession = new MySessionCore()
export default MySession

if (import.meta.hot) import.meta.hot.dispose(() => {
    MySession.generation++
    MySession.stop()
    MySession.configListeners.forEach(stop => stop())
    MySession.listeners.clear()
})
