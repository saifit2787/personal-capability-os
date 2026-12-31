<?php

use App\Http\Controllers\Auth\LoginController;
use App\Modules\Chat\Http\Controllers\ChatController;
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

Route::get('/chat', fn () => response()
    ->view('chat.index')
    ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
    ->header('Pragma', 'no-cache'))->middleware('auth');
Route::get('/chat/attachments/{attachment}', [ChatController::class, 'downloadAttachment'])
    ->middleware('auth')
    ->name('chat.attachment');
Route::get('/shared/{token}', [ChatController::class, 'shared'])->name('chat.shared');
Route::view('/memory', 'memory.index')->middleware('auth');
Route::view('/tasks', 'tasks.index')->middleware('auth');
Route::view('/ai-dashboard', 'ai.dashboard')->middleware('auth');
Route::view('/ai-settings', 'ai.settings')->middleware('auth');
