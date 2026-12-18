<?php

declare(strict_types=1);

use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Notifications\Solicitudes\SolicitudCorregida;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\ModuloSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class, SolicitudesSeeder::class]);
    Storage::fake('local');
});

function cuentaParaRevision(string $rol = Role::SOLICITANTE): User
{
    return User::factory()->hasAttached(Role::query()->where('nombre', $rol)->sole(), [], 'roles')->create();
}

function archivoParaRevision(string $nombre): UploadedFile
{
    return UploadedFile::fake()->create($nombre, 10, 'application/pdf');
}

/** @return array{IniciativaComunicacional, array<string, mixed>} */
function registrarSolicitudParaRevision(User $solicitante, bool $conArchivos = false): array
{
    $video = [
        'titulo' => 'Video de la actividad',
        'tipo_servicio_id' => TipoServicio::query()->where('codigo', 'video')->sole()->id,
        'prioridad_id' => Prioridad::query()->where('codigo', 'normal')->sole()->id,
        'fecha_entrega_solicitada' => '2027-03-20T14:00',
        'video' => ['tipo_produccion' => 'produccion', 'duracion_estimada_segundos' => 60],
    ];
    $datos = [
        'envio' => (string) Str::uuid(),
        'nombre_actividad' => 'Feria comunitaria',
        'objetivo_comunicacional' => 'Convocar a la comunidad',
        'fecha_inicio' => '2027-03-18T08:00',
        'fecha_finalizacion' => '2027-03-20T18:00',
        'trabajos' => [$video, ['titulo' => 'Segundo video'] + $video],
    ];
    if ($conArchivos) {
        $datos['archivos'] = [
            ['uso_archivo_id' => usoArchivoRevision(), 'archivo' => archivoParaRevision('anterior.pdf')],
            ['uso_archivo_id' => usoArchivoRevision(), 'archivo' => archivoParaRevision('retirar.pdf')],
        ];
    }

    test()->actingAs($solicitante)->post(route('solicitudes.store'), $datos)->assertSessionHasNoErrors();
    $iniciativa = $solicitante->solicitudesComunicacionales()->latest('id')->firstOrFail()->iniciativa;
    $datos = Arr::except($datos, ['envio', 'archivos']);
    foreach ($iniciativa->trabajos()->orderBy('id')->get() as $indice => $trabajo) {
        $datos['trabajos'][$indice]['id'] = $trabajo->id;
    }

    return [$iniciativa, $datos];
}

function usoArchivoRevision(): int
{
    return UsoArchivo::query()->where('codigo', 'contexto')->sole()->id;
}

function versionParaRevision(IniciativaComunicacional $iniciativa): int
{
    return (int) $iniciativa->historial()->max('id');
}

function urlResolverRevision(IniciativaComunicacional $iniciativa): string
{
    return route('solicitudes.aprobaciones.resolver', ['iniciativa' => $iniciativa->codigo]);
}

function urlReenviarRevision(IniciativaComunicacional $iniciativa): string
{
    return route('solicitudes.reenviar', ['iniciativa' => $iniciativa->codigo]);
}

function pedirCambiosEnRevision(IniciativaComunicacional $iniciativa, User $revisor, array $observaciones, array $confirmadas = []): void
{
    test()->actingAs($revisor)->patchJson(urlResolverRevision($iniciativa), [
        'decision' => 'requiere_cambios',
        'version' => versionParaRevision($iniciativa),
        'observaciones' => $observaciones,
        'confirmadas' => $confirmadas,
    ])->assertRedirect(route('solicitudes.aprobaciones.show', ['iniciativa' => $iniciativa->codigo]));
}

