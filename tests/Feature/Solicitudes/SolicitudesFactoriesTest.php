<?php

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Enums\Solicitudes\EstadoPublicacion;
use App\Enums\Solicitudes\OrientacionVideo;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Enums\Solicitudes\TipoAlmacenamiento;
use App\Enums\Solicitudes\UnidadMedida;
use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Archivos\IniciativaArchivo;
use App\Models\Solicitudes\Archivos\RecursoComunicacional;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Catalogos\DimensionProducto;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use App\Models\Solicitudes\Catalogos\TipoProducto;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Models\Solicitudes\Trabajos\DetalleVideo;
use App\Models\Solicitudes\Trabajos\MomentoClave;
use App\Models\Solicitudes\Trabajos\PersonaTestimonio;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\Solicitudes\Trabajos\VoceriaInstitucional;
use App\Models\User;
use Database\Seeders\Solicitudes\DimensionProductoSeeder;
use Database\Seeders\Solicitudes\ModalidadCoberturaSeeder;
use Database\Seeders\Solicitudes\PlataformaSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoCoberturaSeeder;
use Database\Seeders\Solicitudes\TipoProductoSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Database\Seeders\Solicitudes\TipoServicioUsoArchivoSeeder;
use Database\Seeders\Solicitudes\UsoArchivoSeeder;
use Illuminate\Support\Carbon;

test('construye una solicitud con los tres tipos de trabajo y sus detalles', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, ModalidadCoberturaSeeder::class, TipoCoberturaSeeder::class, TipoProductoSeeder::class, DimensionProductoSeeder::class]);
    $creador = User::factory()->create();
    $solicitante = User::factory()->create();
    $tipoCobertura = TipoCobertura::query()->where('nombre', 'Fotográfica')->firstOrFail();

    $iniciativa = IniciativaComunicacional::factory()
        ->for($creador, 'creador')
        ->conSolicitud(Solicitud::factory()->for($solicitante, 'solicitante'))
        ->has(TrabajoComunicacional::factory()->deCobertura()->has(
            DetalleCobertura::factory()->virtual()
                ->hasAttached($tipoCobertura, [], 'tiposCobertura')
                ->has(MomentoClave::factory(), 'momentosClave')
                ->has(VoceriaInstitucional::factory(), 'vocerias')
                ->has(PersonaTestimonio::factory(), 'personasTestimonios'),
            'detalleCobertura',
        ), 'trabajos')
        ->has(TrabajoComunicacional::factory()->deVideo()->has(DetalleVideo::factory()->vertical()->deEdicion(), 'detalleVideo'), 'trabajos')
        ->has(TrabajoComunicacional::factory()->deProductoGrafico()->has(DetalleProductoGrafico::factory()->digital(), 'detallesGraficos'), 'trabajos')
        ->create();

    $iniciativa->load(['solicitud', 'planificacion', 'trabajos.tipoServicio', 'trabajos.detalleCobertura', 'trabajos.detalleVideo', 'trabajos.detallesGraficos']);
    $trabajos = $iniciativa->trabajos->keyBy(fn (TrabajoComunicacional $trabajo) => $trabajo->tipoServicio->codigo->value);
    expect($iniciativa->origen)->toBe(OrigenIniciativa::SOLICITUD);
    expect($iniciativa->creado_por)->toBe($creador->id);
    expect($iniciativa->solicitud->solicitante_id)->toBe($solicitante->id);
    expect($iniciativa->solicitud->fecha_envio->gte($iniciativa->created_at))->toBeTrue();
    expect($iniciativa->planificacion)->toBeNull();
    expect($trabajos)->toHaveCount(3);
    $this->assertDatabaseCount('users', 2);

    $cobertura = $trabajos['cobertura']->detalleCobertura->load(['modalidad', 'momentosClave', 'tiposCobertura', 'vocerias', 'personasTestimonios']);
    expect($cobertura->modalidad->nombre)->toBe('Virtual');
    expect($cobertura->lugar_evento)->toBeNull();
    expect($cobertura->municipio_id)->toBeNull();
    expect($cobertura->momentosClave->sole()->fecha_inicio->equalTo($cobertura->fecha_inicio_evento))->toBeTrue();
    expect($cobertura->tiposCobertura->sole()->is($tipoCobertura))->toBeTrue();
    expect($cobertura->vocerias)->toHaveCount(1);
    expect($cobertura->personasTestimonios->sole()->dato_contacto)->toEndWith('@example.test');

    $video = $trabajos['video']->detalleVideo;
    expect($video->orientacion)->toBe(OrientacionVideo::VERTICAL);
    expect($video->resolucion)->toBe('1080x1920');
    expect($video->relacion_aspecto)->toBe('9:16');
    expect($video->requiere_grabacion)->toBeFalse();
    expect($trabajos['producto_grafico']->detallesGraficos->sole()->cantidad_piezas)->toBeGreaterThan(0);
});

