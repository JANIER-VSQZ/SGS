<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Notifications\Solicitudes\TrabajoAsignado;
use App\Notifications\Solicitudes\TrabajoDesasignado;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed([AccessControlSeeder::class, PrioridadSeeder::class, TipoServicioSeeder::class]);
});

function cuentaParaAsignaciones(string $rol = Role::COMUNICACIONES): User
{
    return User::factory()->hasAttached(Role::query()->where('nombre', $rol)->sole(), [], 'roles')->create();
}

function trabajoParaAsignaciones(): TrabajoComunicacional
{
    return TrabajoComunicacional::factory()
        ->for(IniciativaComunicacional::factory()->conSolicitud(), 'iniciativa')
        ->aceptado()->create();
}

function urlAsignacionesTrabajo(TrabajoComunicacional $trabajo): string
{
    return route('trabajos.asignaciones.update', ['trabajo' => $trabajo->codigo]);
}

/** @return array{responsables_ids: list<int>, responsable_principal_id: int, version: int} */
function datosAsignacionesTrabajo(TrabajoComunicacional $trabajo, User $principal, User ...$colaboradores): array
{
    return [
        'responsables_ids' => [$principal->id, ...array_map(fn (User $usuario): int => $usuario->id, $colaboradores)],
        'responsable_principal_id' => $principal->id,
        'version' => (int) $trabajo->iniciativa->historial()->max('id'),
    ];
}

test('asigna un principal y un colaborador y registra quién guardó el equipo', function (): void {
    $gestor = cuentaParaAsignaciones();
    $principal = cuentaParaAsignaciones();
    $colaborador = cuentaParaAsignaciones();
    $trabajo = trabajoParaAsignaciones();

    $this->actingAs($gestor)->put(urlAsignacionesTrabajo($trabajo), datosAsignacionesTrabajo($trabajo, $principal, $colaborador))
        ->assertSessionHasNoErrors()->assertRedirect();

    $asignaciones = $trabajo->asignaciones()->activas()->orderBy('id')->get();
    expect($asignaciones->pluck('usuario_id')->all())->toBe([$principal->id, $colaborador->id]);
    expect($asignaciones->pluck('es_responsable_principal')->all())->toBe([true, false]);
    expect($asignaciones->pluck('asignado_por')->unique()->values()->all())->toBe([$gestor->id]);

    $evento = $trabajo->historial()->sole();
    expect($evento->accion)->toBe('trabajo_asignado')
        ->and($evento->usuario_id)->toBe($gestor->id)
        ->and($evento->valores_nuevos['asignaciones_abiertas_ids'])->toBe($asignaciones->modelKeys());
});

test('al cambiar el principal conserva los períodos anteriores y las asignaciones que siguen iguales', function (): void {
    $gestor = cuentaParaAsignaciones();
    $anterior = cuentaParaAsignaciones();
    $nuevo = cuentaParaAsignaciones();
    $colaborador = cuentaParaAsignaciones();
    $trabajo = trabajoParaAsignaciones();
    $base = AsignacionTrabajo::factory()->for($trabajo, 'trabajo');
    $principalAnterior = $base->for($anterior, 'usuario')->principal()->create();
    $colaboradorAnterior = $base->for($nuevo, 'usuario')->colaborador()->create();
    $conservado = $base->for($colaborador, 'usuario')->colaborador()->create();
    $motivo = 'Se ajustaron las responsabilidades del equipo.';
    Notification::fake();

    $this->actingAs($gestor)->put(urlAsignacionesTrabajo($trabajo), [
        'motivo' => $motivo,
    ] + datosAsignacionesTrabajo($trabajo, $nuevo, $anterior, $colaborador))->assertSessionHasNoErrors()->assertRedirect();

    Notification::assertNothingSent();

    $principalActual = $trabajo->asignaciones()->activas()->principales()->sole();
    expect($principalActual->usuario_id)->toBe($nuevo->id);
    expect($trabajo->asignaciones()->activas()->deUsuario($colaborador->id)->sole()->id)->toBe($conservado->id);
    expect($trabajo->asignaciones()->activas()->deUsuario($anterior->id)->sole()->es_responsable_principal)->toBeFalse();

    $cerradas = $trabajo->asignaciones()->finalizadas()->orderBy('id')->get();
    expect($cerradas->modelKeys())->toBe([$principalAnterior->id, $colaboradorAnterior->id]);
    expect($cerradas->pluck('es_responsable_principal')->all())->toBe([true, false]);
    expect($cerradas->pluck('desasignado_por')->all())->toBe([$gestor->id, $gestor->id]);
    expect($cerradas->pluck('motivo_desasignacion')->all())->toBe([$motivo, $motivo]);

    $evento = $trabajo->historial()->sole();
    expect($evento->accion)->toBe('trabajo_reasignado')
        ->and($evento->valores_anteriores['responsable_principal_id'])->toBe($anterior->id)
        ->and($evento->valores_anteriores['asignaciones_cerradas_ids'])->toBe($cerradas->modelKeys())
        ->and($evento->valores_nuevos['responsable_principal_id'])->toBe($nuevo->id);
});

