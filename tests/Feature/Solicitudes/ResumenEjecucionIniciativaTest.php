<?php

use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Role;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed([AccessControlSeeder::class, PrioridadSeeder::class, TipoServicioSeeder::class]);
    $this->freezeSecond();
});

function usuarioParaResumenEjecucion(string $rol): User
{
    return User::factory()->hasAttached(Role::query()->where('nombre', $rol)->sole(), [], 'roles')->create();
}

test('el detalle resume el progreso según los trabajos vigentes de la iniciativa', function (
    array $estados,
    string $estadoGlobal,
    ?int $porcentaje,
    int $operativos,
    int $cancelados,
    int $vencidos,
): void {
    $usuario = usuarioParaResumenEjecucion(Role::COMUNICACIONES);
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    $fabrica = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->aceptado();
    foreach ($estados as $estado) {
        $fabrica->{$estado}()->create();
    }

    $this->actingAs($usuario)->get(route('iniciativas.show', ['iniciativa' => $iniciativa->codigo]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->has('iniciativa.resumen_ejecucion', fn (Assert $resumen) => $resumen
        ->where('estado', $estadoGlobal)
        ->where('porcentaje', $porcentaje)
        ->where('operativos', $operativos)
        ->where('cancelados', $cancelados)
        ->where('vencidos', $vencidos)
        ->etc()));
})->with([
    'sin trabajos' => [[], 'sin_trabajos', null, 0, 0, 0],
    'trabajos pendientes de aprobación o rechazados' => [['pendiente', 'rechazado'], 'sin_trabajos_operativos', null, 0, 0, 0],
    'trabajos aceptados por iniciar' => [['aceptado', 'aceptado'], 'sin_iniciar', 0, 2, 0, 0],
    'trabajos en curso' => [['aceptado', 'enCurso'], 'en_curso', 0, 2, 0, 0],
    'avanzó y queda un trabajo por iniciar' => [['terminado', 'aceptado'], 'en_curso', 50, 2, 0, 0],
    'todos los trabajos restantes están en pausa' => [['terminado', 'enPausa'], 'en_pausa', 50, 2, 0, 0],
    'terminados y cancelados' => [['terminado', 'terminado', 'cancelado'], 'terminado', 100, 2, 1, 0],
    'todos cancelados' => [['cancelado', 'cancelado'], 'cancelado', null, 0, 2, 0],
    'avance parcial con vencimiento' => [['terminado', 'vencido', 'enCurso', 'cancelado', 'pendiente'], 'en_curso', 33, 3, 1, 1],
]);

test('el listado de campañas muestra el avance y los trabajos cancelados que fueron retirados', function (): void {
    $usuario = usuarioParaResumenEjecucion(Role::COMUNICACIONES);
    $campana = IniciativaComunicacional::factory()->conPlanificacion()->create();
    $fabrica = TrabajoComunicacional::factory()->for($campana, 'iniciativa');
    $fabrica->terminado()->create();
    $fabrica->enPausa()->create();
    $fabrica->retirado()->cancelado()->create();
    $fabrica->aceptado()->create()->delete();

    $this->actingAs($usuario)->get(route('planificaciones.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('iniciativas.data.0.codigo', $campana->codigo)
            ->where('iniciativas.data.0.resumen_ejecucion', [
                'estado' => 'en_pausa',
                'porcentaje' => 50,
                'operativos' => 2,
                'sin_iniciar' => 0,
                'en_curso' => 0,
                'en_pausa' => 1,
                'terminados' => 1,
                'cancelados' => 1,
                'vencidos' => 0,
            ]));
});

test('mis solicitudes refleja el nuevo avance después de finalizar un trabajo', function (): void {
    $solicitante = usuarioParaResumenEjecucion(Role::SOLICITANTE);
    $responsable = usuarioParaResumenEjecucion(Role::COMUNICACIONES);
    $iniciativa = IniciativaComunicacional::factory()->for($solicitante, 'creador')
        ->conSolicitud(Solicitud::factory()->for($solicitante, 'solicitante'))->create();
    $trabajo = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->enCurso()->create();
    EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->create();
    AsignacionTrabajo::factory()->for($responsable, 'usuario')->for($trabajo, 'trabajo')->principal()->create();
    $urlDetalle = route('solicitudes.show', ['codigo' => $iniciativa->codigo]);

    $this->actingAs($solicitante)->get(route('solicitudes.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('solicitudes.data.0.resumen_ejecucion.estado', 'en_curso')
            ->where('solicitudes.data.0.resumen_ejecucion.porcentaje', 0));

    $this->actingAs($responsable)->patch(route('trabajos.ejecucion.update', ['trabajo' => $trabajo->codigo]), [
        'estado_ejecucion' => Ejecucion::TERMINADO->value,
        'version' => (int) $iniciativa->historial()->max('id'),
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->actingAs($solicitante)->get($urlDetalle)->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('iniciativa.resumen_ejecucion.estado', 'terminado')
            ->where('iniciativa.resumen_ejecucion.porcentaje', 100)
            ->where('iniciativa.resumen_ejecucion.terminados', 1));
    $this->get(route('solicitudes.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('solicitudes.data.0.resumen_ejecucion.porcentaje', 100));
});
