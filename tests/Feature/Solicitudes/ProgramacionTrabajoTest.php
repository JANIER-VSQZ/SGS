<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Notifications\Solicitudes\TrabajoReprogramado;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed([AccessControlSeeder::class, PrioridadSeeder::class, TipoServicioSeeder::class]);
});

function cuentaParaProgramacion(string $rol = Role::COMUNICACIONES): User
{
    return User::factory()->hasAttached(Role::query()->where('nombre', $rol)->sole(), [], 'roles')->create();
}

/** @param array<string, mixed> $atributos */
function trabajoParaProgramacion(array $atributos = []): TrabajoComunicacional
{
    return TrabajoComunicacional::factory()
        ->for(IniciativaComunicacional::factory()->conSolicitud(), 'iniciativa')
        ->aceptado()->create($atributos);
}

function urlProgramacionTrabajo(TrabajoComunicacional $trabajo): string
{
    return route('trabajos.programacion.update', ['trabajo' => $trabajo->codigo]);
}

/** @return array{version: int, prioridad_operativa_id: null, fecha_inicio_programada: null, fecha_entrega_acordada: null, indicaciones_internas: null} */
function datosProgramacionTrabajo(TrabajoComunicacional $trabajo): array
{
    return [
        'version' => (int) $trabajo->iniciativa->historial()->max('id'),
        'prioridad_operativa_id' => null,
        'fecha_inicio_programada' => null,
        'fecha_entrega_acordada' => null,
        'indicaciones_internas' => null,
    ];
}

test('consulta la prioridad operativa de forma independiente de la prioridad original', function (): void {
    $operativa = Prioridad::query()->where('codigo', 'alta')->sole();
    $trabajo = trabajoParaProgramacion(['prioridad_operativa_id' => $operativa->id]);

    expect($trabajo->prioridadOperativa->id)->toBe($operativa->id);
    expect($trabajo->prioridad->codigo)->toBe('normal');
});

test('comunicaciones programa un trabajo sin asignar y conserva los datos originales', function (): void {
    $gestor = cuentaParaProgramacion();
    $prioridad = Prioridad::query()->where('codigo', 'alta')->sole();
    $trabajo = trabajoParaProgramacion([
        'fecha_entrega_solicitada' => '2027-03-20 14:00:00',
        'fecha_entrega_acordada' => null,
        'indicaciones_adicionales' => 'Indicaciones originales de la solicitud.',
    ]);

    $this->actingAs($gestor)->put(urlProgramacionTrabajo($trabajo), [
        'prioridad_operativa_id' => $prioridad->id,
        'fecha_inicio_programada' => '2027-03-18T09:00',
        'fecha_entrega_acordada' => '2027-03-19T16:00',
        'indicaciones_internas' => 'Coordinar la revisión con diseño.',
        'prioridad_id' => $prioridad->id,
        'fecha_entrega_solicitada' => '2027-04-01T10:00',
        'indicaciones_adicionales' => 'Texto ajeno a la programación.',
        'fecha_inicio_real' => '2027-03-18T09:00',
    ] + datosProgramacionTrabajo($trabajo))->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas($trabajo, [
        'prioridad_id' => $trabajo->prioridad_id,
        'fecha_entrega_solicitada' => '2027-03-20 14:00:00',
        'indicaciones_adicionales' => 'Indicaciones originales de la solicitud.',
        'fecha_inicio_real' => null,
        'prioridad_operativa_id' => $prioridad->id,
        'fecha_inicio_programada' => '2027-03-18 09:00:00',
        'fecha_entrega_acordada' => '2027-03-19 16:00:00',
        'indicaciones_internas' => 'Coordinar la revisión con diseño.',
    ]);
    $evento = $trabajo->historial()->sole();
    expect($evento->accion)->toBe('trabajo_programacion_actualizada')
        ->and($evento->usuario_id)->toBe($gestor->id)
        ->and($evento->valores_anteriores['fecha_entrega_acordada'])->toBeNull()
        ->and($evento->valores_nuevos['fecha_entrega_acordada'])->toBe('2027-03-19 16:00:00');
});

test('acuerda una entrega sin inicio programado y calcula el vencimiento con esa fecha', function (): void {
    $this->travelTo(Carbon::parse('2027-03-18 12:00:00'));
    $gestor = cuentaParaProgramacion();
    $trabajo = trabajoParaProgramacion([
        'fecha_entrega_solicitada' => '2027-03-20 14:00:00',
        'fecha_entrega_acordada' => null,
    ]);

    $this->actingAs($gestor)->put(urlProgramacionTrabajo($trabajo), [
        'fecha_entrega_acordada' => '2027-03-18T11:00',
    ] + datosProgramacionTrabajo($trabajo))->assertSessionHasNoErrors()->assertRedirect();

    expect($trabajo->refresh()->fecha_inicio_programada)->toBeNull();
    expect(TrabajoComunicacional::vencidos()->pluck('id')->all())->toBe([$trabajo->id]);
});

