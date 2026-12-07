<?php

namespace App\Http\Requests\Solicitudes\Trabajos;

use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class GuardarAsignacionesTrabajoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $trabajo = $this->route('trabajo');

        return $trabajo instanceof TrabajoComunicacional
            && Gate::any(['asignar', 'reasignar'], $trabajo);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'responsables_ids' => ['required', 'array', 'list', 'min:1'],
            'responsables_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'responsable_principal_id' => ['required', 'integer', 'min:1'],
            'version' => ['required', 'integer', 'min:0'],
            'motivo' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
