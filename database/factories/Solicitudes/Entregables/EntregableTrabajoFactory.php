<?php

namespace Database\Factories\Solicitudes\Entregables;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Trabajos\TrabajoComunicacionalFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;
use InvalidArgumentException;

use function Illuminate\Support\enum_value;

/** @extends Factory<EntregableTrabajo> */
class EntregableTrabajoFactory extends Factory
{
    protected $model = EntregableTrabajo::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'detalle_producto_grafico_id' => null,
            'trabajo_id' => fn (array $atributos): int|TrabajoComunicacionalFactory => isset($atributos['detalle_producto_grafico_id'])
                ? (int) DetalleProductoGrafico::query()->whereKey($atributos['detalle_producto_grafico_id'])->firstOrFail()->trabajo_id
                : TrabajoComunicacional::factory(),
            'nombre' => fake()->randomElement(['Material para revisión', 'Resumen de actividad', 'Contenido de difusión']),
            'descripcion' => 'Material de prueba preparado por el equipo de Comunicaciones.',
            'estado_ejecucion' => CodigoEstadoEjecucion::SIN_INICIAR,
            'fecha_limite' => function (array $atributos): CarbonInterface {
                $trabajo = TrabajoComunicacional::query()->whereKey($atributos['trabajo_id'])->firstOrFail();

                return Date::parse($trabajo->fecha_entrega_acordada ?? $trabajo->fecha_entrega_solicitada);
            },
            'fecha_entrega' => fn (array $atributos) => enum_value($atributos['estado_ejecucion']) === CodigoEstadoEjecucion::TERMINADO->value ? now() : null,
            'se_publica' => false,
            'se_imprime' => false,
            'cantidad_impresiones' => fn (array $atributos): ?int => $atributos['se_imprime'] ? fake()->numberBetween(20, 100) : null,
        ];
    }

    public function pendiente(): static
    {
        return $this->state(['estado_ejecucion' => CodigoEstadoEjecucion::SIN_INICIAR]);
    }

    public function enCurso(): static
    {
        return $this->state(['estado_ejecucion' => CodigoEstadoEjecucion::EN_CURSO]);
    }

    public function terminado(): static
    {
        return $this->state(['estado_ejecucion' => CodigoEstadoEjecucion::TERMINADO]);
    }

    public function cancelado(): static
    {
        return $this->state(['estado_ejecucion' => CodigoEstadoEjecucion::CANCELADO]);
    }

    public function paraPublicacion(): static
    {
        return $this->state(['se_publica' => true, 'se_imprime' => false]);
    }

    public function paraImpresion(): static
    {
        return $this->state(['se_publica' => false, 'se_imprime' => true]);
    }

    public function paraPublicacionEImpresion(): static
    {
        return $this->state(['se_publica' => true, 'se_imprime' => true]);
    }

    public function paraUsoInterno(): static
    {
        return $this->state(['se_publica' => false, 'se_imprime' => false]);
    }

    public function configure(): static
    {
        return $this->afterMaking(function (EntregableTrabajo $entregable): void {
            if ($entregable->detalle_producto_grafico_id !== null
                && ! $entregable->detalleGrafico()->where('trabajo_id', $entregable->trabajo_id)->exists()) {
                throw new InvalidArgumentException('El detalle gráfico debe pertenecer al trabajo del entregable.');
            }
        });
    }
}
