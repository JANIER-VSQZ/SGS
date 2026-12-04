<?php

namespace App\Http\Requests\Solicitudes\Catalogos\Efemerides;

use App\Http\Requests\Solicitudes\Catalogos\UpdateEstadoCatalogoRequest;

class UpdateEstadoEfemerideRequest extends UpdateEstadoCatalogoRequest
{
    protected const string PARAMETRO = 'efemeride';
}
