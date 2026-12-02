<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array ESTADOS = [
        'trabajos_comunicacionales' => [
            'estado_aprobacion' => 'estados_aprobacion',
            'estado_ejecucion' => 'estados_ejecucion',
        ],
        'entregables_trabajo' => [
            'estado_ejecucion' => 'estados_ejecucion',
        ],
    ];

    private const array INDICES = [
        'trabajos_comunicacionales' => [
            'idx_trabajos_ejecucion_entrega' => ['estado_ejecucion', 'fecha_entrega_acordada'],
            'idx_trabajos_aprobacion_prioridad' => ['estado_aprobacion', 'prioridad_id'],
        ],
        'entregables_trabajo' => [
            'idx_entregables_responsable_ejecucion' => ['responsable_id', 'estado_ejecucion'],
        ],
    ];

    public function up(): void
    {
        foreach (self::ESTADOS as $tabla => $estados) {
            Schema::table($tabla, function (Blueprint $table) use ($estados): void {
                foreach (array_keys($estados) as $columna) {
                    $table->string($columna, 50)->nullable();
                }
            });

            foreach ($estados as $columna => $catalogo) {
                DB::table($tabla)->update([
                    $columna => DB::table($catalogo)->select('codigo')
                        ->whereColumn("$catalogo.id", "$tabla.{$columna}_id"),
                ]);
            }
        }

        foreach (self::ESTADOS as $tabla => $estados) {
            Schema::table($tabla, function (Blueprint $table) use ($estados): void {
                foreach (array_keys($estados) as $columna) {
                    $table->dropForeign([$columna.'_id']);
                    $table->string($columna, 50)->nullable(false)->change();
                }

                $this->reemplazarIndices($table);

                foreach (array_keys($estados) as $columna) {
                    $table->dropColumn($columna.'_id');
                }
            });
        }

        Schema::drop('estados_aprobacion');
        Schema::drop('estados_ejecucion');
    }

    public function down(): void
    {
        foreach (['estados_aprobacion', 'estados_ejecucion'] as $catalogo) {
            Schema::create($catalogo, function (Blueprint $table): void {
                $table->id();
                $table->string('nombre', 100);
                $table->boolean('activo')->default(true);
                $table->string('codigo', 50)->unique();
                $table->timestamps();
            });
        }

        DB::table('estados_aprobacion')->insertUsing(
            ['codigo', 'nombre'],
            DB::table('trabajos_comunicacionales')->select('estado_aprobacion as codigo', 'estado_aprobacion as nombre')->distinct(),
        );

        DB::table('estados_ejecucion')->insertUsing(
            ['codigo', 'nombre'],
            DB::table('trabajos_comunicacionales')->select('estado_ejecucion as codigo', 'estado_ejecucion as nombre')
                ->union(DB::table('entregables_trabajo')->select('estado_ejecucion as codigo', 'estado_ejecucion as nombre')),
        );

        foreach (self::ESTADOS as $tabla => $estados) {
            Schema::table($tabla, function (Blueprint $table) use ($estados): void {
                foreach (array_keys($estados) as $columna) {
                    $table->foreignId($columna.'_id')->nullable();
                }
            });

            foreach ($estados as $columna => $catalogo) {
                DB::table($tabla)->update([
                    $columna.'_id' => DB::table($catalogo)->select('id')
                        ->whereColumn("$catalogo.codigo", "$tabla.$columna"),
                ]);
            }

            Schema::table($tabla, function (Blueprint $table) use ($estados): void {
                foreach ($estados as $columna => $catalogo) {
                    $clave = $columna.'_id';
                    $table->foreignId($clave)->nullable(false)->change();
                    $table->foreign($clave)->references('id')->on($catalogo)->restrictOnDelete();
                }

                $this->reemplazarIndices($table, restaurar: true);
                $table->dropColumn(array_keys($estados));
            });
        }
    }

    private function reemplazarIndices(Blueprint $table, bool $restaurar = false): void
    {
        $tabla = $table->getTable();

        foreach (self::INDICES[$tabla] as $indice => $columnas) {
            $indicePorCodigo = $indice.'_codigo';
            [$anterior, $nuevo] = $restaurar ? [$indicePorCodigo, $indice] : [$indice, $indicePorCodigo];

            if ($restaurar) {
                $columnas = array_map(
                    fn (string $columna): string => isset(self::ESTADOS[$tabla][$columna]) ? $columna.'_id' : $columna,
                    $columnas,
                );
            }

            $table->index($columnas, $nuevo);
            $table->dropIndex($anterior);
        }
    }
};
