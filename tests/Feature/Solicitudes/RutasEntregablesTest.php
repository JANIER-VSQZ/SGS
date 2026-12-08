<?php

use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\HistorialService;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed([AccessControlSeeder::class, SolicitudesSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));
});

function usuarioParaRutasEntregables(string $rol = Role::COMUNICACIONES): User
{
    $perfil = Role::query()->where('nombre', $rol)->sole();

    return User::factory()->hasAttached($perfil, [], 'roles')->create();
}

function trabajoParaRutasEntregables(?User $responsable = null, ?IniciativaComunicacional $iniciativa = null): TrabajoComunicacional
{
    $trabajo = TrabajoComunicacional::factory()
        ->for($iniciativa ?? IniciativaComunicacional::factory()->conSolicitud(), 'iniciativa')
        ->deVideo()->enCurso()->create();

    if ($responsable !== null) {
        AsignacionTrabajo::factory()->for($trabajo, 'trabajo')->for($responsable, 'usuario')->principal()->activa()->create();
    }

    return $trabajo;
}

function versionParaRutasEntregables(TrabajoComunicacional $trabajo): int
{
    return (int) $trabajo->iniciativa->historial()->max('id');
}

/** @return array{trabajo: string, entregable: int} */
function parametrosParaRutasEntregables(TrabajoComunicacional $trabajo, EntregableTrabajo $entregable): array
{
    return ['trabajo' => $trabajo->codigo, 'entregable' => $entregable->id];
}

test('el alta HTTP actualiza el detalle de trabajo y permite abrir el enlace por una ruta autorizada', function (): void {
    $actor = usuarioParaRutasEntregables();
    $trabajo = trabajoParaRutasEntregables($actor);
    $otro = trabajoParaRutasEntregables(iniciativa: $trabajo->iniciativa);
    $uso = UsoArchivo::query()->where('codigo', 'video_final')->sole();
    $detalle = route('trabajos.show', ['trabajo' => $trabajo->codigo, 'desde' => 'mis']);
    $enlace = 'https://archivos.example.test/video-final';

    $this->actingAs($actor)->from($detalle)->post(
        route('trabajos.entregables.store', ['trabajo' => $trabajo->codigo]),
        [
            'version' => versionParaRutasEntregables($trabajo),
            'envio' => (string) Str::uuid(),
            'nombre' => 'Video final',
            'se_publica' => '1',
            'se_imprime' => '0',
            'se_entrega' => '0',
            'archivos' => [['uso_archivo_id' => $uso->id, 'url_externa' => $enlace, 'es_interno' => '0']],
        ],
    )->assertRedirect($detalle)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    $entregable = $trabajo->entregables()->sole();
    $adjunto = $entregable->asociacionesArchivos()->sole();
    $this->get($detalle)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->component('Solicitudes/Trabajos/show')
        ->where('desdeMisTrabajos', true)
        ->where('puedeCrearEntregable', true)
        ->where('trabajo.version', versionParaRutasEntregables($trabajo))
        ->where('entregables.0.id', $entregable->id)
        ->where('entregables.0.destinos.publicacion', 'pendiente')
        ->where('entregables.0.permisos.editar', true)
        ->where('entregables.0.archivos.0.descargable', true)
        ->missing('entregables.0.archivos.0.url_externa')
        ->where('usosEntregable.0.id', $uso->id)
        ->where('usosEntregable.0.permite_enlace_externo', true)
    );

    $this->get(route('trabajos.entregables.descargar', parametrosParaRutasEntregables($trabajo, $entregable) + ['adjunto' => $adjunto->id]))
        ->assertRedirect($enlace)->assertHeader('Referrer-Policy', 'no-referrer');
    $this->get(route('trabajos.entregables.descargar', parametrosParaRutasEntregables($otro, $entregable) + ['adjunto' => $adjunto->id]))
        ->assertNotFound();
});

