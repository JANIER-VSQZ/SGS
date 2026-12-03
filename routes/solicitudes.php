<?php

use App\Http\Controllers\Catalogos\EfemerideController;
use App\Http\Controllers\Catalogos\PatrocinadorController;
use App\Http\Controllers\Catalogos\ProyectoController;
use Illuminate\Support\Facades\Route;

Route::prefix('catalogos/proyectos')
    ->name('catalogos.proyectos.')
    ->controller(ProyectoController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('{proyecto}', 'update')->name('update');
        Route::patch('{proyecto}/estado', 'updateEstado')->name('estado');
    });

Route::prefix('catalogos/efemerides')
    ->name('catalogos.efemerides.')
    ->controller(EfemerideController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('{efemeride}', 'update')->name('update');
        Route::patch('{efemeride}/estado', 'updateEstado')->name('estado');
    });

Route::prefix('catalogos/patrocinadores')
    ->name('catalogos.patrocinadores.')
    ->controller(PatrocinadorController::class)
    ->group(function (): void {
        Route::post('/', 'store')->name('store');
        Route::put('{patrocinador}', 'update')->name('update');
        Route::patch('{patrocinador}/estado', 'updateEstado')->name('estado');
    });
