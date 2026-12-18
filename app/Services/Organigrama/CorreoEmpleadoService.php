<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\CorreoEmpleado;
use App\Models\Organigrama\Empleado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CorreoEmpleadoService
{
    public function seleccionar(Empleado $empleado): ?CorreoEmpleado
    {
        $empleado->loadMissing('correos');

        return $empleado->correos
            ->filter(fn (CorreoEmpleado $correo): bool => $correo->tipo === 'institucional' || $correo->es_principal)
            ->sortBy(fn (CorreoEmpleado $correo): array => [
                $correo->tipo === 'institucional' ? 0 : 1,
                $correo->es_principal ? 0 : 1,
                $correo->id,
            ])
            ->first();
    }

    public function principalValido(Empleado $empleado): ?string
    {
        $empleado->loadMissing('correos');
        $principal = $empleado->correos
            ->where('es_principal', true)
            ->sortBy('id')
            ->first();

        return $principal !== null && $this->esValido($principal)
            ? $this->normalizar($principal->correo)
            : null;
    }

    public function normalizar(string $correo): string
    {
        return Str::lower(trim($correo));
    }

    public function esValido(CorreoEmpleado $correo): bool
    {
        return Validator::make(
            ['email' => $this->normalizar($correo->correo)],
            ['email' => ['required', 'email', 'max:255']],
        )->passes();
    }

    public function reservadoParaEmpleado(string $correo, ?int $exceptoEmpleado = null): bool
    {
        return CorreoEmpleado::query()
            ->whereRaw('LOWER(correo) = ?', [$this->normalizar($correo)])
            ->where(fn (Builder $query) => $query->where('tipo', 'institucional')->orWhere('es_principal', true))
            ->when($exceptoEmpleado !== null, fn (Builder $query) => $query->where('empleado_id', '!=', $exceptoEmpleado))
            ->exists();
    }
}