test('rechaza un rango de programación cuya entrega es anterior al inicio', function (): void {
    $gestor = cuentaParaProgramacion();
    $trabajo = trabajoParaProgramacion(['fecha_entrega_acordada' => null]);

    $this->actingAs($gestor)->putJson(urlProgramacionTrabajo($trabajo), [
        'fecha_inicio_programada' => '2027-03-19T09:00',
        'fecha_entrega_acordada' => '2027-03-18T16:00',
    ] + datosProgramacionTrabajo($trabajo))->assertUnprocessable()->assertJsonValidationErrors('fecha_entrega_acordada');

    expect($trabajo->refresh()->fecha_entrega_acordada)->toBeNull();
    expect($trabajo->historial()->exists())->toBeFalse();
});

test('devuelve 422 al programar un trabajo fuera del periodo de su iniciativa', function (string $inicioProgramado): void {
    $gestor = cuentaParaProgramacion();
    $trabajo = TrabajoComunicacional::factory()->aceptado()
        ->for(IniciativaComunicacional::factory()->conSolicitud()->state([
            'fecha_inicio' => '2027-03-18 08:00:00',
            'fecha_finalizacion' => '2027-03-20 18:00:00',
        ]), 'iniciativa')->create(['fecha_inicio_programada' => '2027-03-19 10:00:00']);

    $this->actingAs($gestor)->putJson(urlProgramacionTrabajo($trabajo), [
        'fecha_inicio_programada' => $inicioProgramado,
    ] + datosProgramacionTrabajo($trabajo))->assertUnprocessable()
        ->assertJsonValidationErrors(['fecha_inicio_programada' => 'El inicio previsto debe estar dentro del periodo de la solicitud o campaña.']);

    $this->assertDatabaseHas($trabajo, ['fecha_inicio_programada' => '2027-03-19 10:00:00']);
    expect($trabajo->historial()->exists())->toBeFalse();
})->with([
    'antes del inicio' => '2027-03-18T07:59',
    'después de la finalización' => '2027-03-20T18:01',
]);

test('permite iniciar un video antes del periodo si su entrega acordada está dentro', function (): void {
    $gestor = cuentaParaProgramacion();
    $trabajo = TrabajoComunicacional::factory()->deVideo()->aceptado()
        ->for(IniciativaComunicacional::factory()->conSolicitud()->state([
            'fecha_inicio' => '2027-03-18 08:00:00',
            'fecha_finalizacion' => '2027-03-20 18:00:00',
        ]), 'iniciativa')->create();

    $this->actingAs($gestor)->put(urlProgramacionTrabajo($trabajo), [
        'fecha_inicio_programada' => '2027-03-18T07:59',
        'fecha_entrega_acordada' => '2027-03-20T18:00',
    ] + datosProgramacionTrabajo($trabajo))->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas($trabajo, [
        'fecha_inicio_programada' => '2027-03-18 07:59:00',
        'fecha_entrega_acordada' => '2027-03-20 18:00:00',
    ]);
});

test('devuelve 422 al acordar la entrega de un gráfico fuera del periodo de su iniciativa', function (): void {
    $gestor = cuentaParaProgramacion();
    $trabajo = TrabajoComunicacional::factory()->deProductoGrafico()->aceptado()
        ->for(IniciativaComunicacional::factory()->conPlanificacion()->state([
            'fecha_inicio' => '2027-03-18 08:00:00',
            'fecha_finalizacion' => '2027-03-20 18:00:00',
        ]), 'iniciativa')->create(['fecha_entrega_acordada' => '2027-03-20 14:00:00']);

    $this->actingAs($gestor)->putJson(urlProgramacionTrabajo($trabajo), [
        'fecha_entrega_acordada' => '2027-03-20T18:01',
    ] + datosProgramacionTrabajo($trabajo))->assertUnprocessable()
        ->assertJsonValidationErrors(['fecha_entrega_acordada' => 'La entrega acordada debe estar dentro del periodo de la solicitud o campaña.']);

    $this->assertDatabaseHas($trabajo, ['fecha_entrega_acordada' => '2027-03-20 14:00:00']);
    expect($trabajo->historial()->exists())->toBeFalse();
});

