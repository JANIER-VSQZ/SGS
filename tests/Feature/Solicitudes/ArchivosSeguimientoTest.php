<?php

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\TipoAlmacenamiento;
use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Archivos\IniciativaArchivo;
use App\Models\Solicitudes\Archivos\RecursoComunicacional;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\HistorialService;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Database\Seeders\Solicitudes\UsoArchivoSeeder;
use Illuminate\Database\Eloquent\MassAssignmentException;

test('recupera los metadatos persistidos y filtra los dos tipos de almacenamiento', function () {
    $autor = User::factory()->create();

    $administrado = Archivo::factory()->documento()->administrado()->for($autor, 'autorCarga')
        ->create(['tamano_bytes' => 150_000])->refresh();
    $externo = Archivo::factory()->video()->externo()->for($autor, 'autorCarga')->create()->refresh();

    expect($autor->archivosComunicacionales()->orderBy('id')->pluck('id')->all())->toBe([$administrado->id, $externo->id]);
    expect($administrado->autorCarga->is($autor))->toBeTrue();
    expect($administrado->tipo_almacenamiento)->toBe(TipoAlmacenamiento::ADMINISTRADO);
    expect($administrado->nombre_original)->toBe('material-comunitario.pdf');
    expect($administrado->extension)->toBe('pdf');
    expect($administrado->mime_type)->toBe('application/pdf');
    expect($administrado->tamano_bytes)->toBe(150_000);
    expect($administrado->disco)->toBe('local');
    expect($administrado->ruta_archivo)->toEndWith('/material-comunitario.pdf');
    expect($administrado->hash_sha256)->toMatch('/^[a-f0-9]{64}$/');
    expect($administrado->url_externa)->toBeNull();
    expect($externo->tipo_almacenamiento)->toBe(TipoAlmacenamiento::ENLACE_EXTERNO);
    expect($externo->proveedor)->toBe('Repositorio de prueba');
    expect($externo->url_externa)->toStartWith('https://archivos.example.test/');
    expect($externo->ruta_archivo)->toBeNull();
    expect($externo->hash_sha256)->toBeNull();
    expect(Archivo::administrados()->pluck('id')->all())->toBe([$administrado->id]);
    expect(Archivo::externos()->pluck('id')->all())->toBe([$externo->id]);
});

test('reutiliza un documento entre cuatro entidades y filtra la visibilidad de cada asociación', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, UsoArchivoSeeder::class]);
    $autor = User::factory()->create();
    $entregable = EntregableTrabajo::factory()
        ->for(TrabajoComunicacional::factory()->deProductoGrafico(), 'trabajo')->recycle($autor)->create();
    $trabajo = $entregable->trabajo;
    $iniciativa = $trabajo->iniciativa;
    $archivo = Archivo::factory()->for($autor, 'autorCarga')->create();
    $usos = UsoArchivo::query()->whereIn('codigo', ['contexto', 'contenido_textual', 'archivo_impresion', 'manual_marca'])
        ->get()->keyBy('codigo');

    $asociaciones = [
        [IniciativaArchivo::factory()->for($iniciativa, 'iniciativa')->for($usos['contexto'], 'usoArchivo'), $iniciativa->asociacionesArchivos(), $archivo->asociacionesIniciativas()],
        [TrabajoArchivo::factory()->for($trabajo, 'trabajo')->for($usos['contenido_textual'], 'usoArchivo'), $trabajo->asociacionesArchivos(), $archivo->asociacionesTrabajos()],
        [EntregableArchivo::factory()->for($entregable, 'entregable')->for($usos['archivo_impresion'], 'usoArchivo'), $entregable->asociacionesArchivos(), $archivo->asociacionesEntregables()],
    ];
    foreach ($asociaciones as [$factory, $asociadas, $usosDelArchivo]) {
        $base = $factory->for($archivo, 'archivo');
        $interna = $base->interno()->create()->refresh();
        $visible = $base->visibleAlSolicitante()->create()->refresh();

        expect($interna->es_interno)->toBeTrue();
        expect($visible->es_interno)->toBeFalse();
        expect($visible->archivo->is($archivo))->toBeTrue();
        expect($visible->usoArchivo->is($interna->usoArchivo))->toBeTrue();
        expect((clone $asociadas)->internos()->pluck('id')->all())->toBe([$interna->id]);
        expect((clone $asociadas)->noInternos()->pluck('id')->all())->toBe([$visible->id]);
        expect($usosDelArchivo->orderBy('id')->pluck('id')->all())->toBe([$interna->id, $visible->id]);
    }

    $recurso = RecursoComunicacional::factory()->for($archivo, 'archivo')->for($iniciativa->proyecto, 'proyecto')
        ->for($usos['manual_marca'], 'usoArchivo')->create();

    expect($archivo->recursos()->sole()->is($recurso))->toBeTrue();
    expect($recurso->proyecto->recursos()->sole()->is($recurso))->toBeTrue();
    expect($recurso->usoArchivo->recursos()->sole()->is($recurso))->toBeTrue();
    $this->assertDatabaseCount('archivos', 1);
});

