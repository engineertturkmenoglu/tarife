<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OperatorController as AdminOperatorController;
use App\Http\Controllers\Admin\ScrapeController as AdminScrapeController;
use App\Http\Controllers\Admin\TariffController as AdminTariffController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Mobile\AuthController as MobileAuthController;
use App\Http\Controllers\Mobile\FavoriteController as MobileFavoriteController;
use App\Http\Controllers\Mobile\OnboardingController;
use App\Http\Controllers\Mobile\TariffController as MobileTariffController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\RedirectController;
use App\Http\Controllers\TariffController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tarifeler', [TariffController::class, 'index'])->name('tariffs.index');
Route::get('/karsilastir', [CompareController::class, 'index'])->name('compare');
Route::get('/en/{key}', [HomeController::class, 'ranking'])->name('ranking');
Route::get('/operator/{operator:slug}', [OperatorController::class, 'show'])->name('operators.show');
Route::get('/tarife/{tariff:slug}', [TariffController::class, 'show'])->name('tariffs.show');
Route::get('/git/{tariff}', [RedirectController::class, 'go'])->name('tariff.go');

/*
|--------------------------------------------------------------------------
| Mobil (webview) onboarding — desktop'tan ayrı, app-içi deneyim
|--------------------------------------------------------------------------
*/
Route::prefix('mobil')->name('mobile.')->group(function () {
    Route::get('/', [OnboardingController::class, 'index'])->name('onboarding');
    Route::get('/tarifeler', [MobileTariffController::class, 'index'])->name('tariffs');
    Route::get('/tarife/{tariff:slug}', [MobileTariffController::class, 'show'])->name('tariffs.show');

    // Kişiselleştirilmiş ekranlar yalnızca kayıtlı kullanıcıya gösterilir.
    Route::middleware('auth')->group(function () {
        Route::get('/sonuc', [OnboardingController::class, 'results'])->name('results');
        Route::get('/profil', [OnboardingController::class, 'profile'])->name('profile');
        Route::get('/favoriler', [MobileFavoriteController::class, 'index'])->name('favorites');
        Route::post('/favori/{tariff}', [MobileFavoriteController::class, 'toggle'])->name('favorites.toggle');
    });

    // Son kullanıcı kimlik doğrulaması (e-posta + parola)
    Route::middleware('guest')->group(function () {
        Route::get('/kayit', [MobileAuthController::class, 'showRegister'])->name('register.show');
        Route::post('/kayit', [MobileAuthController::class, 'register'])->name('register');
        Route::get('/giris', [MobileAuthController::class, 'showLogin'])->name('login');
        Route::post('/giris', [MobileAuthController::class, 'login'])->name('login.attempt');
    });
    Route::post('/cikis', [MobileAuthController::class, 'logout'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Admin paneli
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    // Kimlik doğrulama (giriş gerektirmez)
    Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->name('login.attempt');
    Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');

    // Korumalı admin alanı
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Tarifeler
        Route::get('tarifeler', [AdminTariffController::class, 'index'])->name('tariffs.index');
        Route::get('tarifeler/{tariff}/duzenle', [AdminTariffController::class, 'edit'])->name('tariffs.edit');
        Route::put('tarifeler/{tariff}', [AdminTariffController::class, 'update'])->name('tariffs.update');
        Route::post('tarifeler/{tariff}/yayin', [AdminTariffController::class, 'togglePublish'])->name('tariffs.toggle');
        Route::post('tarifeler/toplu-yayinla', [AdminTariffController::class, 'bulkPublish'])->name('tariffs.bulk-publish');
        Route::delete('tarifeler/{tariff}', [AdminTariffController::class, 'destroy'])->name('tariffs.destroy');

        // Operatörler
        Route::get('operatorler', [AdminOperatorController::class, 'index'])->name('operators.index');
        Route::get('operatorler/{operator}/duzenle', [AdminOperatorController::class, 'edit'])->name('operators.edit');
        Route::put('operatorler/{operator}', [AdminOperatorController::class, 'update'])->name('operators.update');
        Route::post('operatorler/{operator}/durum', [AdminOperatorController::class, 'toggleActive'])->name('operators.toggle');

        // Kullanıcılar
        Route::get('kullanicilar', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('kullanicilar/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::post('kullanicilar/{user}/yetki', [AdminUserController::class, 'toggleAdmin'])->name('users.toggle-admin');

        // Veri çekimi
        Route::post('cek', [AdminScrapeController::class, 'run'])->name('scrape');
    });
});
