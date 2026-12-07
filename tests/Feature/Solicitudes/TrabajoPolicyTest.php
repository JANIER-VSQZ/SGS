<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\TrabajoPolicy;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed([AccessControlSeeder::class, SolicitudesSeeder::class]);
});

function usuarioParaTrabajoPolicy(string $rol): User
{
    return User::factory()->hasAttached(Role::query()->where('nombre', $rol)->sole(), [], 'roles')->create();
}

function trabajoAceptadoParaPolicy(): TrabajoComunicacional
{
    return TrabajoComunicacional::factory()
        ->for(IniciativaComunicacional::factory()->conSolicitud(), 'iniciativa')
        ->aceptado()->create();
}

function adjuntoParaDescargaTrabajo(TrabajoComunicacional $trabajo, bool $interno = false): TrabajoArchivo
{
    Storage::fake('local');
    $archivo = Archivo::factory()->administrado()->create();
    Storage::disk('local')->put($archivo->ruta_archivo, 'Material de prueba para el trabajo.');

    return TrabajoArchivo::factory()->for($trabajo, 'trabajo')->for($archivo, 'archivo')
        ->create(['es_interno' => $interno]);
}

function urlDescargaTrabajo(TrabajoComunicacional $trabajo, TrabajoArchivo $adjunto): string
{
    return route('trabajos.descargar', ['trabajo' => $trabajo->codigo, 'adjunto' => $adjunto->id]);
}

test('el responsable consulta únicamente trabajos con asignación vigente si carece de consulta global', function (): void {
    $responsable = usuarioParaTrabajoPolicy(Role::COMUNICACIONES);
    $permisoGlobal = Permission::query()->where('nombre', 'trabajos.ver_todos')->sole();
    $responsable->roles()->sole()->permissions()->detach($permisoGlobal->id);
    $vigente = trabajoAceptadoParaPolicy();
    $anterior = trabajoAceptadoParaPolicy();
    $asignaciones = AsignacionTrabajo::factory()->for($responsable, 'usuario');
    $asignaciones->for($vigente, 'trabajo')->activa()->create();
    $asignaciones->for($anterior, 'trabajo')->desasignada()->create();

    $gate = Gate::forUser($responsable);
    $visibles = app(TrabajoPolicy::class)->visiblesPara($responsable)->pluck('id')->all();

    expect($visibles)->toBe([$vigente->id]);
    expect($gate->allows('view', $vigente))->toBeTrue();
    expect($gate->inspect('view', $anterior)->status())->toBe(404);
});

test('comunicaciones con consulta global puede ver trabajos de ambos orígenes y su historial', function (): void {
    $usuario = usuarioParaTrabajoPolicy(Role::COMUNICACIONES);
    $solicitado = trabajoAceptadoParaPolicy();
    $planificado = TrabajoComunicacional::factory()
        ->for(IniciativaComunicacional::factory()->conPlanificacion(), 'iniciativa')
        ->terminado()->create();

    $visibles = app(TrabajoPolicy::class)->visiblesPara($usuario)->orderBy('id')->pluck('id')->all();

    expect($visibles)->toBe([$solicitado->id, $planificado->id]);
});

test('los perfiles de lectura global solo consultan trabajos de solicitudes', function (string $rol): void {
    $usuario = usuarioParaTrabajoPolicy($rol);
    $solicitado = trabajoAceptadoParaPolicy();
    $planificado = TrabajoComunicacional::factory()
        ->for(IniciativaComunicacional::factory()->conPlanificacion(), 'iniciativa')
        ->aceptado()->create();

    $gate = Gate::forUser($usuario);
    $visibles = app(TrabajoPolicy::class)->visiblesPara($usuario)->pluck('id')->all();

    expect($visibles)->toBe([$solicitado->id]);
    expect($gate->inspect('view', $planificado)->status())->toBe(404);
})->with([Role::ADMINISTRADOR, 'solo_lectura']);

