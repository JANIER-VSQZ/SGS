<?php

namespace App\Http\Requests\Organigrama;

use App\Enums\TipoRelacion;
use Illuminate\Validation\Rule;

class EstructuraListadoRequest extends ListadoRequest
{
    public function rules(): array
    {
        return [
            'empleado_id' => ['nullable', 'integer', 'exists:empleados,id'],
            'puesto_id' => ['nullable', 'integer', 'exists:puestos,id'],
            'puesto_superior_id' => ['nullable', 'integer', 'exists:puestos,id'],
            'puesto_subordinado_id' => ['nullable', 'integer', 'exists:puestos,id'],
            'tipo' => ['nullable', Rule::enum(TipoRelacion::class)],
            'fecha' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
            'vigencia' => ['nullable', Rule::in(['vigente', 'futura', 'finalizada', 'todas'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