test('recupera comentarios e historial de una iniciativa con trabajos en distintos estados', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $actor = User::factory()->create();
    $iniciativa = IniciativaComunicacional::factory()->for($actor, 'creador')->conSolicitud()->create();
    $trabajos = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->recycle($actor);
    $enCurso = $trabajos->enCurso()->create();
    $rechazado = $trabajos->rechazado()->create();
    $entregable = EntregableTrabajo::factory()->for($enCurso, 'trabajo')->create();

    $general = ComentarioIniciativa::factory()->for($iniciativa, 'iniciativa')->general()->interno()->create();
    $comentarioTrabajo = ComentarioIniciativa::factory()->deTrabajo($rechazado)->visibleAlSolicitante()->create();
    $comentarioEntrega = ComentarioIniciativa::factory()->deEntregable($entregable)->interno()->create();
    $registro = HistorialIniciativa::factory()->envioSolicitud($iniciativa->solicitud)->create();
    $cambio = HistorialIniciativa::factory()->aprobacion($rechazado)->create()->refresh();
    $historialEntrega = HistorialIniciativa::factory()->deEntregable($entregable)->create();

    expect($iniciativa->trabajos()->enCurso()->sole()->is($enCurso))->toBeTrue();
    expect($iniciativa->trabajos()->rechazados()->sole()->is($rechazado))->toBeTrue();
    expect($iniciativa->comentarios()->internos()->orderBy('id')->pluck('id')->all())->toBe([$general->id, $comentarioEntrega->id]);
    expect($iniciativa->comentarios()->noInternos()->sole()->is($comentarioTrabajo))->toBeTrue();
    expect($general->trabajo)->toBeNull();
    expect($general->entregable)->toBeNull();
    expect($comentarioTrabajo->usuario->is($actor))->toBeTrue();
    expect($comentarioTrabajo->trabajo->is($rechazado))->toBeTrue();
    expect($rechazado->comentarios()->sole()->is($comentarioTrabajo))->toBeTrue();
    expect($entregable->comentarios()->sole()->is($comentarioEntrega))->toBeTrue();
    expect($entregable->historial()->sole()->is($historialEntrega))->toBeTrue();
    expect($registro->trabajo)->toBeNull();
    expect($registro->entregable)->toBeNull();
    expect($iniciativa->historial()->orderBy('id')->pluck('id')->all())->toBe([$registro->id, $cambio->id, $historialEntrega->id]);
    expect($rechazado->historial()->sole()->is($cambio))->toBeTrue();
    expect($cambio->iniciativa->is($iniciativa))->toBeTrue();
    expect($cambio->usuario->is($actor))->toBeTrue();
    expect($cambio->valores_anteriores)->toBe(['estado_aprobacion' => 'en_revision']);
    expect(json_decode($cambio->getRawOriginal('valores_nuevos'), true, flags: JSON_THROW_ON_ERROR))->toBe(['estado_aprobacion' => 'aceptada']);
    expect($rechazado->refresh()->estado_aprobacion)->toBe(CodigoEstadoAprobacion::RECHAZADA);
});

