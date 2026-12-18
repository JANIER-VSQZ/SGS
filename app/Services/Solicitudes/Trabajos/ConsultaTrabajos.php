<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Policies\Solicitudes\TrabajoPolicy;
use App\Services\Solicitudes\Entregables\ConsultaEntregables;
use App\Services\Solicitudes\Iniciativas\DatosIniciativa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class ConsultaTrabajos
{
    public function __construct(
        private TrabajoPolicy $policy,
        private IniciativaPolicy $iniciativas,
        private DatosIniciativa $datos,
        private ConsultaEntregables $entregables,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function listado(User $usuario, array $filtros, bool $misTrabajos): array
    {
        $visibles = $this->policy->visiblesPara($usuario)
            ->when($misTrabajos, fn (Builder $query) => $query->asignadosA($usuario->id));
        $query = (clone $visibles)->with([
            'iniciativa:id,codigo,nombre_actividad,origen', 'tipoServicio:id,nombre', 'prioridadOperativa:id,nombre',
            'asignaciones' => fn ($query) => $query->activas()->orderByDesc('es_responsable_principal')->orderBy('id'),
            'asignaciones.usuario:id,name',
        ]);

        if (($buscar = $filtros['buscar'] ?? null) !== null) {
            $patron = '%'.$buscar.'%';
            $query->where(fn (Builder $query) => $query->whereLike('codigo', $patron)
                ->orWhereLike('titulo', $patron)
                ->orWhereHas('iniciativa', fn (Builder $iniciativa) => $iniciativa
                    ->whereLike('codigo', $patron)->orWhereLike('nombre_actividad', $patron)));
        }

        foreach (array_filter(Arr::only($filtros, ['tipo_servicio_id', 'estado_ejecucion', 'prioridad_operativa_id'])) as $campo => $valor) {
            $query->where($campo, $valor);
        }

        $query->when($filtros['origen'] ?? null, fn (Builder $query, string $origen) => $query->whereRelation('iniciativa', 'origen', $origen))
            ->when($filtros['responsable_id'] ?? null, fn (Builder $query, int|string $id) => $query->asignadosA((int) $id))
            ->when($filtros['vencidos'] ?? false, fn (Builder $query) => $query->vencidos())
            ->when($filtros['sin_asignar'] ?? false, fn (Builder $query) => $query
                ->whereDoesntHave('asignaciones', fn (Builder $asignaciones) => $asignaciones->activas()));

        return [
            'trabajos' => $query->orderByRaw(
                'CASE estado_ejecucion WHEN ? THEN 0 WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 WHEN ? THEN 5 ELSE 4 END',
                [
                    Ejecucion::SIN_INICIAR->value,
                    Ejecucion::EN_CURSO->value,
                    Ejecucion::EN_PAUSA->value,
                    Ejecucion::CANCELADO->value,
                    Ejecucion::TERMINADO->value,
                ],
            )->latest('id')->paginate(15)->withQueryString()->through($this->fila(...)),
            'filtros' => $filtros,
            'servicios' => TipoServicio::query()->orderBy('nombre')->get(['id', 'nombre']),
            'prioridades' => Prioridad::query()->orderBy('nombre')->get(['id', 'nombre']),
            'responsables' => User::query()->whereHas('asignacionesComunicacionales', fn (Builder $asignaciones) => $asignaciones
                ->activas()->whereIn('trabajo_id', (clone $visibles)->select('id')))->orderBy('name')->get(['id', 'name']),
            'misTrabajos' => $misTrabajos,
            'puedeVerMisTrabajos' => $this->policy->verMisTrabajos($usuario),
            'puedeVerPlanificaciones' => $this->iniciativas->verPlanificaciones($usuario),
        ];
    }

    /** @return array<string, mixed> */
    public function detalle(TrabajoComunicacional $trabajo, User $usuario): array
    {
        // Leer la versión antes de los datos editables evita guardar sobre cambios concurrentes.
        $version = (int) HistorialIniciativa::query()->where('iniciativa_id', $trabajo->iniciativa_id)->max('id');
        $trabajo = TrabajoComunicacional::query()->findOrFail($trabajo->id);
        $gate = Gate::forUser($usuario);
        $gate->authorize('view', $trabajo);

        $trabajo->load([
            'iniciativa', 'tipoServicio:id,nombre', 'prioridadOperativa:id,nombre',
            'asignaciones' => fn ($query) => $query->latest('id'),
            'asignaciones.usuario:id,name', 'asignaciones.asignador:id,name', 'asignaciones.desasignador:id,name',
        ]);

        $activas = $trabajo->asignaciones->filter(fn (AsignacionTrabajo $asignacion): bool => $asignacion->esAsignacionActiva());
        $abierto = in_array($trabajo->estado_ejecucion, Ejecucion::CODIGOS_PENDIENTES, true);
        $gestionar = $gate->allows('gestionar', $trabajo);
        $asignar = $gate->allows($activas->isEmpty() ? 'asignar' : 'reasignar', $trabajo);
        $ejecutar = $gate->allows('ejecutar', $trabajo);
        $verInterno = $gestionar || $asignar || ($this->policy->verMisTrabajos($usuario) && $activas->contains('usuario_id', $usuario->id));
        $propsEntregables = $this->entregables->paraTrabajo($trabajo, $usuario, $verInterno);

        return [
            ...$propsEntregables,
            'trabajo' => [
                ...$this->datos->trabajo($trabajo, $usuario),
                ...$this->fila($trabajo),
                'version' => $version,
                'prioridad_operativa_id' => $trabajo->prioridad_operativa_id,
                'fecha_inicio_programada' => $trabajo->fecha_inicio_programada?->format('Y-m-d\TH:i'),
                'fecha_inicio_real' => $trabajo->fecha_inicio_real?->format('Y-m-d\TH:i'),
                'fecha_finalizacion' => $trabajo->fecha_finalizacion?->format('Y-m-d\TH:i'),
                'fecha_cancelacion' => $trabajo->fecha_cancelacion?->format('Y-m-d\TH:i'),
                'indicaciones_internas' => $verInterno ? $trabajo->indicaciones_internas : null,
                'asignaciones' => $trabajo->asignaciones->map(fn (AsignacionTrabajo $asignacion): array => [
                    ...$this->responsable($asignacion),
                    'id' => $asignacion->id,
                    'asignado_por' => $asignacion->asignador->name,
                    'fecha_asignacion' => $asignacion->fecha_asignacion->format('Y-m-d\TH:i'),
                    'desasignado_por' => $asignacion->desasignador?->name,
                    'fecha_desasignacion' => $asignacion->fecha_desasignacion?->format('Y-m-d\TH:i'),
                    'motivo_desasignacion' => $verInterno ? $asignacion->motivo_desasignacion : null,
                ]),
                'historial' => $trabajo->historial()
                    ->when(! $propsEntregables['puedeVerEntregables'], fn ($query) => $query->whereNull('entregable_id'))
                    ->with('usuario:id,name')->latest('id')->get()
                    ->map(fn (HistorialIniciativa $evento): array => [
                        'id' => $evento->id,
                        'descripcion' => $evento->descripcion,
                        'persona' => $evento->usuario->name,
                        'fecha' => $evento->created_at->format('Y-m-d\TH:i'),
                    ]),
                'observaciones' => $verInterno ? $trabajo->comentarios()->whereNull('entregable_id')->with('usuario:id,name')
                    ->latest('id')->get()->map(fn (ComentarioIniciativa $comentario): array => [
                        'id' => $comentario->id,
                        'descripcion' => $comentario->comentario,
                        'persona' => $comentario->usuario->name,
                        'fecha' => $comentario->created_at?->format('Y-m-d\TH:i'),
                    ]) : [],
            ],
            'catalogos' => $this->datos->catalogos(false),
            'candidatos' => $abierto && $asignar ? User::query()->where('is_active', true)
                ->whereHas('roles.permissions', fn (Builder $query) => $query->where('permissions.nombre', 'trabajos.ejecutar'))
                ->whereDoesntHave('roles', fn (Builder $query) => $query->where('roles.nombre', Role::ADMINISTRADOR))
                ->orderBy('name')->get(['id', 'name']) : [],
            'permisos' => [
                'asignar' => $abierto && $asignar,
                'programar' => $abierto && $gestionar,
                'ejecutar' => $ejecutar,
                'cancelar' => $gate->allows('cancelar', $trabajo),
                'verInterno' => $verInterno,
                'verIniciativa' => $gate->allows('view', $trabajo->iniciativa),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function fila(TrabajoComunicacional $trabajo): array
    {
        $fechaLimite = $trabajo->fechaLimite();
        $vencido = $trabajo->estaVencido();

        return [
            ...$this->datos->trabajoBasico($trabajo),
            'iniciativa' => [
                'codigo' => $trabajo->iniciativa->codigo,
                'titulo' => $trabajo->iniciativa->nombre_actividad,
                'origen' => $trabajo->iniciativa->origen?->value,
            ],
            'responsables' => $trabajo->asignaciones->filter(fn (AsignacionTrabajo $asignacion): bool => $asignacion->esAsignacionActiva())
                ->sortByDesc('es_responsable_principal')->values()->map($this->responsable(...)),
            'prioridad_operativa' => $trabajo->prioridadOperativa?->nombre,
            'fecha_entrega_acordada' => $fechaLimite->format('Y-m-d\TH:i'),
            'vencido' => $vencido,
            'proximo_a_vencer' => ! $vencido && in_array($trabajo->estado_ejecucion, Ejecucion::CODIGOS_PENDIENTES, true)
                && $fechaLimite->lte(now()->addDays(3)),
        ];
    }

    /** @return array{usuario_id: int, nombre: string, principal: bool} */
    private function responsable(AsignacionTrabajo $asignacion): array
    {
        return [
            'usuario_id' => $asignacion->usuario_id,
            'nombre' => $asignacion->usuario->name,
            'principal' => $asignacion->es_responsable_principal,
        ];
    }
}
