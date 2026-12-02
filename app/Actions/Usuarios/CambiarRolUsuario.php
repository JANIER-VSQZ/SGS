<?php

namespace App\Actions\Usuarios;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CambiarRolUsuario
{
    public function execute(User $actor, User $usuario, int $rolId): void
    {
        DB::transaction(function () use ($actor, $usuario, $rolId): void {
            $administrador = Role::bloquearAdministracion();
            $usuario = User::query()->lockForUpdate()->findOrFail($usuario->id);
            Gate::forUser($actor->fresh())->authorize('updateRole', $usuario);

            $rol = Role::query()->find($rolId);

            if ($rol === null) {
                throw ValidationException::withMessages(['role_id' => 'El rol seleccionado ya no existe.']);
            }

            if (! $rol->is($administrador)) {
                if ($usuario->is_active && $usuario->hasRole(Role::ADMINISTRADOR)
                    && ! $administrador->hayOtroUsuarioActivo($usuario)) {
                    throw ValidationException::withMessages(['role_id' => 'El sistema debe conservar al menos un administrador activo.']);
                }

                if ($actor->is($usuario)) {
                    throw ValidationException::withMessages(['role_id' => 'No puedes quitarte tu propio rol de administrador.']);
                }
            }

            $usuario->roles()->sync([$rol->id]);
        }, 3);
    }
}
