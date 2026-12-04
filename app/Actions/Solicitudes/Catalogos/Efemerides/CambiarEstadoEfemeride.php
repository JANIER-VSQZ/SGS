<?php

namespace App\Actions\Solicitudes\Catalogos\Efemerides;

use App\Models\Solicitudes\Catalogos\Efemeride;

class CambiarEstadoEfemeride
{
    public function execute(Efemeride $efemeride, bool $activo): void
    {
        $efemeride->update(['activo' => $activo]);
    }
}
