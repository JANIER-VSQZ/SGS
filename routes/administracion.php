<?php

use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::resource('usuarios', UsuarioController::class)
            ->except(['destroy'])
            ->middleware('can:usuarios.gestionar');

        Route::resource('roles', RoleController::class)
            ->middleware('can:roles.gestionar');

    });
