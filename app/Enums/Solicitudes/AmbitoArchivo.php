<?php

namespace App\Enums\Solicitudes;

enum AmbitoArchivo: string
{
    case INICIATIVA = 'iniciativa';
    case TRABAJO = 'trabajo';
    case ENTREGABLE = 'entregable';
}
