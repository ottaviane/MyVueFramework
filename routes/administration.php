<?php

/** File: routes/administration.php — Versione componente: 0.2.0 — 2026-12-07.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

use Illuminate\Support\Facades\Route;
use MyVueFramework\Administration\AdministrationController;
use MyVueFramework\Users\UsersController;

Route::middleware(config('myvue-framework.administration.middleware', ['web', 'auth']))->prefix(config('myvue-framework.administration.prefix', 'myvue'))->group(function () {
    Route::match(['get','patch'], '/api/admin-privileges', [AdministrationController::class, 'privileges'])->middleware('can:myvue.groups.developer')->name('myvue.administration.privileges');
    Route::get('/api/account-lifecycle', [AdministrationController::class, 'replacements'])->middleware('can:myvue.groups.developer')->name('myvue.administration.replacements');
    foreach (['admin', 'developer'] as $dashboard) {
        Route::get('/'.$dashboard.'/{section?}', [AdministrationController::class, 'page'])
            ->defaults('dashboard', $dashboard)->middleware('can:myvue.groups.'.$dashboard)->name('myvue.'.$dashboard);
    }
    if (config('myvue-framework.users.enabled')) {
        Route::prefix('api/users')->middleware('can:myvue.groups.admin')->group(function () {
            Route::get('/', [UsersController::class, 'handle'])->defaults('action', 'index')->name('myvue.users.index');
            Route::post('/', [UsersController::class, 'handle'])->defaults('action', 'create')->name('myvue.users.create');
            Route::patch('/{id}', [UsersController::class, 'handle'])->defaults('action', 'update')->name('myvue.users.update');
            Route::post('/{id}/status', [UsersController::class, 'handle'])->defaults('action', 'status')->name('myvue.users.status');
            Route::post('/{id}/notification', [UsersController::class, 'handle'])->defaults('action', 'notification')->name('myvue.users.notification');
        });
    }
});
