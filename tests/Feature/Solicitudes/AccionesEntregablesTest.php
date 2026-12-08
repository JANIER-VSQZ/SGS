<?php

use App\Actions\Solicitudes\Entregables\ActualizarEntregable;
use App\Actions\Solicitudes\Entregables\EliminarEntregable;
use App\Actions\Solicitudes\Entregables\Publicaciones\ActualizarPublicacion;
use App\Actions\Solicitudes\Entregables\Publicaciones\CancelarPublicacion;
use App\Actions\Solicitudes\Entregables\Publicaciones\ConfirmarPublicacion;
use App\Actions\Solicitudes\Entregables\Publicaciones\RegistrarPublicacion;
use App\Actions\Solicitudes\Entregables\RegistrarEntrega;
use App\Actions\Solicitudes\Entregables\RegistrarEntregable;
use App\Actions\Solicitudes\Entregables\RegistrarImpresion;
use App\Actions\Solicitudes\Trabajos\CambiarEjecucionTrabajo;
use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Enums\Solicitudes\EstadoPublicacion;
use App\Enums\Solicitudes\TipoAlmacenamiento;
use App\Models\Role;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\HistorialService;
use Database\Factories\Solicitudes\Iniciativas\SolicitudFactory;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed([AccessControlSeeder::class, SolicitudesSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));
});

function actorAccionesEntregables(string $rol = Role::COMUNICACIONES): User
{
    $perfil = Role::query()->where('nombre', $rol)->sole();

    return User::factory()->hasAttached($perfil, [], 'roles')->create();
}

function trabajoAccionesEntregables(User $actor, ?User $solicitante = null): TrabajoComunicacional
{
    $solicitud = $solicitante === null ? null : SolicitudFactory::new()->for($solicitante, 'solicitante');
    $trabajo = TrabajoComunicacional::factory()
        ->for(IniciativaComunicacional::factory()->conSolicitud($solicitud), 'iniciativa')
        ->deVideo()->enCurso()->create(['fecha_inicio_real' => '2026-12-08 09:00:00']);

    AsignacionTrabajo::factory()->for($trabajo, 'trabajo')
        ->for($actor, 'usuario')->principal()->activa()->create();

    return $trabajo;
}

function versionAccionesEntregables(TrabajoComunicacional $trabajo): int
{
    return (int) $trabajo->iniciativa->historial()->max('id');
}