test('rechaza una prioridad operativa que está inactiva o no existe', function (bool $existe): void {
    $gestor = cuentaParaProgramacion();
    $trabajo = trabajoParaProgramacion();
    $prioridadId = $existe ? Prioridad::factory()->inactivo()->create()->id : 999_999;

    $this->actingAs($gestor)->putJson(urlProgramacionTrabajo($trabajo), [
        'prioridad_operativa_id' => $prioridadId,
    ] + datosProgramacionTrabajo($trabajo))->assertUnprocessable()->assertJsonValidationErrors('prioridad_operativa_id');

    expect($trabajo->refresh()->prioridad_operativa_id)->toBeNull();
    expect($trabajo->historial()->exists())->toBeFalse();
})->with(['prioridad inactiva' => true, 'prioridad inexistente' => false]);

test('permite editar las indicaciones conservando la prioridad operativa anterior inactiva', function (): void {
    $gestor = cuentaParaProgramacion();
    $prioridad = Prioridad::factory()->inactivo()->create();
    $trabajo = trabajoParaProgramacion(['prioridad_operativa_id' => $prioridad->id]);

    $this->actingAs($gestor)->put(urlProgramacionTrabajo($trabajo), [
        'prioridad_operativa_id' => $prioridad->id,
        'indicaciones_internas' => 'Indicaciones actualizadas.',
    ] + datosProgramacionTrabajo($trabajo))->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas($trabajo, [
        'prioridad_operativa_id' => $prioridad->id,
        'indicaciones_internas' => 'Indicaciones actualizadas.',
    ]);
});

