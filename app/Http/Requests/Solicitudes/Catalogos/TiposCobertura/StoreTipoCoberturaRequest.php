<?php

namespace App\Http\Requests\Solicitudes\Catalogos\TiposCobertura;

use App\Models\Solicitudes\Catalogos\TipoCobertura;

class StoreTipoCoberturaRequest extends TipoCoberturaRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', TipoCobertura::class) ?? false;
    }
}
