<?php

use App\Actions\Solicitudes\Iniciativas\CancelarIniciativa;
use App\Actions\Solicitudes\Trabajos\CambiarEjecucionTrabajo;
use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Notifications\Solicitudes\TrabajoCancelado;
use App\Notifications\Solicitudes\TrabajoFinalizado;
use Database\Factories\Solicitudes\Trabajos\TrabajoComunicacionalFactory;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed([AccessControlSeeder::class, PrioridadSeeder::class, TipoServicioSeeder::class]);
});

function cuentaParaEjecucion(string $rol = Role::COMUNICACIONES): User
{
    return User::factory()->hasAttached(Role::query()->where('nombre', $rol)->sole(), [], 'roles')->create();
}

function fabricaTrabajoParaEjecucion(): TrabajoComunicacionalFactory
{
    return TrabajoComunicacional::factory()->for(IniciativaComunicacional::factory()->conSolicitud(), 'iniciativa')->aceptado();
}

function asignarParaEjecucion(TrabajoComunicacional $trabajo, User $responsable): void
{
    AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->for($responsable, 'usuario')->principal()->activa()->create();
}

/** @return array{estado_ejecucion: string, version: int} */
function datosEjecucionTrabajo(TrabajoComunicacional $trabajo, Ejecucion $destino): array
{
    return [
        'estado_ejecucion' => $destino->value,
        'version' => (int) $trabajo->iniciativa->historial()->max('id'),
    ];
}

test('el responsable inicia el trabajo con la hora del servidor y queda registrado como autor', function (): void {
    $this->travelTo(Carbon::parse('2027-03-18 09:00:00'));
    $responsable = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->create();
    asignarParaEjecucion($trabajo, $responsable);

    $this->actingAs($responsable)->patch(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), [
        'fecha_inicio_real' => '2027-03-10T07:00',
    ] + datosEjecucionTrabajo($trabajo, Ejecucion::EN_CURSO))->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas($trabajo, [
        'estado_ejecucion' => Ejecucion::EN_CURSO->value,
        'estado_aprobacion' => Aprobacion::ACEPTADA->value,
        'fecha_inicio_real' => '2027-03-18 09:00:00',
        'fecha_finalizacion' => null,
    ]);
    $evento = $trabajo->historial()->sole();
    expect($evento->accion)->toBe('trabajo_iniciado')
        ->and($evento->usuario_id)->toBe($responsable->id)
        ->and($evento->valores_anteriores['estado_ejecucion'])->toBe(Ejecucion::SIN_INICIAR->value)
        ->and($evento->valores_nuevos['fecha_inicio_real'])->toBe('2027-03-18 09:00:00');
});

test('pausa, reanuda y finaliza un trabajo conservando el inicio real', function (): void {
    $this->travelTo(Carbon::parse('2027-03-18 10:00:00'));
    $responsable = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->enCurso()->create([
        'fecha_inicio_real' => '2027-03-18 09:00:00',
        'fecha_entrega_acordada' => '2027-03-18 09:30:00',
    ]);
    EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    asignarParaEjecucion($trabajo, $responsable);
    $url = route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]);

    $this->actingAs($responsable)->patch($url, datosEjecucionTrabajo($trabajo, Ejecucion::EN_PAUSA))
        ->assertSessionHasNoErrors()->assertRedirect();
    expect($trabajo->refresh()->estado_ejecucion)->toBe(Ejecucion::EN_PAUSA);

    $this->travel(15)->minutes();
    $this->patch($url, datosEjecucionTrabajo($trabajo, Ejecucion::EN_CURSO))
        ->assertSessionHasNoErrors()->assertRedirect();
    expect($trabajo->refresh()->estado_ejecucion)->toBe(Ejecucion::EN_CURSO);
    expect($trabajo->estaVencido())->toBeTrue();

    $this->travel(15)->minutes();
    $this->patch($url, datosEjecucionTrabajo($trabajo, Ejecucion::TERMINADO))
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->patchJson($url, datosEjecucionTrabajo($trabajo, Ejecucion::EN_CURSO))->assertForbidden();

    $this->assertDatabaseHas($trabajo, [
        'estado_ejecucion' => Ejecucion::TERMINADO->value,
        'fecha_inicio_real' => '2027-03-18 09:00:00',
        'fecha_finalizacion' => '2027-03-18 10:30:00',
    ]);
    expect($trabajo->refresh()->estaVencido())->toBeFalse();
    expect($trabajo->historial()->orderBy('id')->pluck('accion')->all())
        ->toBe(['trabajo_pausado', 'trabajo_reanudado', 'trabajo_finalizado']);
});

