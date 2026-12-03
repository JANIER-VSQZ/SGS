<?php

namespace App\Http\Requests\Solicitudes\Catalogos\Efemerides;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEstadoEfemerideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cambiarEstado', $this->route('efemeride')) ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'activo' => ['required', 'boolean'],
        ];
    }
}
