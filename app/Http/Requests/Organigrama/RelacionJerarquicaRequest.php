<?php

namespace App\Http\Requests\Organigrama;

use App\Enums\TipoRelacion;
use App\Support\PeriodoVigencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class RelacionJerarquicaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string|Enum>> */
    public function rules(): array
    {
        return [
            'puesto_superior_id' => ['required', 'integer', 'exists:puestos,id'],
            'puesto_subordinado_id' => ['required', 'integer', 'exists:puestos,id', 'different:puesto_superior_id'],
            'puesto_origen_id' => [$this->isMethod('POST') ? 'nullable' : 'exclude', 'integer', 'exists:puestos,id'],
            'tipo' => ['required', Rule::enum(TipoRelacion::class)],
        ] + PeriodoVigencia::reglas();
    }
}
