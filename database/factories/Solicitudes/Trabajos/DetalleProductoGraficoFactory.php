<?php

namespace Database\Factories\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Catalogos\DimensionProducto;
use App\Models\Solicitudes\Catalogos\TipoProducto;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Database\Factories\Solicitudes\Concerns\ConsultaCatalogos;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DetalleProductoGrafico> */
class DetalleProductoGraficoFactory extends Factory
{
    use ConsultaCatalogos;

    protected $model = DetalleProductoGrafico::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trabajo_id' => TrabajoComunicacional::factory()->deProductoGrafico(),
            'cantidad_piezas' => fake()->numberBetween(1, 5),
            'contenido_textual' => 'Participa en el encuentro comunitario y comparte tus propuestas.',
            'descripcion' => 'Piezas de difusión para una actividad de participación ciudadana.',
            'indicaciones_diseno' => 'Dar prioridad a la legibilidad y al contraste.',
            ...$this->producto('Post para redes sociales', 'Post cuadrado'),
        ];
    }

    public function digital(): static
    {
        return $this->state($this->producto('Post para redes sociales', 'Post cuadrado'));
    }

    public function impreso(): static
    {
        return $this->state($this->producto('Afiche', 'A3'));
    }

    /** @return array{tipo_producto_id: \Closure(): int, dimensiones_id: \Closure(): int} */
    private function producto(string $tipo, string $dimension): array
    {
        return [
            'tipo_producto_id' => fn (): int => $this->idCatalogo(TipoProducto::query()->where('nombre', $tipo), "el tipo de producto {$tipo}"),
            'dimensiones_id' => fn (): int => $this->idCatalogo(DimensionProducto::query()->where('nombre', $dimension), "la dimensión {$dimension}"),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(fn (DetalleProductoGrafico $detalle) => $this->comprobarServicio((int) $detalle->trabajo_id, CodigoTipoServicio::PRODUCTO_GRAFICO));
    }
}
