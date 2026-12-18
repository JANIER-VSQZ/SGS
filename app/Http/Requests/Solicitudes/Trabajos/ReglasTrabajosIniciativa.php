<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Http\Requests\Solicitudes\Iniciativas\ReglasAdjuntosIniciativa;
use App\Http\Requests\Solicitudes\Iniciativas\ReglasCamposIniciativa;
use App\Models\Solicitudes\Catalogos\ModalidadCobertura;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Validation\Rule;

class ReglasTrabajosIniciativa
{
    public const int MAX_TRABAJOS = 20;

    public function __construct(private readonly ReglasVideoYGraficos $videoYGraficos) {}

    /** @return array<string, list<mixed>> */
    public function para(mixed $trabajos, ?IniciativaComunicacional $iniciativa, bool $permiteReemplazos): array
    {
        if (! is_array($trabajos) || ! array_is_list($trabajos) || count($trabajos) > self::MAX_TRABAJOS) {
            return [];
        }

        $servicios = TipoServicio::query()->whereKey($this->identificadoresCatalogo($trabajos, 'tipo_servicio_id'))->get()->keyBy('id');
        $modalidades = ModalidadCobertura::query()->whereKey($this->identificadoresCatalogo($trabajos, 'cobertura.modalidad_id'))->get()->keyBy('id');
        $existentes = $iniciativa?->loadMissing([
            'trabajos.detalleCobertura.tiposCobertura',
            'trabajos.detalleVideo.plataformasPublicacion',
            'trabajos.detallesGraficos.plataformasPublicacion',
        ])
            ->trabajos->keyBy('id');

        $creando = $iniciativa === null;
        $reglas = [];
        foreach ($trabajos as $indice => $fila) {
            $campo = "trabajos.$indice";
            $datos = is_array($fila) ? $fila : [];
            $actual = is_scalar($datos['id'] ?? null) ? $existentes?->get((int) $datos['id']) : null;
            $codigo = is_scalar($datos['tipo_servicio_id'] ?? null) ? $servicios->get((int) $datos['tipo_servicio_id'])?->codigo : null;
            $modalidadId = data_get($datos, 'cobertura.modalidad_id');
            $modalidad = is_scalar($modalidadId) ? $modalidades->get((int) $modalidadId) : null;

            $reglas += $this->reglasTrabajo($campo, $actual, $codigo, $creando, $permiteReemplazos)
                + $this->reglasDetalleTrabajo($campo, $datos['graficos'] ?? [], $actual, $codigo, $modalidad, $creando);
        }

        return $reglas;
    }

    /**
     * @param  list<mixed>  $trabajos
     * @return list<int>
     */
    private function identificadoresCatalogo(array $trabajos, string $campo): array
    {
        return array_values(collect($trabajos)->pluck($campo)
            ->filter(fn ($id): bool => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn ($id): int => (int) $id)->unique()->all());
    }

    /** @return array<string, list<mixed>> */
    private function reglasTrabajo(
        string $campo,
        ?TrabajoComunicacional $actual,
        ?CodigoTipoServicio $codigo,
        bool $creando,
        bool $permiteReemplazos,
    ): array {
        $esCobertura = $codigo === CodigoTipoServicio::COBERTURA;
        $fechaEnPeriodo = [
            'bail', ...ReglasCamposIniciativa::fecha(true), 'after_or_equal:fecha_inicio', 'before_or_equal:fecha_finalizacion',
        ];

        return [
            $campo => ['required', Rule::array([
                'id', 'tipo_servicio_id', 'prioridad_id', 'titulo', 'fecha_inicio_solicitada', 'fecha_entrega_solicitada',
                'indicaciones_adicionales', 'cobertura', 'video', 'graficos', 'archivos', 'archivos_eliminados',
            ])],
            "$campo.id" => $creando ? ['missing'] : ['sometimes', 'required', 'integer', 'min:1', 'distinct'],
            "$campo.tipo_servicio_id" => ['required', 'integer', ReglasCamposIniciativa::activo('tipos_servicio', $actual?->tipo_servicio_id)],
            "$campo.prioridad_id" => ['required', 'integer', ReglasCamposIniciativa::activo('prioridades', $actual?->prioridad_id)],
            "$campo.titulo" => ['required', 'string', 'max:255'],
            "$campo.fecha_inicio_solicitada" => $esCobertura ? $fechaEnPeriodo : ['exclude'],
            "$campo.fecha_entrega_solicitada" => $esCobertura ? ReglasCamposIniciativa::fecha(true) : $fechaEnPeriodo,
            "$campo.indicaciones_adicionales" => ReglasCamposIniciativa::texto(),
            ...ReglasAdjuntosIniciativa::para("$campo.", $creando || $actual === null, $permiteReemplazos),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasDetalleTrabajo(
        string $campo,
        mixed $productos,
        ?TrabajoComunicacional $actual,
        ?CodigoTipoServicio $codigo,
        ?ModalidadCobertura $modalidad,
        bool $creando,
    ): array {
        $reglas = match ($codigo) {
            CodigoTipoServicio::COBERTURA => ReglasCoberturaTrabajo::para("$campo.cobertura", $actual?->detalleCobertura, $modalidad, $creando),
            CodigoTipoServicio::VIDEO => $this->videoYGraficos->video("$campo.video", $actual?->detalleVideo),
            CodigoTipoServicio::PRODUCTO_GRAFICO => $this->videoYGraficos->graficos("$campo.graficos", $productos, $actual?->detallesGraficos->keyBy('id')->all() ?? [], $creando),
            default => [],
        };

        return $reglas + [
            "$campo.cobertura" => ['missing'],
            "$campo.video" => ['missing'],
            "$campo.graficos" => ['missing'],
        ];
    }
}
