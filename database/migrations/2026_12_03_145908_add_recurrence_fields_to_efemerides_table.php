<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('efemerides', function (Blueprint $table): void {
            $table->date('fecha')->nullable()->change();
            $table->unsignedTinyInteger('dia')->nullable();
            $table->unsignedTinyInteger('mes')->nullable();
            $table->unsignedSmallInteger('dias_anticipacion')->default(0);
            $table->date('fecha_original')->nullable();
        });

        DB::table('efemerides')->where('es_recurrente', true)->whereNotNull('fecha')
            ->select(['id', 'fecha'])->chunkById(500, function (Collection $registros): void {
                foreach ($registros as $registro) {
                    $fecha = (string) $registro->fecha;

                    DB::table('efemerides')->where('id', $registro->id)->update([
                        'fecha_original' => $fecha,
                        'dia' => (int) substr($fecha, 8, 2),
                        'mes' => (int) substr($fecha, 5, 2),
                        'fecha' => null,
                    ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('efemerides')->whereNull('fecha')->select(['id', 'dia', 'mes', 'fecha_original'])
            ->chunkById(500, function (Collection $registros): void {
                foreach ($registros as $registro) {
                    $mesDia = sprintf('%02d-%02d', (int) $registro->mes, (int) $registro->dia);
                    $fechaOriginal = (string) $registro->fecha_original;

                    DB::table('efemerides')->where('id', $registro->id)->update([
                        'fecha' => substr($fechaOriginal, 5, 5) === $mesDia ? $fechaOriginal : '2000-'.$mesDia,
                    ]);
                }
            });

        Schema::table('efemerides', function (Blueprint $table): void {
            $table->date('fecha')->nullable(false)->change();
            $table->dropColumn(['dia', 'mes', 'dias_anticipacion', 'fecha_original']);
        });
    }
};
