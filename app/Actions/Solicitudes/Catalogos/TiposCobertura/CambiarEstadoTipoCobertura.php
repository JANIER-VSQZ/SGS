<?php

namespace App\Actions\Solicitudes\Catalogos\TiposCobertura;

use App\Models\Solicitudes\Catalogos\TipoCobertura;

class CambiarEstadoTipoCobertura
{
    public function execute(TipoCobertura $tipoCobertura, bool $activo): void
    {
        $tipoCobertura->update(['activo' => $activo]);
    }
}
