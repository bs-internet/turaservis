<?php

declare(strict_types=1);

use App\Http\Controllers\CspReportController;
use App\Http\Controllers\Panel\Members\MembersController;
use App\Http\Controllers\Panel\Settings\User\UsersController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/', 'login')->name('home');

// Tarayıcının CSP ihlal bildirimi (CSRF belirteci taşımaz; bootstrap/app.php).
Route::post('csp-report', CspReportController::class)->middleware('throttle:60,1')->name('csp.report');

// Müşterinin servis takip sayfası: imzalı bağlantı + kabul fişindeki takip
// şifresi; salt okunur, arama motorlarına kapalı; kapanıştan 30 gün sonra geçersiz.
Route::get('/takip/{record}', [TrackingController::class, 'show'])
    ->middleware(['signed', 'noindex'])
    ->name('tracking.show');
Route::post('/takip/{record}', [TrackingController::class, 'unlock'])
    ->middleware(['signed', 'noindex', 'throttle:tracking-unlock'])
    ->name('tracking.unlock');

Route::get('/panel/settings/users/{user}/email/change/confirm', [UsersController::class, 'confirmEmailChange'])
    ->middleware('signed')
    ->name('panel.settings.users.email.confirm');

Route::get('/panel/settings/users/{user}/welcome', [UsersController::class, 'acceptWelcome'])
    ->middleware('signed')
    ->name('panel.settings.users.welcome');

Route::get('/panel/members/{user}/email/change/confirm', [MembersController::class, 'confirmEmailChange'])
    ->middleware('signed')
    ->name('panel.members.email.confirm');

Route::get('/panel/members/{user}/welcome', [MembersController::class, 'acceptWelcome'])
    ->middleware('signed')
    ->name('panel.members.welcome');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        $userType = request()->user()->user_type;

        if ($userType->isAdmin()) {
            return redirect()->route('panel.dashboard');
        }

        if ($userType->isMember()) {
            return redirect()->route('app.dashboard');
        }

        // Supplier or any other type not allowed
        Auth::logout();

        return redirect()->route('login')->with('toast', ['type' => 'error', 'message' => __('auth.must_login')]);
    })->name('dashboard');
});

// Modüllerin herkese açık rotaları (ör. takip sayfasından imzalı teklif onayı).
// Yalnız `web` ara katmanı uygulanır; imza / oturum / hız sınırını modül kendisi koyar.
hooks()->do('web.routes.register');
