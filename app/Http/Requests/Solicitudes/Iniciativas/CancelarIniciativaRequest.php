<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Iniciativas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CancelarIniciativaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('cancelar', $this->route('iniciativa'));
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'max:3000']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'motivo.required' => 'Indica el motivo de cancelación.',
            'motivo.string' => 'El motivo debe ser un texto.',
            'motivo.max' => 'El motivo no puede superar los 3000 caracteres.',
        ];
    }
}
