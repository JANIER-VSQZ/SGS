<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Trabajos;

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\EntregableTrabajoPolicy;
use App\Policies\Solicitudes\TrabajoPolicy;
use App\Services\ConsultaDashboard;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * @phpstan-import-type AtencionDashboard from ConsultaDashboard
 * @phpstan-import-type FilaAtencion from ConsultaDashboard
 * @phpstan-import-type MotivoAtencion from ConsultaDashboard
 */
class ConsultaAtencionTrabajos
{
    private const string FECHA_LIMITE = 'COALESCE(trabajos_comunicacionales.fecha_entrega_acordada, trabajos_comunicacionales.fecha_entrega_solicitada)';

    public function __construct(
        private readonly TrabajoPolicy $trabajos,
        private readonly EntregableTrabajoPolicy $entregables,
    ) {}

    /** @return AtencionDashboard|null */
    public function consultar(User $usuario, CarbonInterface $ahora, int $limite): ?array
    {
        if (! $this->trabajos->viewAny($usuario)) {
            return null;
        }

        $puedeGestionar = $this->trabajos->tienePermisoOperativo($usuario, 'trabajos.gestionar');
        $verMisTrabajos = $this->trabajos->verMisTrabajos($usuario);
        $puedeAsignar = $usuario->hasPermission('trabajos.ver_todos')
            && $this->trabajos->tienePermisoOperativo($usuario, 'trabajos.asignar');
        $puedeOperar = $this->entregables->puedeOperarEntregables($usuario);
        $verPublicaciones = $puedeOperar && $usuario->hasPermission('entregables.gestionar_publicaciones');
        $verImpresiones = $puedeOperar && $usuario->hasPermission('entregables.registrar_impresion');
        $verEntregas = $puedeOperar && $usuario->hasPermission('entregables.registrar_entrega');

        $visibles = $this->trabajos->visiblesPara($usuario)->select(['id', 'codigo', 'titulo']);
        $conPlazo = (clone $visibles)->selectRaw(self::FECHA_LIMITE.' As fecha_alerta');
        $plazosAccionables = clone $conPlazo;

        if (! $puedeGestionar) {
            $plazosAccionables->asignadosA($usuario->id);
        }

        $operables = $this->entregables->operablesPara($usuario);

        $consultas = array_filter([
            'trabajo_vencido' => $puedeGestionar || $verMisTrabajos
                ? (clone $plazosAccionables)->vencidos($ahora)
                : null,
            'publicacion_vencida' => $verPublicaciones
                ? $this->publicacionesVencidas(clone $visibles, clone $operables, $ahora)
                : null,
            'trabajo_sin_asignar' => $puedeAsignar
                ? (clone $conPlazo)->disponiblesParaEjecucion()
                    ->whereDoesntHave('asignaciones', static fn (Builder $asignaciones): Builder => $asignaciones->activas())
                : null,
            'trabajo_proximo_a_vencer' => $puedeGestionar || $verMisTrabajos
                ? (clone $plazosAccionables)->disponiblesParaEjecucion()
                    ->whereRaw(self::FECHA_LIMITE.' BETWEEN ? AND ?', [$ahora, $ahora->copy()->addDays(3)])
                : null,
            'impresion_pendiente' => $verImpresiones
                ? (clone $visibles)->selectRaw('NULL AS fecha_alerta')->whereIn('id', (clone $operables)
                    ->paraImpresion()
                    ->where(static fn (Builder $entregable): Builder => $entregable
                        ->whereNull('fecha_impresion')
                        ->orWhereNull('impreso_por')
                        ->orWhereNull('cantidad_impresiones')
                        ->orWhere('cantidad_impresiones', '<=', 0))
                    ->select('trabajo_id'))
                : null,
            'entrega_pendiente' => $verEntregas
                ? (clone $visibles)->selectRaw('NULL AS fecha_alerta')->whereIn('id', (clone $operables)
                    ->where('se_entrega', true)
                    ->where(static fn (Builder $entregable): Builder => $entregable
                        ->whereNull('fecha_entrega')
                        ->orWhereNull('entregado_por'))
                    ->select('trabajo_id'))
                : null,
        ]);

        if ($consultas === []) {
            return null;
        }

        $filas = [];
        foreach ($consultas as $motivo => $consulta) {
            $this->agregarMotivo($filas, $consulta, $motivo, $limite);
        }

        $enlaces = [];
        if ($puedeGestionar || $verMisTrabajos) {
            $enlaces[] = [
                'etiqueta' => 'Trabajos vencidos',
                'url' => route($puedeGestionar ? 'trabajos.index' : 'trabajos.mis', ['vencidos' => 1], absolute: false),
            ];
        }

        if ($puedeAsignar) {
            $enlaces[] = [
                'etiqueta' => 'Trabajos sin asignar',
                'url' => route('trabajos.index', ['sin_asignar' => 1], absolute: false),
            ];
        }

        return ['elementos' => array_values($filas), 'enlaces' => $enlaces];
    }

    /**
     * @param  Builder<TrabajoComunicacional>  $trabajos
     * @param  Builder<EntregableTrabajo>  $entregables
     * @return Builder<TrabajoComunicacional>
     */
    private function publicacionesVencidas(
        Builder $trabajos,
        Builder $entregables,
        CarbonInterface $ahora,
    ): Builder {
        $publicaciones = Publicacion::query()->programadas()
            ->join('entregables_trabajo', 'entregables_trabajo.id', '=', 'publicaciones.entregable_id')
            ->whereIn('publicaciones.entregable_id', $entregables->paraPublicacion()->select('entregables_trabajo.id'))
            ->whereColumn('entregables_trabajo.trabajo_id', 'trabajos_comunicacionales.id')
            ->where('publicaciones.fecha_programada', '<', $ahora)
            ->orderBy('publicaciones.fecha_programada')
            ->select('publicaciones.fecha_programada')
            ->limit(1);

        return $trabajos
            ->addSelect(['fecha_alerta' => $publicaciones])
            ->whereExists((clone $publicaciones)->toBase());
    }

    /**
     * @param  array<int, FilaAtencion>  $filas
     * @param  Builder<TrabajoComunicacional>  $consulta
     * @param  MotivoAtencion  $motivo
     */
    private function agregarMotivo(array &$filas, Builder $consulta, string $motivo, int $limite): void
    {
        $ids = array_keys($filas);
        if ($ids !== []) {
            $marcadores = implode(', ', array_fill(0, count($ids), '?'));
            $consulta->orderByRaw("CASE WHEN trabajos_comunicacionales.id IN ({$marcadores}) THEN 0 ELSE 1 END", $ids);
        }

        $trabajos = $consulta->withCasts(['fecha_alerta' => 'datetime'])
            ->orderBy('fecha_alerta')
            ->orderBy('trabajos_comunicacionales.id')
            ->limit($limite)
            ->get();

        foreach ($trabajos as $trabajo) {
            if (isset($filas[$trabajo->id])) {
                $filas[$trabajo->id]['motivos'][] = $motivo;

                continue;
            }

            if (count($filas) === $limite) {
                break;
            }

            $fecha = $trabajo->getAttribute('fecha_alerta');
            $filas[$trabajo->id] = [
                'id' => 'trabajo:'.$trabajo->codigo,
                'codigo' => $trabajo->codigo,
                'titulo' => $trabajo->titulo,
                'motivos' => [$motivo],
                'fecha' => $fecha instanceof CarbonInterface ? $fecha->toIso8601String() : null,
                'url' => route('trabajos.show', ['trabajo' => $trabajo->codigo], absolute: false),
            ];
        }
    }
}
