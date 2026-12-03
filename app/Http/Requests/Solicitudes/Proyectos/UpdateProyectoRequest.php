<?php

namespace App\Http\Requests\Solicitudes\Proyectos;

use App\Models\Solicitudes\Catalogos\Proyecto;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

class UpdateProyectoRequest extends ProyectoRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('proyecto')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string|Unique|Exists>>
     */
    public function rules(): array
    {
        return $this->reglas(Rule::unique(Proyecto::class, 'nombre')->ignore($this->route('proyecto')));
    }
}
