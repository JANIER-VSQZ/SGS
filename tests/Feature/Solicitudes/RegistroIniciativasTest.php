<?php

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Models\Modulo;
use App\Models\Organigrama\Municipio;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Catalogos\DimensionProducto;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\ModalidadCobertura;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\DepartamentosGeograficosSeeder;
use Database\Seeders\ModuloSeeder;
use Database\Seeders\MunicipiosSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class, SolicitudesSeeder::class]);
    Storage::fake('local');
});

function usuarioIniciativas(string $rol = Role::SOLICITANTE): User
{
    return User::factory()->hasAttached(Role::query()->where('nombre', $rol)->sole(), [], 'roles')->create();
}

function trabajoParaIniciativa(string $servicio = 'video'): array
{
    $trabajo = [
        'titulo' => 'Trabajo de la feria comunitaria',
        'tipo_servicio_id' => TipoServicio::query()->where('codigo', $servicio)->sole()->id,
        'prioridad_id' => Prioridad::query()->where('codigo', 'normal')->sole()->id,
        'fecha_entrega_solicitada' => '2027-03-20T14:00',
    ];

    return $trabajo + match ($servicio) {
        'video' => ['video' => ['tipo_produccion' => 'produccion', 'orientacion' => 'vertical', 'requiere_subtitulos' => true]],
        'cobertura' => ['fecha_inicio_solicitada' => '2027-03-18T09:00', 'cobertura' => [
            'modalidad_id' => ModalidadCobertura::query()->firstOrFail()->id,
            'publico_participante' => 20,
            'fecha_inicio_evento' => '2027-03-18T09:00',
            'fecha_fin_actividad' => '2027-03-18T11:00',
            'momentos_clave' => [['nombre' => 'Apertura', 'fecha_inicio' => '2027-03-18T09:00', 'fecha_fin' => '2027-03-18T09:10']],
            'vocerias' => [['nombre' => 'Persona vocera', 'cargo' => 'Coordinación', 'disponibilidad' => 'Al inicio']],
            'personas_testimonios' => [['nombre' => 'Participante', 'organizacion' => 'Comité local']],
        ]],
        'producto_grafico' => ['graficos' => [
            ['cantidad_piezas' => 2, 'dimensiones_id' => DimensionProducto::query()->firstOrFail()->id],
            ['cantidad_piezas' => 1, 'dimensiones_id' => DimensionProducto::query()->firstOrFail()->id, 'contenido_textual' => 'Invitación a la feria'],
        ]],
    };
}

function datosIniciativa(array $trabajos = []): array
{
    return [
        'envio' => (string) Str::uuid(),
        'origen' => 'solicitud',
        'nombre_actividad' => 'Feria comunitaria',
        'objetivo_comunicacional' => 'Convocar a la comunidad',
        'fecha_inicio' => '2027-03-18T08:00',
        'fecha_finalizacion' => '2027-03-20T18:00',
        'trabajos' => $trabajos ?: [trabajoParaIniciativa()],
    ];
}

function usoAdjuntoIniciativas(string $codigo = 'contexto'): int
{
    return UsoArchivo::query()->where('codigo', $codigo)->sole()->id;
}

function imagenAdjuntaIniciativa(string $nombre): UploadedFile
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jhioAAAAASUVORK5CYII=', true);

    return UploadedFile::fake()->createWithContent($nombre, $png);
}

function datosEdicionIniciativa(array $registro, IniciativaComunicacional $iniciativa): array
{
    $datos = Arr::except($registro, ['origen', 'envio', 'archivos']);
    $datos['version'] = (int) $iniciativa->historial()->max('id');
    $datos['trabajos'][0]['id'] = $iniciativa->trabajos()->firstOrFail()->id;

    return $datos;
}

test('admite el inicio de cobertura y la entrega de videos y gráficos en los límites del periodo', function (string $origen, string $rol, string $ruta, string $detalle): void {
    $datos = ['origen' => $origen] + datosIniciativa([
        ['fecha_inicio_solicitada' => '2027-03-18T08:00', 'fecha_entrega_solicitada' => '2027-03-21T08:00'] + trabajoParaIniciativa('cobertura'),
        ['fecha_entrega_solicitada' => '2027-03-18T08:00'] + trabajoParaIniciativa(),
        ['fecha_entrega_solicitada' => '2027-03-20T18:00', 'fecha_inicio_solicitada' => '2027-03-18T07:59'] + trabajoParaIniciativa('producto_grafico'),
    ]);

    $respuesta = $this->actingAs(usuarioIniciativas($rol))->post(route($ruta), ['datos' => json_encode($datos, JSON_THROW_ON_ERROR)]);

    $respuesta->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    $urlDetalle = route($detalle, $iniciativa->codigo);
    $respuesta->assertRedirect($urlDetalle);
    $this->assertDatabaseHas($iniciativa, [
        'fecha_inicio' => '2027-03-18 08:00:00',
        'fecha_finalizacion' => '2027-03-20 18:00:00',
    ]);
    $this->get($urlDetalle)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('iniciativa.fecha_inicio', '2027-03-18T08:00')
        ->where('iniciativa.fecha_finalizacion', '2027-03-20T18:00')
        ->where('iniciativa.trabajos.0.fecha_inicio_solicitada', '2027-03-18T08:00')
        ->where('iniciativa.trabajos.1.fecha_inicio_solicitada', null)
        ->where('iniciativa.trabajos.1.fecha_entrega_solicitada', '2027-03-18T08:00')
        ->where('iniciativa.trabajos.2.fecha_inicio_solicitada', null)
        ->where('iniciativa.trabajos.2.fecha_entrega_solicitada', '2027-03-20T18:00'));
})->with([
    'solicitud' => ['solicitud', Role::SOLICITANTE, 'solicitudes.store', 'solicitudes.show'],
    'campaña' => ['planificacion', Role::COMUNICACIONES, 'iniciativas.store', 'iniciativas.show'],
]);

