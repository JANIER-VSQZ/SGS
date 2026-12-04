<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Iniciativas;

use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\IniciativaPolicy;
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
    public function listado(User $usuario, array $filtros): array
    {
        $todas = $this->policy->verTodas($usuario);
        $visibles = IniciativaComunicacional::query()
            ->when(! $todas, fn (Builder $query) => $query->solicitudes()
                ->whereRelation('solicitud', 'solicitante_id', $usuario->id));
        $query = (clone $visibles)->with(['proyecto:id,nombre', 'creador:id,name', 'solicitud.solicitante:id,name', 'trabajos.tipoServicio:id,nombre,codigo']);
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
            $query->where('created_at', '>=', Date::parse($desde)->startOfDay());
        }
        if (($hasta = $filtros['hasta'] ?? null) !== null) {
            $query->where('created_at', '<', Date::parse($hasta)->addDay()->startOfDay());
        }

        return [
            'iniciativas' => $query->latest()->orderByDesc('id')->paginate(15)->withQueryString()
                ->through(fn (IniciativaComunicacional $iniciativa): array => [
                    ...$this->datos->encabezado($iniciativa, $usuario),
                    'trabajos' => $iniciativa->trabajos->map(fn (TrabajoComunicacional $trabajo): array => $this->datos->trabajoBasico($trabajo)),
                ]),
            'filtros' => $filtros,
            'proyectos' => Proyecto::query()->whereIn('id', (clone $visibles)->select('proyecto_id'))->orderBy('nombre')->get(['id', 'nombre']),
            'servicios' => TipoServicio::query()->orderBy('nombre')->get(['id', 'nombre']),
            'solicitantes' => $todas ? User::query()
                ->whereIn('id', Solicitud::query()->whereIn('iniciativa_id', (clone $visibles)->select('id'))->select('solicitante_id'))
                ->orderBy('name')->get(['id', 'name']) : null,
            'puedeCrear' => $this->policy->create($usuario),
        ];
    }
}