/**
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function datosAltaAccionesEntregables(array $cambios = []): array
{
    $uso = UsoArchivo::query()->where('codigo', 'video_final')->sole();

    return [
        'nombre' => 'Video final',
        'se_publica' => true,
        'se_imprime' => false,
        'se_entrega' => false,
        'envio' => (string) Str::uuid(),
        'archivos' => [[
            'uso_archivo_id' => $uso->id,
            'url_externa' => 'https://archivos.example.test/video',
            'es_interno' => false,
        ]],
        ...$cambios,
    ];
}

test('reintentar el alta conserva el entregable, sus dos adjuntos y un solo evento', function (): void {
    Storage::fake('local');
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $datos = datosAltaAccionesEntregables(['se_publica' => '1', 'se_imprime' => '0']);
    $datos['archivos'][] = [
        'uso_archivo_id' => $datos['archivos'][0]['uso_archivo_id'],
        'archivo' => UploadedFile::fake()->create('video.mp4', 20, 'video/mp4'),
    ];
    $version = versionAccionesEntregables($trabajo);
    $registrar = app(RegistrarEntregable::class);

    $primero = $registrar->execute($trabajo, $actor, $datos, $version);
    $reintento = $registrar->execute($trabajo, $actor, $datos, $version);

    expect($reintento->is($primero))->toBeTrue();
    $this->assertDatabaseCount('entregables_trabajo', 1);
    $this->assertDatabaseHas($primero, ['creado_por' => $actor->id, 'se_publica' => true, 'se_imprime' => false]);
    $this->assertDatabaseCount('archivos', 2);
    $adjuntos = $primero->asociacionesArchivos()->with('archivo')->orderBy('id')->get();
    [$enlace, $carga] = $adjuntos->all();
    expect($enlace->es_interno)->toBeFalse()
        ->and($enlace->archivo->tipo_almacenamiento)->toBe(TipoAlmacenamiento::ENLACE_EXTERNO)
        ->and($enlace->archivo->ruta_archivo)->toBeNull()
        ->and($enlace->archivo->url_externa)->toBe('https://archivos.example.test/video');
    expect($carga->es_interno)->toBeTrue()
        ->and($carga->archivo->tipo_almacenamiento)->toBe(TipoAlmacenamiento::ADMINISTRADO)
        ->and($carga->archivo->subido_por)->toBe($actor->id);
    expect(Storage::disk('local')->allFiles())->toBe([$carga->archivo->ruta_archivo]);
    $evento = $trabajo->historial()->sole();
    expect($evento->accion)->toBe('entregable_registrado')
        ->and($evento->entregable_id)->toBe($primero->id)
        ->and($evento->valores_nuevos['adjuntos_agregados'])->toBe([$enlace->id, $carga->id]);
});

test('revierte el entregable y limpia la carga si falla el historial', function (): void {
    Storage::fake('local');
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $datos = datosAltaAccionesEntregables();
    $datos['archivos'][0]['archivo'] = UploadedFile::fake()->create('video.mp4', 20, 'video/mp4');
    unset($datos['archivos'][0]['url_externa']);
    $this->mock(HistorialService::class)->shouldReceive('registrarTrabajo')->once()
        ->andReturnUsing(function (): never {
            Storage::disk('local')->assertCount('iniciativas', 1);

            throw new RuntimeException('Falló el historial de prueba.');
        });

    expect(fn () => app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, 0))
        ->toThrow(RuntimeException::class, 'Falló el historial de prueba.');

    $this->assertDatabaseCount('entregables_trabajo', 0);
    $this->assertDatabaseCount('entregable_archivo', 0);
    $this->assertDatabaseCount('archivos', 0);
    $this->assertDatabaseCount('historial_iniciativas', 0);
    Storage::disk('local')->assertDirectoryEmpty('iniciativas');
});

test('la edición conserva los adjuntos sin cambios y reemplaza solamente la asociación elegida', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $datos = datosAltaAccionesEntregables();
    $datos['archivos'][] = [...$datos['archivos'][0], 'url_externa' => 'https://archivos.example.test/retirar'];
    $entregable = app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, 0);
    [$conservado, $retirado] = $entregable->asociacionesArchivos()->with('archivo')->orderBy('id')->get()->all();
    $edicion = [
        'nombre' => 'Video actualizado',
        'se_publica' => true,
        'se_imprime' => false,
        'se_entrega' => false,
        'archivos_eliminados' => [(string) $retirado->id],
        'archivos' => [[...$datos['archivos'][0], 'url_externa' => 'https://archivos.example.test/nuevo']],
    ];

    app(ActualizarEntregable::class)->execute($trabajo, $entregable, $actor, $edicion, versionAccionesEntregables($trabajo));

    $this->assertDatabaseHas($entregable, ['nombre' => 'Video actualizado']);
    $this->assertModelExists($conservado);
    $this->assertModelMissing($retirado);
    $this->assertModelMissing($retirado->archivo);
    $nuevo = $entregable->asociacionesArchivos()->whereKeyNot($conservado->id)->sole();
    expect($nuevo->archivo->url_externa)->toBe('https://archivos.example.test/nuevo')
        ->and($nuevo->version_anterior_id)->toBeNull();
    $evento = $entregable->historial()->where('accion', 'entregable_actualizado')->sole();
    expect($evento->valores_anteriores['nombre'])->toBe('Video final')
        ->and($evento->valores_nuevos['adjuntos_agregados'])->toBe([$nuevo->id])
        ->and($evento->valores_nuevos['adjuntos_retirados'])->toBe([$retirado->id]);
});

test('un reemplazo fallido restaura la asociación anterior y retira solo la carga nueva', function (): void {
    Storage::fake('local');
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $datos = datosAltaAccionesEntregables();
    $datos['archivos'][0]['archivo'] = UploadedFile::fake()->create('original.mp4', 20, 'video/mp4');
    unset($datos['archivos'][0]['url_externa']);
    $entregable = app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, 0);
    $adjunto = $entregable->asociacionesArchivos()->with('archivo')->sole();
    $version = versionAccionesEntregables($trabajo);

    $datos['nombre'] = 'Video de reemplazo';
    $datos['archivos_eliminados'] = [$adjunto->id];
    $datos['archivos'][0]['archivo'] = UploadedFile::fake()->create('reemplazo.mp4', 24, 'video/mp4');
    unset($datos['envio']);
    $this->mock(HistorialService::class)->shouldReceive('registrarTrabajo')->once()
        ->andReturnUsing(function (): never {
            Storage::disk('local')->assertCount('iniciativas', 2);

            throw new RuntimeException('Falló el historial del reemplazo.');
        });

    expect(fn () => app(ActualizarEntregable::class)->execute($trabajo, $entregable, $actor, $datos, $version))
        ->toThrow(RuntimeException::class, 'Falló el historial del reemplazo.');

    $this->assertDatabaseHas($entregable, ['nombre' => 'Video final']);
    $this->assertModelExists($adjunto);
    $this->assertModelExists($adjunto->archivo);
    $this->assertDatabaseCount('entregable_archivo', 1);
    $this->assertDatabaseCount('archivos', 1);
    expect(Storage::disk('local')->allFiles())->toBe([$adjunto->archivo->ruta_archivo]);
    expect(versionAccionesEntregables($trabajo))->toBe($version);
});

test('la baja conserva un archivo compartido y retira el físico tras borrar su última asociación', function (): void {
    Storage::fake('local');
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $datos = datosAltaAccionesEntregables();
    $datos['archivos'][0]['archivo'] = UploadedFile::fake()->create('video.mp4', 20, 'video/mp4');
    unset($datos['archivos'][0]['url_externa']);
    $primero = app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, 0);
    $adjunto = $primero->asociacionesArchivos()->sole();
    $archivo = $adjunto->archivo;
    $segundo = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $compartido = EntregableArchivo::factory()->for($segundo, 'entregable')->for($archivo, 'archivo')->create();
    $eliminar = app(EliminarEntregable::class);

    $eliminar->execute($trabajo, $primero, $actor, versionAccionesEntregables($trabajo));

    $this->assertSoftDeleted($primero);
    $this->assertModelMissing($adjunto);
    $this->assertModelExists($compartido);
    $this->assertModelExists($archivo);
    Storage::disk('local')->assertExists($archivo->ruta_archivo);

    DB::transaction(function () use ($eliminar, $trabajo, $segundo, $actor, $archivo): void {
        $eliminar->execute($trabajo, $segundo, $actor, versionAccionesEntregables($trabajo));
        $this->assertModelMissing($archivo);
        Storage::disk('local')->assertExists($archivo->ruta_archivo);
    });

    $this->assertSoftDeleted($segundo);
    $this->assertModelMissing($compartido);
    Storage::disk('local')->assertMissing($archivo->ruta_archivo);
    expect($segundo->historial()->sole()->valores_nuevos['adjuntos_retirados'])->toBe([$compartido->id]);
});

test('la versión obsoleta impide escribir un entregable o sus archivos', function (): void {
    Storage::fake('local');
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $version = versionAccionesEntregables($trabajo);
    app(HistorialService::class)->registrarTrabajo($trabajo, $actor, 'trabajo_actualizado', 'Cambio posterior.');
    $datos = datosAltaAccionesEntregables();
    $datos['archivos'][0]['archivo'] = UploadedFile::fake()->create('video.mp4', 20, 'video/mp4');
    unset($datos['archivos'][0]['url_externa']);

    expect(fn () => app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, $version))
        ->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey('version'));

    $this->assertDatabaseCount('entregables_trabajo', 0);
    $this->assertDatabaseCount('archivos', 0);
    $this->assertDatabaseCount('historial_iniciativas', 1);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('cerrar la asignación impide registrar aunque la versión siga vigente', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $asignacion = $trabajo->asignaciones()->sole();
    $asignacion->fecha_desasignacion = now();
    $asignacion->save();
    $datos = datosAltaAccionesEntregables();

    expect(fn () => app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, versionAccionesEntregables($trabajo)))
        ->toThrow(AuthorizationException::class);

    $this->assertDatabaseCount('entregables_trabajo', 0);
    $this->assertDatabaseCount('historial_iniciativas', 0);
});

test('el alta rechaza un uso de adjunto configurado para otro servicio', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $datos = datosAltaAccionesEntregables();
    $datos['archivos'][0]['uso_archivo_id'] = UsoArchivo::query()->where('codigo', 'fotografias_editadas')->sole()->id;

    expect(fn () => app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, 0))
        ->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey('archivos.0.uso_archivo_id'));

    $this->assertDatabaseCount('entregables_trabajo', 0);
    $this->assertDatabaseCount('archivos', 0);
});

test('el alta exige al menos un destino y al menos un adjunto', function (array $cambios, string $campo): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $datos = datosAltaAccionesEntregables($cambios);

    expect(fn () => app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, 0))
        ->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey($campo));

    $this->assertDatabaseCount('entregables_trabajo', 0);
    $this->assertDatabaseCount('historial_iniciativas', 0);
})->with([
    'sin destino seleccionado' => [['se_publica' => false], 'destinos'],
    'sin adjuntos' => [['archivos' => []], 'archivos'],
]);

test('la baja de un entregable bajo otro trabajo se rechaza aunque el responsable coincida', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $otro = trabajoAccionesEntregables($actor);
    $entregable = EntregableTrabajo::factory()->for($otro, 'trabajo')->paraPublicacion()->create();

    expect(fn () => app(EliminarEntregable::class)->execute($trabajo, $entregable, $actor, 0))
        ->toThrow(ModelNotFoundException::class);

    expect($entregable->refresh()->trashed())->toBeFalse();
    $this->assertDatabaseCount('historial_iniciativas', 0);
});

test('la corrección de impresión exige motivo y conserva el total y actor anteriores', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $corrector = actorAccionesEntregables();
    AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->for($corrector, 'usuario')->colaborador()->activa()->create();
    $entregable = app(RegistrarEntregable::class)->execute(
        $trabajo, $actor, datosAltaAccionesEntregables(['se_imprime' => true]), 0,
    );
    $imprimir = app(RegistrarImpresion::class);
    $imprimir->execute($trabajo, $entregable, $actor, 30, now()->subHour(), versionAccionesEntregables($trabajo));
    $version = versionAccionesEntregables($trabajo);

    expect(fn () => $imprimir->execute($trabajo, $entregable, $corrector, 24, now(), $version, '   '))
        ->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey('motivo'));
    expect(versionAccionesEntregables($trabajo))->toBe($version);
    $this->assertDatabaseHas($entregable, ['cantidad_impresiones' => 30, 'impreso_por' => $actor->id]);

    $imprimir->execute($trabajo, $entregable, $corrector, 24, now(), $version, 'Se verificó el conteo.');

    $this->assertDatabaseHas($entregable, [
        'cantidad_impresiones' => 24,
        'fecha_impresion' => '2026-12-08 10:00:00',
        'impreso_por' => $corrector->id,
    ]);
    $evento = $entregable->historial()->where('accion', 'impresion_corregida')->sole();
    expect($evento->usuario_id)->toBe($corrector->id)
        ->and($evento->valores_anteriores)->toMatchArray([
            'cantidad_impresiones' => 30, 'fecha_impresion' => '2026-12-08 09:00:00', 'impreso_por' => $actor->id,
        ])
        ->and($evento->valores_nuevos['motivo'])->toBe('Se verificó el conteo.');
});

test('una impresión registrada protege el destino, los archivos y la baja', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $datos = datosAltaAccionesEntregables(['se_imprime' => true]);
    $entregable = app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, 0);
    app(RegistrarImpresion::class)->execute($trabajo, $entregable, $actor, 30, now(), versionAccionesEntregables($trabajo));
    $version = versionAccionesEntregables($trabajo);
    $cambios = ['nombre' => 'Video final', 'se_publica' => true, 'se_imprime' => true, 'se_entrega' => false];
    $actualizar = app(ActualizarEntregable::class);

    expect(fn () => $actualizar->execute($trabajo, $entregable, $actor, [...$cambios, 'se_imprime' => false], $version))
        ->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey('se_imprime'));
    expect(fn () => $actualizar->execute($trabajo, $entregable, $actor, [...$cambios, 'archivos' => $datos['archivos']], $version))
        ->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey('archivos'));
    expect(fn () => app(EliminarEntregable::class)->execute($trabajo, $entregable, $actor, $version))
        ->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey('entregable'));

    $this->assertDatabaseHas($entregable, ['se_imprime' => true, 'deleted_at' => null]);
    $this->assertDatabaseCount('entregable_archivo', 1);
    expect(versionAccionesEntregables($trabajo))->toBe($version);
});

test('la entrega de una solicitud verifica sus adjuntos vigentes', function (bool $interno, int $minimo, string $mensaje): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $datos = datosAltaAccionesEntregables(['se_entrega' => true]);
    $datos['archivos'][0]['es_interno'] = $interno;
    TipoServicioUsoArchivo::query()->where('tipo_servicio_id', $trabajo->tipo_servicio_id)
        ->where('uso_archivo_id', $datos['archivos'][0]['uso_archivo_id'])->update(['cantidad_minima' => $minimo]);
    $entregable = app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, 0);
    $version = versionAccionesEntregables($trabajo);

    expect(fn () => app(RegistrarEntrega::class)->execute($trabajo, $entregable, $actor, now(), $version))
        ->toThrow(function (ValidationException $error) use ($mensaje): void {
            expect($error->errors()['archivos'][0])->toContain($mensaje);
        });

    $this->assertDatabaseHas($entregable, ['fecha_entrega' => null, 'entregado_por' => null]);
    expect(versionAccionesEntregables($trabajo))->toBe($version);
})->with([
    'la asociación es interna' => [true, 1, 'compartible'],
    'falta el mínimo del servicio' => [false, 2, 'al menos 2'],
]);

test('registrar la entrega habilita solo los adjuntos compartibles para el dueño de la solicitud', function (): void {
    $actor = actorAccionesEntregables();
    $solicitante = actorAccionesEntregables(Role::SOLICITANTE);
    $otroSolicitante = actorAccionesEntregables(Role::SOLICITANTE);
    $trabajo = trabajoAccionesEntregables($actor, $solicitante);
    $datos = datosAltaAccionesEntregables(['se_entrega' => true]);
    $datos['archivos'][] = [...$datos['archivos'][0], 'es_interno' => true];
    $entregable = app(RegistrarEntregable::class)->execute($trabajo, $actor, $datos, 0);
    $compartible = $entregable->asociacionesArchivos()->noInternos()->sole();
    $interno = $entregable->asociacionesArchivos()->internos()->sole();
    $gate = Gate::forUser($solicitante);
    expect($gate->denies('verParaSolicitante', $entregable))->toBeTrue();

    app(RegistrarEntrega::class)->execute($trabajo, $entregable, $actor, now(), versionAccionesEntregables($trabajo));
    $entregable->refresh();

    expect($gate->allows('verParaSolicitante', $entregable))->toBeTrue();
    expect($gate->allows('descargarParaSolicitante', [$entregable, $compartible]))->toBeTrue();
    expect($gate->denies('descargarParaSolicitante', [$entregable, $interno]))->toBeTrue();
    expect(Gate::forUser($otroSolicitante)->denies('descargarParaSolicitante', [$entregable, $compartible]))->toBeTrue();
    $evento = $entregable->historial()->where('accion', 'entrega_registrada')->sole();
    expect($evento->valores_nuevos)->toMatchArray(['entregado_por' => $actor->id, 'fecha_entrega' => '2026-12-08 10:00:00']);
});

/** @return array{plataforma_id: int, texto_publicacion: string, fecha_programada: ?string, envio: string} */
function datosAccionesPublicaciones(?string $fecha = null): array
{
    return [
        'plataforma_id' => Plataforma::query()->where('nombre', 'Sitio web institucional')->sole()->id,
        'texto_publicacion' => 'Video de la actividad',
        'fecha_programada' => $fecha,
        'envio' => (string) Str::uuid(),
    ];
}

