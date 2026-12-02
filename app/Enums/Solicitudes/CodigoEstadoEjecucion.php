<?php

namespace App\Enums\Solicitudes;

enum CodigoEstadoEjecucion: string
{
    case SIN_INICIAR = "sin_iniciar";
    case EN_CURSO = "en_curso";
    case EN_PAUSA = "en_pausa";
    case TERMINADO = "terminado";
    case CANCELADO = "cancelado";
}