test('compone una planificación con efeméride, responsable y entregables pendientes', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $proyecto = Proyecto::factory()->inactivo()->create();
    $efemeride = Efemeride::factory()->noRecurrente()->for($proyecto, 'proyecto')->create(['fecha' => '2027-03-15']);
    $responsable = User::factory()->create();

    $iniciativa = IniciativaComunicacional::factory()
        ->for($proyecto, 'proyecto')
        ->recycle($responsable)
        ->conPlanificacion(PlanificacionComunicacional::factory()->conEfemeride($efemeride))
        ->has(TrabajoComunicacional::factory()->aceptado()->prioridadAlta()
            ->has(AsignacionTrabajo::factory()->principal(), 'asignaciones')
            ->has(EntregableTrabajo::factory()->count(2)->pendiente(), 'entregables'), 'trabajos')
        ->create();

    $iniciativa->load(['solicitud', 'planificacion', 'trabajos.asignaciones', 'trabajos.entregables']);
    $trabajo = $iniciativa->trabajos->sole();
    expect($proyecto->activo)->toBeFalse();
    expect($efemeride->es_recurrente)->toBeFalse();
    expect($iniciativa->origen)->toBe(OrigenIniciativa::PLANIFICACION);
    expect($iniciativa->solicitud)->toBeNull();
    expect($iniciativa->planificacion->efemerides_id)->toBe($efemeride->id);
    expect($iniciativa->planificacion->fecha_ocurrencia->toDateString())->toBe('2027-03-15');
    expect($trabajo->estado_aprobacion)->toBe(CodigoEstadoAprobacion::ACEPTADA);
    expect($trabajo->asignaciones->sole()->usuario_id)->toBe($responsable->id);
    expect($trabajo->entregables->pluck('estado_ejecucion')->all())->toBe([
        CodigoEstadoEjecucion::SIN_INICIAR, CodigoEstadoEjecucion::SIN_INICIAR,
    ]);
    $this->assertDatabaseCount('users', 1);
});

test('compone un video terminado con archivo final y publicación registrada', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, PlataformaSeeder::class, UsoArchivoSeeder::class, TipoServicioUsoArchivoSeeder::class]);
    $autor = User::factory()->create();

    $trabajo = TrabajoComunicacional::factory()->recycle($autor)->deVideo()->terminado()
        ->has(DetalleVideo::factory()->horizontal(), 'detalleVideo')
        ->has(AsignacionTrabajo::factory()->colaborador(), 'asignaciones')
        ->has(EntregableTrabajo::factory()->terminado()->paraPublicacion()
            ->has(EntregableArchivo::factory()->visibleAlSolicitante(), 'asociacionesArchivos')
            ->has(Publicacion::factory()->publicada(), 'publicaciones'), 'entregables')
        ->create();

    $entregable = $trabajo->entregables()->sole();
    $adjunto = $entregable->asociacionesArchivos()->with(['archivo', 'usoArchivo'])->sole();
    $publicacion = $entregable->publicaciones()->sole();
    expect($trabajo->fecha_finalizacion->gte($trabajo->fecha_inicio_real))->toBeTrue();
    expect($adjunto->usoArchivo->codigo)->toBe('video_final');
    expect($adjunto->archivo->mime_type)->toBe('video/mp4');
    expect($adjunto->es_interno)->toBeFalse();
    expect($publicacion->estado)->toBe(EstadoPublicacion::PUBLICADA);
    expect($publicacion->publicado_por)->toBe($autor->id);
    expect($publicacion->fecha_publicacion)->not->toBeNull();
    expect($publicacion->url_publicacion)->toStartWith('https://comunicaciones.example.test/');
    $this->assertDatabaseCount('users', 1);
});

