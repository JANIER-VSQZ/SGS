<?php

namespace App\Http\Requests\Solicitudes\Catalogos\Efemerides;

use App\Models\Solicitudes\Catalogos\Efemeride;

class StoreEfemerideRequest extends EfemerideRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Efemeride::class) ?? false;
    }
}
