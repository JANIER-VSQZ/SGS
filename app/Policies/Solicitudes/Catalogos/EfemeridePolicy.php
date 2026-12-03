<?php

namespace App\Policies\Solicitudes\Catalogos;

use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\User;

class EfemeridePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('efemerides.ver');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('efemerides.crear');
    }

    public function update(User $user, Efemeride $efemeride): bool
    {
        return $user->hasPermission('efemerides.editar');
    }

    public function cambiarEstado(User $user, Efemeride $efemeride): bool
    {
        return $user->hasPermission('efemerides.cambiar_estado');
    }
}
