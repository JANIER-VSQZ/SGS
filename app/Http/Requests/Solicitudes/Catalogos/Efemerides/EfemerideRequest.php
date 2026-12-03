<?php

namespace App\Http\Requests\Solicitudes\Catalogos\Efemerides;

use App\Models\Solicitudes\Catalogos\Proyecto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class EfemerideRequest extends FormRequest
{
    /** @return array<string, list<string|Exists>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'proyecto_id' => ['nullable', 'integer', Rule::exists(Proyecto::class, 'id')],
            'es_recurrente' => ['required', 'boolean'],
        ];
    }
}
