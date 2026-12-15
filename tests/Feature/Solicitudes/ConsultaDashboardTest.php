<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\RevisionSolicitud;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\ConsultaDashboard;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;
use Illuminate\Support\Facades\Date;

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
    $cancelado = $fabrica->vencido()->cancelado()->create();

    $asignaciones = AsignacionTrabajo::factory()->for($usuario, 'usuario');
    $asignaciones->for($vigente, 'trabajo')->principal()->create();
    $asignaciones->for($anterior, 'trabajo')->desasignada()->create();
    $asignaciones->for($terminado, 'trabajo')->principal()->create();
    $asignaciones->for($cancelado, 'trabajo')->principal()->create();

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
        ->and($motivos)->not->toHaveKey($cancelado->codigo)
        ->and($elementos)->toHaveCount(2);
});

test('ordena mis solicitudes por la fecha de envío', function (): void {
    $this->freezeSecond();

    $rol = Role::query()->where('nombre', Role::SOLICITANTE)->sole();
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();
    $solicitud = Solicitud::factory()->for($usuario, 'solicitante');

    $reciente = IniciativaComunicacional::factory()
        ->conSolicitud($solicitud->state(['fecha_envio' => now()->subDay()]))
        ->create();

    $antigua = IniciativaComunicacional::factory()
        ->conSolicitud($solicitud->state(['fecha_envio' => now()->subDays(3)]))
        ->create();

    $datos = app(ConsultaDashboard::class)->datos($usuario);

    expect(array_column($datos['misSolicitudes'], 'codigo'))
        ->toBe([$reciente->codigo, $antigua->codigo]);
});

test('cuenta por estado los trabajos visibles creados en el período de la gráfica', function (): void {
    $this->travelTo(Date::parse('2026-12-15 10:00:00', config()->string('app.timezone')));
    $rol = Role::query()->where('nombre', Role::COMUNICACIONES)->sole();
    $rol->permissions()->detach(Permission::query()->where('nombre', 'trabajos.ver_todos')->sole());
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();

    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    $trabajos = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->aceptado();
    $inicio = Date::parse('2026-11-16 00:00:00', config()->string('app.timezone'));
    $fin = Date::parse('2026-12-16 00:00:00', config()->string('app.timezone'));

    $vencido = $trabajos->vencido()->enCurso()->create();
    $terminado = $trabajos->terminado()->create(['created_at' => $inicio]);
    $cancelado = $trabajos->cancelado()->create();
    $antiguo = $trabajos->create(['created_at' => $inicio->copy()->subSecond()]);
    $futuro = $trabajos->create(['created_at' => $fin]);
    $sinAsignar = $trabajos->create();

    $asignaciones = AsignacionTrabajo::factory()->for($usuario, 'usuario');
    foreach ([$vencido, $terminado, $cancelado, $antiguo, $futuro] as $trabajo) {
        $asignaciones->activa()->for($trabajo, 'trabajo')->create();
    }
    $asignaciones->desasignada()->for($sinAsignar, 'trabajo')->create();

    $datos = app(ConsultaDashboard::class)->datos($usuario);

    expect($datos['estadoTrabajos'])->toBe([
        'periodo' => ['inicio' => '2026-11-16', 'fin_exclusivo' => '2026-12-16'],
        'total' => 3,
        'distribucion' => [
            'sin_iniciar' => 0,
            'en_curso' => 1,
            'en_pausa' => 0,
            'terminado' => 1,
            'cancelado' => 1,
        ],
    ]);
});