test('conserva rondas, referencias y respuestas al corregir una solicitud con varios trabajos y adjuntos', function (): void {
    $solicitante = cuentaParaRevision();
    $revisor = cuentaParaRevision(Role::COMUNICACIONES);
    [$iniciativa, $datos] = registrarSolicitudParaRevision($solicitante, true);
    $solicitud = $iniciativa->solicitud;
    [$original, $retirar] = $iniciativa->asociacionesArchivos()->with('archivo')->orderBy('id')->get()->all();
    $versionInicial = versionParaRevision($iniciativa);
    $trabajoRetirado = $datos['trabajos'][1]['id'];

    pedirCambiosEnRevision($iniciativa, $revisor, [
        ['tipo' => 'general', 'descripcion' => 'Confirma la coordinación.'],
        ['tipo' => 'campo', 'campo' => 'nombre_actividad', 'descripcion' => 'Actualiza el nombre de la feria.'],
        ['tipo' => 'trabajo', 'trabajo_id' => $trabajoRetirado, 'campo' => 'video.duracion_estimada_segundos', 'descripcion' => 'Revisa si este segundo video sigue siendo necesario.'],
        ['tipo' => 'archivo', 'adjunto_id' => $original->id, 'accion_archivo' => 'reemplazar', 'descripcion' => 'Adjunta la versión actualizada.'],
        ['tipo' => 'archivo', 'adjunto_id' => $retirar->id, 'accion_archivo' => 'eliminar', 'descripcion' => 'Retira el borrador.'],
        ['tipo' => 'archivo_faltante', 'descripcion' => 'Adjunta la agenda.'],
    ]);

    $primera = $solicitud->revisiones()->sole();
    $observaciones = $primera->observaciones()->orderBy('id')->get();
    expect($primera->version_revisada)->toBe($versionInicial)
        ->and($primera->revisor_id)->toBe($revisor->id)
        ->and($observaciones->pluck('tipo')->all())->toBe(['general', 'campo', 'trabajo', 'archivo', 'archivo', 'archivo_faltante'])
        ->and($observaciones[2]->referencia['trabajo'])->toBe($trabajoRetirado)
        ->and($observaciones[5]->referencia)->toBeNull()
        ->and($iniciativa->trabajos()->evaluablesParaAprobacion()->count())->toBe(0);

    foreach ($iniciativa->trabajos()->get() as $trabajo) {
        expect($trabajo->estado_aprobacion)->toBe(Aprobacion::REQUIERE_CAMBIOS)
            ->and($trabajo->estado_ejecucion)->toBe(Ejecucion::SIN_INICIAR);
    }

    $this->get(route('solicitudes.aprobaciones.index', ['estado_aprobacion' => 'requiere_cambios']))
        ->assertInertia(fn (Assert $page) => $page->where('solicitudes.data.0.estados.0', 'requiere_cambios'));
    $this->actingAs($solicitante)->get(route('solicitudes.show', $iniciativa->codigo))
        ->assertInertia(fn (Assert $page) => $page->where('iniciativa.puede_corregir', true)->has('iniciativa.revisiones.0.observaciones', 6));
    $this->get(route('solicitudes.corregir', ['iniciativa' => $iniciativa->codigo]))
        ->assertInertia(fn (Assert $page) => $page->component('Solicitudes/MisSolicitudes/corregir'));
    $this->get(route('solicitudes.index', ['estado_aprobacion' => 'requiere_cambios']))
        ->assertInertia(fn (Assert $page) => $page->where('solicitudes.data.0.trabajos.0.estado_aprobacion', 'requiere_cambios'));

    $versionAnterior = versionParaRevision($iniciativa);
    $datos['version'] = $versionAnterior;
    $datos['nombre_actividad'] = 'Feria comunitaria 2027';
    $datos['trabajos'] = [$datos['trabajos'][0]];
    $datos['respuestas'] = $observaciones->mapWithKeys(fn ($observacion) => [$observacion->id => ['atendida' => true]])->all();
    $datos['respuestas'][$observaciones[2]->id] = ['respuesta' => 'El segundo video ya no se necesita.'];
    $datos['archivos_eliminados'] = [$original->id, $retirar->id];
    $datos['archivos'] = [
        ['uso_archivo_id' => usoArchivoRevision(), 'reemplaza_id' => $original->id],
        ['uso_archivo_id' => usoArchivoRevision()],
    ];

    Notification::fake();

    $this->post(urlReenviarRevision($iniciativa), [
        'datos' => json_encode($datos, JSON_THROW_ON_ERROR),
        'archivos' => [
            ['archivo' => archivoParaRevision('corregido.pdf')],
            ['archivo' => archivoParaRevision('agenda.pdf')],
        ],
    ])->assertSessionHasNoErrors()->assertRedirect(route('solicitudes.show', $iniciativa->codigo));

    Notification::assertSentTo(
        $revisor,
        SolicitudCorregida::class,
        fn (SolicitudCorregida $aviso, array $canales): bool => $canales === ['mail']
            && $aviso->toMail($revisor)->actionUrl === route(
                'solicitudes.aprobaciones.show',
                ['iniciativa' => $iniciativa->codigo],
            ),
    );
    Notification::assertSentTimes(SolicitudCorregida::class, 1);

    $primera->refresh();
    $this->assertDatabaseCount(IniciativaComunicacional::class, 1);
    $this->assertDatabaseCount(Solicitud::class, 1);
    $this->assertDatabaseCount(PlanificacionComunicacional::class, 0);
    $this->assertSoftDeleted(TrabajoComunicacional::class, ['id' => $trabajoRetirado]);
    expect($iniciativa->refresh()->solicitud->id)->toBe($solicitud->id)
        ->and($iniciativa->nombre_actividad)->toBe('Feria comunitaria 2027')
        ->and($iniciativa->trabajos()->sole()->estado_aprobacion)->toBe(Aprobacion::PENDIENTE)
        ->and($primera->reenvio_id)->toBeGreaterThan($versionAnterior)
        ->and($primera->reenvio_id)->toBe(versionParaRevision($iniciativa))
        ->and($observaciones[2]->refresh()->estado())->toBe('respondida')
        ->and($observaciones[3]->refresh()->iniciativa_archivo_id)->toBeNull()
        ->and($observaciones[3]->referencia['archivo'])->toBe('anterior.pdf')
        ->and($primera->reenvio->valores_anteriores['cambios']['nombre_actividad'])->toBe('Feria comunitaria')
        ->and($primera->reenvio->valores_nuevos['cambios']['adjunto.'.$original->id]['nombre'])->toBe('corregido.pdf')
        ->and($primera->reenvio->valores_nuevos['cambios']['adjunto.'.$retirar->id])->toBeNull();
    Storage::disk('local')->assertMissing([$original->archivo->ruta_archivo, $retirar->archivo->ruta_archivo]);

    $this->actingAs($revisor)->get(route('solicitudes.aprobaciones.show', ['iniciativa' => $iniciativa->codigo]))
        ->assertInertia(fn (Assert $page) => $page->where('evaluacion.cantidad', 1)
            ->where('iniciativa.revisiones.0.observaciones.2.respuesta', 'El segundo video ya no se necesita.')
            ->where('iniciativa.revisiones.0.reenvio.despues.nombre_actividad', 'Feria comunitaria 2027'));

    $this->patchJson(urlResolverRevision($iniciativa), ['decision' => 'aceptada', 'version' => versionParaRevision($iniciativa)])
        ->assertUnprocessable()->assertJsonValidationErrors('confirmadas');

    pedirCambiosEnRevision($iniciativa, $revisor, [
        ['tipo' => 'campo', 'campo' => 'mensaje_principal', 'descripcion' => 'Incorpora el mensaje de convocatoria.'],
    ], $observaciones->modelKeys());

    $segunda = $solicitud->revisiones()->where('ronda', 2)->sole();
    expect($solicitud->revisiones()->count())->toBe(2)
        ->and($primera->observaciones()->count())->toBe(6)
        ->and($observaciones[2]->refresh()->resolucion->id)->toBe($segunda->id)
        ->and($observaciones[2]->estado())->toBe('resuelta');
    $observacion = $segunda->observaciones()->sole();
    $datos = Arr::except($datos, ['archivos', 'archivos_eliminados']);
    $datos['version'] = versionParaRevision($iniciativa);
    $datos['mensaje_principal'] = 'La feria está abierta a toda la comunidad.';
    $datos['respuestas'] = [$observacion->id => ['atendida' => true]];
    $this->actingAs($solicitante)->postJson(urlReenviarRevision($iniciativa), $datos)->assertRedirect();

    $this->actingAs($revisor)->patchJson(urlResolverRevision($iniciativa), [
        'decision' => 'aceptada', 'version' => versionParaRevision($iniciativa), 'confirmadas' => [$observacion->id],
    ])->assertRedirect();

    expect($iniciativa->trabajos()->sole()->estado_aprobacion)->toBe(Aprobacion::ACEPTADA)
        ->and($solicitud->revisiones()->count())->toBe(3)
        ->and($observacion->refresh()->estado())->toBe('resuelta');
    $this->actingAs($solicitante)->get(route('solicitudes.corregir', ['iniciativa' => $iniciativa->codigo]))->assertForbidden();
});

