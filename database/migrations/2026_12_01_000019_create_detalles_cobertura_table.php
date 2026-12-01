<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalles_cobertura', function (Blueprint $table): void {
            $table->id();
            $table->dateTime('fecha_inicio_evento');
            $table->dateTime('fecha_fin_actividad')->nullable();
            $table->foreignId('municipio_id')->nullable()->constrained('municipios')->restrictOnDelete();
            $table->foreignId('modalidad_id')->constrained('modalidades_cobertura')->restrictOnDelete();
            $table->unsignedInteger('publico_participante');
            $table->foreignId('trabajo_id')->unique()->constrained('trabajos_comunicacionales')->restrictOnDelete();
            $table->text('historias_relevantes')->nullable();
            $table->dateTime('fecha_limite_cobertura')->nullable();
            $table->boolean('requiere_transporte')->default(false);
            $table->boolean('requiere_hospedaje')->default(false);
            $table->text('requerimientos_especiales')->nullable();
            $table->string('lugar_evento')->nullable();
            $table->text('direccion')->nullable();
            $table->text('enlace_ubicacion')->nullable();
            $table->text('enlace_reunion_virtual')->nullable();
            $table->timestamps();

            $table->index('fecha_inicio_evento');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::getConnection()->statement(
                'ALTER TABLE detalles_cobertura ADD CONSTRAINT chk_coberturas_rango_fechas CHECK (fecha_fin_actividad >= fecha_inicio_evento)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_cobertura');
    }
};
