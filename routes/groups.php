<?php

/** File: routes/groups.php — 0.3.0 — 2026-12-07. Rotte native, auth/CSRF e controlli server nel servizio. */
use Illuminate\Support\Facades\Route;
use MyVueFramework\Groups\GroupsController;

Route::middleware(config('myvue-framework.groups.routes.middleware', ['web', 'auth', 'throttle:60,1']))->prefix(config('myvue-framework.groups.routes.prefix', 'myvue/groups'))->group(function () {
    Route::get('/', [GroupsController::class, 'handle'])->defaults('action', 'index')->name('myvue.groups.index');
    Route::post('/', [GroupsController::class, 'handle'])->defaults('action', 'create')->name('myvue.groups.create');
    foreach (['export' => 'get', 'enums' => 'get', 'import' => 'post'] as $action => $method) {
        Route::$method('/'.$action, [GroupsController::class, 'handle'])->defaults('action', $action)->name('myvue.groups.'.$action);
    }
    Route::get('/explorer', [GroupsController::class,'handle'])->defaults('action','explorer')->name('myvue.groups.explorer');
    Route::get('/explorer/users', [GroupsController::class,'handle'])->defaults('action','browse-users')->name('myvue.groups.browse-users');
    Route::get('/explorer/users/{id}', [GroupsController::class,'handle'])->defaults('action','user-details')->name('myvue.groups.user-details');
    Route::post('/explorer/associate', [GroupsController::class,'handle'])->defaults('action','associate')->name('myvue.groups.associate');
    Route::post('/explorer/transfer', [GroupsController::class,'handle'])->defaults('action','transfer')->name('myvue.groups.transfer');
    Route::post('/explorer/users', [GroupsController::class,'handle'])->defaults('action','create-user')->name('myvue.groups.create-user');
    Route::patch('/explorer/users/{id}', [GroupsController::class,'handle'])->defaults('action','update-user')->name('myvue.groups.update-user');
    Route::post('/explorer/users/{id}/status', [GroupsController::class,'handle'])->defaults('action','status-user')->name('myvue.groups.status-user');
    Route::delete('/explorer/users/{id}', [GroupsController::class,'handle'])->defaults('action','delete-user')->name('myvue.groups.delete-user');
    Route::post('/{uuid}/duplicate', [GroupsController::class,'handle'])->whereUuid('uuid')->defaults('action','duplicate')->name('myvue.groups.duplicate');
    Route::get('/manage', [GroupsController::class, 'page'])->name('myvue.groups.page');
    Route::get('/{uuid}/users', [GroupsController::class, 'handle'])->whereUuid('uuid')->defaults('action', 'users')->name('myvue.groups.users');
    Route::patch('/{uuid}', [GroupsController::class, 'handle'])->whereUuid('uuid')->defaults('action', 'update')->name('myvue.groups.update');
    Route::delete('/{uuid}', [GroupsController::class, 'handle'])->whereUuid('uuid')->defaults('action', 'delete')->name('myvue.groups.delete');
    foreach (['move', 'grant', 'revoke'] as $action) {
        Route::post('/{uuid}/'.$action, [GroupsController::class, 'handle'])->whereUuid('uuid')->defaults('action', $action)->name('myvue.groups.'.$action);
    }
});
