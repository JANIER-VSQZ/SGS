<?php

namespace App\Actions\Solicitudes\Catalogos\TiposCobertura;

use App\Models\Solicitudes\Catalogos\TipoCobertura;

class ActualizarTipoCobertura
{
    /** @param array{nombre: string|null, descripcion: string|null} $datos */
    public function execute(TipoCobertura $tipoCobertura, array $datos): void
    {
        $tipoCobertura->update($datos);
    }
}
