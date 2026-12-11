/*
 * File: resources/js/Auth/useMyAuth.js
 * Versione componente: 1.5.0
 * Aggiornamento: 2026-12-06
 * Provenienza: Legacy/3/MyFramework/1.1.4/Auth/useMyAuth.js
 * Versione storica di riferimento: 1.0.0
 * Scopo: Wrapper composable per la gestione centralizzata dell'autenticazione.
 * Dipendenze: vue, @inertiajs/vue3, axios (login)
 * Adattamento: Opzioni additive logoutUrl, logoutRoute e routeResolver; conservate le API distinte dei due entry point.
 * Consolidamento 1.2.0: motore condiviso createMyAuth, nuovi eventi canonici; legacy after-logout invariato.
 * API additiva: capabilities computed, completeTwoFactor(credentials, options?), onLoginChallenge(callback).
 * API additiva: login(credentials, options?) con rinnovo CSRF controllato e nuovi eventi login; logout invariato.
 * MyConfig: timeout login generale, senza cambiare protocollo CSRF o priorità delle opzioni HOST.
 * Nota: recupero verificato staticamente; collaudo funzionale ancora da eseguire.
 */
/*
|--------------------------------------------------------------------------
| useMyAuth.js
|--------------------------------------------------------------------------
| Versione storica: 1.0.0
| Data: 2026-06-02
| Scopo:
| Wrapper composable per la gestione centralizzata dell'autenticazione.
|
| Responsabilità:
| - leggere l'utente corrente da Inertia
| - esporre stato auth/user/userKey
| - gestire logout centralizzato
| - emettere eventi globali before/after logout
|--------------------------------------------------------------------------
*/

import { createMyAuth } from './createMyAuth.js'

export function useMyAuth(options = {}) {
    return createMyAuth(options, 'composable')
}
