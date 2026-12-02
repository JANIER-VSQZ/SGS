<?php

namespace App\Enums\Solicitudes;

enum TipoAlmacenamiento: string
{
    case ADMINISTRADO = 'administrado';
    case ENLACE_EXTERNO = 'enlace_externo';
}
