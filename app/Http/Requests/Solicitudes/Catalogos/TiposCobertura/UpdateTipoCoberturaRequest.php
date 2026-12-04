<?php

namespace App\Http\Requests\Solicitudes\Catalogos\TiposCobertura;

class UpdateTipoCoberturaRequest extends TipoCoberturaRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('tipoCobertura')) ?? false;
    }
}
