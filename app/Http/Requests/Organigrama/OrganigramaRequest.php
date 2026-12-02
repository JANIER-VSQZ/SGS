<?php

namespace App\Http\Requests\Organigrama;

class OrganigramaRequest extends ListadoRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'fecha' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
            'departamento_id' => ['nullable', 'integer', 'exists:departamentos,id'],
            'puesto_id' => ['nullable', 'integer', 'exists:puestos,id'],
            'nivel' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:120'],
        ];
    }
}
