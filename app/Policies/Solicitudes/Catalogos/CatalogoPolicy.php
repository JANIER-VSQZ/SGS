<?php

namespace App\Policies\Solicitudes\Catalogos;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class CatalogoPolicy
{
    protected const string PERMISO = '';

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(static::PERMISO.'.ver');
    }

    public function view(User $user, Model $registro): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(static::PERMISO.'.crear');
    }

    public function update(User $user, Model $registro): bool
    {
        return $user->hasPermission(static::PERMISO.'.editar');
    }

    public function cambiarEstado(User $user, Model $registro): bool
    {
        return $user->hasPermission(static::PERMISO.'.cambiar_estado');
    }

    public function delete(User $user, Model $registro): bool
    {
        return false;
    }
}
