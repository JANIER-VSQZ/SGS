<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartamentosGeograficosSeeder extends Seeder
{
    public function run(): void
    {
        $departamentos = [
            'Atlántida',
            'Colón',
            'Comayagua',
            'Copán',
            'Cortés',
            'Choluteca',
            'El Paraíso',
            'Francisco Morazán',
            'Gracias a Dios',
            'Intibucá',
            'Islas de la Bahía',
            'La Paz',
            'Lempira',
            'Ocotepeque',
            'Olancho',
            'Santa Bárbara',
            'Valle',
            'Yoro',
        ];

        DB::transaction(function () use ($departamentos) {
            $ahora = now();

            foreach ($departamentos as $nombre) {
                if (! DB::table('departamentos_geograficos')->where('nombre', $nombre)->exists()) {
                    DB::table('departamentos_geograficos')->insert([
                        'nombre' => $nombre,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ]);
                }
            }
        });
    }
}
