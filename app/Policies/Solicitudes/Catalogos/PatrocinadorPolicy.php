<?php

namespace App\Policies\Solicitudes\Catalogos;

use App\Models\Solicitudes\Catalogos\Patrocinador;
use App\Models\User;

class PatrocinadorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('patrocinadores.ver');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('patrocinadores.crear');
    }

    public function update(User $user, Patrocinador $patrocinador): bool
    {
        return $user->hasPermission('patrocinadores.editar');
    }

    public function cambiarEstado(User $user, Patrocinador $patrocinador): bool
    {
        return $user->hasPermission('patrocinadores.cambiar_estado');
    }
}
