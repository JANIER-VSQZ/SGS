<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Iniciativas;

use Illuminate\Validation\Rule;

class ReglasAdjuntosIniciativa
{
    /** @return array<string, list<mixed>> */
    public static function para(string $prefijo, bool $creando, bool $permiteReemplazos): array
    {
        $campo = $prefijo.'archivos';
        $aceptaReemplazos = $permiteReemplazos && ! $creando;
        $extensiones = implode(',', config('iniciativas.adjuntos.extensiones'));

        return [
            $campo => ['sometimes', 'array', 'list', 'max:'.config('iniciativas.adjuntos.max_archivos')],
            "$campo.*" => ['required', Rule::array([
                'uso_archivo_id', 'archivo', 'url_externa',
                ...($aceptaReemplazos ? ['reemplaza_id'] : []),
            ])],
            ...($aceptaReemplazos ? ["$campo.*.reemplaza_id" => ['sometimes', 'required', 'integer', 'min:1']] : []),
            "$campo.*.uso_archivo_id" => ['required', 'integer', ReglasCamposIniciativa::activo('usos_archivos')],
            "$campo.*.archivo" => [
                'nullable', "required_without:$campo.*.url_externa", "prohibits:$campo.*.url_externa",
                'file', "mimes:$extensiones", "extensions:$extensiones", 'max:'.config('iniciativas.adjuntos.max_archivo_kb'),
            ],
            "$campo.*.url_externa" => ['nullable', "required_without:$campo.*.archivo", 'string', 'url:http,https', 'max:2048'],
            $prefijo.'archivos_eliminados' => $creando ? ['missing'] : ['sometimes', 'array', 'list'],
            $prefijo.'archivos_eliminados.*' => ['integer', 'min:1'],
        ];
    }
}
