<?php

namespace App\Policies\Solicitudes\Catalogos;

use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\User;

class ProyectoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('proyectos.ver');
    }

    public function view(User $user, Proyecto $proyecto): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('proyectos.crear');
    }

    public function update(User $user, Proyecto $proyecto): bool
    {
        return $user->hasPermission('proyectos.editar');
    }

    public function cambiarEstado(User $user, Proyecto $proyecto): bool
    {
        return $user->hasPermission('proyectos.cambiar_estado');
    }

    public function delete(User $user, Proyecto $proyecto): bool
    {
        return false;
    }
}
