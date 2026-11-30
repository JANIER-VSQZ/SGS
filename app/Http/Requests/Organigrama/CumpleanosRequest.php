<?php

namespace App\Http\Requests\Organigrama;

use Illuminate\Validation\Rule;

class CumpleanosRequest extends ListadoRequest
{
    public function rules(): array
    {
        return [
            'anio' => ['nullable', 'integer', 'between:1900,2100'],
            'mes' => ['nullable', 'integer', 'between:1,12'],
            'vista' => ['nullable', Rule::in(['mensual', 'anual'])],
            'departamento_id' => ['nullable', 'integer', 'exists:departamentos,id'],
        ];
    }
}
