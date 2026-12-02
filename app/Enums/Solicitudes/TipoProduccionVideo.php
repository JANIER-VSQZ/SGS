<?php

namespace App\Enums\Solicitudes;

enum TipoProduccionVideo: string
{
    case PRODUCCION = 'produccion';
    case EDICION = 'edicion';
    case PRODUCCION_EDICION = 'produccion_edicion';
}