test('rechaza una solicitud después de un reenvío y conserva la revisión y su respuesta', function (): void {
    $solicitante = cuentaParaRevision();
    $revisor = cuentaParaRevision(Role::COMUNICACIONES);
    [$iniciativa, $datos] = registrarSolicitudParaRevision($solicitante);
    pedirCambiosEnRevision($iniciativa, $revisor, [['tipo' => 'general', 'descripcion' => 'Justifica el objetivo.']]);
    $observacion = $iniciativa->solicitud->revisiones()->sole()->observaciones()->sole();
    $datos['version'] = versionParaRevision($iniciativa);
    $datos['respuestas'] = [$observacion->id => ['respuesta' => 'Ya no contamos con la información.']];
    $this->actingAs($solicitante)->postJson(urlReenviarRevision($iniciativa), $datos)->assertRedirect();
    $this->actingAs($revisor)->patchJson(urlResolverRevision($iniciativa), [
        'decision' => 'rechazada', 'version' => versionParaRevision($iniciativa), 'motivo' => 'Falta respaldo.',
    ])->assertRedirect();

    expect($iniciativa->trabajos()->firstOrFail()->estado_aprobacion)->toBe(Aprobacion::RECHAZADA)
        ->and($iniciativa->solicitud->ultimaRevision()->sole()->motivo)->toBe('Falta respaldo.')
        ->and($observacion->refresh()->estado())->toBe('respondida');
    $datos['version'] = versionParaRevision($iniciativa);
    $this->actingAs($solicitante)->postJson(urlReenviarRevision($iniciativa), $datos)->assertForbidden();
});

