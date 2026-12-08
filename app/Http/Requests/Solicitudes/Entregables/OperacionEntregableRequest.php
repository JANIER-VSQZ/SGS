<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Entregables;

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

abstract class OperacionEntregableRequest extends FormRequest
{
    protected const string FORMATO_FECHA = 'Y-m-d\TH:i';

    abstract protected function habilidad(): string;

    /** @return 'se_publica'|'se_imprime'|'se_entrega'|null */
    protected function destinoRequerido(): ?string
    {
        return null;
    }

    public function authorize(): bool
    {
        $trabajo = $this->trabajo();
        $entregable = $this->entregable();

        return $trabajo !== null
            && $entregable !== null
            && $entregable->trabajo_id === $trabajo->id
            && Gate::allows($this->habilidad(), $entregable);

    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...array_fill_keys([
                'id', 'iniciativa_id', 'trabajo_id', 'entregable_id', 'publicacion_id',
                'creado_por', 'responsable_id', 'impreso_por', 'entregado_por', 'publicado_por',
                'estado', 'estado_ejecucion', 'fecha_limite', 'cantidad_impresiones',
                'fecha_impresion', 'fecha_entrega', 'fecha_publicacion', 'url_publicacion',
                'envio', 'created_at', 'updated_at', 'deleted_at', 'detalle_producto_grafico_id',
            ], ['missing']),
            'version' => ['required', 'integer', 'min:0'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $destino = $this->destinoRequerido();
            $entregable = $this->entregable();

            if ($destino === null || $entregable === null) {
                return;
            }

            $habilitado = match ($destino) {
                'se_publica' => $entregable->requierePublicacion(),
                'se_imprime' => $entregable->requiereImpresion(),
                'se_entrega' => $entregable->requiereEntrega(),
            };

            if (! $habilitado) {
                $validator->errors()->add($destino, 'El entregable no tiene seleccionado este destino.');
            }
        }];
    }

    /** @return list<string> */
    protected function fechaReal(): array
    {
        return [
            'required',
            'date_format:'.self::FORMATO_FECHA,
            'after_or_equal:1000-01-01T00:00',
            'before_or_equal:'.now()->format(self::FORMATO_FECHA),
        ];
    }

    protected function trabajo(): ?TrabajoComunicacional
    {
        $trabajo = $this->route('trabajo');

        return $trabajo instanceof TrabajoComunicacional ? $trabajo : null;
    }

    protected function entregable(): ?EntregableTrabajo
    {
        $entregable = $this->route('entregable');

        return $entregable instanceof EntregableTrabajo ? $entregable : null;
    }
}
