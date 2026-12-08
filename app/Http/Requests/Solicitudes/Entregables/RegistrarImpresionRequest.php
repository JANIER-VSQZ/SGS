<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Entregables;

use Illuminate\Validation\Rule;

class RegistrarImpresionRequest extends OperacionEntregableRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $entregable = $this->entregable();
        $corrigiendo = $entregable !== null && (
            $entregable->fecha_impresion !== null
            || $entregable->impreso_por !== null
            || $entregable->cantidad_impresiones !== null
        );

        return [
            ...parent::rules(),
            'cantidad_impresiones' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'fecha_impresion' => $this->fechaReal(),
            'motivo' => [Rule::requiredIf($corrigiendo), 'nullable', 'string', 'max:2000'],
        ];
    }

    protected function habilidad(): string
    {
        return 'registrarImpresion';
    }

    protected function destinoRequerido(): string
    {
        return 'se_imprime';
    }
}
