<?php

namespace App\Http\Requests\Solicitudes\Catalogos\Efemerides;

class UpdateEfemerideRequest extends EfemerideRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('efemeride')) ?? false;
    }
}
