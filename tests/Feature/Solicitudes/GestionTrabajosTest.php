<?php

use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Factories\Solicitudes\Trabajos\TrabajoComunicacionalFactory;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed([AccessControlSeeder::class, PrioridadSeeder::class, TipoServicioSeeder::class]);
});

function usuarioParaGestionTrabajos(string $rol = Role::COMUNICACIONES): User
{
    return User::factory()->hasAttached(Role::query()->where('nombre', $rol)->sole(), [], 'roles')->create();
}

function fabricaParaGestionTrabajos(): TrabajoComunicacionalFactory
{
    return TrabajoComunicacional::factory()->for(IniciativaComunicacional::factory()->conSolicitud(), 'iniciativa')->aceptado();
}

test('el listado de trabajos requiere una sesión y permiso de consulta', function (): void {
    $this->get(route('trabajos.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('trabajos.index'))->assertForbidden();
});

test('filtra trabajos operativos por origen, búsqueda, servicio, responsable, ejecución, prioridad y vencimiento', function (): void {
    $this->travelTo(now()->startOfSecond());
    $usuario = usuarioParaGestionTrabajos();
    $prioridad = Prioridad::query()->where('codigo', 'normal')->sole();
    $iniciativa = IniciativaComunicacional::factory()->conPlanificacion()->create(['nombre_actividad' => 'Feria del café']);
    $fabrica = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->enCurso();
    $vencido = $fabrica->create(['prioridad_operativa_id' => $prioridad->id, 'fecha_entrega_acordada' => now()->subDay()]);
    $vigente = $fabrica->create(['prioridad_operativa_id' => $prioridad->id, 'fecha_entrega_acordada' => now()->addDay()]);
    $pendiente = fabricaParaGestionTrabajos()->pendiente()->create();

    $asignaciones = AsignacionTrabajo::factory()->for($usuario, 'usuario')->principal();
    $asignaciones->for($vencido, 'trabajo')->create();
    $asignaciones->for($vigente, 'trabajo')->create();
    $asignaciones->for($pendiente, 'trabajo')->create();

    $this->actingAs($usuario)->get(route('trabajos.index'))
        ->assertInertia(fn (Assert $page) => $page->where('puedeVerTrabajos', true)->has('trabajos.data', 2));
    $this->get(route('trabajos.index', [
        'buscar' => 'Feria del café',
        'origen' => 'planificacion',
        'tipo_servicio_id' => $vencido->tipo_servicio_id,
        'responsable_id' => $usuario->id,
        'estado_ejecucion' => Ejecucion::EN_CURSO->value,
        'prioridad_operativa_id' => $prioridad->id,
        'vencidos' => 1,
    ]))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Solicitudes/Trabajos/index')
        ->has('trabajos.data', 1)
        ->where('trabajos.data.0.codigo', $vencido->codigo)
        ->where('trabajos.data.0.vencido', true)
        ->where('trabajos.data.0.responsables.0.principal', true)
        ->where('trabajos.data.0.prioridad_operativa', $prioridad->nombre));
});

test('ordena los trabajos por estado operativo antes de paginar', function (string $ruta): void {
    $usuario = usuarioParaGestionTrabajos();
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create(['nombre_actividad' => 'Jornada comunitaria']);
    $fabrica = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->aceptado()
        ->has(AsignacionTrabajo::factory()->for($usuario, 'usuario'), 'asignaciones');
    $sinIniciar = $fabrica->create();
    $enPausa = $fabrica->enPausa()->create();
    $enCurso = $fabrica->enCurso()->count(11)->create();
    $cancelado = $fabrica->cancelado()->create();
    $sinIniciarReciente = $fabrica->create();
    $terminado = $fabrica->terminado()->create();
    $filtros = ['buscar' => 'Jornada'];
    $paginaSiguiente = route($ruta, [...$filtros, 'page' => 2]);

    $primeraPagina = $this->actingAs($usuario)->get(route($ruta, $filtros));

    $primeraPagina->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('trabajos.total', 16)
        ->where('trabajos.next_page_url', $paginaSiguiente));
    expect(array_column($primeraPagina->inertiaProps('trabajos.data'), 'codigo'))->toBe([
        $sinIniciarReciente->codigo,
        $sinIniciar->codigo,
        ...$enCurso->reverse()->pluck('codigo')->all(),
        $enPausa->codigo,
        $cancelado->codigo,
    ]);

    $this->get($paginaSiguiente)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('trabajos.data', 1)
        ->where('trabajos.data.0.codigo', $terminado->codigo));
})->with(['trabajos.index', 'trabajos.mis']);

