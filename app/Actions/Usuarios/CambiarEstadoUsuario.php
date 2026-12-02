<?php

namespace App\Actions\Usuarios;

use App\Enums\EstadoRegistro;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CambiarEstadoUsuario
{
    public function execute(User $actor, User $usuario, bool $activo): void
    {
        DB::transaction(function () use ($actor, $usuario, $activo): void {
            $administrador = Role::bloquearAdministracion();
            $usuario = User::query()->lockForUpdate()->findOrFail($usuario->id);
            Gate::forUser($actor->fresh())->authorize('updateStatus', $usuario);

            if ($usuario->is_active === $activo) {
                return;
            }

            if ($activo) {
                $empleado = $usuario->empleado()->lockForUpdate()->first();

                if ($empleado?->estado === EstadoRegistro::Inactivo) {
                    throw ValidationException::withMessages(['is_active' => 'No se puede reactivar una cuenta vinculada a un empleado inactivo.']);
                }
            } else {
                if ($usuario->hasRole(Role::ADMINISTRADOR) && ! $administrador->hayOtroUsuarioActivo($usuario)) {
                    throw ValidationException::withMessages(['is_active' => 'El sistema debe conservar al menos un administrador activo.']);
                }

                if ($actor->is($usuario)) {
                    throw ValidationException::withMessages(['is_active' => 'No puedes desactivar tu propia cuenta.']);
                }

                $usuario->setRememberToken(Str::random(60));
            }

            $usuario->is_active = $activo;

            if (! $usuario->save()) {
                throw new RuntimeException('No se pudo guardar el estado de la cuenta.');
            }

            if (! $activo && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table'))
                    ->where('user_id', $usuario->id)
                    ->delete();
            }
        }, 3);
    }
}
