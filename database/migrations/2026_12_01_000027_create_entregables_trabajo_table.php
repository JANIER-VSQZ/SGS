<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entregables_trabajo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trabajo_id')->constrained('trabajos_comunicacionales')->restrictOnDelete();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->foreignId('estado_ejecucion_id')->constrained('estados_ejecucion')->restrictOnDelete();
            $table->dateTime('fecha_limite');
            $table->dateTime('fecha_entrega')->nullable();
            $table->boolean('se_publica')->default(false);
            $table->boolean('se_imprime')->default(false);
            $table->unsignedInteger('cantidad_impresiones')->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('detalle_producto_grafico_id')->nullable()->constrained('detalles_productos_graficos')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['responsable_id', 'estado_ejecucion_id'], 'idx_entregables_responsable_ejecucion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entregables_trabajo');
    }
};
