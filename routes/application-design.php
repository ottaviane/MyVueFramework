<?php
/** File: routes/application-design.php — 0.1.0 — 2026-12-08.
 * ApplicationDesign opt-in ai moduli pages/menus/routes; Gate DEVELOPER, CSRF, throttle.
 */
use Illuminate\Support\Facades\Route;
use MyVueFramework\ApplicationDesign\ApplicationController;
Route::prefix('myvue/application-design')->middleware(['web','auth','can:myvue.groups.developer','throttle:30,1'])->group(function(){
    Route::get('/',[ApplicationController::class,'handle'])->defaults('action','scan')->name('myvue.application-design.scan');
    foreach(['preview','verify','prepare'] as $action)Route::post('/'.$action,[ApplicationController::class,'handle'])->defaults('action',$action)->name('myvue.application-design.'.$action);
});
