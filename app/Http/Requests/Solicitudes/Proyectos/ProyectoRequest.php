<?php

namespace App\Http\Requests\Solicitudes\Proyectos;

use App\Models\Solicitudes\Catalogos\Patrocinador;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

abstract class ProyectoRequest extends FormRequest
{
    /** @return array<string, list<string|Unique|Exists>> */
    protected function reglas(Unique $nombreUnico): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150', $nombreUnico],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'patrocinador_id' => ['nullable', 'integer', Rule::exists(Patrocinador::class, 'id')],
            'fecha_finalizacion' => ['bail', 'nullable', 'date_format:Y-m', 'after_or_equal:1000-01'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fecha_finalizacion.date_format' => 'Indica un mes y año de finalización válidos en el formato AAAA-MM.',
            'fecha_finalizacion.after_or_equal' => 'El año de finalización debe estar entre 1000 y 9999.',
        ];
    }

    /** @return array{nombre: string, descripcion?: string|null, patrocinador_id?: int|null, fecha_finalizacion?: string|null} */
    public function datos(): array
    {
        $validados = $this->safe();
        $datos = ['nombre' => $validados->string('nombre')->toString()];

        if ($validados->has('descripcion')) {
            $datos['descripcion'] = $validados->filled('descripcion')
                ? $validados->string('descripcion')->toString()
                : null;
        }

        if ($validados->has('patrocinador_id')) {
            $datos['patrocinador_id'] = $validados->filled('patrocinador_id')
                ? $validados->integer('patrocinador_id')
                : null;
        }

        if ($validados->has('fecha_finalizacion')) {
            $datos['fecha_finalizacion'] = $validados->filled('fecha_finalizacion')
                ? $validados->string('fecha_finalizacion')->toString().'-01'
                : null;
        }

        return $datos;
    }
}