test('la edición multipart guarda el archivo y el lector puede descargarlo sin poder eliminar el producto', function (): void {
    Storage::fake('local');
    $actor = usuarioParaRutasEntregables();
    $lector = usuarioParaRutasEntregables('solo_lectura');
    $trabajo = trabajoParaRutasEntregables($actor);
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $otro = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $uso = UsoArchivo::query()->where('codigo', 'video_final')->sole();
    $parametros = parametrosParaRutasEntregables($trabajo, $entregable);
    $detalle = route('trabajos.show', ['trabajo' => $trabajo->codigo]);

    $this->actingAs($actor)->from($detalle)->post(route('trabajos.entregables.update', $parametros + ['_method' => 'PUT']), [
        'version' => versionParaRutasEntregables($trabajo),
        'nombre' => 'Video con archivo local',
        'se_publica' => '1',
        'se_imprime' => '0',
        'se_entrega' => '0',
        'archivos' => [[
            'uso_archivo_id' => $uso->id,
            'archivo' => UploadedFile::fake()->create('video.mp4', 20, 'video/mp4'),
            'es_interno' => '0',
        ]],
    ])->assertRedirect($detalle)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    $adjunto = $entregable->asociacionesArchivos()->sole();
    $this->assertDatabaseHas($entregable, ['nombre' => 'Video con archivo local']);
    Storage::disk('local')->assertExists($adjunto->archivo->ruta_archivo);
    $this->actingAs($lector)->get(route('trabajos.entregables.descargar', $parametros + ['adjunto' => $adjunto->id]))
        ->assertDownload('video.mp4')->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('trabajos.entregables.descargar', parametrosParaRutasEntregables($trabajo, $otro) + ['adjunto' => $adjunto->id]))
        ->assertNotFound();
    $this->deleteJson(route('trabajos.entregables.destroy', $parametros), ['version' => versionParaRutasEntregables($trabajo)])
        ->assertForbidden();
    $this->assertNotSoftDeleted($entregable);

    $this->actingAs($actor)->from($detalle)->delete(route('trabajos.entregables.destroy', $parametros), [
        'version' => versionParaRutasEntregables($trabajo),
    ])->assertRedirect($detalle)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');
    $this->assertSoftDeleted($entregable);
});

test('el detalle oculta productos y eventos de entregables al revocar su permiso de consulta', function (): void {
    $actor = usuarioParaRutasEntregables();
    $lector = usuarioParaRutasEntregables('solo_lectura');
    $permiso = Permission::query()->where('nombre', 'entregables.ver')->sole();
    $lector->roles()->sole()->permissions()->detach($permiso->id);
    $trabajo = trabajoParaRutasEntregables($actor);
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $historial = app(HistorialService::class);
    $eventoTrabajo = $historial->registrarTrabajo($trabajo, $actor, 'trabajo_iniciado', 'Se inició el trabajo.');
    $historial->registrarTrabajo($trabajo, $actor, 'entregable_registrado', 'Se registró un producto.', entregable: $entregable);

    $this->actingAs($lector)->get(route('trabajos.show', ['trabajo' => $trabajo->codigo]))
        ->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('puedeVerEntregables', false)
        ->where('puedeCrearEntregable', false)
        ->has('entregables', 0)
        ->has('trabajo.historial', 1)
        ->where('trabajo.historial.0.id', $eventoTrabajo->id)
        );
});

