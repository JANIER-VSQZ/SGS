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
            ->where(fn (Builder $query) => $query
                ->whereIn('permission_id', $permisos->pluck('id')->unique())
                ->orWhereIn('ruta', ['organigrama.index', 'iniciativas.index']))
            ->when($user->cannot('organigrama.administrar'), fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->where('grupo', '!=', 'Organigrama')->orWhere('ruta', 'organigrama.index')))
            ->when($user->cannot('usuarios.administrar'), fn (Builder $query) => $query
                ->where('ruta', '!=', 'admin.usuarios.index'))
            ->orderBy('orden')
            ->get()
            ->filter(fn ($modulo): bool => Route::has($modulo->ruta)
                && match ($modulo->ruta) {
                    'iniciativas.index' => $user->can('viewany', IniciativaComunicacional::class),
                    'solicitudes.todas' => $user->can('verTodas', IniciativaComunicacional::class),
                    'planificaciones.index' => $user->can('verPlanificaciones', IniciativaComunicacional::class),
                    'solicitudes.aprobaciones.index' => $user->can(
                        'revisarSolicitudes',
                        IniciativaComunicacional::class,
                    ),
                    default => true,
                })
            ->map(fn ($modulo) => [
                'nombre' => $modulo->nombre,
                'grupo' => $modulo->grupo,
                'icono' => $modulo->icono,
                'url' => route($modulo->ruta),
            ])
            ->all());
    }
}
