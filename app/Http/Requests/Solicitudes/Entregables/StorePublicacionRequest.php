<?php

namespace App\Http\Requests\Solicitudes\Entregables;

class StorePublicacionRequest extends PublicacionRequest
{
    protected const bool CREANDO = true;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return $this->reglasPlanificacion();
    }
}
