<?php

namespace Database\Seeders\Solicitudes;

use Illuminate\Database\Seeder;

class SolicitudesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            PrioridadSeeder::class,
            TipoServicioSeeder::class,
            PlataformaSeeder::class,
            ModalidadCoberturaSeeder::class,
            TipoCoberturaSeeder::class,
            TipoProductoSeeder::class,
            DimensionProductoSeeder::class,
            UsoArchivoSeeder::class,
            TipoServicioUsoArchivoSeeder::class,
        ]);
    }
}