test('rechaza finalizar sin entregables registrados en el trabajo', function (): void {
    $this->freezeSecond();
    $responsable = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->enCurso()->create();
    asignarParaEjecucion($trabajo, $responsable);

    $otroTrabajo = TrabajoComunicacional::factory()->for($trabajo->iniciativa, 'iniciativa')->enCurso()->create();
    EntregableTrabajo::factory()->paraPublicacion()->for($otroTrabajo, 'trabajo')->create();
    EntregableTrabajo::factory()->paraPublicacion()->for($trabajo, 'trabajo')->create()->delete();
    Notification::fake();

    $this->actingAs($responsable)
        ->patch(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), datosEjecucionTrabajo($trabajo, Ejecucion::TERMINADO))
        ->assertRedirect()
        ->assertSessionHasErrors(['estado_ejecucion' => 'Registra al menos un entregable antes de finalizar el trabajo.']);

    $this->assertDatabaseHas($trabajo, [
        'estado_ejecucion' => Ejecucion::EN_CURSO->value,
        'fecha_finalizacion' => null,
    ]);
    $this->assertDatabaseMissing(new HistorialIniciativa, ['trabajo_id' => $trabajo->id]);
    Notification::assertNothingSent();
});

test('rechaza una transición inválida sin cambiar el estado ni escribir historial', function (string $estado, Ejecucion $destino): void {
    $responsable = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->{$estado}()->create();
    asignarParaEjecucion($trabajo, $responsable);
    $anterior = $trabajo->estado_ejecucion;

    $this->actingAs($responsable)->patchJson(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), datosEjecucionTrabajo($trabajo, $destino))
        ->assertUnprocessable()->assertJsonValidationErrors('estado_ejecucion');

    expect($trabajo->refresh()->estado_ejecucion)->toBe($anterior);
    expect($trabajo->historial()->exists())->toBeFalse();
})->with([
    'pausar sin comenzar' => ['sinIniciar', Ejecucion::EN_PAUSA],
    'finalizar sin comenzar' => ['sinIniciar', Ejecucion::TERMINADO],
    'finalizar durante una pausa' => ['enPausa', Ejecucion::TERMINADO],
]);

test('rechaza finalizar un trabajo cuyo inicio real falta o está en el futuro', function (?string $inicio): void {
    $this->travelTo(Carbon::parse('2027-03-18 10:00:00'));
    $responsable = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->enCurso()->create(['fecha_inicio_real' => $inicio]);
    asignarParaEjecucion($trabajo, $responsable);

    $this->actingAs($responsable)->patchJson(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), datosEjecucionTrabajo($trabajo, Ejecucion::TERMINADO))
        ->assertUnprocessable()->assertJsonValidationErrors('estado_ejecucion');

    expect($trabajo->refresh()->estado_ejecucion)->toBe(Ejecucion::EN_CURSO);
    expect($trabajo->fecha_finalizacion)->toBeNull();
})->with(['sin inicio real' => [null], 'inicio real futuro' => ['2027-03-18 11:00:00']]);

