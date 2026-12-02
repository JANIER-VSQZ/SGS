<?php

namespace Database\Factories\Solicitudes\Concerns;

trait EstadosDeActividad
{
    public function activo(): static
    {
        return $this->state(['activo' => true]);
    }

    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }
}
