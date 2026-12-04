<?php

namespace App\Http\Requests\Solicitudes\Catalogos\TiposCobertura;

use App\Http\Requests\Solicitudes\Catalogos\UpdateEstadoCatalogoRequest;

class UpdateEstadoTipoCoberturaRequest extends UpdateEstadoCatalogoRequest
{
    protected const string PARAMETRO = 'tipoCobertura';
}
