<?php

namespace App\Http\Requests\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CambiarEjecucionTrabajoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $trabajo = $this->route('trabajo');
        $habilidad = $this->input('estado_ejecucion') === Ejecucion::CANCELADO->value
            ? 'cancelar'
            : 'ejecutar';

        return $trabajo instanceof TrabajoComunicacional
            && Gate::allows($habilidad, $trabajo);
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
            'estado_ejecucion' => [
                'required',
                Rule::enum(Ejecucion::class)->only([
                    Ejecucion::EN_CURSO,
                    Ejecucion::EN_PAUSA,
                    Ejecucion::TERMINADO,
                    Ejecucion::CANCELADO,
                ]),
            ],
            'motivo' => ['exclude_unless:estado_ejecucion,cancelado', 'required', 'string', 'max:3000'],
        ];
    }
}
