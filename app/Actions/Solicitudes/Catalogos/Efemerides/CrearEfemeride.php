<?php

namespace App\Actions\Solicitudes\Catalogos\Efemerides;

use App\Models\Solicitudes\Catalogos\Efemeride;

class CrearEfemeride
{
    /** @param array{nombre: string, descripcion: string|null, fecha: string|null, dia: int|null, mes: int|null, dias_anticipacion: int, proyecto_id: int|null, es_recurrente: bool} $datos */
    public function execute(array $datos): Efemeride
    {
        return Efemeride::query()->create($datos);
    }
}
