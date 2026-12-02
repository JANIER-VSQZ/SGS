<?php

namespace App\Enums\Solicitudes;

enum UnidadMedida: string
{
    case PIXELES = 'px';
    case MILIMETROS = 'mm';
    case CENTIMETROS = 'cm';
    case METROS = 'm';
    case PULGADAS = 'in';
}
