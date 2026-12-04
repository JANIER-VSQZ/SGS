<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalles_productos_graficos', function (Blueprint $table): void {
            $table->foreignId('dimensiones_id')->nullable()->change();
            $table->decimal('ancho_personalizado', 10, 2)->nullable();
            $table->decimal('alto_personalizado', 10, 2)->nullable();
            $table->string('unidad_medida_personalizada', 20)->nullable();
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::getConnection()->statement(
                "ALTER TABLE detalles_productos_graficos ADD CONSTRAINT chk_medidas_graficas_personalizadas CHECK (
                    (ancho_personalizado IS NULL AND alto_personalizado IS NULL AND unidad_medida_personalizada IS NULL)
                    OR (dimensiones_id IS NULL AND ancho_personalizado IS NOT NULL AND ancho_personalizado > 0
                        AND alto_personalizado IS NOT NULL AND alto_personalizado > 0
                        AND unidad_medida_personalizada IS NOT NULL AND unidad_medida_personalizada IN ('px', 'mm', 'cm', 'm', 'in'))
                )"
            );
        }
    }

    public function down(): void
    {
        if (DB::table('detalles_productos_graficos')->whereNull('dimensiones_id')->exists()) {
            throw new RuntimeException('Asigna dimensiones de catálogo a los productos sin medidas de catálogo antes de revertir esta migración.');
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::getConnection()->statement(
                'ALTER TABLE detalles_productos_graficos DROP CHECK chk_medidas_graficas_personalizadas'
            );
        }

        Schema::table('detalles_productos_graficos', function (Blueprint $table): void {
            $table->foreignId('dimensiones_id')->change();
            $table->dropColumn(['ancho_personalizado', 'alto_personalizado', 'unidad_medida_personalizada']);
        });
    }
};
