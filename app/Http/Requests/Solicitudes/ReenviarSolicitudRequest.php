<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes;

use App\Http\Requests\Solicitudes\Iniciativas\GuardarIniciativaRequest;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use Illuminate\Support\Facades\Gate;

class ReenviarSolicitudRequest extends GuardarIniciativaRequest
{
    public function authorize(): bool
    {
        $iniciativa = $this->route('iniciativa');

        return $iniciativa instanceof IniciativaComunicacional && Gate::allows('enviarCorreccion', $iniciativa);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'respuestas' => ['required', 'array'],
            'respuestas.*' => ['required', 'array:atendida,respuesta'],
            'respuestas.*.atendida' => ['sometimes', 'boolean'],
            'respuestas.*.respuesta' => ['nullable', 'string', 'max:3000'],
        ];
    }

    protected function permiteReemplazos(): bool
    {
        return true;
    }
}
