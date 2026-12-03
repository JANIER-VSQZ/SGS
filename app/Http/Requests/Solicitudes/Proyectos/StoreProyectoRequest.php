<?php

namespace App\Http\Requests\Solicitudes\Proyectos;

use App\Models\Solicitudes\Catalogos\Proyecto;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

class StoreProyectoRequest extends ProyectoRequest
{
    /**
     * Determina si el usuario esta autorizado para realizar esta accion.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Proyecto::class) ?? false;
    }

    /**
     * Obtiene las reglas de validacion para esta request.
     *
     * @return array<string, list<string|Unique|Exists>>
     */
    public function rules(): array
    {
        return $this->reglas(Rule::unique(Proyecto::class, 'nombre'));
    }
}
