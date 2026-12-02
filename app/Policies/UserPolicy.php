<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->puedeAdministrar($user, 'usuarios.ver');
    }

    public function create(User $user): bool
    {
        return $this->puedeAdministrar($user, 'usuarios.crear');
    }

    public function updateRole(User $user, User $usuario): bool
    {
        return $this->puedeAdministrar($user, 'usuarios.asignar_roles');
    }

    public function updateStatus(User $user, User $usuario): bool
    {
        return $this->puedeAdministrar($user, 'usuarios.cambiar_estado');
    }

    public function resetPassword(User $user, User $usuario): bool
    {
        return $this->puedeAdministrar($user, 'usuarios.restablecer_contrasena');
    }

    public function delete(User $user, User $usuario): bool
    {
        return $user->is($usuario) && $user->is_active
            && $usuario->empleado_id === null && ! $usuario->hasRole(Role::ADMINISTRADOR);
    }

    private function puedeAdministrar(User $user, string $permiso): bool
    {
        return $user->can('usuarios.administrar') && $user->hasPermission($permiso);
    }
}
