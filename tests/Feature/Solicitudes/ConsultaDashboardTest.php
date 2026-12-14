<?php

use App\Models\Role;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\RevisionSolicitud;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\ConsultaDashboard;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;

beforeEach(function (): void {
    $this->seed([AccessControlSeeder::class, SolicitudesSeeder::class]);
});

test('prioriza las correcciones accionables y limita mis solicitudes a su propietario', function (): void {
    $rol = Role::query()->where('nombre', Role::SOLICITANTE)->sole();
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();
    $propia = IniciativaComunicacional::factory()
        ->conSolicitud(Solicitud::factory()->for($usuario, 'solicitante'))->create();
    IniciativaComunicacional::factory()
        ->conSolicitud(Solicitud::factory()->for(User::factory(), 'solicitante'))->create();

    TrabajoComunicacional::factory()->for($propia, 'iniciativa')->requiereCambios()->create();
    RevisionSolicitud::factory()->for($propia->solicitud, 'solicitud')->create();

    $datos = app(ConsultaDashboard::class)->datos($usuario);

    expect(array_column($datos['misSolicitudes'], 'codigo'))->toBe([$propia->codigo])
        ->and($datos['misSolicitudes'][0]['puede_corregir'])->toBeTrue()
        ->and($datos['requiereAtencion']['elementos'][0]['motivos'])->toBe(['solicitud_requiere_cambios'])
        ->and($datos['misTrabajos'])->toBeNull();
});

test('agrupa alertas y muestra solo las asignaciones activas de trabajos abiertos', function (): void {
    $this->freezeSecond();

    $rol = Role::query()->where('nombre', Role::COMUNICACIONES)->sole();
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    $fabrica = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa');

    $vigente = $fabrica->vencido()->enCurso()->create();
    $anterior = $fabrica->vencido()->create();
    $terminado = $fabrica->terminado()->create();

    $asignaciones = AsignacionTrabajo::factory()->for($usuario, 'usuario');
    $asignaciones->for($vigente, 'trabajo')->principal()->create();
    $asignaciones->for($anterior, 'trabajo')->desasignada()->create();
    $asignaciones->for($terminado, 'trabajo')->principal()->create();

    $entregable = EntregableTrabajo::factory()->for($vigente, 'trabajo')
        ->paraPublicacionEImpresion()->create(['se_entrega' => true]);
    Publicacion::factory()->for($entregable, 'entregable')->programada()
        ->create(['fecha_programada' => now()->subMinute()]);

    $datos = app(ConsultaDashboard::class)->datos($usuario);
    $elementos = $datos['requiereAtencion']['elementos'];
    $motivos = array_column($elementos, 'motivos', 'codigo');

    expect(array_column($datos['misTrabajos'], 'codigo'))->toBe([$vigente->codigo])
        ->and($datos['misTrabajos'][0]['principal'])->toBeTrue()
        ->and($motivos[$vigente->codigo])->toBe([
            'trabajo_vencido',
            'publicacion_vencida',
            'impresion_pendiente',
            'entrega_pendiente',
        ])
        ->and($motivos[$anterior->codigo])->toBe(['trabajo_vencido', 'trabajo_sin_asignar'])
        ->and($motivos)->not->toHaveKey($terminado->codigo)
        ->and($elementos)->toHaveCount(2);
});