test('usa la entrega solicitada hasta que Comunicaciones acuerda otra fecha', function (): void {
    $this->travelTo(Date::parse('2027-03-21 10:00:00'));
    $usuario = usuarioParaGestionTrabajos();
    $sinAcuerdo = fabricaParaGestionTrabajos()->create([
        'fecha_entrega_solicitada' => '2027-03-20 14:00:00',
        'fecha_entrega_acordada' => null,
    ]);
    $reprogramado = fabricaParaGestionTrabajos()->create([
        'fecha_entrega_solicitada' => '2027-03-20 14:00:00',
        'fecha_entrega_acordada' => '2027-03-22 16:00:00',
    ]);

    $this->actingAs($usuario)->get(route('trabajos.show', ['trabajo' => $sinAcuerdo->codigo]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('trabajo.fecha_entrega_acordada', '2027-03-20T14:00')
        ->where('trabajo.vencido', true));

    $this->get(route('trabajos.show', ['trabajo' => $reprogramado->codigo]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('trabajo.fecha_entrega_solicitada', '2027-03-20T14:00')
        ->where('trabajo.fecha_entrega_acordada', '2027-03-22T16:00')
        ->where('trabajo.proximo_a_vencer', true));

    $this->get(route('trabajos.index', ['vencidos' => 1]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('trabajos.data', 1)
        ->where('trabajos.data.0.codigo', $sinAcuerdo->codigo)
        ->where('trabajos.data.0.fecha_entrega_acordada', '2027-03-20T14:00'));
});

test('mis trabajos muestra asignaciones vigentes propias y sin asignar incluye equipos retirados', function (): void {
    $usuario = usuarioParaGestionTrabajos();
    $otraPersona = usuarioParaGestionTrabajos();
    $propio = fabricaParaGestionTrabajos()->create(['fecha_entrega_acordada' => now()->addDay()]);
    $cerrado = fabricaParaGestionTrabajos()->create();
    $ajeno = fabricaParaGestionTrabajos()->create();
    AsignacionTrabajo::factory()->for($usuario, 'usuario')->for($propio, 'trabajo')->create();
    AsignacionTrabajo::factory()->for($usuario, 'usuario')->for($cerrado, 'trabajo')->desasignada()->create();
    AsignacionTrabajo::factory()->for($otraPersona, 'usuario')->for($ajeno, 'trabajo')->create();

    $this->actingAs($usuario)->get(route('trabajos.mis'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('misTrabajos', true)->has('trabajos.data', 1)
            ->where('trabajos.data.0.codigo', $propio->codigo)
            ->where('trabajos.data.0.proximo_a_vencer', true));

    $this->get(route('trabajos.index', ['sin_asignar' => 1]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('trabajos.data', 1)->where('trabajos.data.0.codigo', $cerrado->codigo)
            ->has('trabajos.data.0.responsables', 0));

    $permisoGlobal = Permission::query()->where('nombre', 'trabajos.ver_todos')->sole();
    $usuario->roles()->sole()->permissions()->detach($permisoGlobal->id);

    $this->get(route('trabajos.show', ['trabajo' => $ajeno->codigo]))->assertNotFound();
});

test('el administrador recibe el detalle de solo lectura sin candidatos ni datos operativos internos', function (): void {
    $admin = usuarioParaGestionTrabajos(Role::ADMINISTRADOR);
    $responsable = usuarioParaGestionTrabajos();
    $trabajo = fabricaParaGestionTrabajos()->create(['indicaciones_internas' => 'Usar el canal interno.']);
    AsignacionTrabajo::factory()->for($responsable, 'usuario')->for($trabajo, 'trabajo')->principal()->create();
    $parametros = ['trabajo' => $trabajo->codigo];
    $url = route('trabajos.show', $parametros);

    $this->actingAs($responsable)->from($url)->post(route('trabajos.observaciones.store', $parametros), [
        'comentario' => 'La entrega interna está lista.',
    ])->assertRedirect($url);

    $this->actingAs($admin)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Solicitudes/Trabajos/show')
        ->where('trabajo.titulo', $trabajo->titulo)
        ->where('trabajo.responsables.0.usuario_id', $responsable->id)
        ->where('trabajo.indicaciones_internas', null)
        ->has('trabajo.observaciones', 0)->has('candidatos', 0)
        ->where('permisos.asignar', false)->where('permisos.programar', false)
        ->where('permisos.ejecutar', false)->where('permisos.cancelar', false));
    $this->get(route('trabajos.mis'))->assertForbidden();
});

test('el detalle de una solicitud ofrece acceso a sus trabajos operativos visibles', function (string $ruta): void {
    $usuario = usuarioParaGestionTrabajos();
    $permisoGlobal = Permission::query()->where('nombre', 'trabajos.ver_todos')->sole();
    $usuario->roles()->sole()->permissions()->detach($permisoGlobal->id);
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    $fabrica = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa');
    $asignado = $fabrica->aceptado()->create([
        'fecha_entrega_solicitada' => '2027-02-01 16:30:00',
        'fecha_entrega_acordada' => '2027-02-03 14:30:00',
    ]);
    $fabrica->aceptado()->create();
    $pendiente = $fabrica->pendiente()->create();
    AsignacionTrabajo::factory()->for($usuario, 'usuario')->for($asignado, 'trabajo')->principal()->create();
    AsignacionTrabajo::factory()->for($usuario, 'usuario')->for($pendiente, 'trabajo')->create();

    $this->actingAs($usuario)->get(route($ruta, ['iniciativa' => $iniciativa->codigo]))
        ->assertInertia(fn (Assert $page) => $page->component('Solicitudes/Iniciativas/show')
            ->has('iniciativa.trabajos', 3)
            ->where('trabajosAccesibles', [$asignado->id])
            ->where('seguimientoTrabajos', [[
                'id' => $asignado->id,
                'responsable' => $usuario->name,
                'fecha_limite' => '2027-02-03T14:30',
            ]]));

    $this->get(route('trabajos.show', ['trabajo' => $asignado->codigo]))
        ->assertInertia(fn (Assert $page) => $page->component('Solicitudes/Trabajos/show')
            ->where('trabajo.codigo', $asignado->codigo));
})->with(['iniciativas.show', 'solicitudes.aprobaciones.show']);

test('desde el detalle se puede asignar un equipo e iniciar el trabajo con la versión actualizada', function (): void {
    $gestor = usuarioParaGestionTrabajos();
    $responsable = usuarioParaGestionTrabajos();
    $colaborador = usuarioParaGestionTrabajos();
    $inactivo = usuarioParaGestionTrabajos();
    $inactivo->forceFill(['is_active' => false])->save();
    $trabajo = fabricaParaGestionTrabajos()->create();
    $parametros = ['trabajo' => $trabajo->codigo];
    $url = route('trabajos.show', $parametros);

    $detalle = $this->actingAs($gestor)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('permisos.asignar', true)->where('permisos.ejecutar', false)
        ->where('candidatos', fn ($candidatos) => collect($candidatos)->pluck('id')->sort()->values()->all()
            === [$gestor->id, $responsable->id, $colaborador->id]));

    $this->from($url)->put(route('trabajos.asignaciones.update', $parametros), [
        'version' => $detalle->inertiaProps('trabajo.version'),
        'responsables_ids' => [$responsable->id, $colaborador->id],
        'responsable_principal_id' => $responsable->id,
    ])->assertSessionHasNoErrors()->assertRedirect($url);

    $detalle = $this->actingAs($responsable)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('permisos.ejecutar', true)->has('trabajo.responsables', 2)
        ->where('trabajo.responsables.0.usuario_id', $responsable->id));

    $this->from($url)->patch(route('trabajos.ejecucion.update', $parametros), [
        'version' => $detalle->inertiaProps('trabajo.version'),
        'estado_ejecucion' => Ejecucion::EN_CURSO->value,
    ])->assertSessionHasNoErrors()->assertRedirect($url);

    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('trabajo.estado_ejecucion', 'en_curso')
        ->where('trabajo.historial.0.descripcion', 'Se inició el trabajo.'));
    expect($trabajo->fresh()->estado_ejecucion)->toBe(Ejecucion::EN_CURSO);
});