test('el lector solo recibe adjuntos visibles y la descarga requiere su propio permiso', function (): void {
    $lector = usuarioParaRutasEntregables('solo_lectura');
    $trabajo = trabajoParaRutasEntregables();
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()
        ->create(['observaciones' => 'Observación del equipo.']);
    $archivos = EntregableArchivo::factory()->for($entregable, 'entregable');
    $interno = $archivos->interno()->create();
    $visible = $archivos->visibleAlSolicitante()->create();
    Publicacion::factory()->for($entregable, 'entregable')->pendiente()->create();
    $detalle = route('trabajos.show', ['trabajo' => $trabajo->codigo]);
    $parametros = parametrosParaRutasEntregables($trabajo, $entregable);

    $this->actingAs($lector)->get($detalle)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('puedeVerEntregables', true)
        ->where('puedeCrearEntregable', false)
        ->where('entregables.0.permisos.editar', false)
        ->where('entregables.0.observaciones', null)
        ->where('entregables.0.publicaciones.0.texto_publicacion', null)
        ->has('entregables.0.archivos', 1)
        ->where('entregables.0.archivos.0.id', $visible->id)
        ->where('entregables.0.archivos.0.descargable', true)
    );
    $this->get(route('trabajos.entregables.descargar', $parametros + ['adjunto' => $interno->id]))->assertNotFound();

    $permiso = Permission::query()->where('nombre', 'entregables.descargar')->sole();
    $lector->roles()->sole()->permissions()->detach($permiso->id);

    $this->get($detalle)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('entregables.0.archivos.0.id', $visible->id)
        ->where('entregables.0.archivos.0.descargable', false)
    );
    $this->get(route('trabajos.entregables.descargar', $parametros + ['adjunto' => $visible->id]))->assertNotFound();
});

test('la impresión HTTP convierte la fecha local y los números del formulario', function (): void {
    $actor = usuarioParaRutasEntregables();
    $trabajo = trabajoParaRutasEntregables($actor);
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraImpresion()->create(['cantidad_impresiones' => null]);
    $detalle = route('trabajos.show', ['trabajo' => $trabajo->codigo]);

    $this->actingAs($actor)->from($detalle)->put(route('trabajos.entregables.impresion', parametrosParaRutasEntregables($trabajo, $entregable)), [
        'version' => (string) versionParaRutasEntregables($trabajo),
        'cantidad_impresiones' => '12',
        'fecha_impresion' => '2026-12-08T09:30',
    ])->assertRedirect($detalle)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    $this->assertDatabaseHas($entregable, [
        'impreso_por' => $actor->id,
        'cantidad_impresiones' => 12,
        'fecha_impresion' => '2026-12-08 09:30:00',
    ]);

    $this->get($detalle)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('entregables.0.permisos.destinosBloqueados.impresion', true)
        ->where('entregables.0.permisos.corregirImpresion', true)
        ->where('entregables.0.permisos.editarArchivos', false)
    );
});

