<?php

namespace Database\Factories\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Catalogos\ModalidadCobertura;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Concerns\ConsultaCatalogos;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;

/** @extends Factory<DetalleCobertura> */
class DetalleCoberturaFactory extends Factory
{
    use ConsultaCatalogos;

    protected $model = DetalleCobertura::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trabajo_id' => TrabajoComunicacional::factory()->deCobertura(),
            'fecha_inicio_evento' => now()->addDays(3)->setTime(9, 0),
            'fecha_fin_actividad' => fn (array $atributos): CarbonInterface => Date::parse($atributos['fecha_inicio_evento'])->addHours(3),
            'fecha_limite_cobertura' => fn (array $atributos): CarbonInterface => Date::parse($atributos['fecha_fin_actividad'] ?? $atributos['fecha_inicio_evento'])->addDay(),
            'publico_participante' => fake()->numberBetween(15, 100),
            'municipio_id' => null,
            'requerimientos_especiales' => 'Registrar testimonios con autorización de los participantes.',
            'historias_relevantes' => 'Experiencias de organización comunitaria frente al cambio climático.',
            ...$this->ubicacionPresencial(),
        ];
    }

    public function presencial(): static
    {
        return $this->state($this->ubicacionPresencial());
    }

    public function virtual(): static
    {
        return $this->state([
            'modalidad_id' => $this->modalidad('Virtual'),
            'municipio_id' => null,
            'lugar_evento' => null,
            'direccion' => null,
            'enlace_ubicacion' => null,
            'enlace_reunion_virtual' => 'https://reuniones.example.test/taller',
            'requiere_transporte' => false,
            'requiere_hospedaje' => false,
        ]);
    }

    public function hibrida(): static
    {
        return $this->presencial()->state([
            'modalidad_id' => $this->modalidad('Híbrida'),
            'enlace_reunion_virtual' => 'https://reuniones.example.test/taller',
        ]);
    }

    public function requiereTransporte(): static
    {
        return $this->state(['requiere_transporte' => true]);
    }

    public function requiereHospedaje(): static
    {
        return $this->state(['requiere_hospedaje' => true]);
    }

    /** @return array<string, mixed> */
    private function ubicacionPresencial(): array
    {
        return [
            'modalidad_id' => $this->modalidad('Presencial'),
            'lugar_evento' => 'Centro comunitario de prueba',
            'direccion' => 'Salón de reuniones del centro comunitario ficticio.',
            'enlace_ubicacion' => 'https://mapas.example.test/centro-comunitario',
            'enlace_reunion_virtual' => null,
            'requiere_transporte' => false,
            'requiere_hospedaje' => false,
        ];
    }

    /** @return \Closure(): int */
    private function modalidad(string $nombre): \Closure
    {
        return fn (): int => $this->idCatalogo(ModalidadCobertura::query()->where('nombre', $nombre), "la modalidad {$nombre}");
    }

    public function configure(): static
    {
        return $this->afterMaking(fn (DetalleCobertura $detalle) => $this->comprobarServicio((int) $detalle->trabajo_id, CodigoTipoServicio::COBERTURA));
    }
}
