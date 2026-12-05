<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes;

use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ResolverSolicitudRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $iniciativa = $this->route('iniciativa');

        return $iniciativa instanceof IniciativaComunicacional
            && Gate::allows('decidirSolicitud', $iniciativa);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                Rule::enum(Aprobacion::class)->only([Aprobacion::ACEPTADA, Aprobacion::RECHAZADA, Aprobacion::REQUIERE_CAMBIOS]),
            ],
            'version' => ['required', 'integer', 'min:0'],
            'motivo' => [
                'exclude_unless:decision,rechazada',
                'required',
                'string',
                'max:3000',
            ],
            'observaciones' => ['exclude_unless:decision,requiere_cambios', 'required', 'array', 'list', 'min:1', 'max:100'],
            'observaciones.*' => ['required', 'array:tipo,campo,trabajo_id,adjunto_id,accion_archivo,descripcion'],
            'observaciones.*.tipo' => ['required', Rule::in(['general', 'campo', 'trabajo', 'archivo', 'archivo_faltante'])],
            'observaciones.*.campo' => ['required_if:observaciones.*.tipo,campo', 'prohibited_unless:observaciones.*.tipo,campo,trabajo', 'nullable', 'string', 'max:80'],
            'observaciones.*.trabajo_id' => ['required_if:observaciones.*.tipo,trabajo', 'prohibited_unless:observaciones.*.tipo,trabajo,archivo,archivo_faltante', 'nullable', 'integer', 'min:1'],
            'observaciones.*.adjunto_id' => ['required_if:observaciones.*.tipo,archivo', 'prohibited_unless:observaciones.*.tipo,archivo', 'nullable', 'integer', 'min:1'],
            'observaciones.*.accion_archivo' => ['prohibited_unless:observaciones.*.tipo,archivo', 'nullable', Rule::in(['revisar', 'reemplazar', 'eliminar'])],
            'observaciones.*.descripcion' => ['required', 'string', 'max:3000'],
            'confirmadas' => ['sometimes', 'array', 'list'],
            'confirmadas.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'decision.enum' => 'Selecciona aceptar, rechazar o solicitar cambios.',
            'observaciones.required' => 'Agrega al menos una observación.',
            'observaciones.*.descripcion.required' => 'Describe el cambio requerido.',
            'motivo.required' => 'Escribe el motivo del rechazo.',
            'motivo.max' => 'El motivo admite hasta 3000 caracteres.',
        ];
    }
}
