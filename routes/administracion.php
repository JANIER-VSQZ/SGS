<?php

use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Middleware\EnsureUserCanAdministerAccounts;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::middleware(EnsureUserCanAdministerAccounts::class)
            ->prefix('usuarios')
            ->name('usuarios.')
            ->controller(UsuarioController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::patch('{user}/rol', 'updateRol')->name('rol');
                Route::patch('{user}/estado', 'updateEstado')->name('estado');
                Route::post('{user}/restablecer', 'restablecerContrasena')->middleware('throttle:10,1')->name('restablecer');
            });

        Route::resource('roles', RoleController::class)
            ->middleware('can:roles.gestionar');

    });
