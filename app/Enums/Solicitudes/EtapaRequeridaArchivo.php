<?php

namespace App\Enums\Solicitudes;

enum EtapaRequeridaArchivo: string
{
    case ENVIO = 'envio';
    case APROBACION = 'aprobacion';
    case EJECUCION = 'ejecucion';
    case ENTREGA = 'entrega';
}