test('guardar el mismo equipo conserva las filas y la versión', function (): void {
    $gestor = cuentaParaAsignaciones();
    $principal = cuentaParaAsignaciones();
    $trabajo = trabajoParaAsignaciones();
    $existente = AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->for($principal, 'usuario')->principal()->create();

    $this->actingAs($gestor)->put(urlAsignacionesTrabajo($trabajo), datosAsignacionesTrabajo($trabajo, $principal))
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($trabajo->asignaciones()->sole()->id)->toBe($existente->id);
    expect($trabajo->iniciativa->historial()->exists())->toBeFalse();
});

test('rechaza un equipo inconsistente sin crear asignaciones', function (string $campo): void {
    $gestor = cuentaParaAsignaciones();
    $principal = cuentaParaAsignaciones();
    $colaborador = cuentaParaAsignaciones();
    $trabajo = trabajoParaAsignaciones();
    $valores = $campo === 'responsable_principal_id'
        ? ['responsable_principal_id' => $colaborador->id]
        : ['responsables_ids' => [$principal->id, (string) $principal->id]];

    $this->actingAs($gestor)->putJson(urlAsignacionesTrabajo($trabajo), $valores + datosAsignacionesTrabajo($trabajo, $principal))
        ->assertUnprocessable()->assertJsonValidationErrors($campo);

    expect($trabajo->asignaciones()->exists())->toBeFalse();
})->with(['responsable repetido' => 'responsables_ids.0', 'principal fuera del equipo' => 'responsable_principal_id']);

test('rechaza responsables que están inactivos o carecen de permiso de ejecución', function (string $rol, bool $activo): void {
    $gestor = cuentaParaAsignaciones();
    $candidato = cuentaParaAsignaciones($rol);
    $candidato->forceFill(['is_active' => $activo])->save();
    $trabajo = trabajoParaAsignaciones();

    $this->actingAs($gestor)->putJson(urlAsignacionesTrabajo($trabajo), datosAsignacionesTrabajo($trabajo, $candidato))
        ->assertUnprocessable()->assertJsonValidationErrors('responsables_ids');

    expect($trabajo->asignaciones()->exists())->toBeFalse();
})->with([
    'cuenta desactivada' => [Role::COMUNICACIONES, false],
    'cuenta sin permiso' => [Role::SOLICITANTE, true],
]);

test('exige un motivo para cerrar una asignación vigente', function (): void {
    $gestor = cuentaParaAsignaciones();
    $nuevo = cuentaParaAsignaciones();
    $trabajo = trabajoParaAsignaciones();
    $existente = AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->principal()->create();

    $this->actingAs($gestor)->putJson(urlAsignacionesTrabajo($trabajo), datosAsignacionesTrabajo($trabajo, $nuevo))
        ->assertUnprocessable()->assertJsonValidationErrors('motivo');

    expect($trabajo->asignaciones()->activas()->sole()->id)->toBe($existente->id);
    expect($trabajo->historial()->exists())->toBeFalse();
});

test('deniega la asignación a administración y la reasignación con solo permiso de asignar', function (): void {
    $administrador = cuentaParaAsignaciones(Role::ADMINISTRADOR);
    $gestor = cuentaParaAsignaciones();
    $principal = cuentaParaAsignaciones();
    $trabajo = trabajoParaAsignaciones();
    $asignar = Permission::query()->where('nombre', 'trabajos.asignar')->sole();
    $reasignar = Permission::query()->where('nombre', 'trabajos.reasignar')->sole();
    $administrador->roles()->sole()->permissions()->attach($asignar->id);
    $gestor->roles()->sole()->permissions()->detach($reasignar->id);

    $this->actingAs($administrador)->putJson(urlAsignacionesTrabajo($trabajo), datosAsignacionesTrabajo($trabajo, $principal))
        ->assertForbidden();

    $existente = AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->principal()->create();
    $this->actingAs($gestor)->putJson(urlAsignacionesTrabajo($trabajo), [
        'motivo' => 'Cambio de responsable.',
    ] + datosAsignacionesTrabajo($trabajo, $principal))->assertForbidden();

    expect($trabajo->asignaciones()->activas()->sole()->id)->toBe($existente->id);
    expect($trabajo->historial()->exists())->toBeFalse();
});

test('un trabajo terminado o cancelado conserva su equipo al intentar reasignarlo', function (string $estado): void {
    $gestor = cuentaParaAsignaciones();
    $nuevo = cuentaParaAsignaciones();
    $trabajo = TrabajoComunicacional::factory()
        ->for(IniciativaComunicacional::factory()->conSolicitud(), 'iniciativa')
        ->aceptado()->{$estado}()->create();
    $existente = AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->principal()->create();

    $this->actingAs($gestor)->putJson(urlAsignacionesTrabajo($trabajo), [
        'motivo' => 'Cambio de responsable.',
    ] + datosAsignacionesTrabajo($trabajo, $nuevo))->assertUnprocessable()->assertJsonValidationErrors('trabajo');

    expect($trabajo->asignaciones()->activas()->sole()->id)->toBe($existente->id);
})->with(['terminado', 'cancelado']);