test('devuelve 422 si las fechas de la iniciativa o del trabajo son inválidas', function (string $origen, string $rol, string $ruta, string $servicio, string $campo, ?string $valor, string $mensaje): void {
    $datos = ['origen' => $origen] + datosIniciativa([trabajoParaIniciativa($servicio)]);
    data_set($datos, $campo, $valor);

    $this->actingAs(usuarioIniciativas($rol))->postJson(route($ruta), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors([$campo => $mensaje]);

    $this->assertDatabaseCount('iniciativas_comunicacionales', 0);
    $this->assertDatabaseCount('trabajos_comunicacionales', 0);
})->with([
    'solicitud' => ['solicitud', Role::SOLICITANTE, 'solicitudes.store'],
    'campaña' => ['planificacion', Role::COMUNICACIONES, 'iniciativas.store'],
])->with([
    'inicio de iniciativa obligatorio' => ['video', 'fecha_inicio', null, 'Este campo es obligatorio.'],
    'finalización obligatoria' => ['video', 'fecha_finalizacion', null, 'Este campo es obligatorio.'],
    'finalización anterior al inicio' => ['video', 'fecha_finalizacion', '2027-03-18T07:59', 'La finalización debe ser igual o posterior al inicio de la iniciativa.'],
    'inicio de cobertura obligatorio' => ['cobertura', 'trabajos.0.fecha_inicio_solicitada', null, 'Este campo es obligatorio.'],
    'cobertura anterior al inicio' => ['cobertura', 'trabajos.0.fecha_inicio_solicitada', '2027-03-18T07:59', 'El trabajo debe comenzar en la fecha de inicio de la iniciativa o después.'],
    'cobertura posterior al fin' => ['cobertura', 'trabajos.0.fecha_inicio_solicitada', '2027-03-20T18:01', 'El trabajo debe comenzar en la fecha de finalización de la iniciativa o antes.'],
    'entrega de video anterior al inicio' => ['video', 'trabajos.0.fecha_entrega_solicitada', '2027-03-18T07:59', 'La entrega debe ser igual o posterior al inicio de la iniciativa.'],
    'entrega de gráfico posterior al fin' => ['producto_grafico', 'trabajos.0.fecha_entrega_solicitada', '2027-03-20T18:01', 'La entrega debe ser igual o anterior a la finalización de la iniciativa.'],
]);

test('devuelve 422 si al editar una campaña se excluye la fecha operativa de un trabajo conservado', function (string $servicio, string $campo, string $concepto): void {
    $datos = ['origen' => 'planificacion'] + datosIniciativa([trabajoParaIniciativa($servicio)]);
    $this->actingAs(usuarioIniciativas(Role::COMUNICACIONES))->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    $trabajo = $iniciativa->trabajos()->sole();
    $trabajo->forceFill([$campo => '2027-03-20 15:00:00'])->save();
    $edicion = datosEdicionIniciativa($datos, $iniciativa);
    $edicion['fecha_finalizacion'] = '2027-03-20T14:00';

    $this->putJson(route('iniciativas.update', $iniciativa), $edicion)->assertUnprocessable()
        ->assertJsonValidationErrors(['fecha_finalizacion' => "El periodo debe incluir {$concepto} del trabajo «{$trabajo->titulo}»."]);

    $this->assertDatabaseHas($iniciativa, ['fecha_finalizacion' => '2027-03-20 18:00:00']);
    $this->assertDatabaseHas($trabajo, [$campo => '2027-03-20 15:00:00']);
    expect($iniciativa->historial()->count())->toBe(1);
})->with([
    'inicio de cobertura' => ['cobertura', 'fecha_inicio_programada', 'el inicio previsto'],
    'entrega de video' => ['video', 'fecha_entrega_acordada', 'la entrega acordada'],
]);

test('registra una solicitud completa con todos los servicios y repeticiones del mismo tipo', function () {
    $usuario = usuarioIniciativas();
    $datos = datosIniciativa([
        trabajoParaIniciativa('cobertura'),
        trabajoParaIniciativa(),
        ['titulo' => 'Segundo video'] + trabajoParaIniciativa(),
        trabajoParaIniciativa('producto_grafico'),
    ]);
    $datos['creado_por'] = usuarioIniciativas()->id;
    $datos['solicitante_id'] = $datos['creado_por'];

    $respuesta = $this->actingAs($usuario)->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    $urlDetalle = '/iniciativas/'.$iniciativa->codigo;
    $respuesta->assertRedirect($urlDetalle);
    $trabajos = $iniciativa->trabajos()->orderBy('id')->get();

    expect($iniciativa->origen)->toBe(OrigenIniciativa::SOLICITUD)
        ->and($iniciativa->creado_por)->toBe($usuario->id)
        ->and($iniciativa->solicitud->solicitante_id)->toBe($usuario->id)
        ->and($iniciativa->planificacion)->toBeNull()
        ->and($trabajos)->toHaveCount(4)
        ->and($trabajos->pluck('codigo')->unique())->toHaveCount(4)
        ->and($trabajos->pluck('estado_aprobacion')->unique()->all())->toBe([CodigoEstadoAprobacion::PENDIENTE])
        ->and($trabajos->pluck('estado_ejecucion')->unique()->all())->toBe([CodigoEstadoEjecucion::SIN_INICIAR])
        ->and($trabajos[0]->detalleCobertura->momentosClave->sole()->nombre)->toBe('Apertura')
        ->and($trabajos[0]->detalleCobertura->vocerias)->toHaveCount(1)
        ->and($trabajos[0]->detalleCobertura->personasTestimonios)->toHaveCount(1)
        ->and($trabajos[1]->detalleVideo->requiere_subtitulos)->toBeTrue()
        ->and($trabajos[2]->titulo)->toBe('Segundo video')
        ->and($trabajos[2]->detalleVideo)->not->toBeNull()
        ->and($trabajos[3]->detallesGraficos)->toHaveCount(2);

    $this->get($urlDetalle)->assertInertia(fn (Assert $page) => $page
        ->component('Solicitudes/Iniciativas/show')->where('iniciativa.codigo', $iniciativa->codigo)->has('iniciativa.trabajos', 4));
    $this->get('/iniciativas/'.$iniciativa->id)->assertNotFound();
});

test('comunicaciones registra planificaciones con la fecha de ocurrencia y sin evaluación', function () {
    $usuario = usuarioIniciativas(Role::COMUNICACIONES);
    $datos = ['origen' => 'planificacion', 'planificacion' => ['fecha_ocurrencia' => '2027-03-18T09:00']] + datosIniciativa();

    $this->actingAs($usuario)->get(route('planificaciones.create'))->assertInertia(fn (Assert $page) => $page
        ->component('Solicitudes/Iniciativas/create')->has('catalogos')->has('envio'));
    $respuesta = $this->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();

    $iniciativa = IniciativaComunicacional::query()->sole();
    $trabajo = $iniciativa->trabajos()->sole();
    $respuesta->assertRedirect(route('iniciativas.show', $iniciativa));
    $this->get(route('iniciativas.show', $iniciativa))->assertInertia(fn (Assert $page) => $page
        ->where('listado.href', route('planificaciones.index')));
    expect($iniciativa->origen)->toBe(OrigenIniciativa::PLANIFICACION)
        ->and($iniciativa->solicitud)->toBeNull()
        ->and($iniciativa->planificacion->fecha_ocurrencia->format('Y-m-d H:i'))->toBe('2027-03-18 09:00')
        ->and($trabajo->estado_aprobacion)->toBe(CodigoEstadoAprobacion::ACEPTADA)
        ->and($trabajo->estado_ejecucion)->toBe(CodigoEstadoEjecucion::SIN_INICIAR)
        ->and($trabajo->evaluado_por)->toBeNull();

    $this->postJson(route('iniciativas.store'), ['origen' => 'solicitud'] + Arr::except($datos, ['planificacion']))
        ->assertConflict();
});

test('registra los destinos solicitados por video y por pieza gráfica', function (string $origen, string $rol, string $alta, string $guardado): void {
    $usuario = usuarioIniciativas($rol);
    $plataforma = Plataforma::factory()->create();
    $segundaPlataforma = Plataforma::factory()->create();
    $inactiva = Plataforma::factory()->inactivo()->create();
    $video = trabajoParaIniciativa();
    $graficos = trabajoParaIniciativa('producto_grafico');
    $video['video'] += [
        'requiere_publicacion' => true,
        'plataformas_publicacion_ids' => [(string) $plataforma->id, $segundaPlataforma->id],
        'fecha_publicacion_programada' => '2027-03-22T16:30',
    ];
    $graficos['graficos'][0] += [
        'requiere_publicacion' => true,
        'plataformas_publicacion_ids' => [$plataforma->id, $segundaPlataforma->id],
        'fecha_publicacion_programada' => '2027-03-24T07:00',
        'requiere_impresion' => true,
    ];
    $graficos['graficos'][1] += ['requiere_impresion' => true, 'cantidad_impresiones_solicitadas' => 120];
    $datos = ['origen' => $origen] + datosIniciativa([$video, $graficos]);
    if ($origen === 'planificacion') {
        $datos['planificacion'] = ['fecha_ocurrencia' => '2027-03-23T08:00'];
    }

    $this->actingAs($usuario)->get(route($alta))->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('catalogos.plataformas', fn ($opciones) => collect($opciones)->pluck('id')->contains($plataforma->id)
            && ! collect($opciones)->pluck('id')->contains($inactiva->id))
    );
    $respuesta = $this->post(route($guardado), ['datos' => json_encode($datos)])->assertSessionHasNoErrors();

    $iniciativa = IniciativaComunicacional::query()->sole();
    $respuesta->assertRedirect();
    $videoGuardado = $iniciativa->trabajos()->oldest('id')->firstOrFail()->detalleVideo;
    $this->assertDatabaseHas($videoGuardado, [
        'requiere_publicacion' => true,
        'plataforma_publicacion_id' => $plataforma->id,
        'fecha_publicacion_programada' => '2027-03-22 16:30:00',
    ]);
    $productos = $iniciativa->trabajos()->latest('id')->firstOrFail()->detallesGraficos()->orderBy('id')->get();
    $this->assertDatabaseHas($productos[0], [
        'requiere_publicacion' => true,
        'plataforma_publicacion_id' => $plataforma->id,
        'fecha_publicacion_programada' => '2027-03-24 07:00:00',
        'requiere_impresion' => true,
        'cantidad_impresiones_solicitadas' => 2,
    ]);
    $this->assertDatabaseHas($productos[1], [
        'requiere_publicacion' => false,
        'plataforma_publicacion_id' => null,
        'requiere_impresion' => true,
        'cantidad_impresiones_solicitadas' => 120,
    ]);
    $detalle = $origen === 'solicitud'
        ? route('solicitudes.show', ['codigo' => $iniciativa->codigo])
        : route('iniciativas.show', $iniciativa);
    $this->get($detalle)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('iniciativa.trabajos.0.video.fecha_publicacion_programada', '2027-03-22T16:30')
        ->where('iniciativa.trabajos.0.video.plataformas_publicacion_ids', [$plataforma->id, $segundaPlataforma->id])
        ->missing('iniciativa.trabajos.0.video.requiere_impresion')
        ->missing('iniciativa.trabajos.0.video.cantidad_impresiones_solicitadas')
        ->where('iniciativa.trabajos.1.graficos.0.plataformas_publicacion_ids', [$plataforma->id, $segundaPlataforma->id])
        ->where('iniciativa.trabajos.1.graficos.1.cantidad_impresiones_solicitadas', 120)
    );
})->with([
    'solicitud' => ['solicitud', Role::SOLICITANTE, 'solicitudes.create', 'solicitudes.store'],
    'campaña' => ['planificacion', Role::COMUNICACIONES, 'planificaciones.create', 'iniciativas.store'],
]);