test('ordena los plazos de solicitudes propias dentro de los siete días de agenda', function (): void {
    $this->travelTo(Date::parse('2026-12-15 10:00:00', config()->string('app.timezone')));
    $rol = Role::query()->where('nombre', Role::SOLICITANTE)->sole();
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();
    $propia = IniciativaComunicacional::factory()
        ->conSolicitud(Solicitud::factory()->for($usuario, 'solicitante'))->create();
    $ajena = IniciativaComunicacional::factory()->conSolicitud()->create();

    $trabajos = TrabajoComunicacional::factory()->aceptado();
    $propios = $trabajos->for($propia, 'iniciativa');
    $ultimo = $propios->create(['fecha_entrega_solicitada' => '2026-12-21 23:59:59']);
    $primero = $propios->create(['fecha_entrega_solicitada' => '2026-12-15 00:00:00']);
    $propios->create(['fecha_entrega_solicitada' => '2026-12-14 23:59:59']);
    $propios->create(['fecha_entrega_solicitada' => '2026-12-22 02:00:00']);
    $trabajos->for($ajena, 'iniciativa')->create([
        'fecha_entrega_solicitada' => '2026-12-16 09:00:00',
    ]);

    $agenda = app(ConsultaDashboard::class)->datos($usuario)['proximasActividades'];

    expect($agenda['periodo'])->toBe([
        'inicio' => '2026-12-15',
        'fin_exclusivo' => '2026-12-22',
    ])
        ->and($agenda['url_calendario'])->toBeNull()
        ->and(array_column($agenda['eventos'], 'id'))->toBe([
            'trabajo:'.$primero->id,
            'trabajo:'.$ultimo->id,
        ])
        ->and($agenda['eventos'][0]['url_origen'])->toBe(
            route('solicitudes.show', ['codigo' => $propia->codigo], absolute: false),
        );
});

test('limita la actividad a los seis eventos más recientes de las solicitudes propias', function (): void {
    $this->travelTo(Date::parse('2026-12-15 10:00:00', config()->string('app.timezone')));
    $rol = Role::query()->where('nombre', Role::SOLICITANTE)->sole();
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();
    $propia = IniciativaComunicacional::factory()
        ->conSolicitud(Solicitud::factory()->for($usuario, 'solicitante'))->create();
    $ajena = IniciativaComunicacional::factory()->conSolicitud()->create();

    $historial = HistorialIniciativa::factory()->general();
    $reciente = $historial->for($propia, 'iniciativa')->create([
        'created_at' => now()->subMinute(),
        'descripcion' => 'Información interna de prueba',
    ]);
    $anteriores = $historial->for($propia, 'iniciativa')->count(7)->create([
        'created_at' => now()->subMinutes(2),
    ]);
    $historial->for($ajena, 'iniciativa')->count(6)->create(['created_at' => now()]);
    $trabajo = TrabajoComunicacional::factory()->for($propia, 'iniciativa')->aceptado()->create();
    HistorialIniciativa::factory()->deTrabajo($trabajo)->create(['accion' => 'trabajo_asignado']);

    $eventos = app(ConsultaDashboard::class)->datos($usuario)['actividadReciente'];

    expect(array_column($eventos, 'id'))->toBe([
        $reciente->id,
        ...$anteriores->reverse()->take(5)->pluck('id')->all(),
    ])
        ->and($eventos[0]['descripcion'])->toBe('Solicitud registrada · '.$propia->nombre_actividad)
        ->and($eventos[0]['url'])->toBe(
            route('solicitudes.show', ['codigo' => $propia->codigo], absolute: false),
        );
});

test('solo muestra la publicación si el usuario puede consultar el entregable', function (bool $verEntregables): void {
    $rol = Role::query()->where('nombre', Role::COMUNICACIONES)->sole();

    if (! $verEntregables) {
        $rol->permissions()->detach(Permission::query()->where('nombre', 'entregables.ver')->sole());
    }

    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    $trabajo = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->enCurso()->create();
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $publicacion = HistorialIniciativa::factory()->deEntregable($entregable)
        ->create(['accion' => 'publicacion_confirmada']);

    $eventos = app(ConsultaDashboard::class)->datos($usuario)['actividadReciente'];

    expect(array_column($eventos, 'id'))->toBe($verEntregables ? [$publicacion->id] : []);
})->with([
    'con permiso de entregables' => true,
    'sin permiso de entregables' => false,
]);