test('la versión de un formulario anterior no puede sobrescribir el equipo guardado', function (): void {
    $gestor = cuentaParaAsignaciones();
    $primero = cuentaParaAsignaciones();
    $segundo = cuentaParaAsignaciones();
    $trabajo = trabajoParaAsignaciones();
    $peticionAnterior = datosAsignacionesTrabajo($trabajo, $segundo);

    $this->actingAs($gestor)->put(urlAsignacionesTrabajo($trabajo), datosAsignacionesTrabajo($trabajo, $primero))
        ->assertSessionHasNoErrors()->assertRedirect();

    $this->putJson(urlAsignacionesTrabajo($trabajo), ['motivo' => 'Cambio posterior.'] + $peticionAnterior)
        ->assertUnprocessable()->assertJsonValidationErrors('version');

    expect($trabajo->asignaciones()->activas()->sole()->usuario_id)->toBe($primero->id);
    expect($trabajo->historial()->count())->toBe(1);
});

test('revierte los cierres y aperturas cuando falla el historial de la reasignación', function (): void {
    $gestor = cuentaParaAsignaciones();
    $nuevo = cuentaParaAsignaciones();
    $trabajo = trabajoParaAsignaciones();
    $existente = AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->principal()->create();
    HistorialIniciativa::creating(fn () => throw new RuntimeException('Fallo de historial simulado'));

    $this->actingAs($gestor)->putJson(urlAsignacionesTrabajo($trabajo), [
        'motivo' => 'Cambio de responsable.',
    ] + datosAsignacionesTrabajo($trabajo, $nuevo))->assertServerError();

    expect($trabajo->asignaciones()->sole()->id)->toBe($existente->id);
    expect($existente->refresh()->fecha_desasignacion)->toBeNull();
    expect($trabajo->historial()->exists())->toBeFalse();
});

test('el índice impide guardar responsables o principales activos duplicados por SQL', function (bool $segundoPrincipal): void {
    $trabajo = trabajoParaAsignaciones();
    $original = AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->principal()->create();
    $usuario = $segundoPrincipal ? User::factory()->create()->id : $original->usuario_id;

    expect(fn () => DB::table('asignaciones_trabajo')->insert([
        'trabajo_id' => $trabajo->id,
        'usuario_id' => $usuario,
        'asignado_por' => $original->asignado_por,
        'fecha_asignacion' => now(),
        'es_responsable_principal' => $segundoPrincipal,
    ]))->toThrow(UniqueConstraintViolationException::class);
})->with(['usuario duplicado' => false, 'segundo principal' => true]);

test('avisa al nuevo responsable y al retirado una sola vez', function (): void {
    $gestor = cuentaParaAsignaciones();
    $retirado = cuentaParaAsignaciones();
    $nuevo = cuentaParaAsignaciones();
    $conservado = cuentaParaAsignaciones();
    $trabajo = trabajoParaAsignaciones();
    $base = AsignacionTrabajo::factory()->for($trabajo, 'trabajo');
    $base->for($retirado, 'usuario')->principal()->create();
    $base->for($conservado, 'usuario')->create();

    Notification::fake();

    $this->actingAs($gestor)->put(urlAsignacionesTrabajo($trabajo), [
        'motivo' => 'Se reorganizó el equipo.',
    ] + datosAsignacionesTrabajo($trabajo, $nuevo, $conservado))->assertSessionHasNoErrors()->assertRedirect();

    Notification::assertSentTo($nuevo, TrabajoAsignado::class);
    Notification::assertSentTo($retirado, TrabajoDesasignado::class, fn (TrabajoDesasignado $aviso): bool => $aviso->toMail($retirado)->actionUrl === null);
    Notification::assertCount(2);
});

test('el worker entrega el correo de asignación después de restaurar la notificación', function (): void {
    config([
        'mail.default' => 'array',
        'queue.default' => 'database',
        'queue.connections.database.connection' => null,
    ]);

    $gestor = cuentaParaAsignaciones();
    $responsable = cuentaParaAsignaciones();
    $trabajo = trabajoParaAsignaciones();
    $transporte = Mail::mailer('array')->getSymfonyTransport();

    $this->actingAs($gestor)
        ->put(urlAsignacionesTrabajo($trabajo), datosAsignacionesTrabajo($trabajo, $responsable))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $this->assertDatabaseCount('jobs', 1);

    $this->artisan('queue:work', [
        'connection' => 'database',
        '--queue' => 'default',
        '--once' => true,
    ])->assertSuccessful();

    $correo = $transporte->messages()->sole()->getOriginalMessage();

    expect($correo->getSubject())->toBe('Te asignaron un trabajo | SGS ASONOG');
    expect($correo->getTo()[0]->getAddress())->toBe($responsable->email);
    $this->assertDatabaseCount('jobs', 0);
});
