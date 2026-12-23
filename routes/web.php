<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GoogleAuthController;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

// Halaman Login
Route::get('/login', function () {
    return view('login');
})->name('login');

// Route untuk memulai proses login Google
Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google');

// Route callback yang dipanggil oleh Google setelah user setuju
Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);

// Route penampung sementara setelah sukses login
// Route::get('/dashboard', function () {
//     return "Selamat datang! Anda berhasil login dan token YouTube Anda sudah tersimpan di database.";
// })->middleware('auth');

// Ubah route dashboard lama menjadi seperti ini:
Route::get('/dashboard', [GoogleAuthController::class, 'showDashboard'])->middleware('auth')->name('dashboard');

// Route untuk melihat isi playlist dan memutar lagu
Route::get('/playlist/{id}', [GoogleAuthController::class, 'showPlaylistItems'])->middleware('auth')->name('playlist.show');
Route::get('/playlist/{id}/items', [GoogleAuthController::class, 'loadPlaylistItems'])->middleware('auth')->name('playlist.items');