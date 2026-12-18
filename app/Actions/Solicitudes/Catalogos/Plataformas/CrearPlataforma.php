<?php

namespace App\Actions\Solicitudes\Catalogos\Plataformas;

use App\Models\Solicitudes\Catalogos\Plataforma;

class CrearPlataforma
{
    /** @param array{nombre: string} $datos */
    public function execute(array $datos): Plataforma
    {
        return Plataforma::query()->create($datos);
    }
}
