<?php
/**
 * File: routes/config.php
 * Versione componente: 0.1.0 — Aggiornamento: 2026-12-04
 * Endpoint pubblico senza StartSession; admin web/auth e Gate verificati dal servizio per ogni azione.
 */
use Illuminate\Support\Facades\Route;
use MyVueFramework\Config\Http\ConfigController;

$options = config('myvue-framework.config.routes');
Route::prefix($options['prefix'])->name($options['name'])->group(function () use ($options) {
    Route::get('/public', [ConfigController::class, 'publicSnapshot'])->middleware($options['public_middleware'])->name('public');
    foreach ([['GET', '', 'view'], ['POST', '/preview', 'preview'], ['PATCH', '', 'apply'],
        ['POST', '/reset', 'reset'], ['GET', '/export', 'export'], ['POST', '/import/preview', 'import-preview'], ['POST', '/import', 'import']] as [$method, $uri, $action]) {
        Route::match([$method], $uri, [ConfigController::class, 'handle'])->defaults('action', $action)
            ->middleware($options['admin_middleware'])->name($action);
    }
});
