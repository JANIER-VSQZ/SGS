<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (Request $request): RedirectResponse => to_route($request->user() ? 'dashboard' : 'login'))
    ->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)
        ->middleware(['can:dashboard.ver', 'cache.headers:private;no_store'])
        ->name('dashboard');
    require __DIR__.'/solicitudes.php';
    require __DIR__.'/organigrama.php';
    require __DIR__.'/administracion.php';
});

require __DIR__.'/settings.php';
