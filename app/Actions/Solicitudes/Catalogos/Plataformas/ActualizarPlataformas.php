<?php

namespace App\Actions\Solicitudes\Catalogos\Plataformas;

use App\Models\Solicitudes\Catalogos\Plataforma;

class ActualizarPlataformas
{
    /** @param array{nombre: string} $datos */
    public function execute(Plataforma $plataforma, array $datos): void
    {
        $plataforma->update($datos);
    }
}
