<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Entregables;

use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Entregables\Publicacion;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

abstract class PublicacionRequest extends OperacionEntregableRequest
{
    protected const bool CREANDO = false;

    private ?Publicacion $publicacionResuelta = null;

    public function authorize(): bool
    {
        if (! parent::authorize()) {
            return false;
        }

        if (! static::CREANDO) {
            $this->publicacion();
        }

        return true;
    }

    protected function habilidad(): string
    {
        return 'gestionarPublicaciones';
    }

    protected function destinoRequerido(): string
    {
        return 'se_publica';
    }

    protected function publicacion(): Publicacion
    {
        if ($this->publicacionResuelta !== null) {
            return $this->publicacionResuelta;
        }

        $id = $this->route('publicacionId');
        $entregable = $this->entregable();

        abort_unless(
            $entregable !== null
                && (is_int($id) || is_string($id))
                && ctype_digit((string) $id)
                && (int) $id > 0,
            404,
        );

        return $this->publicacionResuelta = $entregable->publicaciones()->findOrFail($id);
    }

    /** @return array <string, list<mixed>> */
    protected function reglasPlanificacion(): array
    {
        $actual = static::CREANDO ? null : $this->publicacion();
        $plataforma = Rule::exists(Plataforma::class, 'id')
            ->where(function (Builder $query) use ($actual): void {
                $query->where(function (Builder $opciones) use ($actual): void {
                    $opciones->where('activo', true);

                    if ($actual !== null) {
                        $opciones->orWhere('id', $actual->plataforma_id);
                    }
                });
            });

        $fechaAnterior = $actual?->fecha_programada?->format(self::FORMATO_FECHA);

        return [
            ...parent::rules(),
            'envio' => static::CREANDO ? ['required', 'uuid'] : ['missing'],
            'plataforma_id' => ['bail', 'required', 'integer', 'min:1', $plataforma],
            'texto_publicacion' => ['required', 'string', 'max:10000'],
            'observaciones' => ['nullable', 'string', 'max:10000'],
            'fecha_programada' => [
                ...(! static::CREANDO ? ['present'] : []),
                'nullable',
                'date_format:'.self::FORMATO_FECHA,
                'after_or_equal:1000-01-01T00:00',
                Rule::when(
                    $this->input('fecha_programada') !== $fechaAnterior,
                    ['after:'.now()->format(self::FORMATO_FECHA)],
                ),
            ],
        ];
    }
}