test('valida los datos de impresión y publicación contra su destino y su pieza', function (): void {
    $usuario = usuarioIniciativas();
    $plataforma = Plataforma::factory()->create();
    $inactiva = Plataforma::factory()->inactivo()->create();
    $video = trabajoParaIniciativa();
    $graficos = trabajoParaIniciativa('producto_grafico');
    $video['video'] += ['requiere_publicacion' => '1'];
    $graficos['graficos'][0] += [
        'requiere_publicacion' => true,
        'plataformas_publicacion_ids' => [$inactiva->id],
        'fecha_publicacion_programada' => '2027-03-24T07:00',
        'requiere_impresion' => false,
        'cantidad_impresiones_solicitadas' => 25,
    ];
    $graficos['graficos'][1] += [
        'requiere_publicacion' => true,
        'plataformas_publicacion_ids' => [$plataforma->id, (string) $plataforma->id],
        'fecha_publicacion_programada' => '2027-03-24T07:00',
        'requiere_impresion' => true,
        'cantidad_impresiones_solicitadas' => 0,
    ];

    $this->actingAs($usuario)->postJson(route('solicitudes.store'), datosIniciativa([$video, $graficos]))
        ->assertUnprocessable()->assertJsonValidationErrors([
            'trabajos.0.video.plataformas_publicacion_ids',
            'trabajos.0.video.fecha_publicacion_programada',
            'trabajos.1.graficos.0.plataformas_publicacion_ids.0',
            'trabajos.1.graficos.0.cantidad_impresiones_solicitadas',
            'trabajos.1.graficos.1.cantidad_impresiones_solicitadas',
            'trabajos.1.graficos.1.plataformas_publicacion_ids.1',
        ]);
    $this->assertDatabaseEmpty('iniciativas_comunicacionales');
});

test('rechaza los campos de impresión en el detalle de video', function (string $campo, int|bool $valor): void {
    $usuario = usuarioIniciativas();
    $video = trabajoParaIniciativa();
    $video['video'][$campo] = $valor;

    $this->actingAs($usuario)->postJson(route('solicitudes.store'), datosIniciativa([$video]))
        ->assertUnprocessable()->assertJsonValidationErrors('trabajos.0.video');

    $this->assertDatabaseEmpty('iniciativas_comunicacionales');
})->with([
    'destino de impresión' => ['requiere_impresion', true],
    'cantidad de impresiones' => ['cantidad_impresiones_solicitadas', 5],
]);

test('permite ampliar y limpiar una publicación guardada con el formato de plataforma única', function (): void {
    $actor = usuarioIniciativas(Role::COMUNICACIONES);
    $plataforma = Plataforma::factory()->create();
    $otraPlataforma = Plataforma::factory()->create();
    $video = trabajoParaIniciativa();
    $video['video'] += [
        'requiere_publicacion' => true,
        'plataforma_publicacion_id' => $plataforma->id,
        'fecha_publicacion_programada' => '2027-03-22T16:30',
    ];
    $datos = ['origen' => 'planificacion', 'planificacion' => ['fecha_ocurrencia' => '2027-03-23T08:00']] + datosIniciativa([$video]);
    $this->actingAs($actor)->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    $plataforma->update(['activo' => false]);
    $url = route('iniciativas.update', $iniciativa);

    $edicion = datosEdicionIniciativa($datos, $iniciativa);
    $edicion['trabajos'][0]['titulo'] = 'Video actualizado';
    unset($edicion['trabajos'][0]['video']['plataforma_publicacion_id']);
    $edicion['trabajos'][0]['video']['plataformas_publicacion_ids'] = [$plataforma->id, $otraPlataforma->id];
    $this->from(route('iniciativas.edit', $iniciativa))->put($url, $edicion)->assertSessionHasNoErrors();
    $detalle = $iniciativa->trabajos()->sole()->detalleVideo;
    expect($detalle->plataformasPublicacion()->get()->modelKeys())->toBe([$plataforma->id, $otraPlataforma->id]);

    $edicion = datosEdicionIniciativa($datos, $iniciativa);
    $edicion['trabajos'][0]['video'] = ['tipo_produccion' => 'produccion', 'requiere_publicacion' => false];
    $this->put($url, $edicion)->assertSessionHasNoErrors();
    $this->assertDatabaseHas($detalle, [
        'requiere_publicacion' => false,
        'plataforma_publicacion_id' => null,
        'fecha_publicacion_programada' => null,
    ]);
    expect($detalle->plataformasPublicacion()->exists())->toBeFalse();
});

test('el listado de planificaciones muestra las actividades y filtra por su fecha de ocurrencia', function () {
    $usuario = usuarioIniciativas(Role::COMUNICACIONES);
    $efemeride = Efemeride::factory()->institucional()->create(['nombre' => 'Día de la comunidad']);
    $planificacion = IniciativaComunicacional::factory()->conPlanificacion(
        PlanificacionComunicacional::factory()->conEfemeride($efemeride)->state(['fecha_ocurrencia' => '2027-03-18 23:59:00']),
    )->create(['created_at' => '2027-03-01 12:00:00']);
    IniciativaComunicacional::factory()->conPlanificacion(
        PlanificacionComunicacional::factory()->state(['fecha_ocurrencia' => '2027-03-19 00:00:00']),
    )->create();
    IniciativaComunicacional::factory()->conSolicitud()->create();

    $this->actingAs($usuario)->get(route('planificaciones.index', ['origen' => 'solicitud']))
        ->assertInertia(fn (Assert $page) => $page->component('Solicitudes/Iniciativas/index')
            ->where('soloPlanificaciones', true)->where('puedeCrear', true)
            ->has('iniciativas.data', 2)
            ->where('modulos', fn ($modulos) => collect($modulos)->contains('url', route('planificaciones.index'))));

    $this->get(route('planificaciones.index', ['desde' => '2027-03-18', 'hasta' => '2027-03-18']))
        ->assertInertia(fn (Assert $page) => $page->has('iniciativas.data', 1)
            ->where('iniciativas.data.0.id', $planificacion->id)
            ->where('iniciativas.data.0.fecha_ocurrencia', '2027-03-18T23:59')
            ->where('iniciativas.data.0.efemeride', 'Día de la comunidad'));
});

test('editar una planificación conserva el trabajo que ya tiene responsable', function (): void {
    $usuario = usuarioIniciativas(Role::COMUNICACIONES);
    $datos = ['origen' => 'planificacion', 'planificacion' => ['fecha_ocurrencia' => '2027-03-18T09:00']]
        + datosIniciativa([trabajoParaIniciativa(), ['titulo' => 'Segundo trabajo'] + trabajoParaIniciativa()]);
    $this->actingAs($usuario)->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    $asignado = $iniciativa->trabajos()->orderByDesc('id')->firstOrFail();
    $this->put(route('trabajos.asignaciones.update', ['trabajo' => $asignado->codigo]), [
        'responsables_ids' => [$usuario->id],
        'responsable_principal_id' => $usuario->id,
        'version' => (int) $iniciativa->historial()->max('id'),
    ])->assertSessionHasNoErrors()->assertRedirect();
    $edicion = datosEdicionIniciativa($datos, $iniciativa);
    unset($edicion['trabajos'][1]);

    $this->putJson(route('iniciativas.update', $iniciativa), $edicion)
        ->assertUnprocessable()->assertJsonValidationErrors(['trabajos' => 'No puedes retirar un trabajo con responsables activos.']);

    $this->assertNotSoftDeleted($asignado);
    expect($asignado->asignaciones()->activas()->sole()->usuario_id)->toBe($usuario->id);
});

test('los usuarios sin el rol de comunicaciones no pueden acceder a las planificaciones', function (string $rol) {
    $usuario = usuarioIniciativas($rol);
    $planificacion = IniciativaComunicacional::factory()->conPlanificacion()->create();
    $archivo = Archivo::factory()->create();

    $this->actingAs($usuario)->get(route('planificaciones.index'))->assertForbidden();
    $this->get(route('planificaciones.create'))->assertForbidden();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('modulos', fn ($modulos) => collect($modulos)->doesntContain('url', route('planificaciones.index'))));
    $this->get(route('iniciativas.show', $planificacion))->assertForbidden();
    $this->get(route('iniciativas.edit', $planificacion))->assertForbidden();
    $this->get(route('iniciativas.descargar', [$planificacion, $archivo]))->assertForbidden();
    $this->putJson(route('iniciativas.update', $planificacion), [])->assertForbidden();
    $this->patchJson(route('iniciativas.cancelar', $planificacion), ['motivo' => 'Motivo de prueba'])->assertForbidden();
    $this->postJson(route('iniciativas.store'), ['origen' => 'planificacion'] + datosIniciativa())->assertForbidden();
    $this->assertDatabaseCount(IniciativaComunicacional::class, 1);
})->with([Role::ADMINISTRADOR, Role::SOLICITANTE, 'solo_lectura']);

test('procesa los archivos y enlaces del formulario multipart y hace idempotente el reenvío', function () {
    $usuario = usuarioIniciativas();
    $datos = datosIniciativa();
    $datos['proyecto_id'] = '';
    $datos['archivos'] = [['uso_archivo_id' => usoAdjuntoIniciativas(), 'url_externa' => 'https://example.test/material']];
    $datos['trabajos'][0]['archivos'] = [['uso_archivo_id' => usoAdjuntoIniciativas('referencia_visual')]];
    $envio = [
        'datos' => json_encode($datos, JSON_THROW_ON_ERROR),
        'trabajos' => [['archivos' => [['archivo' => imagenAdjuntaIniciativa('referencia.png')]]]],
    ];

    $this->actingAs($usuario)->post(route('iniciativas.store'), $envio)->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    $archivo = $iniciativa->trabajos()->sole()->asociacionesArchivos()->sole()->archivo;

    expect($iniciativa->asociacionesArchivos()->sole()->archivo->url_externa)->toBe('https://example.test/material')
        ->and($archivo->nombre_original)->toBe('referencia.png')
        ->and($archivo->ruta_archivo)->not->toContain('referencia.png')
        ->and($archivo->hash_sha256)->toMatch('/^[a-f0-9]{64}$/');
    Storage::disk('local')->assertExists($archivo->ruta_archivo);

    $this->post(route('iniciativas.store'), $envio)->assertRedirect(route('iniciativas.show', $iniciativa));
    $this->assertDatabaseCount(IniciativaComunicacional::class, 1);
    $this->assertDatabaseCount(Archivo::class, 2);

    $this->get(route('iniciativas.descargar', [$iniciativa, $archivo]))->assertDownload('referencia.png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->get(route('iniciativas.show', $iniciativa))->assertInertia(fn (Assert $page) => $page
        ->where('iniciativa.trabajos.0.adjuntos.0.nombre', 'referencia.png')
        ->missing('iniciativa.trabajos.0.adjuntos.0.ruta_archivo')
        ->missing('iniciativa.trabajos.0.adjuntos.0.disco'));
});

