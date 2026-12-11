<?php
/** File: routes/inertia.php — 0.1.0 — 2026-12-07. Inspector opt-in, DEVELOPER, CSRF e throttle. */
use Illuminate\Support\Facades\Route;
use MyVueFramework\Inertia\InspectorController;
Route::middleware(['web','auth','can:myvue.groups.developer','throttle:30,1'])->group(function(){
    Route::get('/myvue/inertia',[InspectorController::class,'handle'])->name('myvue.inertia.inspect');
    Route::post('/myvue/inertia/measure',[InspectorController::class,'handle'])->name('myvue.inertia.measure');
});
