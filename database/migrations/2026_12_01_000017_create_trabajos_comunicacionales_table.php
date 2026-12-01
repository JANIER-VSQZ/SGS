<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trabajos_comunicacionales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('iniciativa_id')->constrained('iniciativas_comunicacionales')->restrictOnDelete();
            $table->foreignId('tipo_servicio_id')->constrained('tipos_servicio')->restrictOnDelete();
            $table->foreignId('prioridad_id')->constrained('prioridades')->restrictOnDelete();
            $table->text('indicaciones_adicionales')->nullable();
            $table->foreignId('estado_aprobacion_id')->constrained('estados_aprobacion')->restrictOnDelete();
            $table->foreignId('estado_ejecucion_id')->constrained('estados_ejecucion')->restrictOnDelete();
            $table->dateTime('fecha_entrega_solicitada');
            $table->dateTime('fecha_entrega_acordada')->nullable();
            $table->dateTime('fecha_inicio_programada')->nullable();
            $table->dateTime('fecha_inicio_real')->nullable();
            $table->dateTime('fecha_finalizacion')->nullable();
            $table->foreignId('evaluado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('fecha_evaluacion')->nullable();
            $table->text('motivo_rechazo')->nullable();
            $table->text('motivo_cancelacion')->nullable();
            $table->string('codigo', 50)->unique();
            $table->string('titulo');
            $table->dateTime('fecha_cancelacion')->nullable();
            $table->foreignId('cancelado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['estado_ejecucion_id', 'fecha_entrega_acordada'], 'idx_trabajos_ejecucion_entrega');
            $table->index(['estado_aprobacion_id', 'prioridad_id'], 'idx_trabajos_aprobacion_prioridad');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::getConnection()->statement(
                'ALTER TABLE trabajos_comunicacionales ADD CONSTRAINT chk_trabajos_rango_ejecucion CHECK (fecha_finalizacion >= fecha_inicio_real)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trabajos_comunicacionales');
    }
};
