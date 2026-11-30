<?php

namespace App\Http\Requests\Organigrama;

use App\Rules\Organigrama\NombreDepartamentoValido;

class DepartamentoRequest extends RegistroRequest
{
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
