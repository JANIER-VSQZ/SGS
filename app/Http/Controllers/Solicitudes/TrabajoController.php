<?php

namespace App\Http\Controllers\Solicitudes;

use App\Actions\Solicitudes\Trabajos\CambiarEjecucionTrabajo;
use App\Actions\Solicitudes\Trabajos\GuardarAsignacionesTrabajo;
use App\Actions\Solicitudes\Trabajos\GuardarProgramacionTrabajo;
use App\Actions\Solicitudes\Trabajos\RegistrarObservacionTrabajo;
use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Trabajos\CambiarEjecucionTrabajoRequest;
use App\Http\Requests\Solicitudes\Trabajos\GuardarAsignacionesTrabajoRequest;
use App\Http\Requests\Solicitudes\Trabajos\GuardarProgramacionTrabajoRequest;
use App\Http\Requests\Solicitudes\Trabajos\ListarTrabajosRequest;
use App\Http\Requests\Solicitudes\Trabajos\RegistrarObservacionTrabajoRequest;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Services\Solicitudes\Iniciativas\AlmacenamientoAdjuntos;
use App\Services\Solicitudes\Trabajos\ConsultaTrabajos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrabajoController extends Controller
{
    public function index(ListarTrabajosRequest $request, ConsultaTrabajos $consulta): Response
    {
        return Inertia::render('Solicitudes/Trabajos/index', $consulta->listado(
            $request->user(), $request->validated(), $request->routeIs('trabajos.mis'),
        ));
    }

    public function show(Request $request, TrabajoComunicacional $trabajo, ConsultaTrabajos $consulta): Response
    {
        return Inertia::render('Solicitudes/Trabajos/show', [
            ...$consulta->detalle($trabajo, $request->user()),
            'desdeMisTrabajos' => $request->query('desde') === 'mis'
                && Gate::allows('verMisTrabajos', TrabajoComunicacional::class),
        ]);
    }

    public function actualizarAsignaciones(
        GuardarAsignacionesTrabajoRequest $request,
        TrabajoComunicacional $trabajo,
        GuardarAsignacionesTrabajo $guardar,
    ): RedirectResponse {
        $datos = $request->validated();

        $guardar->execute(
            $trabajo,
            $request->user(),
            array_values(array_map(fn (int|string $id): int => (int) $id, $datos['responsables_ids'])),
            (int) $datos['responsable_principal_id'],
            (int) $datos['version'],
            $datos['motivo'] ?? null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se guardaron los responsables del trabajo.']);

        return back();
    }

    public function actualizarProgramacion(
        GuardarProgramacionTrabajoRequest $request,
        TrabajoComunicacional $trabajo,
        GuardarProgramacionTrabajo $guardar,
    ): RedirectResponse {
        $datos = $request->validated();
        $prioridadId = $datos['prioridad_operativa_id'];

        $guardar->execute(
            trabajo: $trabajo,
            actor: $request->user(),
            version: (int) $datos['version'],
            prioridadId: $prioridadId === null ? null : (int) $prioridadId,
            inicioProgramado: $datos['fecha_inicio_programada'],
            entregaAcordada: $datos['fecha_entrega_acordada'],
            indicacionesInternas: $datos['indicaciones_internas'],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se guardó la programación del trabajo.']);

        return back();
    }

    public function descargar(
        TrabajoComunicacional $trabajo,
        int $adjunto,
        AlmacenamientoAdjuntos $archivos,
    ): StreamedResponse {
        $asociacion = $trabajo->asociacionesArchivos()
            ->with('archivo')
            ->findOrFail($adjunto);

        Gate::authorize('descargar', [$trabajo, $asociacion]);

        return $archivos->descargar($asociacion->archivo);
    }

    public function actualizarEjecucion(
        CambiarEjecucionTrabajoRequest $request,
        TrabajoComunicacional $trabajo,
        CambiarEjecucionTrabajo $cambiar,
    ): RedirectResponse {
        $datos = $request->validated();

        $cambiar->execute(
            $trabajo,
            $request->user(),
            Ejecucion::from($datos['estado_ejecucion']),
            (int) $datos['version'],
            $datos['motivo'] ?? null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se actualizó el estado del trabajo.']);

        return back();
    }

    public function registrarObservacion(
        RegistrarObservacionTrabajoRequest $request,
        TrabajoComunicacional $trabajo,
        RegistrarObservacionTrabajo $registrar,
    ): RedirectResponse {
        $registrar->execute($trabajo, $request->user(), $request->validated('comentario'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se registró la observación interna.']);

        return back();
    }
}
