<?php

namespace App\Enums\Solicitudes;

enum EstadoPublicacion: string
{
    case PENDIENTE = 'pendiente';
    case PROGRAMADA = 'programada';
    case PUBLICADA = 'publicada';
    case CANCELADA = 'cancelada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::PROGRAMADA => 'Programada',
            self::PUBLICADA => 'Publicada',
            self::CANCELADA => 'Cancelada',
        };
    }

    public static function opciones(): array
    {
        return array_map(
            fn (self $caso) => [
                'value' => $caso->value,
                'etiqueta' => $caso->etiqueta(),
            ],
            self::cases()
        );
    }
}
