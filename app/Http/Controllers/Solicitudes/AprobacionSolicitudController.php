<?php

declare(strict_types=1);

namespace App\Http\Controllers\Solicitudes;

use App\Actions\Solicitudes\Iniciativas\ResolverSolicitud;
use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\ResolverSolicitudRequest;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Policies\Solicitudes\TrabajoPolicy;
use App\Services\Solicitudes\Iniciativas\DatosIniciativa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AprobacionSolicitudController extends Controller
{
    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:255'],
            'estado_aprobacion' => ['nullable', Rule::enum(Aprobacion::class)],
        ]);

        $buscar = $filtros['buscar'] ?? '';
        $estado = $filtros['estado_aprobacion'] ?? '';
        $evaluables = $this->filtrarTrabajosEvaluables(...);
        $usuario = $request->user();

        $solicitudes = IniciativaComunicacional::query()
            ->solicitudes()
            ->whereHas('solicitud')
            ->whereHas('trabajos', fn (Builder $query) => $estado === ''
                ? $query->where(fn (Builder $query) => $query->evaluablesParaAprobacion()
                    ->orWhere('estado_aprobacion', Aprobacion::REQUIERE_CAMBIOS))
                : $query->where('estado_aprobacion', $estado))
            ->with(['solicitud.solicitante:id,name', 'solicitud.ultimaRevision.reenvio:id,created_at', 'proyecto:id,nombre', 'trabajos:id,iniciativa_id,estado_aprobacion'])
            ->withCount(['trabajos as trabajos_evaluables_count' => $evaluables])
            ->when($buscar !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->whereLike('codigo', '%'.$buscar.'%')
                    ->orWhereLike('nombre_actividad', '%'.$buscar.'%'),
            ))
            ->orderBy(
                Solicitud::query()->select('fecha_envio')
                    ->whereColumn('solicitudes.iniciativa_id', 'iniciativas_comunicacionales.id'),
            )
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (IniciativaComunicacional $iniciativa): array => [
                'id' => $iniciativa->id,
                'codigo' => $iniciativa->codigo,
                'nombre_actividad' => $iniciativa->nombre_actividad,
                'solicitante' => $iniciativa->solicitud?->solicitante?->name,
                'proyecto' => $iniciativa->proyecto?->nombre,
                'fecha_envio' => $iniciativa->solicitud?->fecha_envio->format('Y-m-d\TH:i'),
                'fecha_reenvio' => $iniciativa->solicitud?->ultimaRevision?->reenvio?->created_at->format('Y-m-d\TH:i'),
                'trabajos_evaluables' => (int) $iniciativa->getAttribute('trabajos_evaluables_count'),
                'puede_decidir' => $usuario->can('decidirSolicitud', $iniciativa),
                'estados' => $iniciativa->trabajos->map(fn (TrabajoComunicacional $trabajo) => $trabajo->estado_aprobacion?->value)->filter()->unique()->values(),
            ]);

        return Inertia::render('Solicitudes/Aprobaciones/index', [
            'solicitudes' => $solicitudes,
            'buscar' => $buscar,
            'estado' => $estado,
        ]);
    }

    public function show(
        Request $request,
        IniciativaComunicacional $iniciativa,
        DatosIniciativa $datos,
        IniciativaPolicy $policy,
        TrabajoPolicy $trabajos,
    ): Response {
        Gate::authorize('revisarSolicitud', $iniciativa);

        $usuario = $request->user();
        $version = (int) $iniciativa->historial()->max('id');

        return Inertia::render('Solicitudes/Iniciativas/show', [
            'iniciativa' => $datos->detalle($iniciativa, $usuario),
            'catalogos' => $datos->catalogos(false),
            'listado' => ['title' => 'Todas las solicitudes', 'href' => route('solicitudes.todas')],
            'trabajosAccesibles' => $trabajos->visiblesPara($usuario)
                ->where('iniciativa_id', $iniciativa->id)
                ->pluck('id')->all(),
            'evaluacion' => [
                'version' => $version,
                'cantidad' => Gate::allows('decidirSolicitud', $iniciativa) ? $iniciativa->trabajos()->evaluablesParaAprobacion()->count() : 0,
                'puedeSolicitarCambios' => $policy->trabajosEnEtapa($iniciativa, Aprobacion::PENDIENTE, Aprobacion::EN_REVISION),
            ],
        ]);
    }

    public function resolver(
        ResolverSolicitudRequest $request,
        IniciativaComunicacional $iniciativa,
        ResolverSolicitud $resolver,
    ): RedirectResponse {
        $datos = $request->validated();
        $decision = Aprobacion::from($datos['decision']);

        $resolver->execute(
            iniciativa: $iniciativa,
            usuario: $request->user(),
            decision: $decision,
            version: (int) $datos['version'],
            motivo: $datos['motivo'] ?? null,
            observaciones: $datos['observaciones'] ?? [],
            confirmadas: $datos['confirmadas'] ?? [],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => match ($decision) {
                Aprobacion::ACEPTADA => 'Solicitud aprobada correctamente.',
                Aprobacion::RECHAZADA => 'Solicitud rechazada correctamente.',
                default => 'Se enviaron las observaciones al solicitante.',
            },
        ]);

        return to_route('solicitudes.aprobaciones.show', [
            'iniciativa' => $iniciativa->codigo,
        ]);
    }

    /** @param Builder<TrabajoComunicacional> $trabajos */
    private function filtrarTrabajosEvaluables(Builder $trabajos): void
    {
        $trabajos->evaluablesParaAprobacion();
    }
}
