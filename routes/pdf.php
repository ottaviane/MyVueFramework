<?php
/** File: routes/pdf.php — 0.1.0 — 2026-12-08. API opt-in, HOST auth/CSRF e Policy di dominio. */
use Illuminate\Support\Facades\Route;
use MyVueFramework\Pdf\Http\PdfController;
Route::middleware(config('myvue-pdf.routes.middleware',['web','auth','throttle:30,1']))->prefix(config('myvue-pdf.routes.prefix','myvue/pdf'))->group(function(){
    Route::get('catalog',[PdfController::class,'catalog'])->name('myvue.pdf.catalog');
    Route::get('recipients',[PdfController::class,'recipients'])->name('myvue.pdf.recipients');
    Route::get('profiles/{id}/grants',[PdfController::class,'readGrants'])->whereUuid('id')->name('myvue.pdf.profile-grants-read');
    Route::post('plans',[PdfController::class,'plan'])->name('myvue.pdf.plan');
    Route::get('plans/{id}',[PdfController::class,'status'])->whereUuid('id')->name('myvue.pdf.status');
    Route::post('plans/{id}/generate',[PdfController::class,'generate'])->whereUuid('id')->name('myvue.pdf.generate');
    Route::get('plans/{id}/document',[PdfController::class,'document'])->whereUuid('id')->name('myvue.pdf.document');
    Route::post('profiles',[PdfController::class,'save'])->name('myvue.pdf.profile-create');
    Route::put('profiles/{id}',[PdfController::class,'save'])->whereUuid('id')->name('myvue.pdf.profile-save');
    Route::delete('profiles/{id}',[PdfController::class,'remove'])->whereUuid('id')->name('myvue.pdf.profile-delete');
    Route::post('profiles/{id}/duplicate',[PdfController::class,'duplicate'])->name('myvue.pdf.profile-duplicate');
    Route::put('profiles/{id}/grants',[PdfController::class,'grants'])->whereUuid('id')->name('myvue.pdf.profile-grants');
    Route::get('profiles/{id}/export',[PdfController::class,'export'])->name('myvue.pdf.profile-export');
    Route::post('profiles/import',[PdfController::class,'import'])->name('myvue.pdf.profile-import');
});