test('relaciona varios productos gráficos con entregables, impresión y versiones lineales', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, TipoProductoSeeder::class, DimensionProductoSeeder::class, UsoArchivoSeeder::class, TipoServicioUsoArchivoSeeder::class]);
    $trabajo = TrabajoComunicacional::factory()->deProductoGrafico()
        ->has(DetalleProductoGrafico::factory()->digital(), 'detallesGraficos')
        ->has(DetalleProductoGrafico::factory()->impreso(), 'detallesGraficos')
        ->create();
    $impreso = $trabajo->detallesGraficos()->whereRelation('tipoProducto', 'nombre', 'Afiche')->sole();
    $entregable = EntregableTrabajo::factory()->for($impreso, 'detalleGrafico')->paraImpresion()->create();
    $usoImpresion = UsoArchivo::query()->where('codigo', 'archivo_impresion')->firstOrFail();

    $editable = EntregableArchivo::factory()->for($entregable, 'entregable')->create();
    $revision = EntregableArchivo::factory()->siguienteDe($editable)->create();
    $tercera = EntregableArchivo::factory()->siguienteDe($revision)->create()->refresh();
    $archivoImpresion = EntregableArchivo::factory()->for($entregable, 'entregable')->for($usoImpresion, 'usoArchivo')->create();

    expect($trabajo->detallesGraficos()->count())->toBe(2);
    expect($entregable->trabajo_id)->toBe($trabajo->id);
    expect($entregable->cantidad_impresiones)->toBeGreaterThan(0);
    expect($editable->version)->toBe(1);
    expect($editable->version_anterior_id)->toBeNull();
    expect($revision->version)->toBe(2);
    expect($revision->uso_archivo_id)->toBe($editable->uso_archivo_id);
    expect($revision->entregable_id)->toBe($editable->entregable_id);
    expect($revision->version_anterior_id)->toBe($editable->id);
    expect($revision->archivo()->sole()->extension)->toBe('psd');
    expect($tercera->version)->toBe(3);
    expect($tercera->entregable->is($entregable))->toBeTrue();
    expect($tercera->usoArchivo->is($editable->usoArchivo))->toBeTrue();
    expect($tercera->versionAnterior->is($revision))->toBeTrue();
    expect($editable->versionSiguiente->is($revision))->toBeTrue();
    expect($revision->versionSiguiente->is($tercera))->toBeTrue();
    expect($tercera->versionSiguiente)->toBeNull();
    expect($tercera->archivo->extension)->toBe('psd');
    expect($tercera->archivo->is($revision->archivo))->toBeFalse();
    expect($archivoImpresion->archivo()->sole()->mime_type)->toBe('application/pdf');
    expect(fn () => EntregableArchivo::factory()->siguienteDe($editable))->toThrow(InvalidArgumentException::class, 'última de la cadena');
});

