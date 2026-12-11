<?php
/** File: routes/mail.php — 0.1.0 — 2026-12-06. MyMail opt-in, web/auth/CSRF e Gate HOST. */
use Illuminate\Support\Facades\Route;
use MyVueFramework\Mail\MailController;
Route::middleware(['web', 'auth', 'throttle:6,1'])->prefix(config('myvue-framework.mail.routes.prefix', 'myvue/mail'))
    ->group(function () {
        Route::get('/', [MailController::class, 'handle'])->name('myvue.mail.check');
        Route::post('/test', [MailController::class, 'handle'])->name('myvue.mail.test');
    });