test('cancela un trabajo aceptado con motivo y registra el actor y la fecha', function (): void {
    $this->travelTo(Carbon::parse('2027-03-18 10:00:00'));
    $gestor = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->create(['fecha_entrega_acordada' => '2027-03-18 09:00:00']);
    $motivo = 'La actividad fue reprogramada.';

    $this->actingAs($gestor)->patch(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), [
        'motivo' => $motivo,
    ] + datosEjecucionTrabajo($trabajo, Ejecucion::CANCELADO))->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas($trabajo, [
        'estado_ejecucion' => Ejecucion::CANCELADO->value,
        'estado_aprobacion' => Aprobacion::ACEPTADA->value,
        'fecha_cancelacion' => '2027-03-18 10:00:00',
        'cancelado_por' => $gestor->id,
        'motivo_cancelacion' => $motivo,
        'fecha_finalizacion' => null,
    ]);
    expect($trabajo->historial()->sole()->accion)->toBe('trabajo_cancelado');
    expect($trabajo->refresh()->estaVencido())->toBeFalse();
});

test('la ruta de ejecución exige el motivo al cancelar', function (): void {
    $gestor = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->create();

    $this->actingAs($gestor)->patchJson(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), datosEjecucionTrabajo($trabajo, Ejecucion::CANCELADO))
        ->assertUnprocessable()->assertJsonValidationErrors('motivo');

    expect($trabajo->refresh()->estado_ejecucion)->toBe(Ejecucion::SIN_INICIAR);
});

test('la acción de ejecución rechaza un motivo vacío al cancelar desde otro flujo', function (?string $motivo): void {
    $gestor = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->create();

    expect(fn () => app(CambiarEjecucionTrabajo::class)->execute($trabajo, $gestor, Ejecucion::CANCELADO, 0, $motivo))
        ->toThrow(ValidationException::class, 'Indica el motivo de cancelación.');

    expect($trabajo->refresh()->estado_ejecucion)->toBe(Ejecucion::SIN_INICIAR);
})->with(['ausente' => [null], 'solo espacios' => ['   ']]);

test('revocar el permiso de cancelar protege el trabajo desde ambas rutas', function (): void {
    $gestor = cuentaParaEjecucion();
    $permiso = Permission::query()->where('nombre', 'trabajos.cancelar')->sole();
    $gestor->roles()->sole()->permissions()->detach($permiso->id);
    $trabajo = fabricaTrabajoParaEjecucion()->create();
    $motivo = ['motivo' => 'La actividad fue reprogramada.'];

    $this->actingAs($gestor)->patchJson(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), $motivo + datosEjecucionTrabajo($trabajo, Ejecucion::CANCELADO))
        ->assertForbidden();
    $this->patchJson(route('iniciativas.cancelar', $trabajo->iniciativa), $motivo)->assertForbidden();

    expect($trabajo->refresh()->estado_ejecucion)->toBe(Ejecucion::SIN_INICIAR);
    expect($trabajo->iniciativa->historial()->exists())->toBeFalse();
});

test('la cancelación colectiva rechaza una cuenta desactivada después de cargar su sesión', function (): void {
    $gestor = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->create();
    $this->actingAs($gestor);
    User::query()->whereKey($gestor->id)->update(['is_active' => false]);

    expect(fn () => app(CancelarIniciativa::class)->execute($trabajo->iniciativa, $gestor, 'La actividad se reprogramó.'))
        ->toThrow(AuthorizationException::class);

    expect($trabajo->refresh()->estado_ejecucion)->toBe(Ejecucion::SIN_INICIAR);
    expect($trabajo->iniciativa->historial()->exists())->toBeFalse();
});

test('deniega ejecutar y comentar cuando el usuario carece de acceso operativo', function (string $rol, string $vigencia): void {
    $usuario = cuentaParaEjecucion($rol);
    $trabajo = fabricaTrabajoParaEjecucion()->create();
    AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->for($usuario, 'usuario')->{$vigencia}()->create();

    $this->actingAs($usuario)->patchJson(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), datosEjecucionTrabajo($trabajo, Ejecucion::EN_CURSO))
        ->assertForbidden();
    $this->postJson(route('trabajos.observaciones.store', ['trabajo' => $trabajo->codigo]), ['comentario' => 'Observación sin acceso.'])
        ->assertForbidden();

    expect($trabajo->historial()->exists())->toBeFalse();
    expect($trabajo->comentarios()->exists())->toBeFalse();
})->with([
    'responsable desasignado' => [Role::COMUNICACIONES, 'desasignada'],
    'administrador asignado' => [Role::ADMINISTRADOR, 'activa'],
]);