test('genera estados de aprobación coherentes y deriva las fechas del envío', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));
    $creador = User::factory()->create();
    $iniciativa = IniciativaComunicacional::factory()->recycle($creador)
        ->conSolicitud(Solicitud::factory()->state(['fecha_envio' => now()->subDays(2)]))
        ->has(TrabajoComunicacional::factory()->aceptado(), 'trabajos')
        ->has(TrabajoComunicacional::factory()->terminado()->rechazado(), 'trabajos')
        ->has(TrabajoComunicacional::factory()->enRevision(), 'trabajos')
        ->create();

    $iniciativa->load('solicitud');
    $trabajos = $iniciativa->trabajos()->get();
    [$aceptado, $rechazado, $enRevision] = $trabajos->sortBy('id')->values()->all();
    expect($aceptado->fecha_evaluacion->gte($iniciativa->solicitud->fecha_envio))->toBeTrue();
    expect($rechazado->estado_aprobacion)->toBe(CodigoEstadoAprobacion::RECHAZADA);
    expect($rechazado->estado_ejecucion)->toBe(CodigoEstadoEjecucion::SIN_INICIAR);
    expect($rechazado->fecha_finalizacion)->toBeNull();
    expect($rechazado->motivo_rechazo)->not->toBeNull();
    expect($enRevision->estado_aprobacion)->toBe(CodigoEstadoAprobacion::EN_REVISION);
    expect($enRevision->evaluado_por)->toBeNull();

    $vencido = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->recycle($creador)->vencido()->create();
    $cancelado = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->recycle($creador)->enCurso()->cancelado()->create();
    expect($vencido->estaVencido())->toBeTrue();
    expect($vencido->estado_ejecucion)->toBe(CodigoEstadoEjecucion::SIN_INICIAR);
    expect($cancelado->estado_aprobacion)->toBe(CodigoEstadoAprobacion::ACEPTADA);
    expect($cancelado->cancelado_por)->toBe($creador->id);
    expect($cancelado->fecha_cancelacion->gte($cancelado->fecha_evaluacion))->toBeTrue();
});

test('reutiliza relaciones explícitas y avisa cuando falta un catálogo', function () {
    $iniciativa = IniciativaComunicacional::factory()->institucional()->create();

    expect(fn () => TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->create())
        ->toThrow(RuntimeException::class, 'SolicitudesSeeder');

    $tipo = TipoServicio::query()->create(['nombre' => 'Video', 'codigo' => CodigoTipoServicio::VIDEO]);
    $prioridad = Prioridad::factory()->inactivo()->create();
    $trabajo = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->for($tipo, 'tipoServicio')->for($prioridad, 'prioridad')->create();
    expect($trabajo->prioridad_id)->toBe($prioridad->id);
    expect($trabajo->tipo_servicio_id)->toBe($tipo->id);
    expect($iniciativa->proyecto_id)->toBeNull();
    expect($iniciativa->solicitud()->exists())->toBeFalse();
    expect(fn () => Solicitud::factory()->for(IniciativaComunicacional::factory()->dePlanificacion(), 'iniciativa')->create())
        ->toThrow(InvalidArgumentException::class, 'origen solicitud');
});

test('protege las asignaciones activas al reutilizar un trabajo y un usuario', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $trabajo = TrabajoComunicacional::factory()->create();
    $usuario = User::factory()->create();
    $asignaciones = AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->for($usuario, 'usuario');

    expect(fn () => $asignaciones->count(2)->create())->toThrow(InvalidArgumentException::class, 'asignación activa');
    $this->assertDatabaseEmpty(AsignacionTrabajo::class);

    $anterior = $asignaciones->principal()->desasignada()->create();
    $actual = $asignaciones->principal()->activa()->create();
    expect($anterior->fecha_desasignacion->gte($anterior->fecha_asignacion))->toBeTrue();
    expect($anterior->desasignado_por)->toBe($anterior->asignado_por);
    expect($actual->esAsignacionActiva())->toBeTrue();
    expect(fn () => AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->principal()->create())
        ->toThrow(InvalidArgumentException::class, 'responsable principal activo');
});

