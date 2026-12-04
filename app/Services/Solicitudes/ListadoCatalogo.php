<?php

namespace App\Services\Solicitudes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class ListadoCatalogo
{
    public const array FILTROS = [
        'buscar' => ['nullable', 'string', 'max:150'],
        'estado' => ['nullable', 'in:activo,inactivo'],
    ];

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array{buscar?: string|null, estado?: string|null}  $filtros
     * @param  non-empty-list<string>  $columnasBusqueda
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginar(Builder $query, array $filtros, array $columnasBusqueda = ['nombre']): LengthAwarePaginator
    {
        $buscar = $filtros['buscar'] ?? '';
        $estado = $filtros['estado'] ?? null;

        if ($buscar !== '') {
            $query->where(function (Builder $consulta) use ($columnasBusqueda, $buscar): void {
                foreach ($columnasBusqueda as $columna) {
                    $consulta->orWhereLike($columna, '%'.$buscar.'%');
                }
            });
        }

        if ($estado !== null) {
            $query->where('activo', $estado === 'activo');
        }

        return $query->orderBy('id')->paginate(15)->withQueryString();
    }
}
