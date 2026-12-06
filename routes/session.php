<?php
/**
 * File: routes/session.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-04
 * Ambito: CORE Session; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/routes/api.php, sola rotta UserActivity
 * Scopo: Rotta e alias MySession configurabili, caricati solo se session.enabled e routes.enabled.
 * Default api.user-activity.show /api/user-activity e alias /my-session/status. Middleware senza StartSession.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

use Illuminate\Support\Facades\Route;
use MyVueFramework\Session\UserActivityController;

$options = config('myvue-framework.session.routes');
Route::middleware(config('myvue-framework.config.enabled', false) ? ['myvue.config', ...$options['middleware']] : $options['middleware'])->group(function () use ($options) {
    Route::get($options['uri'], [UserActivityController::class, 'show'])->name($options['name']);
    foreach (array_unique($options['aliases'] ?? []) as $alias) {
        if ($alias !== $options['uri']) {
            Route::get($alias, [UserActivityController::class, 'show']);
        }
    }
});
