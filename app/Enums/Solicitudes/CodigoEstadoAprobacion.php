<?php

namespace App\Enums\Solicitudes;

enum CodigoEstadoAprobacion: string
{
    case PENDIENTE = "pendiente";
    case ACEPTADA = "aceptada";
    case RECHAZADA = "rechazada";
    case REQUIERE_CAMBIOS = "requiere_cambios";
    case RETIRADA = "retirada";
    case EN_REVISION = "en_revision";
}