test('el alta de publicación es idempotente y permite programar y desprogramar un pendiente', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $datos = datosAccionesPublicaciones();
    $registrar = app(RegistrarPublicacion::class);

    $publicacion = $registrar->execute($trabajo, $entregable, $actor, $datos, 0);
    $reintento = $registrar->execute($trabajo, $entregable, $actor, $datos, 0);

    expect($reintento->is($publicacion))->toBeTrue();
    $this->assertDatabaseCount('publicaciones', 1);
    $this->assertDatabaseCount('historial_iniciativas', 1);
    $this->assertDatabaseHas($publicacion, ['estado' => 'pendiente', 'fecha_programada' => null, 'responsable_id' => $actor->id]);

    unset($datos['envio']);
    $actualizar = app(ActualizarPublicacion::class);
    $actualizar->execute(
        $trabajo, $entregable, $publicacion->id, $actor,
        [...$datos, 'fecha_programada' => '2026-12-09T11:30'], versionAccionesEntregables($trabajo),
    );

    $this->assertDatabaseHas($publicacion, ['estado' => 'programada', 'fecha_programada' => '2026-12-09 11:30:00']);

    $actualizar->execute($trabajo, $entregable, $publicacion->id, $actor, $datos, versionAccionesEntregables($trabajo));

    $this->assertDatabaseHas($publicacion, ['estado' => 'pendiente', 'fecha_programada' => null]);
    $evento = $entregable->historial()->latest('id')->firstOrFail();
    expect($evento->valores_anteriores['estado'])->toBe('programada')
        ->and($evento->valores_nuevos['estado'])->toBe('pendiente');
});

