<?php

use App\Http\Controllers\Organigrama\AsignacionController;
use App\Http\Controllers\Organigrama\CargoController;
use App\Http\Controllers\Organigrama\CumpleanosController;
use App\Http\Controllers\Organigrama\DashboardController;
use App\Http\Controllers\Organigrama\DepartamentoController;
use App\Http\Controllers\Organigrama\EmpleadoController;
use App\Http\Controllers\Organigrama\EmpleadoFotografiaController;
use App\Http\Controllers\Organigrama\OrganigramaController;
use App\Http\Controllers\Organigrama\PuestoController;
use App\Http\Controllers\Organigrama\RelacionJerarquicaController;
use Illuminate\Support\Facades\Route;

Route::prefix('organigrama')
    ->name('organigrama.')
    ->group(function () {
        Route::get('/', [OrganigramaController::class, 'index'])
            ->name('index');

        Route::middleware('can:organigrama.administrar')->group(function () {
            Route::middleware('can:empleados.gestionar')->group(function () {
                Route::get('panel', DashboardController::class)->name('dashboard');
                Route::get('estructura', [OrganigramaController::class, 'estructura'])->name('estructura');
                Route::get('cumpleanos', [CumpleanosController::class, 'index'])->name('cumpleanos.index');
                Route::get('cumpleanos/datos', [CumpleanosController::class, 'datos'])->name('cumpleanos.datos');
                Route::get('empleados/{empleado}/fotografia', EmpleadoFotografiaController::class)->name('empleados.fotografia');
                Route::patch('empleados/{empleado}/estado', [EmpleadoController::class, 'estado'])->name('empleados.estado');
            });

            Route::resource('empleados', EmpleadoController::class)
                ->except('destroy')
                ->middleware('can:empleados.gestionar');

            Route::resource('departamentos', DepartamentoController::class)
                ->except('destroy')
                ->middleware('can:departamentos.gestionar');
            Route::patch('departamentos/{departamento}/estado', [DepartamentoController::class, 'estado'])
                ->name('departamentos.estado')->middleware('can:departamentos.gestionar');

            Route::resource('puestos', PuestoController::class)
                ->except('destroy')
                ->middleware('can:puestos.gestionar');
            Route::patch('puestos/{puesto}/estado', [PuestoController::class, 'estado'])
                ->name('puestos.estado')->middleware('can:puestos.gestionar');

            Route::resource('cargos', CargoController::class)
                ->except('destroy')
                ->middleware('can:cargos.gestionar');
            Route::patch('cargos/{cargo}/estado', [CargoController::class, 'estado'])
                ->name('cargos.estado')->middleware('can:cargos.gestionar');

            Route::resource('asignaciones', AsignacionController::class)
                ->parameters(['asignaciones' => 'asignacion'])
                ->except('destroy')
                ->middleware('can:asignaciones.gestionar');
            Route::patch('asignaciones/{asignacion}/finalizar', [AsignacionController::class, 'finalizar'])
                ->name('asignaciones.finalizar')->middleware('can:asignaciones.gestionar');

            Route::resource('jerarquias', RelacionJerarquicaController::class)
                ->parameters(['jerarquias' => 'relacion'])
                ->except('destroy')
                ->middleware('can:jerarquias.gestionar');
            Route::patch('jerarquias/{relacion}/finalizar', [RelacionJerarquicaController::class, 'finalizar'])
                ->name('jerarquias.finalizar')->middleware('can:jerarquias.gestionar');
        });
    });
