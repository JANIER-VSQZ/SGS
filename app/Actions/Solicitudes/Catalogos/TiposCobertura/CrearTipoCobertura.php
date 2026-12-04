<?php

namespace App\Actions\Solicitudes\Catalogos\TiposCobertura;

use App\Models\Solicitudes\Catalogos\TipoCobertura;

class CrearTipoCobertura
{
    /** @param array{nombre: string|null, descripcion: string|null} $datos */
    public function execute(array $datos): TipoCobertura
    {
        return TipoCobertura::query()->create($datos);
    }
}
