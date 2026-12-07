<?php

use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Illuminate\Support\Carbon;

test('persiste los códigos y prepara solo los datos compatibles con el estado de trabajo', function (
    array $estados,
    Aprobacion $aprobacion,
    Ejecucion $ejecucion,
    array $camposPresentes,
) {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));
    $actor = User::factory()->create();
    $factory = TrabajoComunicacional::factory()->recycle($actor);
    foreach ($estados as $estado) {
        $factory = $factory->{$estado}();
    }

    $trabajo = $factory->create()->refresh();

    $this->assertDatabaseHas($trabajo, [
        'estado_aprobacion' => $aprobacion->value,
        'estado_ejecucion' => $ejecucion->value,
    ]);
    expect($trabajo->estado_aprobacion)->toBe($aprobacion);
    expect($trabajo->estado_ejecucion)->toBe($ejecucion);
    expect($trabajo->iniciativa->creador->is($actor))->toBeTrue();
    expect($trabajo->tipoServicio->codigo)->toBe(CodigoTipoServicio::COBERTURA);
    expect($trabajo->prioridad->codigo)->toBe('normal');
    expect(strlen($trabajo->codigo))->toBeLessThanOrEqual(50);
    foreach ([
        'fecha_entrega_acordada', 'fecha_evaluacion', 'evaluado_por', 'motivo_rechazo',
        'fecha_inicio_real', 'fecha_finalizacion', 'fecha_cancelacion', 'cancelado_por', 'motivo_cancelacion',
    ] as $campo) {
        expect($trabajo->getAttribute($campo) !== null)->toBe(in_array($campo, $camposPresentes, true), $campo);
    }
    if ($trabajo->evaluado_por !== null) {
        expect($trabajo->evaluador->is($actor))->toBeTrue();
    }
    if ($trabajo->cancelado_por !== null) {
        expect($trabajo->cancelador->is($actor))->toBeTrue();
    }
})->with([
    'pendiente por defecto' => [[], Aprobacion::PENDIENTE, Ejecucion::SIN_INICIAR, []],
    'en revisión' => [['enRevision'], Aprobacion::EN_REVISION, Ejecucion::SIN_INICIAR, []],
    'requiere cambios' => [['requiereCambios'], Aprobacion::REQUIERE_CAMBIOS, Ejecucion::SIN_INICIAR, ['fecha_evaluacion', 'evaluado_por']],
    'aceptado sin iniciar' => [['aceptado'], Aprobacion::ACEPTADA, Ejecucion::SIN_INICIAR, ['fecha_entrega_acordada', 'fecha_evaluacion', 'evaluado_por']],
    'rechazado' => [['rechazado'], Aprobacion::RECHAZADA, Ejecucion::SIN_INICIAR, ['fecha_evaluacion', 'evaluado_por', 'motivo_rechazo']],
    'retirado' => [['retirado'], Aprobacion::RETIRADA, Ejecucion::SIN_INICIAR, []],
    'en curso' => [['enCurso'], Aprobacion::ACEPTADA, Ejecucion::EN_CURSO, ['fecha_entrega_acordada', 'fecha_evaluacion', 'evaluado_por', 'fecha_inicio_real']],
    'en pausa' => [['enPausa'], Aprobacion::ACEPTADA, Ejecucion::EN_PAUSA, ['fecha_entrega_acordada', 'fecha_evaluacion', 'evaluado_por', 'fecha_inicio_real']],
    'terminado' => [['terminado'], Aprobacion::ACEPTADA, Ejecucion::TERMINADO, ['fecha_entrega_acordada', 'fecha_evaluacion', 'evaluado_por', 'fecha_inicio_real', 'fecha_finalizacion']],
    'cancelado' => [['aceptado', 'cancelado'], Aprobacion::ACEPTADA, Ejecucion::CANCELADO, ['fecha_entrega_acordada', 'fecha_evaluacion', 'evaluado_por', 'fecha_cancelacion', 'cancelado_por', 'motivo_cancelacion']],
]);

test('los scopes seleccionan trabajos por estado, servicio, iniciativa y asignación activa', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $actor = User::factory()->create();
    $otroActor = User::factory()->create();
    $iniciativa = IniciativaComunicacional::factory()->recycle($actor)->create();
    $base = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->recycle($actor)->deVideo();
    $pendiente = $base->pendiente()->create();
    $enCurso = $base->enCurso()->create();
    $rechazado = $base->rechazado()->create();
    $terminado = $base->terminado()->create();
    $cancelado = TrabajoComunicacional::factory()->recycle($actor)->deCobertura()->aceptado()->cancelado()->create();
    $asignaciones = AsignacionTrabajo::factory()->for($actor, 'usuario');
    $asignaciones->for($pendiente, 'trabajo')->desasignada()->create();
    $asignaciones->for($enCurso, 'trabajo')->activa()->create();
    AsignacionTrabajo::factory()->for($rechazado, 'trabajo')->for($otroActor, 'usuario')->activa()->create();

    expect(TrabajoComunicacional::pendientesDeAprobacion()->pluck('id')->all())->toBe([$pendiente->id]);
    expect(TrabajoComunicacional::aceptados()->orderBy('id')->pluck('id')->all())->toBe([$enCurso->id, $terminado->id, $cancelado->id]);
    expect(TrabajoComunicacional::rechazados()->pluck('id')->all())->toBe([$rechazado->id]);
    expect(TrabajoComunicacional::enCurso()->pluck('id')->all())->toBe([$enCurso->id]);
    expect(TrabajoComunicacional::terminados()->pluck('id')->all())->toBe([$terminado->id]);
    expect(TrabajoComunicacional::cancelados()->pluck('id')->all())->toBe([$cancelado->id]);
    expect(TrabajoComunicacional::deIniciativa($iniciativa->id)->orderBy('id')->pluck('id')->all())
        ->toBe([$pendiente->id, $enCurso->id, $rechazado->id, $terminado->id]);
    expect(TrabajoComunicacional::deTipoServicio(CodigoTipoServicio::COBERTURA)->pluck('id')->all())->toBe([$cancelado->id]);
    expect(TrabajoComunicacional::asignadosA($actor->id)->pluck('id')->all())->toBe([$enCurso->id]);
    expect($enCurso->estaAceptado())->toBeTrue();
    expect($rechazado->estaRechazado())->toBeTrue();
    expect($terminado->estaTerminado())->toBeTrue();
});