test('una versión antigua no puede pausar el trabajo después de iniciarlo', function (): void {
    $responsable = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->create();
    asignarParaEjecucion($trabajo, $responsable);
    $url = route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]);
    $pausaAnterior = datosEjecucionTrabajo($trabajo, Ejecucion::EN_PAUSA);

    $this->actingAs($responsable)->patch($url, datosEjecucionTrabajo($trabajo, Ejecucion::EN_CURSO))
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->patchJson($url, $pausaAnterior)->assertUnprocessable()->assertJsonValidationErrors('version');

    expect($trabajo->refresh()->estado_ejecucion)->toBe(Ejecucion::EN_CURSO);
    expect($trabajo->historial()->sole()->accion)->toBe('trabajo_iniciado');
});

test('revierte el estado y la fecha de inicio si falla el registro de historial', function (): void {
    $responsable = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->create();
    asignarParaEjecucion($trabajo, $responsable);
    $intentoHistorial = false;
    HistorialIniciativa::creating(function () use (&$intentoHistorial): never {
        $intentoHistorial = true;

        throw new RuntimeException('Fallo de historial simulado');
    });

    $this->actingAs($responsable)->patchJson(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), datosEjecucionTrabajo($trabajo, Ejecucion::EN_CURSO))
        ->assertServerError();

    expect($intentoHistorial)->toBeTrue();
    expect($trabajo->refresh()->estado_ejecucion)->toBe(Ejecucion::SIN_INICIAR);
    expect($trabajo->fecha_inicio_real)->toBeNull();
    expect($trabajo->historial()->exists())->toBeFalse();
});

test('registra una observación interna con su autor y la oculta al solicitante', function (): void {
    $this->withoutVite();
    $responsable = cuentaParaEjecucion();
    $solicitante = cuentaParaEjecucion(Role::SOLICITANTE);
    $iniciativa = IniciativaComunicacional::factory()->for($solicitante, 'creador')
        ->conSolicitud(Solicitud::factory()->for($solicitante, 'solicitante'))->create();
    $trabajo = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->enCurso()->create();
    asignarParaEjecucion($trabajo, $responsable);
    $comentario = 'Falta confirmar el material antes de finalizar.';

    $this->actingAs($responsable)->post(route('trabajos.observaciones.store', ['trabajo' => $trabajo->codigo]), [
        'comentario' => $comentario,
        'es_interno' => false,
    ])->assertSessionHasNoErrors()->assertRedirect();

    $observacion = $trabajo->comentarios()->sole();
    $this->assertDatabaseHas($observacion, [
        'trabajo_id' => $trabajo->id,
        'iniciativa_id' => $iniciativa->id,
        'usuario_id' => $responsable->id,
        'comentario' => $comentario,
        'es_interno' => true,
    ]);
    expect($iniciativa->historial()->exists())->toBeFalse();

    $this->actingAs($solicitante)->get(route('solicitudes.show', ['codigo' => $iniciativa->codigo]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('iniciativa.trabajos.0.estado_ejecucion', Ejecucion::EN_CURSO->value)
        ->has('iniciativa.comentarios', 0));
});

test('rechaza una observación vacía sin crear un comentario', function (): void {
    $responsable = cuentaParaEjecucion();
    $trabajo = fabricaTrabajoParaEjecucion()->enCurso()->create();
    asignarParaEjecucion($trabajo, $responsable);

    $this->actingAs($responsable)->postJson(route('trabajos.observaciones.store', ['trabajo' => $trabajo->codigo]), [
        'comentario' => '   ',
    ])->assertUnprocessable()->assertJsonValidationErrors('comentario');

    expect($trabajo->comentarios()->exists())->toBeFalse();
});

test('avisa del trabajo finalizado al solicitante y al responsable con enlaces autorizados', function (): void {
    $solicitante = cuentaParaEjecucion(Role::SOLICITANTE);
    $responsable = cuentaParaEjecucion();
    $iniciativa = IniciativaComunicacional::factory()
        ->conSolicitud(Solicitud::factory()->for($solicitante, 'solicitante'))->create();
    $fabrica = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa');
    $trabajo = $fabrica->enCurso()->create();
    $fabrica->aceptado()->create();
    EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    asignarParaEjecucion($trabajo, $responsable);

    Notification::fake();

    $this->actingAs($responsable)
        ->patch(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), datosEjecucionTrabajo($trabajo, Ejecucion::TERMINADO))
        ->assertSessionHasNoErrors()->assertRedirect();

    Notification::assertSentTo(
        $solicitante,
        TrabajoFinalizado::class,
        fn (TrabajoFinalizado $aviso): bool => $aviso->toMail($solicitante)->actionUrl === route(
            'solicitudes.show',
            ['codigo' => $iniciativa->codigo],
        ),
    );
    Notification::assertSentTo(
        $responsable,
        TrabajoFinalizado::class,
        fn (TrabajoFinalizado $aviso): bool => $aviso->toMail($responsable)->actionUrl === route(
            'trabajos.show',
            ['trabajo' => $trabajo->codigo],
        ),
    );
    Notification::assertCount(2);
});

