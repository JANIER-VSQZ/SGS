<?php

namespace App\Http\Requests\Solicitudes\Trabajos;

use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GuardarProgramacionTrabajoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $trabajo = $this->route('trabajo');

        return $trabajo instanceof TrabajoComunicacional
            && Gate::allows('gestionar', $trabajo);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:0'],
            'prioridad_operativa_id' => ['present', 'nullable', 'integer', 'min:1'],
            'fecha_inicio_programada' => [
                'present', 'nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:1000-01-01T00:00',
            ],
            'fecha_entrega_acordada' => [
                'present', 'nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:1000-01-01T00:00',
                Rule::when($this->filled('fecha_inicio_programada'), 'after_or_equal:fecha_inicio_programada'),
            ],
            'indicaciones_internas' => ['present', 'nullable', 'string', 'max:10000'],
        ];
    }
}
