<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;

final readonly class PeriodoVigencia
{
    public string $inicio;

    public ?string $fin;

    public function __construct(mixed $inicio, mixed $fin = null)
    {
        $datos = Validator::make(['fecha_inicio' => $inicio, 'fecha_fin' => $fin], self::reglas())->validate();
        $this->inicio = $datos['fecha_inicio'];
        $this->fin = $datos['fecha_fin'];
    }

    /** @return array<string, list<string>> */
    public static function reglas(): array
    {
        return [
            'fecha_inicio' => ['required', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
        ];
    }
}
