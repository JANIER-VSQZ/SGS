<?php

namespace App\Http\Requests\Solicitudes\Trabajos;

use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RegistrarObservacionTrabajoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $trabajo = $this->route('trabajo');

        return $trabajo instanceof TrabajoComunicacional
            && Gate::allows('ejecutar', $trabajo);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['comentario' => ['required', 'string', 'max:10000']];
    }
}
