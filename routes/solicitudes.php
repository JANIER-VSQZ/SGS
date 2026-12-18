<?php

use App\Http\Controllers\Catalogos\EfemerideController;
use App\Http\Controllers\Catalogos\PatrocinadorController;
use App\Http\Controllers\Catalogos\ProyectoController;
use App\Http\Controllers\Catalogos\TipoCoberturaController;
use App\Http\Controllers\Catalogos\PlataformaController;
use App\Http\Controllers\Solicitudes\AprobacionSolicitudController;
use App\Http\Controllers\Solicitudes\CalendarioController;
use App\Http\Controllers\Solicitudes\EntregableTrabajoController;
use App\Http\Controllers\Solicitudes\IniciativaController;
use App\Http\Controllers\Solicitudes\PublicacionController;
use App\Http\Controllers\Solicitudes\SolicitudController;
use App\Http\Controllers\Solicitudes\TrabajoController;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Support\Facades\Route;

Route::prefix('iniciativas')
    ->name('iniciativas.')
    ->middleware(Authorize::using('viewAny', IniciativaComunicacional::class))
    ->controller(IniciativaController::class)
    ->group(function (): void {
        Route::post('/', 'store')->name('store');
        Route::get('{iniciativa:codigo}', 'show')->name('show');
        Route::get('{iniciativa}/editar', 'edit')->name('edit');
        Route::put('{iniciativa}', 'update')->name('update');
        Route::patch('{iniciativa}/cancelar', 'cancelar')->name('cancelar');
        Route::get('{iniciativa}/archivos/{archivo}', 'descargar')->name('descargar')->whereNumber('archivo');
    });

Route::prefix('planificaciones')
    ->name('planificaciones.')
    ->middleware(Authorize::using('verPlanificaciones', IniciativaComunicacional::class))
    ->controller(IniciativaController::class)
    ->group(function (): void {
        Route::get('/', 'planificaciones')->name('index');
        Route::get('crear', 'crearPlanificacion')
            ->middleware(Authorize::using('planificar', IniciativaComunicacional::class))
            ->name('create');
    });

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

Route::prefix('catalogos/tipos-cobertura')
    ->name('catalogos.tipos-cobertura.')
    ->controller(TipoCoberturaController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('{tipoCobertura}', 'update')->name('update');
        Route::patch('{tipoCobertura}/estado', 'updateEstado')->name('estado');
    });

Route::prefix('catalogos/plataformas')
    ->name('catalogos.plataformas.')
    ->controller(PlataformaController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('{plataforma}', 'update')->name('update');
        Route::patch('{plataforma}/estado', 'updateEstado')->name('estado');
    });

Route::prefix('solicitudes/aprobaciones')
    ->name('solicitudes.aprobaciones.')
    ->middleware(Authorize::using('revisarSolicitudes', IniciativaComunicacional::class))
    ->controller(AprobacionSolicitudController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('{iniciativa:codigo}', 'show')->name('show');
        Route::patch('{iniciativa:codigo}', 'resolver')->name('resolver');
    });

Route::prefix('calendario')
    ->name('calendario.')
    ->middleware(Authorize::using('calendario.ver'))
    ->controller(CalendarioController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('eventos', 'eventos')->name('eventos');
    });

Route::get('solicitudes/todas', [SolicitudController::class, 'todas'])
    ->middleware(Authorize::using('verTodas', IniciativaComunicacional::class))
    ->name('solicitudes.todas');

Route::get('trabajos/{trabajo:codigo}/archivos/{adjunto}', [TrabajoController::class, 'descargar'])
    ->middleware(Authorize::using('viewAny', TrabajoComunicacional::class))
    ->whereNumber('adjunto')
    ->name('trabajos.descargar');

Route::get('trabajos', [TrabajoController::class, 'index'])->name('trabajos.index');
Route::get('trabajos/mis', [TrabajoController::class, 'index'])->name('trabajos.mis');
Route::get('trabajos/{trabajo:codigo}', [TrabajoController::class, 'show'])->name('trabajos.show');

Route::put('trabajos/{trabajo:codigo}/asignaciones', [TrabajoController::class, 'actualizarAsignaciones'])
    ->name('trabajos.asignaciones.update');

Route::put('trabajos/{trabajo:codigo}/programacion', [TrabajoController::class, 'actualizarProgramacion'])
    ->name('trabajos.programacion.update');

Route::patch('trabajos/{trabajo:codigo}/ejecucion', [TrabajoController::class, 'actualizarEjecucion'])
    ->name('trabajos.ejecucion.update');

Route::post('trabajos/{trabajo:codigo}/observaciones', [TrabajoController::class, 'registrarObservacion'])
    ->name('trabajos.observaciones.store');

Route::scopeBindings()
    ->prefix('trabajos/{trabajo:codigo}/entregables')
    ->name('trabajos.entregables.')
    ->group(function (): void {
        Route::controller(EntregableTrabajoController::class)->group(function (): void {
            Route::post('/', 'store')->name('store');
            Route::put('{entregable}', 'update')->name('update');
            Route::delete('{entregable}', 'destroy')->name('destroy');
            Route::put('{entregable}/impresion', 'impresion')->name('impresion');
            Route::put('{entregable}/entrega', 'entrega')->name('entrega');
            Route::get('{entregable}/archivos/{adjunto}', 'descargar')
                ->whereNumber('adjunto')->name('descargar');
        });

        Route::prefix('{entregable}/publicaciones')
            ->name('publicaciones.')
            ->controller(PublicacionController::class)
            ->group(function (): void {
                Route::post('/', 'store')->name('store');
                Route::put('{publicacionId}', 'update')
                    ->whereNumber('publicacionId')->name('update');
                Route::patch('{publicacionId}/confirmar', 'confirmar')
                    ->whereNumber('publicacionId')->name('confirmar');
                Route::patch('{publicacionId}/cancelar', 'cancelar')
                    ->whereNumber('publicacionId')->name('cancelar');
            });
    });

Route::prefix('solicitudes')
    ->name('solicitudes.')
    ->middleware([
        Authorize::using('solicitudes.ver_propias'),
        Authorize::using('viewAny', IniciativaComunicacional::class),
    ])
    ->controller(SolicitudController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('crear', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{codigo}', 'show')->name('show');
        Route::get('{iniciativa:codigo}/corregir', 'corregir')->name('corregir');
        Route::post('{iniciativa:codigo}/reenviar', 'reenviar')->name('reenviar');
        Route::get(
            '{iniciativa:codigo}/trabajos/{trabajo:codigo}/entregables/{entregable}/archivos/{adjunto}',
            [EntregableTrabajoController::class, 'descargarParaSolicitante'],
        )
            ->scopeBindings()
            ->whereNumber('adjunto')
            ->name('entregables.descargar');
    });
