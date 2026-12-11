<?php
/** File: routes/route-management.php — Versione 0.1.0 — 2026-12-06. API DEVELOPER opt-in, web/auth/CSRF/throttle. */
use Illuminate\Support\Facades\Route;
use MyVueFramework\Routes\RoutesController;
Route::prefix(config('myvue-framework.routes.prefix','myvue/routes'))->middleware(['web','auth','can:myvue.groups.developer','throttle:30,1'])->group(function(){
    Route::get('/',[RoutesController::class,'handle'])->defaults('action','scan')->name('myvue.routes.scan');
    foreach(['inspect','preview','prepare'] as $action) Route::post('/'.$action,[RoutesController::class,'handle'])->defaults('action',$action)->name('myvue.routes.'.$action);
});
