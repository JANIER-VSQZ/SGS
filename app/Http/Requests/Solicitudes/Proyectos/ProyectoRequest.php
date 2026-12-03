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
        ];
    }

    /** @return array{nombre: string, descripcion?: string|null, patrocinador_id?: int|null} */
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

        return $datos;
    }
}
