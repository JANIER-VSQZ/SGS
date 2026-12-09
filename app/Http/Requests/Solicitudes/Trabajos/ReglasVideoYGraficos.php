<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Trabajos;

use App\Enums\Solicitudes\OrientacionVideo;
use App\Enums\Solicitudes\TipoProduccionVideo;
use App\Enums\Solicitudes\UnidadMedida;
use App\Http\Requests\Solicitudes\Iniciativas\ReglasCamposIniciativa;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Models\Solicitudes\Trabajos\DetalleVideo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReglasVideoYGraficos
{
    private const int MAX_PRODUCTOS_GRAFICOS = 20;

    private const array CAMPOS_PUBLICACION = [
        'requiere_publicacion', 'plataforma_publicacion_id', 'plataformas_publicacion_ids', 'fecha_publicacion_programada',
    ];

    public function __construct(private readonly Request $solicitud) {}

    /** @return array<string, list<mixed>> */
    public function video(string $campo, ?DetalleVideo $actual): array
    {
        return [
            $campo => ['required', Rule::array([
                'tipo_produccion', 'duracion_estimada_segundos', 'formato_video', 'orientacion',
                'requiere_grabacion', 'requiere_subtitulos', 'requiere_locucion', 'resolucion', 'relacion_aspecto',
                ...self::CAMPOS_PUBLICACION,
            ])],
            "$campo.tipo_produccion" => ['required', Rule::enum(TipoProduccionVideo::class)],
            "$campo.duracion_estimada_segundos" => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            "$campo.formato_video" => ReglasCamposIniciativa::texto(50),
            "$campo.orientacion" => ['nullable', Rule::enum(OrientacionVideo::class)],
            "$campo.requiere_grabacion" => ['sometimes', 'boolean'],
            "$campo.requiere_subtitulos" => ['sometimes', 'boolean'],
            "$campo.requiere_locucion" => ['sometimes', 'boolean'],
            "$campo.resolucion" => ReglasCamposIniciativa::texto(30),
            "$campo.relacion_aspecto" => ReglasCamposIniciativa::texto(20),
            ...$this->reglasPublicacion($campo),
            ...$this->reglasPlataformasPublicacion($campo, $actual),
        ];
    }

    /**
     * @param  array<int, DetalleProductoGrafico>  $actuales
     * @return array<string, list<mixed>>
     */
    public function graficos(string $campo, mixed $productos, array $actuales, bool $creando): array
    {
        $producto = "$campo.*";

        return [
            $campo => ['required', 'array', 'list', 'min:1', 'max:'.self::MAX_PRODUCTOS_GRAFICOS],
            $producto => ['required', Rule::array([
                'id', 'cantidad_piezas', 'dimensiones_id', 'ancho_personalizado', 'alto_personalizado',
                'unidad_medida_personalizada', 'tipo_producto_id', 'contenido_textual', 'descripcion', 'indicaciones_diseno',
                ...self::CAMPOS_PUBLICACION, 'requiere_impresion', 'cantidad_impresiones_solicitadas',
            ])],
            "$producto.id" => ReglasCamposIniciativa::idDetalle($creando),
            "$producto.cantidad_piezas" => ['required', 'integer', 'min:1', 'max:4294967295'],
            "$producto.contenido_textual" => ReglasCamposIniciativa::texto(),
            "$producto.descripcion" => ReglasCamposIniciativa::texto(),
            "$producto.indicaciones_diseno" => ReglasCamposIniciativa::texto(),
            ...$this->reglasPublicacion($producto),
            "$producto.requiere_impresion" => ['sometimes', 'boolean'],
            "$producto.cantidad_impresiones_solicitadas" => [
                "prohibited_unless:$producto.requiere_impresion,true,1",
                'nullable', 'integer', 'min:1', 'max:4294967295',
            ],
            ...$this->reglasMedidasPersonalizadas($producto),
            ...$this->reglasCatalogosGraficos($campo, $productos, $actuales),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasMedidasPersonalizadas(string $producto): array
    {
        $ancho = "$producto.ancho_personalizado";
        $alto = "$producto.alto_personalizado";
        $unidad = "$producto.unidad_medida_personalizada";
        $medida = ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'];

        return [
            $ancho => ["required_with:$alto,$unidad", ...$medida],
            $alto => ["required_with:$ancho,$unidad", ...$medida],
            $unidad => ["required_with:$ancho,$alto", 'nullable', Rule::enum(UnidadMedida::class)],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasPublicacion(string $campo): array
    {
        return [
            "$campo.requiere_publicacion" => ['sometimes', 'boolean'],
            "$campo.fecha_publicacion_programada" => [
                "required_if:$campo.requiere_publicacion,true,1", "prohibited_unless:$campo.requiere_publicacion,true,1",
                ...ReglasCamposIniciativa::fecha(),
            ],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasPlataformasPublicacion(string $campo, DetalleVideo|DetalleProductoGrafico|null $actual): array
    {
        $singular = "$campo.plataforma_publicacion_id";
        $lista = "$campo.plataformas_publicacion_ids";
        $plataformasActuales = array_values($actual?->plataformasPublicacion->modelKeys() ?? []);
        $catalogo = ReglasCamposIniciativa::activo('plataformas', array_map('intval', $plataformasActuales));
        $condiciones = [
            'bail', "required_if:$campo.requiere_publicacion,true,1", "prohibited_unless:$campo.requiere_publicacion,true,1", 'nullable',
        ];

        if ($this->solicitud->has($singular) && ! $this->solicitud->has($lista)) {
            return [$singular => [...$condiciones, 'integer', $catalogo]];
        }

        return [
            $singular => ['missing'],
            $lista => [...$condiciones, 'array', 'list'],
            "$lista.*" => ['bail', 'required', 'integer', 'distinct', $catalogo],
        ];
    }

    /**
     * @param  array<int, DetalleProductoGrafico>  $actuales
     * @return array<string, list<mixed>>
     */
    private function reglasCatalogosGraficos(string $campo, mixed $productos, array $actuales): array
    {
        if (! is_array($productos) || ! array_is_list($productos) || count($productos) > self::MAX_PRODUCTOS_GRAFICOS) {
            return [];
        }

        $reglas = [];
        foreach ($productos as $indice => $producto) {
            $actual = is_array($producto) && is_scalar($producto['id'] ?? null) ? ($actuales[(int) $producto['id']] ?? null) : null;
            $fila = "$campo.$indice";
            $reglas["$fila.dimensiones_id"] = [
                'nullable', 'integer', ReglasCamposIniciativa::activo('dimensiones_productos', $actual?->dimensiones_id),
                "prohibits:$fila.ancho_personalizado,$fila.alto_personalizado,$fila.unidad_medida_personalizada",
            ];
            $reglas["$fila.tipo_producto_id"] = ['nullable', 'integer', ReglasCamposIniciativa::activo('tipos_producto', $actual?->tipo_producto_id)];
            $reglas += $this->reglasPlataformasPublicacion($fila, $actual);
        }

        return $reglas;
    }
}
