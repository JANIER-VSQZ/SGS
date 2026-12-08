<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Entregables;

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Services\Solicitudes\Iniciativas\RequisitosAdjuntos;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

abstract class EntregableRequest extends OperacionEntregableRequest
{
    protected const bool CREANDO = false;

    public function authorize(): bool
    {
        if (! static::CREANDO) {
            return parent::authorize();
        }

        $trabajo = $this->trabajo();

        return $trabajo !== null
            && Gate::allows('create', [EntregableTrabajo::class, $trabajo]);
    }

    public function rules(): array
    {
        $extensiones = implode(',', config('iniciativas.adjuntos.extensiones'));

        return [
            ...parent::rules(),
            'envio' => static::CREANDO ? ['required', 'uuid'] : ['missing'],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'observaciones' => ['nullable', 'string', 'max:10000'],
            'se_publica' => ['required', 'boolean'],
            'se_imprime' => ['required', 'boolean'],
            'se_entrega' => ['required', 'boolean'],
            'archivos' => [
                'bail', static::CREANDO ? 'required' : 'sometimes', 'array', 'list',
                'max:'.config('iniciativas.adjuntos.max_archivos'),
            ],
            'archivos.*' => ['required', 'array:uso_archivo_id,archivo,url_externa,es_interno'],
            'archivos.*.uso_archivo_id' => ['required', 'integer', 'min:1'],
            'archivos.*.es_interno' => ['sometimes', 'required', 'boolean'],
            'archivos.*.archivo' => [
                'nullable', 'required_without:archivos.*.url_externa',
                'prohibits:archivos.*.url_externa', 'file',
                "mimes:$extensiones", "extensions:$extensiones",
                'max:'.config('iniciativas.adjuntos.max_archivo_kb'),
            ],
            'archivos.*.url_externa' => [
                'nullable', 'required_without:archivos.*.archivo', 'string', 'url:http,https', 'max:2048',
            ],
            'archivos_eliminados' => static::CREANDO ? ['missing'] : ['sometimes', 'array', 'list'],
            'archivos_eliminados.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $datos = $validator->validated();

            if (! $this->boolean('se_publica')
                && ! $this->boolean('se_imprime')
                && ! $this->boolean('se_entrega')) {
                $validator->errors()->add('destinos', 'Selecciona al menos un destino.');
            }

            $trabajo = $this->trabajo();
            if ($trabajo !== null) {

                app(RequisitosAdjuntos::class)->validarEntregable(
                    $validator,
                    $trabajo,
                    $this->entregable(),
                    $datos['archivos'] ?? [],
                    $datos['archivos_eliminados'] ?? [],
                );
            }
        }];
    }

    protected function habilidad(): string
    {
        return 'update';
    }
}
