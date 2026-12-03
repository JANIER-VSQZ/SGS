<?php

namespace App\Http\Requests\Solicitudes\Patrocinadores;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEstadoPatrocinadorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('cambiarEstado', $this->route('patrocinador')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'activo' => ['required', 'boolean'],
        ];
    }
}