test('rechaza observaciones vacías, referencias ajenas y transiciones fuera del flujo', function (): void {
    $solicitante = cuentaParaRevision();
    $revisor = cuentaParaRevision(Role::COMUNICACIONES);
    [$iniciativa] = registrarSolicitudParaRevision($solicitante);
    [$otra] = registrarSolicitudParaRevision(cuentaParaRevision(), true);
    $trabajo = $iniciativa->trabajos()->firstOrFail();

    $this->actingAs($revisor);
    $base = ['decision' => 'requiere_cambios', 'version' => versionParaRevision($iniciativa)];
    $this->patchJson(urlResolverRevision($iniciativa), $base)
        ->assertUnprocessable()->assertJsonValidationErrors('observaciones');
    $this->patchJson(urlResolverRevision($iniciativa), ['decision' => 'pendiente'] + $base)
        ->assertUnprocessable()->assertJsonValidationErrors('decision');

    foreach ([
        ['campo', ['tipo' => 'campo', 'campo' => 'solicitante_id', 'descripcion' => 'Cambiar identidad.']],
        ['descripcion', ['tipo' => 'general', 'descripcion' => '    ']],
        ['trabajo_id', ['tipo' => 'trabajo', 'trabajo_id' => $otra->trabajos()->firstOrFail()->id, 'descripcion' => 'Trabajo ajeno.']],
        ['campo', ['tipo' => 'trabajo', 'trabajo_id' => $trabajo->id, 'campo' => 'cobertura.direccion', 'descripcion' => 'Campo de otro servicio.']],
        ['adjunto_id', ['tipo' => 'archivo', 'adjunto_id' => $otra->asociacionesArchivos()->firstOrFail()->id, 'descripcion' => 'Archivo ajeno.']],
    ] as [$campo, $observacion]) {
        $this->patchJson(urlResolverRevision($iniciativa), $base + ['observaciones' => [$observacion]])
            ->assertUnprocessable()->assertJsonValidationErrors('observaciones.0.'.$campo);
    }

    expect($iniciativa->solicitud->revisiones()->count())->toBe(0)
        ->and($trabajo->refresh()->estado_aprobacion)->toBe(Aprobacion::PENDIENTE);
});

