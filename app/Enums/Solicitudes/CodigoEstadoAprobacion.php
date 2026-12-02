<?php

namespace App\Enums\Solicitudes;

enum CodigoEstadoAprobacion: string
{
    case PENDIENTE = "pendiente";
    case ACEPTADA = "aceptada";
    case RECHAZADA = "rechazada";
    case REQUIERE_CAMBIOS = "requiere_cambios";
}
