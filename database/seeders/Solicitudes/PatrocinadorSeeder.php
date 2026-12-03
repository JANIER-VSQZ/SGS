<?php

namespace Database\Seeders\Solicitudes;

use App\Models\Solicitudes\Catalogos\Patrocinador;
use Illuminate\Database\Seeder;

class PatrocinadorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Patrocinador::query()->firstOrCreate(['nombre' => 'Patrocinador de ejemplo activo'], ['activo' => true]);
        Patrocinador::query()->firstOrCreate(['nombre' => 'Patrocinador de ejemplo inactivo'], ['activo' => false]);
    }
}
