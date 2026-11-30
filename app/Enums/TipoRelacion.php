<?php

namespace App\Enums;

enum TipoRelacion: string
{
    case Directa = 'directa';
    case Funcional = 'funcional';
    case Proyecto = 'proyecto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Directa => 'Supervisión directa',
            self::Funcional => 'Supervisión funcional',
            self::Proyecto => 'Supervisión por proyecto',
        };
    }
}
