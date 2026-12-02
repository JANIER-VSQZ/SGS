<?php

namespace Database\Factories\Solicitudes\Concerns;

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Database\Factories\Solicitudes\Iniciativas\IniciativaComunicacionalFactory;

trait ContextoDeIniciativa
{
    /** @return array<string, mixed> */
    protected function contextoDeIniciativa(): array
    {
        return [
            'entregable_id' => null,
            'trabajo_id' => fn (array $atributos): ?int => $this->trabajoDelEntregable($atributos),
            'iniciativa_id' => fn (array $atributos): int|IniciativaComunicacionalFactory => isset($atributos['trabajo_id'])
                ? (int) TrabajoComunicacional::query()->whereKey($atributos['trabajo_id'])->firstOrFail()->iniciativa_id
                : IniciativaComunicacional::factory(),
            'usuario_id' => fn (array $atributos): int => (int) IniciativaComunicacional::query()
                ->whereKey($atributos['iniciativa_id'])->firstOrFail()->creado_por,
        ];
    }

    public function general(): static
    {
        return $this->state(['trabajo_id' => null, 'entregable_id' => null]);
    }

    public function deTrabajo(TrabajoComunicacional $trabajo): static
    {
        return $this->state(['trabajo_id' => $trabajo, 'entregable_id' => null]);
    }

    public function deEntregable(EntregableTrabajo $entregable): static
    {
        return $this->state([
            'entregable_id' => $entregable,
            'trabajo_id' => fn (array $atributos): ?int => $this->trabajoDelEntregable($atributos),
        ]);
    }

    /** @param array<string, mixed> $atributos */
    private function trabajoDelEntregable(array $atributos): ?int
    {
        return isset($atributos['entregable_id'])
            ? (int) EntregableTrabajo::query()->whereKey($atributos['entregable_id'])->firstOrFail()->trabajo_id
            : null;
    }
}
