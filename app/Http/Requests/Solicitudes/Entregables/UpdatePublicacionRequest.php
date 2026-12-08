<?php

namespace App\Http\Requests\Solicitudes\Entregables;

class UpdatePublicacionRequest extends PublicacionRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return $this->reglasPlanificacion();
    }
}