test('protege revisión y corrección por propiedad, permisos y versión', function (): void {
    $solicitante = cuentaParaRevision();
    $revisor = cuentaParaRevision(Role::COMUNICACIONES);
    [$iniciativa, $datos] = registrarSolicitudParaRevision($solicitante);
    $versionInicial = versionParaRevision($iniciativa);
    $decision = ['decision' => 'aceptada', 'version' => $versionInicial];
    $this->patchJson(urlResolverRevision($iniciativa), $decision)->assertForbidden();

    pedirCambiosEnRevision($iniciativa, $revisor, [['tipo' => 'general', 'descripcion' => 'Explica la logística.']]);
    $this->patchJson(urlResolverRevision($iniciativa), $decision)->assertUnprocessable()->assertJsonValidationErrors('version');
    $this->patchJson(urlResolverRevision($iniciativa), ['version' => versionParaRevision($iniciativa)] + $decision)
        ->assertUnprocessable()->assertJsonValidationErrors('version');
    $observacion = $iniciativa->solicitud->revisiones()->sole()->observaciones()->sole();

    $datos['version'] = versionParaRevision($iniciativa);
    $datos['respuestas'] = [$observacion->id => ['atendida' => true]];
    $this->actingAs(cuentaParaRevision())->postJson(urlReenviarRevision($iniciativa), $datos)->assertForbidden();
    $this->actingAs($revisor)->postJson(urlReenviarRevision($iniciativa), $datos)->assertForbidden();
    $solicitante->forceFill(['is_active' => false])->save();
    $this->actingAs($solicitante)->postJson(urlReenviarRevision($iniciativa), $datos)->assertForbidden();
    $solicitante->forceFill(['is_active' => true])->save();

    $this->actingAs($solicitante)->putJson(route('iniciativas.update', $iniciativa), $datos)->assertForbidden();
    $this->postJson(urlReenviarRevision($iniciativa), ['version' => $versionInicial] + $datos)
        ->assertUnprocessable()->assertJsonValidationErrors('version');
    $this->postJson(urlReenviarRevision($iniciativa), ['respuestas' => [$observacion->id + 1 => ['atendida' => true]]] + $datos)
        ->assertUnprocessable()->assertJsonValidationErrors('respuestas');
    $this->postJson(urlReenviarRevision($iniciativa), ['respuestas' => [$observacion->id => ['atendida' => false, 'respuesta' => ' ']]] + $datos)
        ->assertUnprocessable()->assertJsonValidationErrors('respuestas.'.$observacion->id);
    $this->postJson(urlReenviarRevision($iniciativa), ['respuestas' => [$observacion->id => ['atendida' => true, 'estado' => 'resuelta']]] + $datos)
        ->assertUnprocessable()->assertJsonValidationErrors('respuestas.'.$observacion->id);

    $this->postJson(urlReenviarRevision($iniciativa), ['solicitante_id' => $revisor->id, 'estado_aprobacion' => 'aceptada'] + $datos)->assertRedirect();
    $this->postJson(urlReenviarRevision($iniciativa), $datos)->assertUnprocessable()->assertJsonValidationErrors('version');
    expect($iniciativa->solicitud->solicitante_id)->toBe($solicitante->id)
        ->and($iniciativa->trabajos()->firstOrFail()->estado_aprobacion)->toBe(Aprobacion::PENDIENTE)
        ->and($observacion->refresh()->estado())->toBe('atendida');
});

test('revierte la corrección fallida y conserva los archivos previos sin dejar nuevas cargas', function (): void {
    $solicitante = cuentaParaRevision();
    [$iniciativa, $datos] = registrarSolicitudParaRevision($solicitante, true);
    $originales = $iniciativa->asociacionesArchivos()->with('archivo')->orderBy('id')->get();
    pedirCambiosEnRevision($iniciativa, cuentaParaRevision(Role::COMUNICACIONES), [
        ['tipo' => 'archivo', 'adjunto_id' => $originales[0]->id, 'accion_archivo' => 'reemplazar', 'descripcion' => 'Actualiza el adjunto.'],
    ]);
    $revision = $iniciativa->solicitud->revisiones()->sole();
    $observacion = $revision->observaciones()->sole();
    $version = versionParaRevision($iniciativa);
    HistorialIniciativa::creating(fn () => throw new RuntimeException('Fallo de persistencia simulado'));

    $datos['version'] = $version;
    $datos['nombre_actividad'] = 'Cambio fallido';
    $datos['archivos_eliminados'] = [$originales[0]->id];
    $datos['archivos'] = [['uso_archivo_id' => usoArchivoRevision(), 'archivo' => archivoParaRevision('nuevo.pdf'), 'reemplaza_id' => $originales[0]->id]];
    $datos['respuestas'] = [$observacion->id => ['atendida' => true]];
    $this->actingAs($solicitante)->post(urlReenviarRevision($iniciativa), $datos)->assertServerError();

    expect($iniciativa->refresh()->nombre_actividad)->toBe('Feria comunitaria')
        ->and($iniciativa->trabajos()->firstOrFail()->estado_aprobacion)->toBe(Aprobacion::REQUIERE_CAMBIOS)
        ->and($observacion->refresh()->estado())->toBe('pendiente')
        ->and($revision->refresh()->reenvio_id)->toBeNull()
        ->and(versionParaRevision($iniciativa))->toBe($version)
        ->and($iniciativa->asociacionesArchivos()->count())->toBe(2)
        ->and(Storage::disk('local')->allFiles())->toEqualCanonicalizing($originales->pluck('archivo.ruta_archivo')->all());
});