test('la cancelación colectiva de una planificación avisa al equipo y no al creador', function (): void {
    $gestor = cuentaParaEjecucion();
    $creador = cuentaParaEjecucion();
    $responsable = cuentaParaEjecucion();
    $iniciativa = IniciativaComunicacional::factory()->conPlanificacion()->for($creador, 'creador')->create();
    $trabajo = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->aceptado()->create();
    asignarParaEjecucion($trabajo, $responsable);

    Notification::fake();

    $this->actingAs($gestor)->patch(route('iniciativas.cancelar', $iniciativa), [
        'motivo' => 'Se suspendió la actividad.',
    ])->assertSessionHasNoErrors()->assertRedirect();

    Notification::assertSentTo(
        $responsable,
        TrabajoCancelado::class,
        fn (TrabajoCancelado $aviso): bool => in_array(
            'Motivo: Se suspendió la actividad.',
            $aviso->toMail($responsable)->introLines,
            true,
        ),
    );
    Notification::assertCount(1);
});

test('recupera el contenido y el enlace del solicitante en un aviso guardado antes del cambio', function (): void {
    $solicitante = cuentaParaEjecucion(Role::SOLICITANTE);
    $iniciativa = IniciativaComunicacional::factory()
        ->conSolicitud(Solicitud::factory()->for($solicitante, 'solicitante'))->create([
            'nombre_actividad' => 'Feria comunitaria',
        ]);
    $trabajo = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->terminado()->create([
        'titulo' => 'Video de la feria',
    ]);
    $aviso = new TrabajoFinalizado($trabajo, $iniciativa, paraSolicitante: true);
    $datosAnteriores = $aviso->__serialize();
    unset($datosAnteriores["\0*\0actividad"], $datosAnteriores["\0*\0titulo"], $datosAnteriores["\0*\0paraSolicitante"]);

    $restaurado = (new ReflectionClass(TrabajoFinalizado::class))->newInstanceWithoutConstructor();
    $restaurado->__unserialize($datosAnteriores);

    expect($restaurado->shouldSend($solicitante, 'mail'))->toBeTrue();

    $correo = $restaurado->toMail($solicitante);
    expect($correo->introLines)->toContain('Actividad: Feria comunitaria', 'Trabajo: Video de la feria');
    expect($correo->actionText)->toBe('Consultar solicitud');
    expect($correo->actionUrl)->toBe(route('solicitudes.show', ['codigo' => $iniciativa->codigo]));
});
