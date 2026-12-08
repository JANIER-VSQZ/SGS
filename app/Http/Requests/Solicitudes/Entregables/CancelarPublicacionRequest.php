<?php

namespace App\Http\Requests\Solicitudes\Entregables;

class CancelarPublicacionRequest extends PublicacionRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'motivo' => ['required', 'string', 'max:2000'],
        ];
    }
}
