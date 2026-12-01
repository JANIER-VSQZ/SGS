<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_iniciativas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('iniciativa_id')->constrained('iniciativas_comunicacionales')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('accion', 60);
            $table->json('valores_anteriores')->nullable();
            $table->json('valores_nuevos')->nullable();
            $table->text('descripcion');
            $table->foreignId('trabajo_id')->nullable()->constrained('trabajos_comunicacionales')->restrictOnDelete();
            $table->foreignId('entregable_id')->nullable()->constrained('entregables_trabajo')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['iniciativa_id', 'created_at'], 'idx_historial_iniciativa_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_iniciativas');
    }
};
