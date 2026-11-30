<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columnas = array_intersect(
            ['correo_electronico', 'telefono'],
            Schema::getColumnListing('empleados'),
        );

        if ($columnas === []) {
            return;
        }

        DB::transaction(function () use ($columnas): void {
            if (in_array('correo_electronico', $columnas, true)) {
                $this->trasladarContactos('correo_electronico', 'correos_empleados', 'correo', 254, ['tipo' => 'personal']);
            }

            if (in_array('telefono', $columnas, true)) {
                $this->trasladarContactos('telefono', 'telefonos_empleados', 'numero', 25);
            }
        });

        Schema::table('empleados', function (Blueprint $table) use ($columnas): void {
            $table->dropColumn(array_values($columnas));
        });
    }

    public function down(): void
    {
        $columnas = Schema::getColumnListing('empleados');

        Schema::table('empleados', function (Blueprint $table) use ($columnas): void {
            if (! in_array('correo_electronico', $columnas, true)) {
                $table->string('correo_electronico')->nullable();
            }

            if (! in_array('telefono', $columnas, true)) {
                $table->string('telefono', 40)->nullable();
            }
        });

        DB::table('empleados')->update([
            'correo_electronico' => $this->contactoPreferido('correos_empleados', 'correo'),
            'telefono' => $this->contactoPreferido('telefonos_empleados', 'numero'),
        ]);
    }

    /** @param array{tipo?: string} $atributos */
    private function trasladarContactos(string $origen, string $tabla, string $campo, int $longitudMaxima, array $atributos = []): void
    {
        DB::table('empleados')
            ->select('id', $origen, 'created_at', 'updated_at')
            ->whereNotNull($origen)
            ->chunkById(200, function (Collection $empleados) use ($origen, $tabla, $campo, $longitudMaxima, $atributos): void {
                foreach ($empleados as $empleado) {
                    $valor = trim($empleado->{$origen});

                    if ($valor === '') {
                        continue;
                    }

                    if (mb_strlen($valor) > $longitudMaxima) {
                        throw new RuntimeException("El campo {$origen} del empleado {$empleado->id} excede el tamaño de la columna de destino.");
                    }

                    $contactos = DB::table($tabla)->where('empleado_id', $empleado->id);

                    if ((clone $contactos)->where($campo, $valor)->exists()) {
                        continue;
                    }

                    $contactos->insert([
                        'empleado_id' => $empleado->id,
                        $campo => $valor,
                        'es_principal' => ! $contactos->where('es_principal', true)->exists(),
                        'created_at' => $empleado->created_at,
                        'updated_at' => $empleado->updated_at,
                        ...$atributos,
                    ]);
                }
            });
    }

    private function contactoPreferido(string $tabla, string $campo): Builder
    {
        return DB::table($tabla)
            ->select($campo)
            ->whereColumn("{$tabla}.empleado_id", 'empleados.id')
            ->orderByDesc('es_principal')
            ->orderBy('id')
            ->limit(1);
    }
};
