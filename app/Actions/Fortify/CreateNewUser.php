<?php

namespace App\Actions\Fortify;

use App\Models\Role;
use App\Models\User;
use App\Services\Organigrama\CorreoEmpleadoService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function __construct(private CorreoEmpleadoService $correos) {}

    /** @param array<string, mixed> $input */
    public function create(array $input): User
    {
        if (is_string($input['email'] ?? null)) {
            $input['email'] = $this->correos->normalizar($input['email']);
        }

        $datos = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
            ],

            'password' => [
                'required',
                'confirmed',
                Password::defaults(),
            ],
        ])->validate();

        try {
            return DB::transaction(function () use ($datos): User {
                if (User::query()->conCorreo($datos['email'])->exists() || $this->correos->reservadoParaEmpleado($datos['email'])) {
                    throw ValidationException::withMessages(['email' => 'No se puede utilizar este correo electrónico.']);
                }

                $user = User::create([
                    'name' => $datos['name'],
                    'email' => $datos['email'],
                    'password' => Hash::make($datos['password']),
                ]);

                $role = Role::where('nombre', Role::SOLICITANTE)->firstOrFail();
                $user->roles()->attach($role);

                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (User::query()->conCorreo($datos['email'])->exists()) {
                throw ValidationException::withMessages(['email' => 'No se puede utilizar este correo electrónico.']);
            }

            throw $exception;
        }
    }
}