test('se puede finalizar el trabajo con una publicación programada y confirmarla después una sola vez', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $publicacion = app(RegistrarPublicacion::class)->execute($trabajo, $entregable, $actor, datosAccionesPublicaciones('2026-12-09T11:30'), 0);

    app(CambiarEjecucionTrabajo::class)->execute($trabajo, $actor, Ejecucion::TERMINADO, versionAccionesEntregables($trabajo));
    $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));
    expect($trabajo->refresh()->estado_ejecucion)->toBe(Ejecucion::TERMINADO);
    expect($publicacion->refresh()->estado)->toBe(EstadoPublicacion::PROGRAMADA);

    $confirmar = app(ConfirmarPublicacion::class);
    $url = 'https://publicaciones.example.test/video';
    $confirmar->execute($trabajo, $entregable, $publicacion->id, $actor, now(), $url, versionAccionesEntregables($trabajo));

    $this->assertDatabaseHas($publicacion, [
        'estado' => 'publicada', 'publicado_por' => $actor->id, 'url_publicacion' => $url,
        'fecha_programada' => '2026-12-09 11:30:00', 'fecha_publicacion' => '2026-12-09 12:00:00',
    ]);
    $version = versionAccionesEntregables($trabajo);
    expect(fn () => $confirmar->execute($trabajo, $entregable, $publicacion->id, $actor, now(), $url, $version))
        ->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey('publicacion'));
    $evento = $entregable->historial()->where('accion', 'publicacion_confirmada')->sole();
    expect($evento->valores_nuevos)->toMatchArray(['publicacion_id' => $publicacion->id, 'estado' => 'publicada']);
    expect($evento->valores_nuevos)->not->toHaveKey('url_publicacion');
    expect(versionAccionesEntregables($trabajo))->toBe($version);
});

