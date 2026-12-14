<?php

namespace App\Services;

use App\Models\Modulo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;

class MenuService
{
    /** @return list<array{nombre: string, grupo: string, icono: string|null, url: string}> */
    public function obtenerModulos(User $user): array
    {
        if (! $user->is_active) {
            return [];
        }

        $permisos = $user->roles()
            ->with('permissions')
            ->get()
            ->flatMap->permissions;

        return array_values(Modulo::query()
            ->where('activo', true)
            ->whereNotIn('ruta', ['solicitudes.todas', 'solicitudes.aprobaciones.index'])
            ->where(fn (Builder $query) => $query
                ->whereIn('permission_id', $permisos->pluck('id')->unique())
                ->orWhereIn('ruta', ['organigrama.index', 'iniciativas.index', 'solicitudes.index']))
            ->when($user->cannot('organigrama.administrar'), fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->where('grupo', '!=', 'Organigrama')->orWhere('ruta', 'organigrama.index')))
            ->when($user->cannot('usuarios.administrar'), fn (Builder $query) => $query
                ->where('ruta', '!=', 'admin.usuarios.index'))
            ->orderBy('orden')
            ->get()
            ->filter(fn ($modulo): bool => Route::has($modulo->ruta)
                && match ($modulo->ruta) {
                    'iniciativas.index', 'solicitudes.index' => $user->can('viewAny', IniciativaComunicacional::class),
                    'planificaciones.index' => $user->can('verPlanificaciones', IniciativaComunicacional::class),
                    default => true,
                })
            ->map(function (Modulo $modulo) use ($user): array {
                $esSolicitudes = $modulo->ruta === 'solicitudes.index';
                $ruta = $esSolicitudes && $user->can('verTodas', IniciativaComunicacional::class)
                    ? 'solicitudes.todas'
                    : $modulo->ruta;

                return [
                    'nombre' => $esSolicitudes ? 'Solicitudes' : $modulo->nombre,
                    'grupo' => $modulo->grupo,
                    'icono' => $modulo->icono,
                    'url' => route($ruta),
                ];
            })
            ->all());
    }
}
