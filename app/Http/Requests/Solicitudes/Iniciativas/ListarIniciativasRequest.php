<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ListarIniciativasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', IniciativaComunicacional::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $soloPlanificaciones = $this->routeIs('planificaciones.index');

        return [
            'buscar' => ['nullable', 'string', 'max:255'],
            'origen' => $this->routeIs('planificaciones.index', 'solicitudes.todas')
                ? ['exclude']
                : ['nullable', Rule::enum(OrigenIniciativa::class)],
            'proyecto_id' => ['nullable', 'integer', 'min:1'],
            'tipo_servicio_id' => ['nullable', 'integer', 'min:1'],
            'estado_aprobacion' => $soloPlanificaciones ? ['exclude'] : ['nullable', Rule::enum(CodigoEstadoAprobacion::class)],
            'estado_ejecucion' => ['nullable', Rule::enum(CodigoEstadoEjecucion::class)],
            'solicitante_id' => match (true) {
                $soloPlanificaciones => ['exclude'],
                Gate::allows('verTodas', IniciativaComunicacional::class) => ['nullable', 'integer', 'min:1'],
                default => ['prohibited'],
            },
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('desde'), 'after_or_equal:desde')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'string' => 'Ingresa un texto válido.',
            'max' => 'El valor supera el límite de :max.',
            'min' => 'Selecciona un registro válido.',
            'integer' => 'Selecciona un registro válido.',
            'enum' => 'Selecciona una opción válida.',
            'prohibited' => 'Este filtro no está disponible para tu cuenta.',
            'date_format' => 'Ingresa una fecha válida.',
            'after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
        ];
    }
}