test('cancelar una publicación conserva el plan y permite dar de baja el entregable', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $publicacion = app(RegistrarPublicacion::class)->execute($trabajo, $entregable, $actor, datosAccionesPublicaciones('2026-12-09T11:30'), 0);
    $version = versionAccionesEntregables($trabajo);
    $eliminar = app(EliminarEntregable::class);

    expect(fn () => $eliminar->execute($trabajo, $entregable, $actor, $version))
        ->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey('entregable'));

    app(CancelarPublicacion::class)->execute($trabajo, $entregable, $publicacion->id, $actor, 'El plan fue retirado.', $version);
    $this->assertDatabaseHas($publicacion, [
        'estado' => 'cancelada', 'fecha_programada' => '2026-12-09 11:30:00', 'fecha_publicacion' => null,
    ]);
    $evento = $entregable->historial()->where('accion', 'publicacion_cancelada')->sole();
    expect($evento->valores_nuevos['motivo'])->toBe('El plan fue retirado.');
    $version = versionAccionesEntregables($trabajo);
    expect(fn () => app(ConfirmarPublicacion::class)->execute(
        $trabajo, $entregable, $publicacion->id, $actor, now(), 'https://publicaciones.example.test/video', $version,
    ))->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey('publicacion'));

    $eliminar->execute($trabajo, $entregable, $actor, $version);

    $this->assertSoftDeleted($entregable);
    $this->assertModelExists($publicacion);
});

