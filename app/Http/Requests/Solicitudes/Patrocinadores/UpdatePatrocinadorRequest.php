<?php

namespace App\Http\Requests\Solicitudes\Patrocinadores;

use App\Models\Solicitudes\Catalogos\Patrocinador;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UpdatePatrocinadorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('patrocinador')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string|Unique>>
     */
    public function rules(): array
    {
        return [
            'nombre' => [
                'required',
                'string',
                'max:150',
                Rule::unique(Patrocinador::class, 'nombre')->ignore($this->route('patrocinador')),
            ],
        ];
    }
}
