<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\EntregableTrabajoPolicy;
use App\Policies\Solicitudes\TrabajoPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/** @phpstan-import-type EventoActividad from ConsultaDashboard */
class ConsultaActividadDashboard
{
    private const int LIMITE = 6;

    private const array SEGUIMIENTO = [
        'iniciativa_registrada' => 'Iniciativa registrada',
        'iniciativa_actualizada' => 'Iniciativa actualizada',
        'iniciativa_cancelada' => 'Iniciativa cancelada',
        'cambios_solicitados' => 'Cambios solicitados',
        'solicitud_reenviada' => 'Solicitud reenviada',
        'observaciones_confirmadas' => 'Observaciones confirmadas',
        'trabajo_aceptado' => 'Trabajo aprobado',
        'trabajo_rechazado' => 'Trabajo rechazado',
        'trabajo_cancelado' => 'Trabajo cancelado',
    ];

    private const array TRABAJOS = [
        'trabajo_asignado' => 'Trabajo asignado',
        'trabajo_reasignado' => 'Trabajo reasignado',
        'trabajo_programacion_actualizada' => 'Programación actualizada',
        'trabajo_iniciado' => 'Trabajo iniciado',
        'trabajo_pausado' => 'Trabajo pausado',
        'trabajo_reanudado' => 'Trabajo reanudado',
        'trabajo_finalizado' => 'Trabajo finalizado',
    ];

    private const array ENTREGABLES = [
        'entregable_registrado' => 'Entregable registrado',
        'impresion_registrada' => 'Impresión registrada',
        'entrega_registrada' => 'Entrega registrada',
        'publicacion_confirmada' => 'Publicación realizada',
    ];

    public function __construct(
        private readonly TrabajoPolicy $trabajos,
        private readonly EntregableTrabajoPolicy $entregables,
    ) {}

    /** @return list<EventoActividad>|null */
    public function consultar(User $usuario): ?array
    {
        $gate = Gate::forUser($usuario);
        $verTodas = $gate->allows('verTodas', IniciativaComunicacional::class);
        $verPropias = $gate->allows('solicitudes.ver_propias')
            && $gate->allows('viewAny', IniciativaComunicacional::class);
        $verTrabajos = $gate->allows('viewAny', TrabajoComunicacional::class);

        if (! $verTodas && ! $verPropias && ! $verTrabajos) {
            return null;
        }

        $iniciativas = $this->iniciativasVisibles(
            $usuario,
            $verTodas,
            $verPropias,
            $gate->allows('verPlanificaciones', IniciativaComunicacional::class),
        )->select('iniciativas_comunicacionales.id');

        $trabajosVigentes = TrabajoComunicacional::query()
            ->select('trabajos_comunicacionales.id')
            ->whereColumn('trabajos_comunicacionales.iniciativa_id', 'historial_iniciativas.iniciativa_id');

        $trabajosVisibles = $this->trabajos->visiblesPara($usuario)
            ->select('trabajos_comunicacionales.id')
            ->whereColumn('trabajos_comunicacionales.iniciativa_id', 'historial_iniciativas.iniciativa_id');

        $entregablesVisibles = $this->entregables->visiblesPara($usuario)
            ->select('entregables_trabajo.id')
            ->whereColumn('entregables_trabajo.trabajo_id', 'historial_iniciativas.trabajo_id');

        $eventos = HistorialIniciativa::query()
            ->where(static fn (Builder $visibles): Builder => $visibles
                ->where(static fn (Builder $seguimiento): Builder => $seguimiento
                    ->whereIn('accion', array_keys(self::SEGUIMIENTO))
                    ->whereIn('iniciativa_id', $iniciativas)
                    ->whereNull('entregable_id')
                    ->where(static fn (Builder $trabajo): Builder => $trabajo
                        ->whereNull('trabajo_id')
                        ->orWhereIn('trabajo_id', $trabajosVigentes)))
                ->orWhere(static fn (Builder $trabajo): Builder => $trabajo
                    ->whereIn('accion', array_keys(self::TRABAJOS))
                    ->whereIn('trabajo_id', clone $trabajosVisibles)
                    ->whereNull('entregable_id'))
                ->orWhere(static fn (Builder $entregable): Builder => $entregable
                    ->whereIn('accion', array_keys(self::ENTREGABLES))
                    ->whereIn('trabajo_id', $trabajosVisibles)
                    ->whereIn('entregable_id', $entregablesVisibles)))
            ->with([
                'usuario:id,name',
                'iniciativa' => fn ($iniciativa) => $iniciativa
                    ->withoutTrashed()
                    ->select(['id', 'codigo', 'nombre_actividad', 'origen']),
                'trabajo' => fn ($trabajo) => $trabajo
                    ->withoutTrashed()
                    ->select(['id', 'codigo', 'titulo']),
            ])
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(self::LIMITE)
            ->get(['id', 'iniciativa_id', 'trabajo_id', 'usuario_id', 'accion', 'created_at']);

        return array_values($eventos
            ->map(fn (HistorialIniciativa $evento): array => $this->fila($evento, $verTodas))
            ->all());
    }

    /** @return Builder<IniciativaComunicacional> */
    private function iniciativasVisibles(
        User $usuario,
        bool $verTodas,
        bool $verPropias,
        bool $verPlanificaciones,
    ): Builder {
        $consulta = IniciativaComunicacional::query();

        if (! $verTodas && ! $verPropias) {
            return $consulta->whereKey([]);
        }

        return $consulta->where(function (Builder $origen) use ($usuario, $verTodas, $verPlanificaciones): void {
            $origen->where(static fn (Builder $solicitudes): Builder => $solicitudes
                ->solicitudes()
                ->whereHas('solicitud', static fn (Builder $solicitud): Builder => $verTodas
                    ? $solicitud
                    : $solicitud->where('solicitante_id', $usuario->id)));

            if ($verPlanificaciones) {
                $origen->orWhere(static fn (Builder $planificaciones): Builder => $planificaciones
                    ->planificaciones()
                    ->has('planificacion'));
            }
        });
    }

    /** @return EventoActividad */
    private function fila(HistorialIniciativa $evento, bool $verTodas): array
    {
        $accion = $evento->accion;
        $trabajo = $evento->trabajo;
        $iniciativa = $evento->iniciativa;
        $seguimiento = isset(self::SEGUIMIENTO[$accion]);
        $etiqueta = self::SEGUIMIENTO[$accion] ?? self::TRABAJOS[$accion] ?? self::ENTREGABLES[$accion];

        if ($accion === 'iniciativa_registrada' && $iniciativa?->esSolicitud()) {
            $etiqueta = 'Solicitud registrada';
        }

        $titulo = $trabajo->titulo ?? ($seguimiento ? $iniciativa?->nombre_actividad : null);
        $url = null;

        if (! $seguimiento && $trabajo !== null) {
            $url = route('trabajos.show', ['trabajo' => $trabajo->codigo], absolute: false);
        } elseif ($seguimiento && $iniciativa !== null) {
            $url = $verTodas
                ? route('iniciativas.show', ['iniciativa' => $iniciativa->codigo], absolute: false)
                : route('solicitudes.show', ['codigo' => $iniciativa->codigo], absolute: false);
        }

        return [
            'id' => $evento->id,
            'accion' => $accion,
            'descripcion' => $titulo === null ? $etiqueta : $etiqueta.' · '.$titulo,
            'fecha' => $evento->created_at->toIso8601String(),
            'persona' => $evento->usuario?->name,
            'url' => $url,
        ];
    }
}
