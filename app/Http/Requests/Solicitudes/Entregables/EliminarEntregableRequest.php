<?php

namespace App\Http\Requests\Solicitudes\Entregables;

class EliminarEntregableRequest extends OperacionEntregableRequest
{
    protected function habilidad(): string
    {
        return 'delete';
    }
}
