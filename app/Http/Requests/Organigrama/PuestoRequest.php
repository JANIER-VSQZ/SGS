<?php

namespace App\Http\Requests\Organigrama;

use Illuminate\Validation\Rules\Enum;

class PuestoRequest extends RegistroRequest
{
    /** @return array<string, list<string|Enum>> */
    public function rules(): array
    {
        return [
            'codigo' => ['exclude'],
            'cargo_id' => ['required', 'integer', 'exists:cargos,id'],
            'departamento_id' => ['required', 'integer', 'exists:departamentos,id'],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'estado' => $this->reglasEstado(),
        ];
    }
}
