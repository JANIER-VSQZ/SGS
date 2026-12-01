<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_cobertura_tipo', function (Blueprint $table): void {
            $table->foreignId('cobertura_id')->constrained('detalles_cobertura')->cascadeOnDelete();
            $table->foreignId('tipo_cobertura_id')->constrained('tipos_cobertura')->restrictOnDelete();
            $table->primary(['cobertura_id', 'tipo_cobertura_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_cobertura_tipo');
    }
};
