<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BukuController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/buku');

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.proses');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    // Daftar, pencarian, dan filter dapat diakses admin maupun pembaca.
    Route::get('/buku', [BukuController::class, 'index'])->name('buku.index');

    // Semua route tulis dilindungi di server, bukan hanya disembunyikan di tampilan.
    Route::middleware('can:kelola-buku')->group(function () {
        Route::resource('buku', BukuController::class)->except(['index', 'show']);
    });
});
