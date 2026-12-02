<?php

namespace Database\Factories\Solicitudes\Concerns;

trait EstadosDeVisibilidad
{
    public function interno(): static
    {
        return $this->state(['es_interno' => true]);
    }

    public function visibleAlSolicitante(): static
    {
        return $this->state(['es_interno' => false]);
    }
}