test('no se puede operar una publicación que pertenece a otro entregable', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    [$entregable, $otro] = EntregableTrabajo::factory()->count(2)->for($trabajo, 'trabajo')->paraPublicacion()->create()->all();
    $publicacion = Publicacion::factory()->for($otro, 'entregable')->pendiente()->create();

    expect(fn () => app(CancelarPublicacion::class)->execute($trabajo, $entregable, $publicacion->id, $actor, 'Cancelar', 0))
        ->toThrow(ModelNotFoundException::class);

    expect($publicacion->refresh()->estado)->toBe(EstadoPublicacion::PENDIENTE);
    $this->assertDatabaseCount('historial_iniciativas', 0);
});

test('el alta de publicación rechaza una plataforma que se desactivó', function (): void {
    $actor = actorAccionesEntregables();
    $trabajo = trabajoAccionesEntregables($actor);
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $datos = datosAccionesPublicaciones();
    Plataforma::query()->whereKey($datos['plataforma_id'])->update(['activo' => false]);

    expect(fn () => app(RegistrarPublicacion::class)->execute($trabajo, $entregable, $actor, $datos, 0))
        ->toThrow(fn (ValidationException $error) => expect($error->errors())->toHaveKey('plataforma_id'));

    $this->assertDatabaseCount('publicaciones', 0);
    $this->assertDatabaseCount('historial_iniciativas', 0);
});