test('omitir un campo del formulario no borra su valor anterior', function (): void {
    $gestor = cuentaParaProgramacion();
    $prioridad = Prioridad::query()->where('codigo', 'alta')->sole();
    $trabajo = trabajoParaProgramacion(['prioridad_operativa_id' => $prioridad->id]);
    $datos = datosProgramacionTrabajo($trabajo);
    unset($datos['prioridad_operativa_id']);

    $this->actingAs($gestor)->putJson(urlProgramacionTrabajo($trabajo), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors('prioridad_operativa_id');

    expect($trabajo->refresh()->prioridad_operativa_id)->toBe($prioridad->id);
});

test('administración recibe 403 aunque tenga el permiso de gestión de trabajos', function (): void {
    $administrador = cuentaParaProgramacion(Role::ADMINISTRADOR);
    $permiso = Permission::query()->where('nombre', 'trabajos.gestionar')->sole();
    $administrador->roles()->sole()->permissions()->attach($permiso->id);
    $trabajo = trabajoParaProgramacion();

    $this->actingAs($administrador)->putJson(urlProgramacionTrabajo($trabajo), [
        'indicaciones_internas' => 'Cambio administrativo.',
    ] + datosProgramacionTrabajo($trabajo))->assertForbidden();

    expect($trabajo->refresh()->indicaciones_internas)->toBeNull();
});

test('rechaza cambios operativos en un trabajo terminado', function (): void {
    $gestor = cuentaParaProgramacion();
    $trabajo = TrabajoComunicacional::factory()
        ->for(IniciativaComunicacional::factory()->conSolicitud(), 'iniciativa')
        ->terminado()->create();

    $this->actingAs($gestor)->putJson(urlProgramacionTrabajo($trabajo), [
        'indicaciones_internas' => 'Cambio después del cierre.',
    ] + datosProgramacionTrabajo($trabajo))->assertUnprocessable()->assertJsonValidationErrors('trabajo');

    expect($trabajo->refresh()->indicaciones_internas)->toBeNull();
});

test('una asignación posterior invalida un formulario de programación anterior', function (): void {
    $gestor = cuentaParaProgramacion();
    $trabajo = trabajoParaProgramacion();
    $datos = ['indicaciones_internas' => 'Cambio desde la versión anterior.'] + datosProgramacionTrabajo($trabajo);

    $this->actingAs($gestor)->put(route('trabajos.asignaciones.update', ['trabajo' => $trabajo->codigo]), [
        'responsables_ids' => [$gestor->id],
        'responsable_principal_id' => $gestor->id,
        'version' => $datos['version'],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->putJson(urlProgramacionTrabajo($trabajo), $datos)->assertUnprocessable()->assertJsonValidationErrors('version');

    expect($trabajo->refresh()->indicaciones_internas)->toBeNull();
    expect($trabajo->historial()->sole()->accion)->toBe('trabajo_asignado');
});

test('limpia la programación con valores nulos y repetir el formulario conserva el historial', function (): void {
    $gestor = cuentaParaProgramacion();
    $prioridad = Prioridad::query()->where('codigo', 'alta')->sole();
    $trabajo = trabajoParaProgramacion([
        'prioridad_operativa_id' => $prioridad->id,
        'fecha_inicio_programada' => '2027-03-18 09:00:00',
        'fecha_entrega_acordada' => '2027-03-19 16:00:00',
        'indicaciones_internas' => 'Indicaciones previas.',
    ]);
    $url = urlProgramacionTrabajo($trabajo);

    $this->actingAs($gestor)->put($url, datosProgramacionTrabajo($trabajo))->assertSessionHasNoErrors()->assertRedirect();
    $datosVigentes = datosProgramacionTrabajo($trabajo);
    $this->put($url, $datosVigentes)->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas($trabajo, [
        'prioridad_operativa_id' => null,
        'fecha_inicio_programada' => null,
        'fecha_entrega_acordada' => null,
        'indicaciones_internas' => null,
    ]);
    expect($trabajo->historial()->sole()->id)->toBe($datosVigentes['version']);
});

test('revierte la programación si no se puede registrar el historial', function (): void {
    $gestor = cuentaParaProgramacion();
    $trabajo = trabajoParaProgramacion([
        'fecha_entrega_acordada' => '2027-03-19 16:00:00',
        'indicaciones_internas' => 'Indicaciones previas.',
    ]);
    $intentoRegistrarHistorial = false;
    HistorialIniciativa::creating(function () use (&$intentoRegistrarHistorial): never {
        $intentoRegistrarHistorial = true;

        throw new RuntimeException('Fallo de historial simulado');
    });

    $this->actingAs($gestor)->putJson(urlProgramacionTrabajo($trabajo), [
        'fecha_entrega_acordada' => '2027-03-21T16:00',
        'indicaciones_internas' => 'Indicaciones que deben revertirse.',
    ] + datosProgramacionTrabajo($trabajo))->assertServerError();

    expect($intentoRegistrarHistorial)->toBeTrue();
    $this->assertDatabaseHas($trabajo, [
        'fecha_entrega_acordada' => '2027-03-19 16:00:00',
        'indicaciones_internas' => 'Indicaciones previas.',
    ]);
    expect($trabajo->historial()->exists())->toBeFalse();
});

test('mis solicitudes muestra las indicaciones originales y oculta las indicaciones internas', function (): void {
    $this->withoutVite();
    $solicitante = cuentaParaProgramacion(Role::SOLICITANTE);
    $iniciativa = IniciativaComunicacional::factory()->for($solicitante, 'creador')
        ->conSolicitud(Solicitud::factory()->for($solicitante, 'solicitante'))->create();
    TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->aceptado()->create([
        'indicaciones_adicionales' => 'Indicaciones originales del solicitante.',
        'indicaciones_internas' => 'Indicaciones internas de Comunicaciones.',
    ]);

    $this->actingAs($solicitante)->get(route('solicitudes.show', ['codigo' => $iniciativa->codigo]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('iniciativa.trabajos.0.indicaciones_adicionales', 'Indicaciones originales del solicitante.')
        ->missing('iniciativa.trabajos.0.indicaciones_internas'));
});

test('avisa solo cuando cambia la fecha límite efectiva', function (): void {
    $gestor = cuentaParaProgramacion();
    $responsable = cuentaParaProgramacion();
    $trabajo = trabajoParaProgramacion([
        'fecha_entrega_solicitada' => '2027-03-20 14:00:00',
        'fecha_entrega_acordada' => null,
    ]);
    AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->for($responsable, 'usuario')->create();

    Notification::fake();

    $this->actingAs($gestor)->put(urlProgramacionTrabajo($trabajo), [
        'fecha_entrega_acordada' => '2027-03-20T14:00',
    ] + datosProgramacionTrabajo($trabajo))->assertSessionHasNoErrors()->assertRedirect();

    Notification::assertNothingSent();

    $this->put(urlProgramacionTrabajo($trabajo), [
        'fecha_entrega_acordada' => '2027-03-20T16:00',
    ] + datosProgramacionTrabajo($trabajo))->assertSessionHasNoErrors()->assertRedirect();

    Notification::assertSentTo(
        $responsable,
        TrabajoReprogramado::class,
        fn (TrabajoReprogramado $aviso): bool => in_array(
            'Nueva fecha límite: 20/03/2027 16:00 (hora de Honduras)',
            $aviso->toMail($responsable)->introLines,
            true,
        ),
    );
    Notification::assertCount(1);
});
