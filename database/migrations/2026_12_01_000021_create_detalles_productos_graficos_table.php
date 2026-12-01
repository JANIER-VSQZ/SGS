<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalles_productos_graficos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trabajo_id')->constrained('trabajos_comunicacionales')->restrictOnDelete();
            $table->unsignedInteger('cantidad_piezas');
            $table->foreignId('dimensiones_id')->constrained('dimensiones_productos')->restrictOnDelete();
            $table->text('contenido_textual')->nullable();
            $table->text('descripcion')->nullable();
            $table->text('indicaciones_diseno')->nullable();
            $table->foreignId('tipo_producto_id')->nullable()->constrained('tipos_producto')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_productos_graficos');
    }
};
