<?php

namespace App\Actions\Solicitudes\Catalogos\Efemerides;

use App\Models\Solicitudes\Catalogos\Efemeride;

class ActualizarEfemeride
{
    /** @param array{nombre: string, descripcion: string|null, fecha: string|null, dia: int|null, mes: int|null, dias_anticipacion: int, proyecto_id: int|null, es_recurrente: bool} $datos */
    public function execute(Efemeride $efemeride, array $datos): void
    {
        $efemeride->update($datos);
    }
}
