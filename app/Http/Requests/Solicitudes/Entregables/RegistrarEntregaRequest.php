<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Entregables;

use App\Services\Solicitudes\Iniciativas\RequisitosAdjuntos;
use Illuminate\Validation\Validator;

class RegistrarEntregaRequest extends OperacionEntregableRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'fecha_entrega' => $this->fechaReal(),
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $validator): void {
                $trabajo = $this->trabajo();
                $entregable = $this->entregable();

                if ($validator->errors()->isNotEmpty() || $trabajo === null || $entregable === null) {
                    return;
                }

                if ($entregable->entregaRealizada()) {
                    $validator->errors()->add('fecha_entrega', 'La entrega ya fue registrada.');

                    return;
                }

                app(RequisitosAdjuntos::class)->validarEntregable(
                    $validator,
                    $trabajo,
                    $entregable,
                    validarMinimos: true,
                );

                if ($trabajo->iniciativa?->esSolicitud() === true
                    && ! $entregable->asociacionesArchivos()->noInternos()
                        ->whereDoesntHave('versionSiguiente')->exists()) {
                    $validator->errors()->add('archivos', 'Marca al menos un adjunto como compartible con el solicitante.');
                }
            },
        ];
    }

    protected function habilidad(): string
    {
        return 'registrarEntrega';
    }

    protected function destinoRequerido(): string
    {
        return 'se_entrega';
    }
}
