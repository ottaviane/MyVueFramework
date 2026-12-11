<?php
/** File: routes/navigation.php — 0.1.0 — 2026-12-06. Moduli opt-in, auth/Gate/CSRF/throttle Laravel. */
use Illuminate\Support\Facades\Route;
use MyVueFramework\Navigation\NavigationController;
foreach(['pages','menus'] as $module)if(config('myvue-framework.'.$module.'.enabled'))Route::prefix('myvue/'.$module)->middleware(['web','auth','can:myvue.groups.developer','throttle:30,1'])->group(function()use($module){
    Route::get('/',[NavigationController::class,'handle'])->defaults('module',$module)->defaults('action','scan')->name('myvue.'.$module.'.scan');
    foreach(['preview','prepare'] as $action)Route::post('/'.$action,[NavigationController::class,'handle'])->defaults('module',$module)->defaults('action',$action)->name('myvue.'.$module.'.'.$action);
});