test('el dueño recibe solo los archivos compartibles vigentes después de registrar la entrega', function (): void {
    Storage::fake('local');
    $actor = usuarioParaRutasEntregables();
    $dueño = usuarioParaRutasEntregables(Role::SOLICITANTE);
    $otro = usuarioParaRutasEntregables(Role::SOLICITANTE);
    $iniciativa = IniciativaComunicacional::factory()
        ->for($dueño, 'creador')->conSolicitud(Solicitud::factory()->for($dueño, 'solicitante'))->create();
    $otraIniciativa = IniciativaComunicacional::factory()
        ->for($otro, 'creador')->conSolicitud(Solicitud::factory()->for($otro, 'solicitante'))->create();
    $trabajo = trabajoParaRutasEntregables($actor, $iniciativa);
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->for($actor, 'creador')
        ->create(['se_entrega' => true, 'observaciones' => 'Uso interno del equipo.']);
    Publicacion::factory()->for($entregable, 'entregable')->pendiente()->create();
    $archivo = Archivo::factory()->administrado()->for($actor, 'autorCarga')->create([
        'nombre_original' => 'video-final.mp4', 'ruta_archivo' => 'iniciativas/video-final.mp4',
    ]);
    Storage::disk('local')->put($archivo->ruta_archivo, 'Entrega de prueba');
    $adjuntos = EntregableArchivo::factory()->for($entregable, 'entregable')->for($archivo, 'archivo');
    $anterior = $adjuntos->visibleAlSolicitante()->create();
    $vigente = $adjuntos->siguienteDe($anterior)->create();
    $interno = $adjuntos->interno()->create();
    $enlace = 'https://archivos.example.test/entrega';
    $archivoExterno = Archivo::factory()->externo()->create(['url_externa' => $enlace]);
    $adjuntoExterno = $adjuntos->visibleAlSolicitante()->for($archivoExterno, 'archivo')->create();
    $parametros = ['iniciativa' => $iniciativa->codigo] + parametrosParaRutasEntregables($trabajo, $entregable);
    $descarga = route('solicitudes.entregables.descargar', $parametros + ['adjunto' => $vigente->id]);
    $detalleSolicitud = route('solicitudes.show', ['codigo' => $iniciativa->codigo]);

    $this->actingAs($dueño)->get($detalleSolicitud)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina->has('entregablesPorTrabajo', 0));
    $this->get($descarga)->assertNotFound();
    $this->actingAs($actor)->put(route('trabajos.entregables.entrega', parametrosParaRutasEntregables($trabajo, $entregable)), [
        'version' => versionParaRutasEntregables($trabajo), 'fecha_entrega' => '2026-12-08T09:30',
    ])->assertRedirect()->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    $this->get(route('trabajos.show', ['trabajo' => $trabajo->codigo]))
        ->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('entregables.0.permisos.destinosBloqueados.entrega', true)
        ->where('entregables.0.permisos.registrarEntrega', false)
        );

    $this->actingAs($dueño)->get($detalleSolicitud)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->component('Solicitudes/MisSolicitudes/show')
        ->has('entregablesPorTrabajo', 1)
        ->where('entregablesPorTrabajo.0.trabajo_codigo', $trabajo->codigo)
        ->where('entregablesPorTrabajo.0.entregables.0.id', $entregable->id)
        ->where('entregablesPorTrabajo.0.entregables.0.fecha_entrega', '2026-12-08T09:30')
        ->where('entregablesPorTrabajo.0.entregables.0.archivos', fn ($archivos) => collect($archivos)
            ->pluck('id')->sort()->values()->all() === [$vigente->id, $adjuntoExterno->id])
        ->missing('entregablesPorTrabajo.0.entregables.0.observaciones')
        ->missing('entregablesPorTrabajo.0.entregables.0.entregado_por')
        ->missing('entregablesPorTrabajo.0.entregables.0.publicaciones')
        ->missing('entregablesPorTrabajo.0.entregables.0.archivos.0.ruta_archivo')
        ->missing('entregablesPorTrabajo.0.entregables.0.archivos.0.url_externa')
    );

    $this->get($descarga)->assertDownload('video-final.mp4');
    $this->get(route('solicitudes.entregables.descargar', $parametros + ['adjunto' => $adjuntoExterno->id]))->assertRedirect($enlace);
    $this->get(route('solicitudes.entregables.descargar', $parametros + ['adjunto' => $anterior->id]))->assertNotFound();
    $this->get(route('solicitudes.entregables.descargar', $parametros + ['adjunto' => $interno->id]))->assertNotFound();
    $this->get(route('solicitudes.entregables.descargar', [...$parametros, 'iniciativa' => $otraIniciativa->codigo, 'adjunto' => $vigente->id]))
        ->assertNotFound();
    $this->actingAs($otro)->get($descarga)->assertNotFound();
    $this->get($detalleSolicitud)->assertNotFound();
});

