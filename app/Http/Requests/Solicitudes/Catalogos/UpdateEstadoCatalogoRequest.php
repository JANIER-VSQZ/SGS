<?php

namespace App\Http\Requests\Solicitudes\Catalogos;

use Illuminate\Foundation\Http\FormRequest;

abstract class UpdateEstadoCatalogoRequest extends FormRequest
{
    protected const string PARAMETRO = '';

    public function authorize(): bool
    {
        return $this->user()?->can('cambiarEstado', $this->route(static::PARAMETRO)) ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'activo' => ['required', 'boolean'],
        ];
    }
}
