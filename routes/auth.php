<?php
/**
 * File: routes/auth.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-04
 * Ambito: CORE Auth; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/routes/auth.php, sole rotte login/logout
 * Scopo: Rotte login/logout disattivabili, senza utenti, reset password o verifiche email propri.
 * La pagina login e le altre rotte auth possono essere interamente fornite dall’host disattivando auth.routes.enabled.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

use Illuminate\Support\Facades\Route;
use MyVueFramework\Auth\AuthenticatedSessionController;

$options = config('myvue-framework.auth.routes');
Route::get($options['login_uri'], [AuthenticatedSessionController::class, 'create'])
    ->middleware($options['login_middleware'])->name($options['login_name']);
if (config('myvue-framework.auth.csrf.enabled', true)) {
    Route::get($options['csrf_uri'], [AuthenticatedSessionController::class, 'refreshCsrf'])
        ->middleware($options['login_middleware'])->name($options['csrf_name']);
}
Route::post($options['login_uri'], [AuthenticatedSessionController::class, 'store'])
    ->middleware($options['attempt_middleware']);
Route::post($options['logout_uri'], [AuthenticatedSessionController::class, 'destroy'])
    ->middleware($options['logout_middleware'])->name($options['logout_name']);
