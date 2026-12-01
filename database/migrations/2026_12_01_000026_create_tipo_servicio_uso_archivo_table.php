<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipo_servicio_uso_archivo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tipo_servicio_id')->constrained('tipos_servicio')->restrictOnDelete();
            $table->foreignId('uso_archivo_id')->constrained('usos_archivos')->restrictOnDelete();
            $table->unsignedInteger('cantidad_minima')->default(0);
            $table->unsignedInteger('cantidad_maxima')->nullable();
            $table->unsignedBigInteger('tamano_maximo_bytes')->nullable();
            $table->json('formatos_permitidos')->nullable();
            $table->string('etapa_requerida', 50);
            $table->boolean('permite_enlace_externo')->default(false);
            $table->string('ambito', 20);
            $table->timestamps();

            $table->unique(['tipo_servicio_id', 'uso_archivo_id', 'etapa_requerida', 'ambito'], 'uq_requisitos_archivo_servicio');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::getConnection()->statement(
                "ALTER TABLE tipo_servicio_uso_archivo
                 ADD CONSTRAINT chk_requisitos_archivo_cantidades CHECK (cantidad_maxima >= cantidad_minima),
                 ADD CONSTRAINT chk_requisitos_archivo_ambito CHECK (ambito IN ('iniciativa', 'trabajo', 'entregable'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tipo_servicio_uso_archivo');
    }
};
