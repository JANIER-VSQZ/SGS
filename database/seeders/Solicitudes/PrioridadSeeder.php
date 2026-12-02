<?php

namespace Database\Seeders\Solicitudes;

use App\Models\Solicitudes\Catalogos\Prioridad;
use Illuminate\Database\Seeder;

class PrioridadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $prioridades = [
            'baja' => ['nombre' => 'Baja', 'nivel' => 1],
            'normal' => ['nombre' => 'Normal', 'nivel' => 2],
            'alta' => ['nombre' => 'Alta', 'nivel' => 3],
            'urgente' => ['nombre' => 'Urgente', 'nivel' => 4],
        ];

        foreach ($prioridades as $codigo => $atributos) {
            Prioridad::query()->firstOrCreate(['codigo' => $codigo], $atributos);
        }
    }
}