test('rechaza datos incompletos, ramas de detalle erróneas y catálogos inactivos', function (string $caso, string $campo) {
    $datos = datosIniciativa();
    match ($caso) {
        'sin trabajos' => $datos['trabajos'] = [],
        'detalle incorrecto' => $datos['trabajos'][0] = Arr::except($datos['trabajos'][0], 'video') + ['cobertura' => trabajoParaIniciativa('cobertura')['cobertura']],
        'fechas invertidas' => $datos['trabajos'][0] = array_replace_recursive(trabajoParaIniciativa('cobertura'), ['cobertura' => ['fecha_fin_actividad' => '2027-03-18T08:00']]),
        'proyecto inactivo' => $datos['proyecto_id'] = Proyecto::factory()->create(['activo' => false])->id,
        'servicio inactivo' => TipoServicio::query()->where('id', $datos['trabajos'][0]['tipo_servicio_id'])->update(['activo' => false]),
    };

    $this->actingAs(usuarioIniciativas())->postJson(route('iniciativas.store'), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors($campo);
    $this->assertDatabaseCount(IniciativaComunicacional::class, 0);
    $this->assertDatabaseCount(TrabajoComunicacional::class, 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with([
    ['sin trabajos', 'trabajos'],
    ['detalle incorrecto', 'trabajos.0.video'],
    ['fechas invertidas', 'trabajos.0.cobertura.fecha_fin_actividad'],
    ['proyecto inactivo', 'proyecto_id'],
    ['servicio inactivo', 'trabajos.0.tipo_servicio_id'],
]);

test('rechaza extensiones peligrosas, discordancia de contenido y tamaños totales excesivos', function (string $caso, string $campo) {
    $datos = datosIniciativa();
    $carga = match ($caso) {
        'extensión' => UploadedFile::fake()->create('contenido.exe', 1, 'application/pdf'),
        'contenido' => UploadedFile::fake()->create('contenido.png', 1, 'application/pdf'),
        'tamaño' => UploadedFile::fake()->create('contenido.pdf', 2, 'application/pdf'),
    };
    config(['iniciativas.adjuntos.max_total_kb' => 1]);
    $datos['archivos'] = [['uso_archivo_id' => usoAdjuntoIniciativas(), 'archivo' => $carga]];

    $this->actingAs(usuarioIniciativas())->postJson(route('iniciativas.store'), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors($campo);
    $this->assertDatabaseCount(Archivo::class, 0);
    $this->assertDatabaseCount(IniciativaComunicacional::class, 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with([
    ['extensión', 'archivos.0.archivo'],
    ['contenido', 'archivos.0.archivo'],
    ['tamaño', 'archivos'],
]);

test('aplica los requisitos de adjuntos del catálogo por etapa, uso y ámbito', function () {
    $datos = datosIniciativa([trabajoParaIniciativa('cobertura')]);
    $uso = usoAdjuntoIniciativas('agenda');
    TipoServicioUsoArchivo::query()->where('uso_archivo_id', $uso)->update(['cantidad_minima' => 1]);

    $this->actingAs(usuarioIniciativas())->postJson(route('iniciativas.store'), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors('trabajos.0.archivos');

    $datos['trabajos'][0]['archivos'] = [['uso_archivo_id' => $uso, 'url_externa' => 'https://example.test/agenda']];
    $this->postJson(route('iniciativas.store'), $datos)->assertUnprocessable()->assertJsonValidationErrors('trabajos.0.archivos.0.url_externa');

    $datos['trabajos'][0]['archivos'][0]['url_externa'] = 'javascript:alert(1)';
    $this->postJson(route('iniciativas.store'), $datos)->assertUnprocessable()->assertJsonValidationErrors('trabajos.0.archivos.0.url_externa');
    $this->assertDatabaseCount(IniciativaComunicacional::class, 0);
});

test('los solicitantes ven únicamente sus solicitudes y no pueden planificar ni acceder a archivos ajenos', function () {
    $usuario = usuarioIniciativas();
    $otro = usuarioIniciativas();
    $ajena = IniciativaComunicacional::factory()->for($otro, 'creador')
        ->conSolicitud(Solicitud::factory()->for($otro, 'solicitante'))->create();
    $propia = IniciativaComunicacional::factory()->for($usuario, 'creador')
        ->conSolicitud(Solicitud::factory()->for($usuario, 'solicitante'))->create();
    $archivo = Archivo::factory()->create();

    $this->actingAs($usuario)->get(route('solicitudes.index', ['solicitante_id' => $otro->id]))->assertInertia(fn (Assert $page) => $page
        ->component('Solicitudes/MisSolicitudes/index')->has('solicitudes.data', 1)
        ->where('solicitudes.data.0.codigo', $propia->codigo)
        ->where('modulos', fn ($modulos) => collect($modulos)->contains('url', route('solicitudes.index'))));
    $this->get(route('iniciativas.show', $propia))->assertInertia(fn (Assert $page) => $page
        ->where('iniciativa.id', $propia->id)->where('listado.href', route('solicitudes.index')));
    $this->get(route('solicitudes.create'))->assertInertia(fn (Assert $page) => $page->component('Solicitudes/MisSolicitudes/create'));
    $this->get(route('iniciativas.show', $ajena))->assertForbidden();
    $this->get(route('iniciativas.edit', $ajena))->assertForbidden();
    $this->putJson(route('iniciativas.update', $ajena), [])->assertForbidden();
    $this->patchJson(route('iniciativas.cancelar', $ajena), ['motivo' => 'Motivo ficticio'])->assertForbidden();
    $this->get(route('iniciativas.descargar', [$ajena, $archivo]))->assertForbidden();
    $this->get(route('iniciativas.descargar', [$propia, $archivo]))->assertNotFound();
    $this->postJson(route('iniciativas.store'), ['origen' => 'planificacion'] + datosIniciativa())->assertForbidden();
});

test('el permiso de iniciativas propias limita la visibilidad aunque el rol pueda ver todas las solicitudes', function () {
    $usuario = usuarioIniciativas();
    $permiso = Permission::query()->where('nombre', 'solicitudes.ver_todas')->sole();
    $usuario->roles()->sole()->permissions()->attach($permiso);
    $ajena = IniciativaComunicacional::factory()->conSolicitud()->create();

    $this->actingAs($usuario)->get(route('solicitudes.index'))->assertInertia(fn (Assert $page) => $page
        ->has('solicitudes.data', 0));
    $this->get(route('iniciativas.show', $ajena))->assertForbidden();
    $this->get(route('solicitudes.todas'))->assertForbidden();
});

test('los roles de lectura y los usuarios desactivados respetan los límites del módulo', function () {
    $lector = usuarioIniciativas('solo_lectura');
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->create();
    $datos = datosIniciativa();

    $this->actingAs($lector)->get(route('iniciativas.show', $iniciativa))->assertInertia(fn (Assert $page) => $page
        ->where('iniciativa.puede_editar', false)->where('iniciativa.puede_cancelar', false)
        ->where('listado.href', route('solicitudes.todas')));
    $this->get(route('solicitudes.create'))->assertForbidden();
    $this->postJson(route('iniciativas.store'), $datos)->assertForbidden();
    $this->putJson(route('iniciativas.update', $iniciativa), [])->assertForbidden();
    $this->patchJson(route('iniciativas.cancelar', $iniciativa), ['motivo' => 'Motivo ficticio'])->assertForbidden();

    $desactivado = usuarioIniciativas('administrador');
    $desactivado->forceFill(['is_active' => false])->save();
    $this->actingAs($desactivado)->getJson(route('solicitudes.todas'))->assertForbidden();
    $this->actingAs($desactivado)->postJson(route('iniciativas.store'), $datos)->assertForbidden();
});

test('busca, filtra por estados del mismo trabajo y pagina desde el servidor', function () {
    $usuario = usuarioIniciativas('comunicaciones');
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create(['nombre_actividad' => 'Feria de prueba']);
    TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->deCobertura()->create();
    TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->deVideo()->enCurso()->create();
    IniciativaComunicacional::factory()->count(16)->conSolicitud()->create();

    $this->actingAs($usuario)->get(route('solicitudes.todas'))->assertInertia(fn (Assert $page) => $page
        ->has('iniciativas.data', 15)->where('iniciativas.total', 17));
    $this->get(route('solicitudes.todas', [
        'buscar' => 'Feria de prueba',
        'tipo_servicio_id' => TipoServicio::query()->where('codigo', 'video')->sole()->id,
        'estado_aprobacion' => 'aceptada',
        'estado_ejecucion' => 'en_curso',
        'solicitante_id' => $iniciativa->solicitud->solicitante_id,
    ]))->assertInertia(fn (Assert $page) => $page->has('iniciativas.data', 1)->where('iniciativas.data.0.id', $iniciativa->id));
    $this->get(route('solicitudes.todas', [
        'buscar' => $iniciativa->codigo, 'estado_aprobacion' => 'pendiente', 'estado_ejecucion' => 'en_curso',
    ]))->assertInertia(fn (Assert $page) => $page->has('iniciativas.data', 0));
});

test('edita conservando identificadores, origen y adjuntos salvo retiro explícito', function () {
    $usuario = usuarioIniciativas();
    $datos = datosIniciativa([trabajoParaIniciativa('producto_grafico')]);
    $datos['archivos'] = [
        ['uso_archivo_id' => usoAdjuntoIniciativas(), 'archivo' => imagenAdjuntaIniciativa('conservar.png')],
        ['uso_archivo_id' => usoAdjuntoIniciativas(), 'archivo' => imagenAdjuntaIniciativa('retirar.png')],
    ];
    $this->actingAs($usuario)->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    $trabajo = $iniciativa->trabajos()->sole();
    $productos = $trabajo->detallesGraficos()->orderBy('id')->get();
    [$conservar, $retirar] = $iniciativa->asociacionesArchivos()->with('archivo')->orderBy('id')->get()->all();
    $edicion = datosEdicionIniciativa($datos, $iniciativa);
    $edicion['nombre_actividad'] = 'Feria actualizada';
    $edicion['trabajos'][0]['graficos'][0]['id'] = $productos[0]->id;
    $edicion['trabajos'][0]['graficos'][0]['cantidad_piezas'] = 3;
    $edicion['trabajos'][0]['graficos'][1]['id'] = $productos[1]->id;
    $edicion['archivos_eliminados'] = [$retirar->id];
    $edicion['creado_por'] = usuarioIniciativas()->id;

    $this->get(route('iniciativas.edit', $iniciativa))->assertInertia(fn (Assert $page) => $page
        ->component('Solicitudes/Iniciativas/edit')->where('listado.href', route('solicitudes.index'))
        ->has('iniciativa.adjuntos', 2)->where('iniciativa.version', $edicion['version']));
    $this->post(route('iniciativas.update', $iniciativa), ['_method' => 'PUT', 'datos' => json_encode($edicion, JSON_THROW_ON_ERROR)])
        ->assertSessionHasNoErrors()->assertRedirect(route('iniciativas.show', $iniciativa));

    expect($iniciativa->refresh()->nombre_actividad)->toBe('Feria actualizada')
        ->and($iniciativa->creado_por)->toBe($usuario->id)
        ->and($iniciativa->origen)->toBe(OrigenIniciativa::SOLICITUD)
        ->and($iniciativa->trabajos()->sole()->id)->toBe($trabajo->id)
        ->and($productos[0]->refresh()->cantidad_piezas)->toBe(3)
        ->and($iniciativa->asociacionesArchivos()->sole()->id)->toBe($conservar->id);
    Storage::disk('local')->assertExists($conservar->archivo->ruta_archivo);
    Storage::disk('local')->assertMissing($retirar->archivo->ruta_archivo);

    $this->putJson(route('iniciativas.update', $iniciativa), $edicion)->assertUnprocessable()->assertJsonValidationErrors('version');
});

test('impide modificar el origen y reasignar trabajos, detalles o adjuntos de otra iniciativa', function () {
    $usuario = usuarioIniciativas();
    $datos = datosIniciativa([trabajoParaIniciativa('producto_grafico')]);
    $datos['archivos'] = [['uso_archivo_id' => usoAdjuntoIniciativas(), 'archivo' => imagenAdjuntaIniciativa('archivo.png')]];
    $this->actingAs($usuario)->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();
    $this->post(route('iniciativas.store'), ['envio' => (string) Str::uuid()] + $datos)->assertSessionHasNoErrors();
    [$propia, $otra] = IniciativaComunicacional::query()->orderBy('id')->get()->all();
    $edicion = datosEdicionIniciativa($datos, $propia);
    $url = route('iniciativas.update', $propia);

    $this->putJson($url, ['origen' => 'planificacion'] + $edicion)->assertUnprocessable()->assertJsonValidationErrors('origen');

    $manipulada = $edicion;
    $manipulada['trabajos'][0]['id'] = $otra->trabajos()->sole()->id;
    $this->putJson($url, $manipulada)->assertUnprocessable()->assertJsonValidationErrors('trabajos.0.id');

    $manipulada = $edicion;
    $manipulada['trabajos'][0]['graficos'][0]['id'] = $otra->trabajos()->sole()->detallesGraficos()->firstOrFail()->id;
    $this->putJson($url, $manipulada)->assertUnprocessable()->assertJsonValidationErrors('trabajos.0.graficos.0.id');

    $this->putJson($url, ['archivos_eliminados' => [$otra->asociacionesArchivos()->sole()->id]] + $edicion)
        ->assertUnprocessable()->assertJsonValidationErrors('archivos_eliminados');

    expect($otra->asociacionesArchivos()->count())->toBe(1);
    $this->get(route('iniciativas.descargar', [$propia, $otra->asociacionesArchivos()->sole()->archivo]))->assertNotFound();
});

test('cancela trabajos elegibles, conserva archivos y rechaza ediciones y cancelaciones posteriores', function () {
    $usuario = usuarioIniciativas();
    $datos = datosIniciativa();
    $datos['archivos'] = [['uso_archivo_id' => usoAdjuntoIniciativas(), 'archivo' => imagenAdjuntaIniciativa('archivo.png')]];
    $this->actingAs($usuario)->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    $archivo = $iniciativa->asociacionesArchivos()->sole()->archivo;
    $url = route('iniciativas.cancelar', $iniciativa);

    $this->patchJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('motivo');
    $this->patch($url, ['motivo' => 'Se movió el evento'])->assertRedirect(route('iniciativas.show', $iniciativa));

    $trabajo = $iniciativa->trabajos()->sole();
    expect($trabajo->estado_aprobacion)->toBe(CodigoEstadoAprobacion::RETIRADA)
        ->and($trabajo->estado_ejecucion)->toBe(CodigoEstadoEjecucion::CANCELADO)
        ->and($trabajo->cancelado_por)->toBe($usuario->id)
        ->and($trabajo->motivo_cancelacion)->toBe('Se movió el evento')
        ->and($iniciativa->historial()->where('accion', 'trabajo_cancelado')->count())->toBe(1);
    Storage::disk('local')->assertExists($archivo->ruta_archivo);
    $this->get(route('iniciativas.descargar', [$iniciativa, $archivo]))->assertDownload('archivo.png');
    $this->putJson(route('iniciativas.update', $iniciativa), [])->assertForbidden();
    $this->patchJson($url, ['motivo' => 'Otro motivo'])->assertForbidden();
});

test('revierte los datos y limpia los archivos si el registro falla después de subirlos', function () {
    $datos = datosIniciativa();
    $datos['archivos'] = [['uso_archivo_id' => usoAdjuntoIniciativas(), 'archivo' => imagenAdjuntaIniciativa('subida.png')]];
    HistorialIniciativa::creating(fn () => throw new RuntimeException('Fallo de persistencia simulado'));

    $this->actingAs(usuarioIniciativas())->post(route('iniciativas.store'), $datos)->assertServerError();

    foreach (['iniciativas_comunicacionales', 'solicitudes', 'trabajos_comunicacionales', 'detalles_video', 'archivos', 'iniciativa_archivo'] as $tabla) {
        $this->assertDatabaseCount($tabla, 0);
    }
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('una actualización fallida limpia la carga nueva y conserva el archivo que se iba a retirar', function () {
    $usuario = usuarioIniciativas();
    $datos = datosIniciativa();
    $datos['archivos'] = [['uso_archivo_id' => usoAdjuntoIniciativas(), 'archivo' => imagenAdjuntaIniciativa('anterior.png')]];
    $this->actingAs($usuario)->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();

    $iniciativa = IniciativaComunicacional::query()->sole();
    $original = $iniciativa->asociacionesArchivos()->sole();
    $ruta = $original->archivo->ruta_archivo;
    $edicion = datosEdicionIniciativa($datos, $iniciativa);
    $edicion['nombre_actividad'] = 'Cambio fallido';
    $edicion['archivos_eliminados'] = [$original->id];
    $edicion['archivos'] = [['uso_archivo_id' => usoAdjuntoIniciativas(), 'archivo' => imagenAdjuntaIniciativa('nuevo.png')]];
    HistorialIniciativa::creating(fn () => throw new RuntimeException('Fallo de persistencia simulado'));

    $this->post(route('iniciativas.update', $iniciativa), ['_method' => 'PUT'] + $edicion)->assertServerError();

    expect($iniciativa->refresh()->nombre_actividad)->toBe($datos['nombre_actividad'])
        ->and($iniciativa->asociacionesArchivos()->sole()->id)->toBe($original->id)
        ->and(Storage::disk('local')->allFiles())->toBe([$ruta]);
});

test('conserva la fecha de planificación al asociar y retirar su efeméride', function () {
    $efemeride = Efemeride::factory()->create();
    $datos = [
        'origen' => 'planificacion',
        'planificacion' => ['efemerides_id' => $efemeride->id, 'fecha_ocurrencia' => '2027-03-18T09:00'],
    ] + datosIniciativa();
    $this->actingAs(usuarioIniciativas('comunicaciones'))
        ->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();

    $iniciativa = IniciativaComunicacional::query()->sole();
    $this->assertDatabaseHas($iniciativa->planificacion, ['efemerides_id' => $efemeride->id]);

    $edicion = datosEdicionIniciativa($datos, $iniciativa);
    $edicion['planificacion']['efemerides_id'] = null;
    $this->put(route('iniciativas.update', $iniciativa), $edicion)->assertSessionHasNoErrors();
    $this->assertDatabaseHas($iniciativa->planificacion, ['efemerides_id' => null, 'fecha_ocurrencia' => '2027-03-18 09:00:00']);
});

test('guarda las entidades participantes de una cobertura y permite vaciar el campo al editar', function () {
    $entidades = "Alcaldía municipal\nRed comunitaria\nFundación Horizonte";
    $datos = datosIniciativa([trabajoParaIniciativa('cobertura')]);
    $datos['trabajos'][0]['cobertura']['entidades_participantes'] = $entidades;

    $this->actingAs(usuarioIniciativas())->post(route('iniciativas.store'), [
        'datos' => json_encode($datos, JSON_THROW_ON_ERROR),
    ])->assertSessionHasNoErrors();

    $iniciativa = IniciativaComunicacional::query()->sole();
    $detalle = $iniciativa->trabajos()->sole()->detalleCobertura;
    $this->assertDatabaseHas($detalle, ['entidades_participantes' => $entidades]);
    $this->get(route('iniciativas.edit', $iniciativa))->assertInertia(fn (Assert $page) => $page
        ->where('iniciativa.trabajos.0.cobertura.entidades_participantes', $entidades));

    $edicion = datosEdicionIniciativa($datos, $iniciativa);
    $edicion['trabajos'][0]['cobertura']['entidades_participantes'] = '';
    $this->post(route('iniciativas.update', $iniciativa), [
        '_method' => 'PUT', 'datos' => json_encode($edicion, JSON_THROW_ON_ERROR),
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas($detalle, ['entidades_participantes' => null]);
});

test('rechaza con 422 las entidades participantes que no sean texto válido', function (mixed $entidades, string $mensaje) {
    $datos = datosIniciativa([trabajoParaIniciativa('cobertura')]);
    $datos['trabajos'][0]['cobertura']['entidades_participantes'] = $entidades;

    $this->actingAs(usuarioIniciativas())->postJson(route('iniciativas.store'), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors(['trabajos.0.cobertura.entidades_participantes' => $mensaje]);
    $this->assertDatabaseEmpty(IniciativaComunicacional::class);
})->with([
    'lista en lugar de texto' => [['Red comunitaria'], 'Ingresa un texto válido.'],
    'texto demasiado largo' => [str_repeat('a', 10001), 'El valor supera el límite de 10000.'],
]);

test('admite sede y reunión para cobertura híbrida y limpia la sede al cambiar a virtual', function () {
    $this->seed([DepartamentosGeograficosSeeder::class, MunicipiosSeeder::class]);
    $municipio = Municipio::query()->firstOrFail();
    $virtual = ModalidadCobertura::query()->where('nombre', 'Virtual')->sole();
    $hibrida = ModalidadCobertura::query()->where('nombre', 'Híbrida')->sole();
    $datos = datosIniciativa([trabajoParaIniciativa('cobertura')]);
    $datos['trabajos'][0]['cobertura'] = [
        'modalidad_id' => $hibrida->id,
        'municipio_id' => $municipio->id,
        'lugar_evento' => 'Salón comunal',
        'direccion' => 'Frente a la alcaldía',
        'enlace_ubicacion' => 'https://example.test/mapa',
        'enlace_reunion_virtual' => 'https://example.test/reunion',
    ] + $datos['trabajos'][0]['cobertura'];

    $this->actingAs(usuarioIniciativas())->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    $detalle = $iniciativa->trabajos()->sole()->detalleCobertura;
    $this->assertDatabaseHas($detalle, ['municipio_id' => $municipio->id, 'enlace_reunion_virtual' => 'https://example.test/reunion']);

    $edicion = datosEdicionIniciativa($datos, $iniciativa);
    $edicion['trabajos'][0]['cobertura']['modalidad_id'] = $virtual->id;
    $this->putJson(route('iniciativas.update', $iniciativa), $edicion)->assertUnprocessable()
        ->assertJsonValidationErrors(['trabajos.0.cobertura.municipio_id', 'trabajos.0.cobertura.enlace_ubicacion']);

    $edicion['trabajos'][0]['cobertura'] = Arr::except($edicion['trabajos'][0]['cobertura'], ['municipio_id', 'lugar_evento', 'direccion', 'enlace_ubicacion']);
    $this->put(route('iniciativas.update', $iniciativa), $edicion)->assertSessionHasNoErrors();
    $this->assertDatabaseHas($detalle, [
        'modalidad_id' => $virtual->id, 'municipio_id' => null, 'lugar_evento' => null,
        'direccion' => null, 'enlace_ubicacion' => null, 'enlace_reunion_virtual' => 'https://example.test/reunion',
    ]);
});

test('rechaza el enlace de reunión en modalidad presencial y el campo retirado de historias', function () {
    $datos = datosIniciativa([trabajoParaIniciativa('cobertura')]);
    $cobertura = &$datos['trabajos'][0]['cobertura'];
    $cobertura['modalidad_id'] = ModalidadCobertura::query()->where('nombre', 'Presencial')->sole()->id;
    $cobertura['enlace_reunion_virtual'] = 'https://example.test/reunion';

    $this->actingAs(usuarioIniciativas())->postJson(route('iniciativas.store'), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors('trabajos.0.cobertura.enlace_reunion_virtual');
    unset($cobertura['enlace_reunion_virtual']);
    $cobertura['historias_relevantes'] = 'Historia del evento';
    $this->postJson(route('iniciativas.store'), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors('trabajos.0.cobertura');
    $this->assertDatabaseEmpty(IniciativaComunicacional::class);
});

test('admite nota conceptual, agenda, línea gráfica, logotipos y guion, con un máximo de 50 MB por archivo', function () {
    $datos = datosIniciativa([trabajoParaIniciativa('cobertura'), trabajoParaIniciativa()]);
    $datos['archivos'] = [
        ['uso_archivo_id' => usoAdjuntoIniciativas('linea_grafica'), 'archivo' => UploadedFile::fake()->create('linea.pdf', 51200, 'application/pdf')],
        ['uso_archivo_id' => usoAdjuntoIniciativas('logotipo'), 'archivo' => imagenAdjuntaIniciativa('logo.png')],
    ];
    $datos['trabajos'][0]['archivos'] = [
        ['uso_archivo_id' => usoAdjuntoIniciativas('nota_conceptual'), 'archivo' => UploadedFile::fake()->create('nota.pdf', 40, 'application/pdf')],
        ['uso_archivo_id' => usoAdjuntoIniciativas('agenda'), 'archivo' => UploadedFile::fake()->create('programa.pdf', 20, 'application/pdf')],
    ];
    $datos['trabajos'][1]['archivos'] = [[
        'uso_archivo_id' => usoAdjuntoIniciativas('guion'),
        'archivo' => UploadedFile::fake()->create('guion.docx', 38, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
    ]];
    $datos['trabajos'][1]['video'] += ['formato_video' => 'WebM', 'resolucion' => '1440 × 1080', 'relacion_aspecto' => '2.39:1'];

    $this->actingAs(usuarioIniciativas())->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    $trabajos = $iniciativa->trabajos()->orderBy('id')->get();
    expect($iniciativa->asociacionesArchivos()->count())->toBe(2)
        ->and($trabajos[0]->asociacionesArchivos()->count())->toBe(2)
        ->and($trabajos[1]->asociacionesArchivos()->sole()->archivo->nombre_original)->toBe('guion.docx');
    $this->assertDatabaseHas($trabajos[1]->detalleVideo, ['formato_video' => 'WebM', 'resolucion' => '1440 × 1080', 'relacion_aspecto' => '2.39:1']);

    $datos['envio'] = (string) Str::uuid();
    $datos['archivos'][0]['archivo'] = UploadedFile::fake()->create('linea.pdf', 51201, 'application/pdf');
    $this->postJson(route('iniciativas.store'), $datos)->assertUnprocessable()->assertJsonValidationErrors('archivos.0.archivo');
    $this->assertDatabaseCount(IniciativaComunicacional::class, 1);
});

test('guarda productos sin dimensiones y con medidas personalizadas y permite cambiar al catálogo en edición', function () {
    $trabajo = trabajoParaIniciativa('producto_grafico');
    $trabajo['graficos'] = [
        ['cantidad_piezas' => 1],
        ['cantidad_piezas' => 2, 'ancho_personalizado' => '21.50', 'alto_personalizado' => '29.70', 'unidad_medida_personalizada' => 'cm'],
    ];
    $datos = datosIniciativa([$trabajo]);
    $this->actingAs(usuarioIniciativas())->post(route('iniciativas.store'), $datos)->assertSessionHasNoErrors();
    $iniciativa = IniciativaComunicacional::query()->sole();
    [$sinMedidas, $personalizado] = $iniciativa->trabajos()->sole()->detallesGraficos()->orderBy('id')->get();
    $this->assertDatabaseHas($sinMedidas, ['dimensiones_id' => null, 'ancho_personalizado' => null]);
    $this->assertDatabaseHas($personalizado, ['dimensiones_id' => null, 'ancho_personalizado' => '21.50', 'alto_personalizado' => '29.70', 'unidad_medida_personalizada' => 'cm']);

    $dimension = DimensionProducto::query()->firstOrFail();
    $edicion = datosEdicionIniciativa($datos, $iniciativa);
    $edicion['trabajos'][0]['graficos'] = [
        ['id' => $sinMedidas->id, 'cantidad_piezas' => 1],
        ['id' => $personalizado->id, 'cantidad_piezas' => 2, 'dimensiones_id' => $dimension->id],
    ];
    $this->put(route('iniciativas.update', $iniciativa), $edicion)->assertSessionHasNoErrors();
    $this->assertDatabaseHas($personalizado, [
        'dimensiones_id' => $dimension->id, 'ancho_personalizado' => null, 'alto_personalizado' => null, 'unidad_medida_personalizada' => null,
    ]);
});

test('rechaza medidas incompletas, inválidas o combinadas con una dimensión del catálogo', function () {
    $trabajo = trabajoParaIniciativa('producto_grafico');
    $dimension = $trabajo['graficos'][0]['dimensiones_id'];
    $trabajo['graficos'] = [
        ['cantidad_piezas' => 1, 'ancho_personalizado' => '21.50'],
        ['cantidad_piezas' => 2, 'dimensiones_id' => $dimension, 'ancho_personalizado' => '0', 'alto_personalizado' => '29.705', 'unidad_medida_personalizada' => 'metros'],
    ];

    $this->actingAs(usuarioIniciativas())->postJson(route('iniciativas.store'), datosIniciativa([$trabajo]))
        ->assertUnprocessable()->assertJsonValidationErrors([
            'trabajos.0.graficos.0.alto_personalizado', 'trabajos.0.graficos.0.unidad_medida_personalizada',
            'trabajos.0.graficos.1.dimensiones_id', 'trabajos.0.graficos.1.ancho_personalizado',
            'trabajos.0.graficos.1.alto_personalizado', 'trabajos.0.graficos.1.unidad_medida_personalizada',
        ]);
    $this->assertDatabaseEmpty(IniciativaComunicacional::class);
});

test('registra una solicitud a nombre de la cuenta autenticada y muestra sus estados', function () {
    $usuario = usuarioIniciativas();
    $otro = usuarioIniciativas();
    $datos = datosIniciativa();
    $datos['solicitante_id'] = $otro->id;

    $respuesta = $this->actingAs($usuario)->post(route('solicitudes.store'), $datos);
    $solicitud = $usuario->solicitudesComunicacionales()->sole();

    $url = route('solicitudes.show', ['codigo' => $solicitud->iniciativa->codigo]);
    $respuesta->assertSessionHasNoErrors()->assertRedirect($url);

    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->component('Solicitudes/MisSolicitudes/show')
        ->where('iniciativa.trabajos.0.estado_aprobacion', 'pendiente')
        ->where('iniciativa.trabajos.0.estado_ejecucion', 'sin_iniciar')
        ->where('trabajosAccesibles', [])
        ->where('seguimientoTrabajos', []));
});

test('el listado personal y la ficha excluyen solicitudes de otra cuenta', function () {
    $usuario = usuarioIniciativas();
    $otro = usuarioIniciativas();
    $propia = IniciativaComunicacional::factory()
        ->for($usuario, 'creador')
        ->conSolicitud(Solicitud::factory()->for($usuario, 'solicitante'))
        ->create();
    $ajena = IniciativaComunicacional::factory()
        ->for($otro, 'creador')
        ->conSolicitud(Solicitud::factory()->for($otro, 'solicitante'))
        ->create();

    $this->actingAs($usuario)->get(route('solicitudes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Solicitudes/MisSolicitudes/index')
            ->has('solicitudes.data', 1)
            ->where('solicitudes.data.0.codigo', $propia->codigo)
            ->where('puedeVerTodas', false)
            ->where('modulos', fn ($modulos) => collect($modulos)->where('grupo', 'Solicitudes')->pluck('url')->all() === [route('solicitudes.index')]));

    $this->get(route('solicitudes.show', ['codigo' => $ajena->codigo]))
        ->assertNotFound();
    $this->get(route('solicitudes.todas'))->assertForbidden();
});

test('las vistas genéricas de iniciativas se retiran aunque exista su módulo anterior', function () {
    $usuario = usuarioIniciativas(Role::COMUNICACIONES);
    $modulo = Modulo::query()->where('ruta', 'solicitudes.index')->sole();
    $modulo->replicate()->fill(['ruta' => 'iniciativas.index'])->save();

    $this->actingAs($usuario)->get('/iniciativas')->assertMethodNotAllowed();
    $this->get('/iniciativas/crear')->assertNotFound();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('modulos', fn ($modulos) => collect($modulos)->doesntContain('url', url('/iniciativas'))));
});

test('comunicaciones entra al listado general desde una sola opción del menú', function () {
    $usuario = usuarioIniciativas(Role::COMUNICACIONES);
    $propia = IniciativaComunicacional::factory()
        ->for($usuario, 'creador')
        ->conSolicitud(Solicitud::factory()->for($usuario, 'solicitante'))
        ->create();
    $ajena = IniciativaComunicacional::factory()->conSolicitud()->create();
    IniciativaComunicacional::factory()->conPlanificacion()->create();

    $modulo = Modulo::query()->where('ruta', 'solicitudes.index')->sole();
    $modulo->update(['nombre' => 'Mis solicitudes']);
    foreach (['solicitudes.todas', 'solicitudes.aprobaciones.index'] as $ruta) {
        $modulo->replicate()->fill(['ruta' => $ruta])->save();
    }

    $this->actingAs($usuario)->get(route('solicitudes.todas', ['origen' => 'planificacion']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Solicitudes/Iniciativas/index')
            ->has('iniciativas.data', 2)
            ->where('navegacionSolicitudes.puedeVerPropias', true)
            ->where('iniciativas.data.0.puede_revisar', true)
            ->where('modulos', fn ($modulos) => collect($modulos)->where('grupo', 'Solicitudes')->pluck('url', 'nombre')->all() === [
                'Solicitudes' => route('solicitudes.todas'),
                'Calendario de actividades' => route('calendario.index'),
            ]));

    $this->get(route('solicitudes.todas', ['buscar' => $ajena->codigo]))
        ->assertInertia(fn (Assert $page) => $page->has('iniciativas.data', 1)->where('iniciativas.data.0.id', $ajena->id));

    $this->get(route('solicitudes.index'))->assertInertia(fn (Assert $page) => $page
        ->component('Solicitudes/MisSolicitudes/index')
        ->has('solicitudes.data', 1)
        ->where('solicitudes.data.0.codigo', $propia->codigo)
        ->where('puedeVerTodas', true));
});

test('el rol de solo lectura conserva el listado general con acceso al detalle y sin acciones de gestión', function () {
    $solicitud = IniciativaComunicacional::factory()->conSolicitud()->create();
    TrabajoComunicacional::factory()->for($solicitud, 'iniciativa')->pendiente()->create();

    $this->actingAs(usuarioIniciativas('solo_lectura'))->get(route('solicitudes.todas'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('modulos', fn ($modulos) => collect($modulos)->contains('url', route('solicitudes.todas')))
            ->where('navegacionSolicitudes.puedeVerPropias', false)
            ->where('iniciativas.data.0.puede_revisar', false)
            ->where('iniciativas.data.0.puede_editar', false)
            ->where('iniciativas.data.0.puede_cancelar', false)
            ->where('puedeCrear', false));
    $this->get(route('iniciativas.show', $solicitud))->assertOk();
});

test('ordena las tarjetas de solicitudes por revisión, correcciones y fecha de decisión antes de paginar', function () {
    $this->travelTo(now()->setDate(2027, 3, 19));
    $usuario = usuarioIniciativas(Role::COMUNICACIONES);
    $solicitante = usuarioIniciativas();
    $proyecto = Proyecto::factory()->create();
    $solicitudes = IniciativaComunicacional::factory()
        ->conSolicitud(Solicitud::factory()->for($solicitante, 'solicitante'))
        ->state(['nombre_actividad' => 'Jornada comunitaria']);
    $pendiente = $solicitudes->for($proyecto)->create(['created_at' => '2027-03-01 08:00:00']);
    $correcciones = $solicitudes->create(['created_at' => '2027-03-02 08:00:00']);
    $aprobada = $solicitudes->create(['created_at' => '2027-03-04 08:00:00']);
    $rechazada = $solicitudes->create(['created_at' => '2027-03-03 08:00:00']);
    $solicitudes->count(12)->create(['created_at' => '2027-03-05 08:00:00']);

    TrabajoComunicacional::factory()->for($pendiente, 'iniciativa')->enRevision()->create([
        'fecha_entrega_solicitada' => '2027-03-27 09:00:00',
    ]);
    TrabajoComunicacional::factory()->for($pendiente, 'iniciativa')->aceptado()->create([
        'fecha_entrega_solicitada' => '2027-03-28 09:00:00',
        'fecha_entrega_acordada' => '2027-03-25 09:00:00',
    ]);
    TrabajoComunicacional::factory()->for($correcciones, 'iniciativa')->requiereCambios()->create();
    TrabajoComunicacional::factory()->for($aprobada, 'iniciativa')->aceptado()->create(['fecha_evaluacion' => '2027-03-15 09:00:00']);
    TrabajoComunicacional::factory()->for($rechazada, 'iniciativa')->rechazado()->create(['fecha_evaluacion' => '2027-03-16 09:00:00']);
    IniciativaComunicacional::factory()->conSolicitud()->create(['nombre_actividad' => 'Feria de salud']);

    $this->actingAs($usuario)->get(route('solicitudes.todas', ['buscar' => 'Jornada']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('iniciativas.data', 15)
            ->where('iniciativas.total', 16)
            ->where('iniciativas.next_page_url', route('solicitudes.todas', ['buscar' => 'Jornada', 'page' => 2]))
            ->where('iniciativas.data.0.codigo', $pendiente->codigo)
            ->where('iniciativas.data.0.grupo_aprobacion', 'pendientes_revision')
            ->where('iniciativas.data.0.proyecto', $proyecto->nombre)
            ->where('iniciativas.data.0.persona', $solicitante->name)
            ->where('iniciativas.data.0.fecha_limite', '2027-03-25T09:00')
            ->where('iniciativas.data.1.codigo', $correcciones->codigo)
            ->where('iniciativas.data.1.grupo_aprobacion', 'esperando_correcciones')
            ->where('iniciativas.data.2.codigo', $rechazada->codigo)
            ->where('iniciativas.data.2.grupo_aprobacion', 'resueltas')
            ->where('iniciativas.data.3.codigo', $aprobada->codigo)
            ->where('iniciativas.data.4.grupo_aprobacion', 'otras'));
});

test('comunicaciones resuelve únicamente los trabajos evaluables de la solicitud', function (CodigoEstadoAprobacion $decision, ?string $motivo) {
    $revisor = usuarioIniciativas(Role::COMUNICACIONES);
    $solicitante = usuarioIniciativas();
    $iniciativa = IniciativaComunicacional::factory()->for($solicitante, 'creador')
        ->conSolicitud(Solicitud::factory()->for($solicitante, 'solicitante'))->create();
    $fabrica = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa');
    $pendiente = $fabrica->pendiente()->create();
    $enRevision = $fabrica->enRevision()->create();
    $retirado = $fabrica->retirado()->create();
    $parametros = ['iniciativa' => $iniciativa->codigo];
    $version = (int) $iniciativa->historial()->max('id');
    $urlResolver = route('solicitudes.aprobaciones.resolver', $parametros);
    $urlDetalle = route('solicitudes.aprobaciones.show', $parametros);
    $datos = ['decision' => $decision->value, 'motivo' => $motivo, 'version' => $version];

    $this->actingAs($revisor)->get($urlDetalle)->assertInertia(fn (Assert $page) => $page
        ->where('evaluacion.cantidad', 2)->where('evaluacion.version', $version)
        ->where('listado.href', route('solicitudes.todas'))
        ->where('trabajosAccesibles', []));
    $this->patch($urlResolver, $datos)->assertSessionHasNoErrors()->assertRedirect($urlDetalle);

    foreach ([$pendiente, $enRevision] as $trabajo) {
        $trabajo->refresh();

        expect($trabajo->estado_aprobacion)->toBe($decision)
            ->and($trabajo->evaluado_por)->toBe($revisor->id)
            ->and($trabajo->fecha_evaluacion)->not->toBeNull()
            ->and($trabajo->motivo_rechazo)->toBe($motivo);
    }

    expect($retirado->refresh()->estado_aprobacion)->toBe(CodigoEstadoAprobacion::RETIRADA);
    $disponibles = $iniciativa->trabajos()->disponiblesParaEjecucion()->orderBy('id')->pluck('id')->all();
    $esperados = $decision === CodigoEstadoAprobacion::ACEPTADA ? [$pendiente->id, $enRevision->id] : [];
    expect($disponibles)->toBe($esperados);

    $this->get($urlDetalle)->assertInertia(fn (Assert $page) => $page
        ->where('evaluacion.cantidad', 0)
        ->where('trabajosAccesibles', fn ($ids) => collect($ids)->sort()->values()->all() === $esperados));

    $this->patchJson($urlResolver, $datos)->assertUnprocessable()->assertJsonValidationErrors('version');
    expect($iniciativa->historial()->count())->toBe(2);

    $this->get(route('solicitudes.aprobaciones.index'))->assertInertia(fn (Assert $page) => $page
        ->has('solicitudes.data', 0));
    $this->actingAs($solicitante)->get(route('solicitudes.show', ['codigo' => $iniciativa->codigo]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('iniciativa.trabajos.0.estado_aprobacion', $decision->value)
            ->where('iniciativa.trabajos.0.motivo_rechazo', $motivo));
})->with([
    'aprobación' => [CodigoEstadoAprobacion::ACEPTADA, null],
    'rechazo' => [CodigoEstadoAprobacion::RECHAZADA, 'El equipo tiene un compromiso previo.'],
]);

test('la bandeja admite la longitud del buscador y excluye iniciativas sin solicitud enviada', function () {
    $nombre = str_repeat('a', 255);
    $solicitud = IniciativaComunicacional::factory()->conSolicitud()->create(['nombre_actividad' => $nombre]);
    $planificacion = IniciativaComunicacional::factory()->conPlanificacion()->create(['nombre_actividad' => $nombre]);
    $sinSolicitud = IniciativaComunicacional::factory()->deSolicitud()->create(['nombre_actividad' => $nombre]);

    foreach ([$solicitud, $planificacion, $sinSolicitud] as $iniciativa) {
        TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->pendiente()->create();
    }

    $this->actingAs(usuarioIniciativas(Role::COMUNICACIONES))
        ->get(route('solicitudes.aprobaciones.index', ['buscar' => $nombre]))
        ->assertInertia(fn (Assert $page) => $page->component('Solicitudes/Aprobaciones/index')
            ->has('solicitudes.data', 1)->where('solicitudes.data.0.id', $solicitud->id)
            ->where('solicitudes.data.0.trabajos_evaluables', 1)
            ->where('modulos', fn ($modulos) => collect($modulos)->doesntContain('url', route('solicitudes.aprobaciones.index'))));

    foreach ([$planificacion, $sinSolicitud] as $iniciativa) {
        $parametros = ['iniciativa' => $iniciativa->codigo];
        $this->get(route('solicitudes.aprobaciones.show', $parametros))->assertForbidden();
        $this->patchJson(route('solicitudes.aprobaciones.resolver', $parametros), [
            'decision' => 'aceptada', 'version' => 0,
        ])->assertForbidden();
    }
});

test('el rechazo exige un motivo antes de modificar los trabajos', function () {
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    $trabajo = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->pendiente()->create();

    $this->actingAs(usuarioIniciativas(Role::COMUNICACIONES))
        ->patchJson(route('solicitudes.aprobaciones.resolver', ['iniciativa' => $iniciativa->codigo]), [
            'decision' => 'rechazada', 'version' => 0, 'motivo' => '   ',
        ])->assertUnprocessable()->assertJsonValidationErrors('motivo');

    expect($trabajo->refresh()->estado_aprobacion)->toBe(CodigoEstadoAprobacion::PENDIENTE);
    expect($iniciativa->historial()->exists())->toBeFalse();
});

test('solo comunicaciones tiene acceso a la bandeja y a las decisiones de solicitudes', function (string $rol) {
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    $parametros = ['iniciativa' => $iniciativa->codigo];

    $this->actingAs(usuarioIniciativas($rol))->get(route('solicitudes.aprobaciones.index'))->assertForbidden();
    $this->get(route('solicitudes.aprobaciones.show', $parametros))->assertForbidden();
    $this->patchJson(route('solicitudes.aprobaciones.resolver', $parametros), [
        'decision' => 'aceptada', 'version' => 0,
    ])->assertForbidden();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('modulos', fn ($modulos) => collect($modulos)->doesntContain('url', route('solicitudes.aprobaciones.index'))));
})->with([Role::ADMINISTRADOR, Role::SOLICITANTE, 'solo_lectura']);

test('administración puede consultar solicitudes y sus acciones son de solo lectura', function () {
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->pendiente()->create();

    $this->actingAs(usuarioIniciativas(Role::ADMINISTRADOR))->get(route('iniciativas.show', $iniciativa))
        ->assertInertia(fn (Assert $page) => $page->where('iniciativa.puede_editar', false)
            ->where('iniciativa.puede_cancelar', false)->missing('evaluacion'));

    $this->get(route('solicitudes.create'))->assertForbidden();
    $this->postJson(route('solicitudes.store'), datosIniciativa())->assertForbidden();
    $this->get(route('iniciativas.edit', $iniciativa))->assertForbidden();
    $this->putJson(route('iniciativas.update', $iniciativa), [])->assertForbidden();
    $this->patchJson(route('iniciativas.cancelar', $iniciativa), ['motivo' => 'Motivo de prueba.'])->assertForbidden();
});