test('selecciona trabajos abiertos de solicitudes y planificaciones aunque falte programarlos', function (): void {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $solicitud = IniciativaComunicacional::factory()->conSolicitud()->create();
    $planificacion = IniciativaComunicacional::factory()->conPlanificacion()->create();
    $trabajosSolicitados = TrabajoComunicacional::factory()->for($solicitud, 'iniciativa');
    $trabajosPlanificados = TrabajoComunicacional::factory()->for($planificacion, 'iniciativa');
    $solicitado = $trabajosSolicitados->aceptado()->create(['fecha_entrega_acordada' => null]);
    $planificado = $trabajosPlanificados->aceptado()->create(['fecha_entrega_acordada' => null]);
    $enCurso = $trabajosSolicitados->enCurso()->create();
    $enPausa = $trabajosPlanificados->enPausa()->create();

    expect(TrabajoComunicacional::disponiblesParaEjecucion()->orderBy('id')->pluck('id')->all())
        ->toBe([$solicitado->id, $planificado->id, $enCurso->id, $enPausa->id]);
    expect(TrabajoComunicacional::deIniciativa($solicitud->id)->disponiblesParaEjecucion()->orderBy('id')->pluck('id')->all())
        ->toBe([$solicitado->id, $enCurso->id]);
});

test('excluye trabajos sin aprobación y conserva los terminales aceptados para consulta', function (): void {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $solicitud = IniciativaComunicacional::factory()->conSolicitud()->create();
    $planificacion = IniciativaComunicacional::factory()->conPlanificacion()->create();
    $base = TrabajoComunicacional::factory()->for($solicitud, 'iniciativa');
    $base->pendiente()->create();
    $base->enRevision()->create();
    $base->requiereCambios()->create();
    $base->rechazado()->create();
    $base->retirado()->create();
    $aceptado = $base->aceptado()->create();
    $terminado = $base->terminado()->create();
    $cancelado = $base->aceptado()->cancelado()->create();
    TrabajoComunicacional::factory()->for($planificacion, 'iniciativa')->pendiente()->create();

    expect(TrabajoComunicacional::conOrigenOperativo()->orderBy('id')->pluck('id')->all())
        ->toBe([$aceptado->id, $terminado->id, $cancelado->id]);
    expect(TrabajoComunicacional::disponiblesParaEjecucion()->pluck('id')->all())->toBe([$aceptado->id]);
});

test('excluye trabajos con origen incompleto o con registros eliminados lógicamente', function (): void {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $solicitudIncompleta = IniciativaComunicacional::factory()->deSolicitud()->create();
    $planificacionIncompleta = IniciativaComunicacional::factory()->dePlanificacion()->create();
    $planificacionEliminada = IniciativaComunicacional::factory()->conPlanificacion()->create();
    $solicitudVigente = IniciativaComunicacional::factory()->conSolicitud()->create();
    $base = TrabajoComunicacional::factory()->aceptado();
    $base->for($solicitudIncompleta, 'iniciativa')->create();
    $base->for($planificacionIncompleta, 'iniciativa')->create();
    $base->for($planificacionEliminada, 'iniciativa')->create();
    $trabajoEliminado = $base->for($solicitudVigente, 'iniciativa')->create();
    $planificacionEliminada->delete();
    $trabajoEliminado->delete();

    expect(TrabajoComunicacional::conOrigenOperativo()->exists())->toBeFalse();
});

test('fill conserva el título editable y protege la evaluación y la cancelación', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $trabajo = TrabajoComunicacional::factory()->pendiente()->create();
    $actor = User::factory()->create();

    $trabajo->fill([
        'titulo' => 'Título actualizado',
        'estado_aprobacion' => Aprobacion::ACEPTADA,
        'estado_ejecucion' => Ejecucion::CANCELADO,
        'evaluado_por' => $actor->id,
        'cancelado_por' => $actor->id,
        'fecha_evaluacion' => '2026-11-30 10:00:00',
        'fecha_cancelacion' => '2026-12-01 10:00:00',
    ])->save();

    $this->assertDatabaseHas($trabajo, [
        'titulo' => 'Título actualizado',
        'estado_aprobacion' => 'pendiente',
        'estado_ejecucion' => 'sin_iniciar',
        'evaluado_por' => null,
        'cancelado_por' => null,
        'fecha_evaluacion' => null,
        'fecha_cancelacion' => null,
    ]);
});
