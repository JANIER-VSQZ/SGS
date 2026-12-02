<?php

namespace App\Http\Requests\Organigrama;

use App\Enums\EstadoRegistro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

abstract class RegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $datos = [];

        $campos = [
            'nombres',
            'apellidos',
            'nombre',
            'correo_electronico',
            'correo',
            'telefono',
            'numero',
            'descripcion',
            'observaciones',
        ];

        foreach ($campos as $campo) {
            $valor = $this->input($campo);

            if (is_string($valor)) {
                $valor = trim($valor);

                if (in_array($campo, ['nombres', 'apellidos', 'nombre'], true)) {
                    $valor = preg_replace('/ +/', ' ', $valor);
                }

                $datos[$campo] = $valor;
            }
        }

        $this->merge($datos);
    }

    /** @return list<string|Enum> */
    protected function reglasEstado(): array
    {
        // Existing states change through the explicit, confirmed PATCH action.
        return [$this->isMethod('POST') ? 'required' : 'prohibited', Rule::enum(EstadoRegistro::class)];
    }
}
