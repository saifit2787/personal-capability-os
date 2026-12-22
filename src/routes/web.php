<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// Halaman awal = login (jika sudah login, middleware guest mengarahkan ke dashboard)
Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::view('/chat', 'chat.index')->middleware('auth');
Route::view('/memory', 'memory.index')->middleware('auth');
Route::view('/ai-dashboard', 'ai.dashboard')->middleware('auth');
