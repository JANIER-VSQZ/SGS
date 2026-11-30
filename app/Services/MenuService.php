<?php

namespace App\Services;

use App\Models\Modulo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;

class MenuService
{
    public function obtenerModulos(User $user): array
    {
        if (! $user->is_active) {
            return [];
        }

        $permisos = $user->roles()
            ->with('permissions')
            ->get()
            ->flatMap->permissions;

        return Modulo::query()
            ->where('activo', true)
            ->whereIn('permission_id', $permisos->pluck('id')->unique())
            ->when(! $permisos->contains('nombre', 'organigrama.ver'), fn (Builder $query) => $query->where('grupo', '!=', 'Organigrama'))
            ->orderBy('orden')
            ->get()
            ->filter(fn ($modulo) => Route::has($modulo->ruta))
            ->map(fn ($modulo) => [
                'nombre' => $modulo->nombre,
                'grupo' => $modulo->grupo,
                'icono' => $modulo->icono,
                'url' => route($modulo->ruta),
            ])
            ->values()
            ->all();
    }
}
