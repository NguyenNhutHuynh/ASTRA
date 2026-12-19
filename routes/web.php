<?php

use Illuminate\Support\Facades\Route;

// Open access: redirect legacy auth paths straight to Dashboard
Route::redirect('/login', '/dashboard')->name('login');
Route::redirect('/register', '/dashboard')->name('register');
Route::redirect('/forgot-password', '/dashboard')->name('password.request');
Route::redirect('/reset-password/{token}', '/dashboard')->name('password.reset');

// Direct-access Web Workspace (automatic seamless guest session, no login required)
Route::middleware('auto.guest')->group(function (): void {
    Route::view('/', 'astra.app', ['initialPage' => 'dashboard'])->name('landing');
    Route::view('/dashboard', 'astra.app', ['initialPage' => 'dashboard'])->name('dashboard');
    Route::view('/tarot', 'astra.app', ['initialPage' => 'tarot'])->name('tarot');
    Route::view('/horoscope', 'astra.app', ['initialPage' => 'horoscope'])->name('horoscope');
    Route::view('/astrology', 'astra.app', ['initialPage' => 'astrology'])->name('astrology');
    Route::view('/numerology', 'astra.app', ['initialPage' => 'numerology'])->name('numerology');
    Route::view('/tu-vi', 'astra.app', ['initialPage' => 'tuvi'])->name('tuvi');
    Route::view('/huyen-hoc', 'astra.app', ['initialPage' => 'esoteric'])->name('esoteric');
    Route::view('/unified', 'astra.app', ['initialPage' => 'unified'])->name('unified');
    Route::view('/ai-companion', 'astra.app', ['initialPage' => 'ai'])->name('ai');
    Route::view('/marketplace', 'astra.app', ['initialPage' => 'marketplace'])->name('marketplace');
    Route::view('/reader-dashboard', 'astra.app', ['initialPage' => 'reader_dashboard'])->name('reader.dashboard');
    Route::view('/profile', 'astra.app', ['initialPage' => 'profile'])->name('profile');
    Route::view('/activity', 'astra.app', ['initialPage' => 'activity'])->name('activity');
    Route::view('/admin', 'astra.app', ['initialPage' => 'admin'])
        ->middleware('permission:admin.access')
        ->name('admin');
});
