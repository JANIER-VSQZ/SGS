<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Entregables;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\User;
use App\Policies\Solicitudes\TrabajoPolicy;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * @phpstan-type PublicacionDelDia array{hora: string, entregable: string, plataforma: string}
 * @phpstan-type TrabajoDelDia array{titulo: string, publicaciones: list<PublicacionDelDia>}
 */
class PublicacionesProgramadasDelDia
{
    public function __construct(private readonly TrabajoPolicy $trabajos) {}

    /** @return Builder<User> */
    public function responsables(CarbonInterface $dia): Builder
    {
        $entregables = EntregableTrabajo::query()
            ->whereIn('id', $this->programadasEn($dia)->select('entregable_id'))
            ->select('trabajo_id');

        $responsables = AsignacionTrabajo::query()->activas()->principales()
            ->whereIn('trabajo_id', $entregables)
            ->select('usuario_id');

        return User::query()->where('is_active', true)->whereIn('id', $responsables);
    }

    /** @return list<TrabajoDelDia> */
    public function resumen(User $usuario, CarbonInterface $dia): array
    {
        $visibles = $this->trabajos->visiblesPara($usuario)->select('trabajos_comunicacionales.id');

        $publicaciones = $this->programadasEn($dia)
            ->whereHas('entregable.trabajo', fn (Builder $trabajo): Builder => $trabajo
                ->whereIn('trabajos_comunicacionales.id', $visibles)
                ->whereHas('asignaciones', fn (Builder $asignacion): Builder => $asignacion
                    ->activas()->principales()->deUsuario($usuario->id)))
            ->with(['entregable.trabajo', 'plataforma'])
            ->orderBy('fecha_programada')
            ->orderBy('id')
            ->get(['id', 'entregable_id', 'plataforma_id', 'fecha_programada']);

        $resumen = [];

        foreach ($publicaciones as $publicacion) {
            $entregable = $publicacion->entregable;
            $trabajo = $entregable?->trabajo;
            $plataforma = $publicacion->plataforma;
            $fecha = $publicacion->fecha_programada;

            if ($entregable === null || $trabajo === null || $plataforma === null || $fecha === null) {
                continue;
            }

            $resumen[$trabajo->id] ??= ['titulo' => $trabajo->titulo, 'publicaciones' => []];
            $resumen[$trabajo->id]['publicaciones'][] = [
                'hora' => $fecha->format('H:i'),
                'entregable' => $entregable->nombre,
                'plataforma' => $plataforma->nombre,
            ];
        }

        return array_values($resumen);
    }

    /** @return Builder<Publicacion> */
    private function programadasEn(CarbonInterface $dia): Builder
    {
        $inicio = $dia->copy()->startOfDay();
        $fin = $inicio->copy()->addDay();
        $cancelado = CodigoEstadoEjecucion::CANCELADO->value;

        return Publicacion::query()->programadas()
            ->where('fecha_programada', '>=', $inicio)
            ->where('fecha_programada', '<', $fin)
            ->whereHas('entregable', fn (Builder $entregable): Builder => $entregable
                ->paraPublicacion()
                ->where('estado_ejecucion', '<>', $cancelado)
                ->whereHas('trabajo', fn (Builder $trabajo): Builder => $trabajo
                    ->conOrigenOperativo()
                    ->where('estado_ejecucion', '<>', $cancelado)));
    }
}
