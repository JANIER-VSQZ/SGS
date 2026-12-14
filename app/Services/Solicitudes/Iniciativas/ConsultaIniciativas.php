<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\IniciativaPolicy;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;

class ConsultaIniciativas
{
    public function __construct(private IniciativaPolicy $policy, private DatosIniciativa $datos) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function listado(User $usuario, array $filtros, bool $soloPlanificaciones = false, bool $soloSolicitudes = false): array
    {
        $todas = $this->policy->verTodas($usuario);
        $puedeVerPlanificaciones = $this->policy->verPlanificaciones($usuario);
        $visibles = IniciativaComunicacional::query()
            ->when($soloPlanificaciones, fn (Builder $query) => $query->planificaciones())
            ->when($soloSolicitudes || ! $puedeVerPlanificaciones, fn (Builder $query) => $query->solicitudes())
            ->when(! $todas, fn (Builder $query) => $query->whereRelation('solicitud', 'solicitante_id', $usuario->id));
        $query = (clone $visibles)
            ->with([
                'proyecto:id,nombre',
                'creador:id,name',
                'solicitud.solicitante:id,name',
                $soloSolicitudes ? 'trabajos' : 'trabajos.tipoServicio:id,nombre,codigo',
            ])
            ->when($soloPlanificaciones, fn (Builder $query) => $query->with('planificacion.efemeride:id,nombre'));
        $trabajos = array_filter(Arr::only($filtros, ['tipo_servicio_id', 'estado_aprobacion', 'estado_ejecucion']));

        if (($buscar = $filtros['buscar'] ?? null) !== null) {
            $query->where(fn (Builder $query) => $query
                ->whereLike('codigo', '%'.$buscar.'%')
                ->orWhereLike('nombre_actividad', '%'.$buscar.'%'));
        }
        if ($trabajos !== []) {
            $query->whereHas('trabajos', function (Builder $query) use ($trabajos): void {
                foreach ($trabajos as $campo => $valor) {
                    $query->where($campo, $valor);
                }
            });
        }
        foreach (array_filter(Arr::only($filtros, ['origen', 'proyecto_id'])) as $campo => $valor) {
            $query->where($campo, $valor);
        }
        if (($solicitante = $filtros['solicitante_id'] ?? null) !== null && $todas) {
            $query->whereRelation('solicitud', 'solicitante_id', $solicitante);
        }
        if (($desde = $filtros['desde'] ?? null) !== null) {
            $inicio = Date::parse($desde)->startOfDay();
            $soloPlanificaciones
                ? $query->whereRelation('planificacion', 'fecha_ocurrencia', '>=', $inicio)
                : $query->where('created_at', '>=', $inicio);
        }
        if (($hasta = $filtros['hasta'] ?? null) !== null) {
            $fin = Date::parse($hasta)->addDay()->startOfDay();
            $soloPlanificaciones
                ? $query->whereRelation('planificacion', 'fecha_ocurrencia', '<', $fin)
                : $query->where('created_at', '<', $fin);
        }

        if ($soloSolicitudes) {
            $this->ordenarSolicitudes($query);
        }

        return [
            'iniciativas' => $query->latest()->orderByDesc('id')->paginate(15)->withQueryString()
                ->through(fn (IniciativaComunicacional $iniciativa): array => $soloSolicitudes ? $this->tarjetaSolicitud($iniciativa, $usuario) : [
                    ...$this->datos->encabezado($iniciativa, $usuario),
                    ...($soloPlanificaciones ? [
                        'fecha_ocurrencia' => $iniciativa->planificacion?->fecha_ocurrencia?->format('Y-m-d\TH:i'),
                        'efemeride' => $iniciativa->planificacion?->efemeride?->nombre,
                    ] : []),
                    'trabajos' => $iniciativa->trabajos->map(fn (TrabajoComunicacional $trabajo): array => $this->datos->trabajoBasico($trabajo)),
                    'resumen_ejecucion' => $this->datos->resumenEjecucion($iniciativa->trabajos),
                ]),
            'filtros' => $filtros,
            'proyectos' => Proyecto::query()->whereIn('id', (clone $visibles)->select('proyecto_id'))->orderBy('nombre')->get(['id', 'nombre']),
            'servicios' => TipoServicio::query()->orderBy('nombre')->get(['id', 'nombre']),
            'solicitantes' => $todas && ! $soloPlanificaciones ? User::query()
                ->whereIn('id', Solicitud::query()->whereIn('iniciativa_id', (clone $visibles)->select('id'))->select('solicitante_id'))
                ->orderBy('name')->get(['id', 'name']) : null,
            'puedeCrear' => $soloPlanificaciones ? $this->policy->planificar($usuario) : $this->policy->create($usuario),
            'soloPlanificaciones' => $soloPlanificaciones,
        ];
    }

    /** @param Builder<IniciativaComunicacional> $query */
    private function ordenarSolicitudes(Builder $query): void
    {
        $decididos = fn (Builder $trabajos): Builder => $trabajos->whereIn('estado_aprobacion', [Aprobacion::ACEPTADA, Aprobacion::RECHAZADA]);

        $query->withExists([
            'trabajos as pendientes_revision' => $this->filtrarPendientesDeRevision(...),
            'trabajos as esperando_correcciones' => fn (Builder $trabajos): Builder => $trabajos
                ->where('estado_aprobacion', Aprobacion::REQUIERE_CAMBIOS)
                ->where('estado_ejecucion', Ejecucion::SIN_INICIAR),
            'trabajos as con_decision' => $decididos,
        ])->withMax(['trabajos as ultima_decision' => $decididos], 'fecha_evaluacion')
            ->orderByDesc('pendientes_revision')
            ->orderByDesc('esperando_correcciones')
            ->orderByDesc('con_decision')
            ->orderByDesc('ultima_decision');
    }

    /** @param Builder<TrabajoComunicacional> $trabajos */
    private function filtrarPendientesDeRevision(Builder $trabajos): void
    {
        $trabajos->evaluablesParaAprobacion();
    }

    /** @return array<string, mixed> */
    private function tarjetaSolicitud(IniciativaComunicacional $iniciativa, User $usuario): array
    {
        $fechaLimite = $iniciativa->trabajos->min(fn (TrabajoComunicacional $trabajo): CarbonInterface => $trabajo->fechaLimite());

        return [
            ...$this->datos->encabezado($iniciativa, $usuario),
            'grupo_aprobacion' => match (true) {
                $iniciativa->getAttribute('pendientes_revision') => 'pendientes_revision',
                $iniciativa->getAttribute('esperando_correcciones') => 'esperando_correcciones',
                $iniciativa->getAttribute('con_decision') => 'resueltas',
                default => 'otras',
            },
            'fecha_limite' => $fechaLimite?->format('Y-m-d\TH:i'),
            'puede_revisar' => $this->policy->revisarSolicitud($usuario, $iniciativa),
        ];
    }
}