test('revierte la ronda y sus observaciones si falla el registro del historial', function (): void {
    [$iniciativa] = registrarSolicitudParaRevision(cuentaParaRevision());
    $version = versionParaRevision($iniciativa);
    HistorialIniciativa::creating(fn () => throw new RuntimeException('Fallo de persistencia simulado'));

    $this->actingAs(cuentaParaRevision(Role::COMUNICACIONES))->patchJson(urlResolverRevision($iniciativa), [
        'decision' => 'requiere_cambios',
        'version' => $version,
        'observaciones' => [['tipo' => 'general', 'descripcion' => 'Confirma el dato.']],
    ])->assertServerError();

    $this->assertDatabaseCount('revisiones_solicitud', 0);
    $this->assertDatabaseCount('observaciones_revision', 0);
    expect($iniciativa->trabajos()->evaluablesParaAprobacion()->count())->toBe(2)
        ->and(versionParaRevision($iniciativa))->toBe($version);
});

test('una cuenta de Comunicaciones puede corregir su solicitud pero no decidirla', function (): void {
    $solicitante = cuentaParaRevision(Role::COMUNICACIONES);
    [$iniciativa, $datos] = registrarSolicitudParaRevision($solicitante);
    $this->patchJson(urlResolverRevision($iniciativa), [
        'decision' => 'aceptada', 'version' => versionParaRevision($iniciativa),
    ])->assertForbidden();

    pedirCambiosEnRevision($iniciativa, cuentaParaRevision(Role::COMUNICACIONES), [
        ['tipo' => 'general', 'descripcion' => 'Confirma la información.'],
    ]);
    $observacion = $iniciativa->solicitud->revisiones()->sole()->observaciones()->sole();
    $datos['version'] = versionParaRevision($iniciativa);
    $datos['respuestas'] = [$observacion->id => ['atendida' => true]];
    $this->actingAs($solicitante)->postJson(urlReenviarRevision($iniciativa), $datos)->assertRedirect();

    expect($iniciativa->trabajos()->evaluablesParaAprobacion()->count())->toBe(2);
});

test('un administrador puede corregir y reenviar su propia solicitud devuelta', function (): void {
    $solicitante = cuentaParaRevision();
    [$iniciativa, $datos] = registrarSolicitudParaRevision($solicitante);
    $solicitante->roles()->sync(Role::query()->where('nombre', Role::ADMINISTRADOR)->sole()->id);
    $solicitante->refresh();
    $urlCorregir = route('solicitudes.corregir', ['iniciativa' => $iniciativa->codigo]);
    $urlDetalle = route('solicitudes.show', $iniciativa->codigo);

    $this->actingAs($solicitante)->get($urlCorregir)->assertForbidden();

    pedirCambiosEnRevision($iniciativa, cuentaParaRevision(Role::COMUNICACIONES), [
        ['tipo' => 'campo', 'campo' => 'nombre_actividad', 'descripcion' => 'Actualiza el nombre de la feria.'],
    ]);
    $observacion = $iniciativa->solicitud->revisiones()->sole()->observaciones()->sole();
    $datos['version'] = versionParaRevision($iniciativa);
    $datos['nombre_actividad'] = 'Feria comunitaria corregida';
    $datos['respuestas'] = [$observacion->id => ['atendida' => true]];

    $this->actingAs(cuentaParaRevision(Role::ADMINISTRADOR))->get($urlCorregir)->assertForbidden();
    $this->postJson(urlReenviarRevision($iniciativa), $datos)->assertForbidden();

    $this->actingAs($solicitante)->get($urlDetalle)
        ->assertInertia(fn (Assert $page) => $page->where('iniciativa.puede_corregir', true));
    $this->get($urlCorregir)
        ->assertInertia(fn (Assert $page) => $page->component('Solicitudes/MisSolicitudes/corregir'));
    $this->postJson(urlReenviarRevision($iniciativa), $datos)->assertRedirect($urlDetalle);

    expect($iniciativa->refresh()->nombre_actividad)->toBe('Feria comunitaria corregida')
        ->and($iniciativa->trabajos()->evaluablesParaAprobacion()->count())->toBe(2);
    $this->get($urlCorregir)->assertForbidden();
});