test('comunicaciones ejecuta trabajos abiertos con asignación vigente y conserva acceso de lectura a los demás', function (): void {
    $responsable = usuarioParaTrabajoPolicy(Role::COMUNICACIONES);
    $asignado = trabajoAceptadoParaPolicy();
    $sinAsignacionVigente = trabajoAceptadoParaPolicy();
    $terminado = TrabajoComunicacional::factory()->for($asignado->iniciativa, 'iniciativa')->terminado()->create();
    $asignaciones = AsignacionTrabajo::factory()->for($responsable, 'usuario');
    $asignaciones->for($asignado, 'trabajo')->activa()->create();
    $asignaciones->for($sinAsignacionVigente, 'trabajo')->desasignada()->create();
    $asignaciones->for($terminado, 'trabajo')->activa()->create();

    $gate = Gate::forUser($responsable);

    expect($gate->allows('view', $sinAsignacionVigente))->toBeTrue();
    expect($gate->allows('ejecutar', $sinAsignacionVigente))->toBeFalse();
    expect($gate->allows('ejecutar', $terminado))->toBeFalse();
    expect($gate->allows('ejecutar', $asignado))->toBeTrue();
});

test('el administrador conserva acceso de lectura aunque tenga una asignación y un permiso de ejecución', function (): void {
    $administrador = usuarioParaTrabajoPolicy(Role::ADMINISTRADOR);
    $permisoEjecucion = Permission::query()->where('nombre', 'trabajos.ejecutar')->sole();
    $administrador->roles()->sole()->permissions()->attach($permisoEjecucion->id);
    $trabajo = trabajoAceptadoParaPolicy();
    AsignacionTrabajo::factory()->for($administrador, 'usuario')->for($trabajo, 'trabajo')->activa()->create();

    $gate = Gate::forUser($administrador);

    expect($gate->allows('view', $trabajo))->toBeTrue();
    expect($gate->allows('ejecutar', $trabajo))->toBeFalse();
});

test('una cuenta inactiva pierde acceso al módulo y a sus trabajos asignados', function (): void {
    $responsable = usuarioParaTrabajoPolicy(Role::COMUNICACIONES);
    $trabajo = trabajoAceptadoParaPolicy();
    AsignacionTrabajo::factory()->for($responsable, 'usuario')->for($trabajo, 'trabajo')->activa()->create();
    $responsable->forceFill(['is_active' => false])->save();

    $gate = Gate::forUser($responsable);

    expect($gate->allows('viewAny', TrabajoComunicacional::class))->toBeFalse();
    expect($gate->inspect('view', $trabajo)->status())->toBe(404);
    expect($gate->allows('ejecutar', $trabajo))->toBeFalse();
});

test('descarga el adjunto de su trabajo y devuelve 404 si se usa el código de otro trabajo visible', function (): void {
    $administrador = usuarioParaTrabajoPolicy(Role::ADMINISTRADOR);
    $trabajo = trabajoAceptadoParaPolicy();
    $otroTrabajo = TrabajoComunicacional::factory()->for($trabajo->iniciativa, 'iniciativa')->aceptado()->create();
    $adjunto = adjuntoParaDescargaTrabajo($trabajo);

    $this->actingAs($administrador)->get(urlDescargaTrabajo($trabajo, $adjunto))
        ->assertDownload($adjunto->archivo->nombre_original);
    $this->get(urlDescargaTrabajo($otroTrabajo, $adjunto))->assertNotFound();
});

test('devuelve 404 a un lector que intenta descargar un adjunto interno de un trabajo visible', function (): void {
    $lector = usuarioParaTrabajoPolicy('solo_lectura');
    $trabajo = trabajoAceptadoParaPolicy();
    $adjunto = adjuntoParaDescargaTrabajo($trabajo, interno: true);

    $this->actingAs($lector)->get(urlDescargaTrabajo($trabajo, $adjunto))->assertNotFound();
});

test('devuelve 403 al solicitante que intenta usar la descarga operativa de su propio trabajo', function (): void {
    $solicitante = usuarioParaTrabajoPolicy(Role::SOLICITANTE);
    $iniciativa = IniciativaComunicacional::factory()
        ->for($solicitante, 'creador')
        ->conSolicitud(Solicitud::factory()->for($solicitante, 'solicitante'))->create();
    $trabajo = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->aceptado()->create();
    $adjunto = adjuntoParaDescargaTrabajo($trabajo);

    $this->actingAs($solicitante)->get(urlDescargaTrabajo($trabajo, $adjunto))->assertForbidden();
});
