<?php

namespace App\Http\Requests\Solicitudes\Entregables;

class ConfirmarPublicacionRequest extends PublicacionRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'fecha_publicacion' => $this->fechaReal(),
            'url_publicacion' => ['required', 'string', 'url:http,https', 'max:2048'],
        ];
    }
}