test('el historial de un trabajo conserva el entregable asociado después de su baja lógica', function (): void {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $actor = User::factory()->create();
    $entregable = EntregableTrabajo::factory()->paraPublicacion()->create();
    $trabajo = $entregable->trabajo;
    $entregable->delete();

    $evento = app(HistorialService::class)->registrarTrabajo(
        trabajo: $trabajo,
        usuario: $actor,
        accion: 'entregable_eliminado',
        descripcion: 'Se registró la baja del entregable.',
        valoresAnteriores: ['se_publica' => true],
        entregable: $entregable,
    )->refresh();

    expect($evento->entregable->is($entregable))->toBeTrue();
    expect($evento->entregable->trashed())->toBeTrue();
    expect($evento->trabajo->is($trabajo))->toBeTrue();
    expect($evento->iniciativa->is($trabajo->iniciativa))->toBeTrue();
    expect($evento->usuario->is($actor))->toBeTrue();
    expect($evento->valores_anteriores)->toBe(['se_publica' => true]);
});

test('el historial rechaza un entregable que pertenece a otro trabajo', function (): void {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $actor = User::factory()->create();
    $trabajo = TrabajoComunicacional::factory()->create();
    $entregable = EntregableTrabajo::factory()->create();
    $entregable->trabajo()->associate($trabajo);

    expect(fn () => app(HistorialService::class)->registrarTrabajo(
        trabajo: $trabajo,
        usuario: $actor,
        accion: 'entregable_registrado',
        descripcion: 'Se registró un entregable.',
        entregable: $entregable,
    ))->toThrow(InvalidArgumentException::class, 'debe pertenecer al trabajo');

    expect($trabajo->historial()->exists())->toBeFalse();
});

test('las asignaciones conservan sus actores, observaciones y vigencia al volver a asignar un usuario', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    [$usuario, $gestor, $colaborador] = User::factory()->count(3)->create()->all();
    $trabajo = TrabajoComunicacional::factory()->recycle($gestor)->create();
    $base = AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->for($gestor, 'asignador');

    $anterior = $base->for($usuario, 'usuario')->principal()->desasignada()->for($gestor, 'desasignador')->create([
        'fecha_asignacion' => '2026-11-28 08:00:00',
        'observaciones' => 'Asignación de prueba',
    ])->refresh();
    $actual = $base->for($usuario, 'usuario')->principal()->activa()->create()->refresh();
    $apoyo = $base->for($colaborador, 'usuario')->colaborador()->activa()->create()->refresh();

    expect($trabajo->asignaciones()->activas()->orderBy('id')->pluck('id')->all())->toBe([$actual->id, $apoyo->id]);
    expect($trabajo->asignaciones()->finalizadas()->pluck('id')->all())->toBe([$anterior->id]);
    expect($trabajo->asignaciones()->principales()->activas()->pluck('id')->all())->toBe([$actual->id]);
    expect($trabajo->asignaciones()->deUsuario($usuario->id)->orderBy('id')->pluck('id')->all())->toBe([$anterior->id, $actual->id]);
    expect($anterior->trabajo->is($trabajo))->toBeTrue();
    expect($anterior->usuario->is($usuario))->toBeTrue();
    expect($anterior->asignador->is($gestor))->toBeTrue();
    expect($anterior->desasignador->is($gestor))->toBeTrue();
    expect($anterior->fecha_desasignacion->toDateTimeString())->toBe('2026-11-28 09:00:00');
    expect($anterior->observaciones)->toBe('Asignación de prueba');
    expect($actual->fecha_desasignacion)->toBeNull();
    expect($apoyo->es_responsable_principal)->toBeFalse();
    expect($gestor->asignacionesComunicacionalesRealizadas()->count())->toBe(3);
    expect($gestor->desasignacionesComunicacionalesRealizadas()->sole()->is($anterior))->toBeTrue();
});

test('fill protege la autoría y el contenido de auditoría fuera de las factories', function () {
    $registro = new HistorialIniciativa;

    expect(fn () => $registro->fill([
        'accion' => 'modificacion_manual',
        'valores_anteriores' => ['estado' => 'pendiente'],
        'valores_nuevos' => ['estado' => 'aceptada'],
        'usuario_id' => 'autor-no-autorizado',
    ]))->toThrow(MassAssignmentException::class);

    expect($registro->getAttributes())->toBe([]);
});