test('alinea los comentarios y el historial con el entregable sin modificar el trabajo', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $entregable = EntregableTrabajo::factory()->terminado()->paraPublicacionEImpresion()->create();
    $trabajo = $entregable->trabajo()->sole();

    $comentario = ComentarioIniciativa::factory()->deEntregable($entregable)->visibleAlSolicitante()->create();
    $historial = HistorialIniciativa::factory()->aprobacion($trabajo)->deEntregable($entregable)->create();

    expect($comentario->entregable_id)->toBe($entregable->id);
    expect($comentario->trabajo_id)->toBe($trabajo->id);
    expect($comentario->iniciativa_id)->toBe($trabajo->iniciativa_id);
    expect($comentario->es_interno)->toBeFalse();
    expect($historial->iniciativa_id)->toBe($trabajo->iniciativa_id);
    expect($historial->valores_nuevos)->toBe(['estado_aprobacion' => 'aceptada']);
    expect($trabajo->refresh()->estado_aprobacion)->toBe(CodigoEstadoAprobacion::PENDIENTE);
});

test('crea archivos de metadatos y reutiliza el mismo archivo entre asociaciones', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, UsoArchivoSeeder::class]);
    $archivo = Archivo::factory()->video()->externo()->create();
    $trabajo = TrabajoComunicacional::factory()->deVideo()->create();
    $usoVideo = UsoArchivo::query()->where('codigo', 'video_original')->firstOrFail();

    $adjunto = TrabajoArchivo::factory()->for($trabajo, 'trabajo')->for($usoVideo, 'usoArchivo')->for($archivo, 'archivo')->create();
    $contexto = IniciativaArchivo::factory()->for($trabajo->iniciativa()->sole(), 'iniciativa')->create();
    $recurso = RecursoComunicacional::factory()->institucional()->inactivo()->for($contexto->archivo()->sole(), 'archivo')->create();

    expect($archivo->tipo_almacenamiento)->toBe(TipoAlmacenamiento::ENLACE_EXTERNO);
    expect($archivo->url_externa)->toStartWith('https://archivos.example.test/');
    expect($archivo->ruta_archivo)->toBeNull();
    expect($archivo->disco)->toBeNull();
    expect($adjunto->archivo_id)->toBe($archivo->id);
    expect($contexto->usoArchivo()->sole()->codigo)->toBe('contexto');
    expect($contexto->archivo()->sole()->hash_sha256)->toHaveLength(64);
    expect($recurso->archivo_id)->toBe($contexto->archivo_id);
    $this->assertDatabaseCount('archivos', 2);
});

test('prepara catálogos administrables sin requerir los seeders', function () {
    $dimension = DimensionProducto::factory()->create();
    $producto = TipoProducto::factory()->inactivo()->create();
    $plataforma = Plataforma::factory()->create();
    $efemeride = Efemeride::factory()->institucional()->inactivo()->create();

    expect($dimension->unidad_medida)->toBe(UnidadMedida::CENTIMETROS);
    expect($dimension->ancho)->toBeGreaterThan(0);
    expect($producto->activo)->toBeFalse();
    expect($plataforma->activo)->toBeTrue();
    expect($efemeride->proyecto_id)->toBeNull();
    expect($efemeride->activo)->toBeFalse();
    $this->assertDatabaseEmpty(Proyecto::class);
});

test('la programación limpia los datos de publicación y una publicación final genera un entregable terminado', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, PlataformaSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

    $programada = Publicacion::factory()->publicada()->programada()->create();
    $publicada = Publicacion::factory()->publicada()->create();

    expect($programada->fecha_programada->isFuture())->toBeTrue();
    expect($programada->fecha_publicacion)->toBeNull();
    expect($programada->publicado_por)->toBeNull();
    expect($programada->url_publicacion)->toBeNull();
    expect($publicada->entregable()->sole()->estado_ejecucion)->toBe(CodigoEstadoEjecucion::TERMINADO);
});
