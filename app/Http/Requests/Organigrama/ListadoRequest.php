<?php

namespace App\Http\Requests\Organigrama;

use App\Enums\EstadoRegistro;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;

class ListadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string|Enum|In>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', Rule::enum(EstadoRegistro::class)],
            'departamento_id' => ['nullable', 'integer', 'exists:departamentos,id'],
            'cargo_id' => ['nullable', 'integer', 'exists:cargos,id'],
            'puesto_id' => ['nullable', 'integer', 'exists:puestos,id'],
            'ocupacion' => ['nullable', Rule::in(['ocupado', 'vacante'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        // Invalid query strings return to a clean index, avoiding redirect loops.
        throw new HttpResponseException(redirect()->route($this->route()->getName())->withErrors($validator));
    }
}
