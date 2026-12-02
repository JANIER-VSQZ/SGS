<?php

namespace App\Actions\Usuarios;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Empleado;
use App\Models\Role;
use App\Models\User;
use App\Services\Organigrama\CorreoEmpleadoService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CrearUsuarioDesdeEmpleado
{
    public function __construct(private CorreoEmpleadoService $correos) {}

    public function execute(int $empleadoId): User
    {
        $correoDisponible = null;

        try {
            return DB::transaction(function () use ($empleadoId, &$correoDisponible): User {
                $empleado = Empleado::query()->lockForUpdate()->find($empleadoId);

                if ($empleado === null || $empleado->estado !== EstadoRegistro::Activo) {
                    throw ValidationException::withMessages(['empleado_id' => 'Selecciona un empleado existente y activo.']);
                }

                if ($empleado->user()->exists()) {
                    throw ValidationException::withMessages(['empleado_id' => 'El empleado ya tiene una cuenta.']);
                }

                $correo = $this->correos->seleccionar($empleado);

                if ($correo === null || ! $this->correos->esValido($correo)) {
                    throw ValidationException::withMessages([
                        'empleado_id' => 'El empleado necesita un correo elegible y válido. Actualiza sus datos en el módulo de empleados.',
                    ]);
                }

                $correoDisponible = $this->correos->normalizar($correo->correo);

                if (User::query()->conCorreo($correoDisponible)->exists()) {
                    throw ValidationException::withMessages(['empleado_id' => 'El correo seleccionado ya está vinculado a otra cuenta.']);
                }

                $usuario = new User([
                    'name' => $empleado->nombre_completo,
                    'email' => $correoDisponible,
                    'password' => Str::random(64),
                ]);

                $usuario->empleado()->associate($empleado);
                $usuario->is_active = true;

                if (! $usuario->save()) {
                    throw new RuntimeException('No se pudo guardar la cuenta del empleado.');
                }

                $rol = Role::query()->where('nombre', Role::SOLICITANTE)->firstOrFail();
                $usuario->roles()->attach($rol);

                return $usuario;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (User::query()->where('empleado_id', $empleadoId)->exists()) {
                throw ValidationException::withMessages(['empleado_id' => 'El empleado ya tiene una cuenta.']);
            }

            if ($correoDisponible !== null && User::query()->conCorreo($correoDisponible)->exists()) {
                throw ValidationException::withMessages(['empleado_id' => 'El correo seleccionado ya está vinculado a otra cuenta.']);
            }

            throw $exception;
        }
    }
}
