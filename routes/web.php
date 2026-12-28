<?php

use App\Http\Controllers\AspirationController;
use App\Http\Controllers\MetaOAuthController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/tentang-saya', [PublicPageController::class, 'about'])->name('about');
Route::get('/testimoni', [PublicPageController::class, 'testimonials'])->name('testimonials');
Route::get('/kerja-konkrit', [PublicPageController::class, 'kerjaKonkritIndex'])->name('kerja-konkrit.index');
Route::get('/kerja-konkrit/{slug}', [PublicPageController::class, 'kerjaKonkritShow'])->name('kerja-konkrit.show');
Route::get('/gagasan', [PublicPageController::class, 'gagasanIndex'])->name('gagasan.index');
Route::get('/gagasan/{slug}', [PublicPageController::class, 'gagasanShow'])->name('gagasan.show');
Route::get('/jadwal-kegiatan', [PublicPageController::class, 'schedules'])->name('schedules');

Route::get('/aspirasi', [AspirationController::class, 'create'])->name('aspirations.create');
Route::post('/aspirasi', [AspirationController::class, 'store'])
    ->middleware('throttle:aspirations')
    ->name('aspirations.store');

Route::middleware('auth')->prefix('admin/meta')->name('meta.oauth.')->group(function () {
    Route::get('/redirect', [MetaOAuthController::class, 'redirect'])->name('redirect');
    Route::get('/callback', [MetaOAuthController::class, 'callback'])->name('callback');
});