test('las rutas publican los cambios de planificación y confirmación en el detalle del trabajo', function (): void {
    $actor = usuarioParaRutasEntregables();
    $trabajo = trabajoParaRutasEntregables($actor);
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $plataforma = Plataforma::query()->where('nombre', 'Sitio web institucional')->sole();
    $parametros = parametrosParaRutasEntregables($trabajo, $entregable);
    $detalle = route('trabajos.show', ['trabajo' => $trabajo->codigo]);
    $plan = [
        'plataforma_id' => (string) $plataforma->id,
        'texto_publicacion' => 'Video de la actividad',
        'fecha_programada' => '2026-12-09T11:30',
    ];

    $this->actingAs($actor)->from($detalle)->post(route('trabajos.entregables.publicaciones.store', $parametros), [
        ...$plan, 'version' => versionParaRutasEntregables($trabajo), 'envio' => (string) Str::uuid(),
    ])->assertRedirect($detalle)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    $publicacion = $entregable->publicaciones()->sole();
    $parametros['publicacionId'] = $publicacion->id;
    $this->from($detalle)->put(route('trabajos.entregables.publicaciones.update', $parametros), [
        ...$plan, 'fecha_programada' => '2026-12-10T11:30', 'version' => versionParaRutasEntregables($trabajo),
    ])->assertRedirect($detalle)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    $this->assertDatabaseHas($publicacion, ['estado' => 'programada', 'fecha_programada' => '2026-12-10 11:30:00']);
    $this->get($detalle)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('entregables.0.destinos.publicacion', 'pendiente')
        ->where('entregables.0.permisos.destinosBloqueados.publicacion', true)
        ->where('entregables.0.permisos.editarArchivos', true)
    );
    $url = 'https://publicaciones.example.test/video-final';
    $this->from($detalle)->patch(route('trabajos.entregables.publicaciones.confirmar', $parametros), [
        'fecha_publicacion' => '2026-12-08T09:30', 'url_publicacion' => $url, 'version' => versionParaRutasEntregables($trabajo),
    ])->assertRedirect($detalle)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    $this->assertDatabaseHas($publicacion, [
        'estado' => 'publicada', 'publicado_por' => $actor->id, 'fecha_publicacion' => '2026-12-08 09:30:00',
    ]);
    $this->get($detalle)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('entregables.0.destinos.publicacion', 'realizado')
        ->where('entregables.0.publicaciones.0.id', $publicacion->id)
        ->where('entregables.0.publicaciones.0.url_publicacion', $url)
        ->where('entregables.0.publicaciones.0.permisos.confirmar', false)
    );
});

test('la cancelación HTTP rechaza una publicación ajena y conserva la propia en el historial', function (): void {
    $actor = usuarioParaRutasEntregables();
    $trabajo = trabajoParaRutasEntregables($actor);
    [$entregable, $otro] = EntregableTrabajo::factory()->count(2)->for($trabajo, 'trabajo')->paraPublicacion()->create()->all();
    $publicacion = Publicacion::factory()->for($entregable, 'entregable')->programada()->create();
    $ajena = Publicacion::factory()->for($otro, 'entregable')->programada()->create();
    $parametros = parametrosParaRutasEntregables($trabajo, $entregable);
    $datos = ['version' => versionParaRutasEntregables($trabajo), 'motivo' => 'Se retiró el plan.'];

    $this->actingAs($actor)->patchJson(route('trabajos.entregables.publicaciones.cancelar', $parametros + ['publicacionId' => $ajena->id]), $datos)
        ->assertNotFound();
    expect($ajena->refresh()->estado)->toBe(EstadoPublicacion::PROGRAMADA);

    $detalle = route('trabajos.show', ['trabajo' => $trabajo->codigo]);
    $this->from($detalle)->patch(route('trabajos.entregables.publicaciones.cancelar', $parametros + ['publicacionId' => $publicacion->id]), $datos)
        ->assertRedirect($detalle)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    expect($publicacion->refresh()->estado)->toBe(EstadoPublicacion::CANCELADA);
    expect($entregable->historial()->sole()->valores_nuevos['publicacion_id'])->toBe($publicacion->id);
    $this->get($detalle)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('entregables.1.id', $entregable->id)
        ->where('entregables.1.permisos.destinosBloqueados.publicacion', false)
    );
});

test('la descarga operativa rechaza enlaces históricos con esquemas incompatibles', function (): void {
    $lector = usuarioParaRutasEntregables('solo_lectura');
    $trabajo = trabajoParaRutasEntregables();
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    $archivo = Archivo::factory()->externo()->create(['url_externa' => 'ftp://archivos.example.test/video']);
    $adjunto = EntregableArchivo::factory()->for($entregable, 'entregable')->for($archivo, 'archivo')->visibleAlSolicitante()->create();

    $this->actingAs($lector)->get(route('trabajos.entregables.descargar', parametrosParaRutasEntregables($trabajo, $entregable) + ['adjunto' => $adjunto->id]))
        ->assertNotFound();
});
