<?php

namespace App\Http\Requests\Organigrama;

use App\Rules\Organigrama\NombreDepartamentoValido;
use Illuminate\Validation\Rules\Enum;

class DepartamentoRequest extends RegistroRequest
{
    /** @return array<string, list<string|NombreDepartamentoValido|Enum>> */
    public function rules(): array
    {
        return [
            'codigo' => ['exclude'],
            'nombre' => ['required', 'string', 'max:150', new NombreDepartamentoValido],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'estado' => $this->reglasEstado(),

        ];
    }
}
