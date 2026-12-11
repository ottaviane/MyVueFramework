<?php
/** File: routes/auth-managed.php — 0.1.0 — 2026-12-06.
 * Rotte Laravel native/controller Fortify, tutte cacheabili. Feature gate dinamici;
 * mai letture MyConfig durante la registrazione delle rotte. Nessuna route LDAP alternativa.
 */
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers as F;
use MyVueFramework\Auth\Managed\{ConfigureAuthRequest, AccountController};
use MyVueFramework\Auth\AuthenticatedSessionController;

Route::middleware(['web', ConfigureAuthRequest::class])->group(function () {
    $o = config('myvue-framework.auth.routes');
    $guard = config('fortify.guard') ?: config('auth.defaults.guard');
    $auth = 'auth:'.$guard; $guest = 'guest:'.$guard;
    Route::get($o['login_uri'], [F\AuthenticatedSessionController::class,'create'])->middleware($guest)->name('login');
    Route::post($o['login_uri'], [F\AuthenticatedSessionController::class,'store'])->middleware([$guest,'throttle:6,1'])->name('login.store');
    Route::post($o['logout_uri'], [F\AuthenticatedSessionController::class,'destroy'])->middleware($auth)->name('logout');
    Route::get($o['csrf_uri'], [AuthenticatedSessionController::class,'refreshCsrf'])->middleware([$guest,'throttle:30,1'])->name($o['csrf_name']);
    Route::middleware([$guest,'myvue.auth.feature:registration','throttle:6,1'])->group(function () {
        Route::get('/register',[F\RegisteredUserController::class,'create'])->name('register');
        Route::post('/register',[F\RegisteredUserController::class,'store'])->name('register.store');
    });
    Route::middleware([$guest,'myvue.auth.feature:password_reset','throttle:6,1'])->group(function () {
        Route::get('/forgot-password',[F\PasswordResetLinkController::class,'create'])->name('password.request');
        Route::post('/forgot-password',[F\PasswordResetLinkController::class,'store'])->name('password.email');
        Route::get('/reset-password/{token}',[F\NewPasswordController::class,'create'])->name('password.reset');
        Route::post('/reset-password',[F\NewPasswordController::class,'store'])->name('password.update');
    });
    Route::middleware([$auth,'myvue.auth.feature:email_verification'])->group(function () {
        Route::get('/email/verify',[F\EmailVerificationPromptController::class,'__invoke'])->name('verification.notice');
        Route::get('/email/verify/{id}/{hash}',[F\VerifyEmailController::class,'__invoke'])->middleware(['signed','throttle:6,1'])->name('verification.verify');
        Route::post('/email/verification-notification',[F\EmailVerificationNotificationController::class,'store'])->middleware('throttle:6,1')->name('verification.send');
    });
    Route::middleware([$guest,'myvue.auth.feature:challenge','throttle:6,1'])->group(function () {
        Route::get('/two-factor-challenge',[F\TwoFactorAuthenticatedSessionController::class,'create'])->name('two-factor.login');
        Route::post('/two-factor-challenge',[F\TwoFactorAuthenticatedSessionController::class,'store'])->name('two-factor.login.store');
    });
    Route::get('/myvue/account', AccountController::class)->middleware([$auth,'myvue.auth.feature:local'])->name('myvue.auth.account');
    Route::middleware([$auth,'myvue.auth.feature:local'])->group(function () {
        Route::get('/user/confirm-password',[F\ConfirmablePasswordController::class,'show'])->name('password.confirm');
        Route::post('/user/confirm-password',[F\ConfirmablePasswordController::class,'store'])->middleware('throttle:6,1')->name('password.confirm.store');
        Route::put('/user/password',[F\PasswordController::class,'update'])->middleware(['myvue.auth.feature:password_change','throttle:6,1'])->name('user-password.update');
    });
    Route::middleware([$auth,'myvue.auth.feature:two_factor','password.confirm','throttle:6,1'])->group(function () {
        Route::post('/user/two-factor-authentication',[F\TwoFactorAuthenticationController::class,'store'])->name('two-factor.enable');
        Route::post('/user/confirmed-two-factor-authentication',[F\ConfirmedTwoFactorAuthenticationController::class,'store'])->name('two-factor.confirm');
        Route::delete('/user/two-factor-authentication',[F\TwoFactorAuthenticationController::class,'destroy'])->name('two-factor.disable');
        Route::get('/user/two-factor-qr-code',[F\TwoFactorQrCodeController::class,'show'])->name('two-factor.qr-code');
        Route::get('/user/two-factor-recovery-codes',[F\RecoveryCodeController::class,'index'])->name('two-factor.recovery-codes');
        Route::post('/user/two-factor-recovery-codes',[F\RecoveryCodeController::class,'store'])->name('two-factor.regenerate-recovery-codes');
    });
});
