<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Iniciativas;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class ReglasCamposIniciativa
{
    /** @param int|list<int>|null $actual */
    public static function activo(string $tabla, int|array|null $actual = null): Exists
    {
        return Rule::exists($tabla, 'id')->where(
            fn ($query) => $query->where(fn ($catalogo) => $catalogo->where('activo', true)->orWhereIn('id', (array) $actual))
        );
    }

    /** @return list<string> */
    public static function texto(int $maximo = 10000): array
    {
        return ['nullable', 'string', "max:$maximo"];
    }

    /** @return list<string> */
    public static function fecha(bool $obligatoria = false): array
    {
        return [$obligatoria ? 'required' : 'nullable', 'date_format:Y-m-d\TH:i'];
    }

    /** @return list<string> */
    public static function idDetalle(bool $creando): array
    {
        return $creando ? ['missing'] : ['sometimes', 'required', 'integer', 'min:1'];
    }
}
