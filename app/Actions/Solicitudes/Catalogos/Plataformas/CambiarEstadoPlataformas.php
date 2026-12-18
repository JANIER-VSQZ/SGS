<?php

namespace App\Actions\Solicitudes\Catalogos\Plataformas;

use App\Models\Solicitudes\Catalogos\Plataforma;

class CambiarEstadoPlataformas
{
    public function execute(Plataforma $plataforma, bool $activo): void
    {
        $plataforma->update(['activo' => $activo]);
    }
}
