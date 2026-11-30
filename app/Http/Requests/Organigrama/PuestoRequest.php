<?php

namespace App\Http\Requests\Organigrama;

class PuestoRequest extends RegistroRequest
{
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
