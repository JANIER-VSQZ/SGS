<?php

namespace App\Http\Requests\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ListarTrabajosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows($this->routeIs('trabajos.mis') ? 'verMisTrabajos' : 'viewAny', TrabajoComunicacional::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:150'],
            'origen' => ['nullable', Rule::enum(OrigenIniciativa::class)],
            'tipo_servicio_id' => ['nullable', 'integer', 'min:1'],
            'responsable_id' => ['nullable', 'integer', 'min:1'],
            'estado_ejecucion' => ['nullable', Rule::enum(CodigoEstadoEjecucion::class)],
            'prioridad_operativa_id' => ['nullable', 'integer', 'min:1'],
            'vencidos' => ['nullable', 'boolean'],
            'sin_asignar' => ['nullable', 'boolean'],
        ];
    }
}
