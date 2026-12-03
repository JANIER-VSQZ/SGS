<?php

namespace App\Actions\Solicitudes\Proyectos;

use App\Models\Solicitudes\Catalogos\Proyecto;

class CambiarEstadoProyecto
{
    public function execute(Proyecto $proyecto, bool $activo): Proyecto
    {
        $proyecto->update(['activo' => $activo]);

        return $proyecto;
    }
}
