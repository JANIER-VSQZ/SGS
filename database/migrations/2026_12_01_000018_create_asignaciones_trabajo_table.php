<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asignaciones_trabajo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trabajo_id')->constrained('trabajos_comunicacionales')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('asignado_por')->constrained('users')->restrictOnDelete();
            $table->text('observaciones')->nullable();
            $table->dateTime('fecha_asignacion');
            $table->dateTime('fecha_desasignacion')->nullable();
            $table->foreignId('desasignado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('motivo_desasignacion')->nullable();
            $table->boolean('es_responsable_principal')->default(false);

            $table->index(['usuario_id', 'fecha_desasignacion'], 'idx_asignaciones_usuario_desasignacion');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::getConnection()->statement(
                'ALTER TABLE asignaciones_trabajo ADD CONSTRAINT chk_asignaciones_rango_fechas CHECK (fecha_desasignacion >= fecha_asignacion)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asignaciones_trabajo');
    }
};
