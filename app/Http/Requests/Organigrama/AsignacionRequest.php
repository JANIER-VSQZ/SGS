<?php

namespace App\Http\Requests\Organigrama;

use App\Support\PeriodoVigencia;
use Illuminate\Foundation\Http\FormRequest;

class AsignacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'empleado_id' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'integer', 'exists:empleados,id'],
            'puesto_id' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'integer', 'exists:puestos,id'],
            'puesto_origen_id' => [$this->isMethod('POST') ? 'nullable' : 'exclude', 'integer', 'exists:puestos,id'],
            'es_principal' => ['required', 'boolean'],
        ] + PeriodoVigencia::reglas();
    }

    public function messages(): array
    {
        return ['*.prohibited' => 'El empleado y el puesto de una asignación no se pueden sustituir. Finalice el período y registre una nueva asignación.'];
    }
}
