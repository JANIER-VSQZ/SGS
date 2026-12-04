<?php

use App\Enums\Solicitudes\OrigenIniciativa;
use App\Models\Organigrama\Empleado;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use App\Models\User;

test('actualiza el proyecto y filtra su actividad y la de sus efemérides', function () {
    $proyecto = Proyecto::factory()->activo()->create();
    $otro = Proyecto::factory()->activo()->create();
    $recurrente = Efemeride::factory()->recurrente()->for($proyecto, 'proyecto')->create(['dia' => 16, 'mes' => 5]);
    $inactiva = Efemeride::factory()->noRecurrente()->inactivo()->for($proyecto, 'proyecto')->create();
    $institucional = Efemeride::factory()->institucional()->create();

    $proyecto->update(['nombre' => 'Comunicación comunitaria', 'activo' => false]);

    $this->assertDatabaseHas($proyecto, ['nombre' => 'Comunicación comunitaria', 'activo' => false]);
    expect($proyecto->refresh()->activo)->toBeFalse();
    expect(Proyecto::activos()->pluck('id')->all())->toBe([$otro->id]);
    expect(Proyecto::inactivos()->pluck('id')->all())->toBe([$proyecto->id]);
    expect($proyecto->efemerides()->activos()->pluck('id')->all())->toBe([$recurrente->id]);
    expect($proyecto->efemerides()->inactivos()->pluck('id')->all())->toBe([$inactiva->id]);
    expect($recurrente->refresh()->es_recurrente)->toBeTrue();
    expect($recurrente->fecha)->toBeNull()
        ->and($recurrente->dia)->toBe(16)
        ->and($recurrente->mes)->toBe(5);
    expect($recurrente->proyecto->is($proyecto))->toBeTrue();
    expect($inactiva->refresh()->es_recurrente)->toBeFalse();
    expect($institucional->proyecto)->toBeNull();
});

test('filtra por origen, proyecto y creador y recupera las relaciones con usuarios del organigrama', function () {
    $proyecto = Proyecto::factory()->create();
    $empleado = Empleado::factory()->create();
    $creador = User::factory()->for($empleado, 'empleado')->create();
    $otroCreador = User::factory()->create();

    $solicitud = IniciativaComunicacional::factory()->for($proyecto, 'proyecto')
        ->for($creador, 'creador')->conSolicitud()->create();
    $plan = IniciativaComunicacional::factory()->for($proyecto, 'proyecto')
        ->for($otroCreador, 'creador')->conPlanificacion(PlanificacionComunicacional::factory()->sinEfemeride())->create();
    $institucional = IniciativaComunicacional::factory()->institucional()
        ->for($creador, 'creador')->conPlanificacion()->create();

    expect($solicitud->refresh()->origen)->toBe(OrigenIniciativa::SOLICITUD);
    expect($solicitud->esSolicitud())->toBeTrue();
    expect($solicitud->solicitud->iniciativa->is($solicitud))->toBeTrue();
    expect($solicitud->solicitud->solicitante)->toBeNull();
    expect($solicitud->creador->empleado->is($empleado))->toBeTrue();
    expect($plan->refresh()->origen)->toBe(OrigenIniciativa::PLANIFICACION);
    expect($plan->esPlanificacion())->toBeTrue();
    expect($plan->planificacion->iniciativa->is($plan))->toBeTrue();
    expect($plan->planificacion->efemeride)->toBeNull();
    expect($institucional->proyecto)->toBeNull();
    expect($proyecto->iniciativas()->orderBy('id')->pluck('id')->all())->toBe([$solicitud->id, $plan->id]);
    expect($creador->iniciativasCreadas()->orderBy('id')->pluck('id')->all())->toBe([$solicitud->id, $institucional->id]);
    expect(IniciativaComunicacional::solicitudes()->deCreador($creador->id)->pluck('id')->all())->toBe([$solicitud->id]);
    expect(IniciativaComunicacional::planificaciones()->deProyecto($proyecto->id)->pluck('id')->all())->toBe([$plan->id]);
});
