<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaciones_jerarquicas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('puesto_superior_id')->constrained('puestos')->restrictOnDelete();
            $table->foreignId('puesto_subordinado_id')->constrained('puestos')->restrictOnDelete();
            $table->enum('tipo', ['directa', 'funcional', 'proyecto']);
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->timestamps();
            $table->index(['puesto_superior_id', 'fecha_inicio', 'fecha_fin'], 'jerarquias_superior_vigencia_index');
            $table->index(['puesto_subordinado_id', 'fecha_inicio', 'fecha_fin'], 'jerarquias_subordinado_vigencia_index');
            $table->index(['puesto_superior_id', 'puesto_subordinado_id', 'tipo'], 'jerarquias_extremos_tipo_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaciones_jerarquicas');
    }
};
