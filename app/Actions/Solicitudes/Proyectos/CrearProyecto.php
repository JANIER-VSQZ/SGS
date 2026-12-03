<?php

namespace App\Actions\Solicitudes\Proyectos;

use App\Models\Solicitudes\Catalogos\Proyecto;

class CrearProyecto
{
    /** @param array{nombre: string, descripcion?: string|null, patrocinador_id?: int|null} $datos */
    public function execute(array $datos): Proyecto
    {
        return Proyecto::create($datos);
    }
}
