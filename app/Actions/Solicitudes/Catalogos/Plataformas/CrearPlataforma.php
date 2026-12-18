<?php

namespace App\Actions\Solicitudes\Catalogos\Plataformas;

use App\Models\Solicitudes\Catalogos\Plataforma;

class CrearPlataforma{
    public function execute(array $datos): Plataforma
    {
        return Plataforma::query()->create($datos);
    }
}