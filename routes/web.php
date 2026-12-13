<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

// Breeze dashboard: arahkan sesuai role (sementara; digantikan fase katalog/admin)
Route::get('/dashboard', function () {
    return auth()->user()->isAdmin()
        ? redirect('/admin')
        : redirect('/');
})->middleware(['auth'])->name('dashboard');

// Area admin: SEMUA route di bawah prefix /admin wajib login + admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    });

require __DIR__.'/auth.php';
