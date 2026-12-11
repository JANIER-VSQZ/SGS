<?php

namespace App\Enums\Solicitudes;

enum TipoEventoCalendario: string
{
    case COBERTURA = 'cobertura';
    case TRABAJO = 'trabajo';
    case PUBLICACION = 'publicacion';
    case IMPRESION = 'impresion';
    case ENTREGA = 'entrega';
    case EFEMERIDE = 'efemeride';
    case CAMPANA = 'campana';
}
