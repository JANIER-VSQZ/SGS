<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ParentescosSeeder extends Seeder
{
    public function run(): void
    {
        $parentescos = [
            'Padre',
            'Madre',
            'Hermano/a',
            'Hijo/a',
            'Cónyuge',
            'Pareja',
            'Abuelo/a',
            'Tío/a',
            'Primo/a',
            'Sobrino/a',
            'Amigo/a',
            'Otro',
        ];

        DB::transaction(function () use ($parentescos) {
            $ahora = now();

            foreach ($parentescos as $nombre) {
                if (! DB::table('parentescos')->where('nombre', $nombre)->exists()) {
                    DB::table('parentescos')->insert([
                        'nombre' => $nombre,
                        'estado' => 'activo',
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ]);
                }
            }
        });
    }
}
