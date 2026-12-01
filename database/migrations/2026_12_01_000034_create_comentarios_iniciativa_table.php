<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comentarios_iniciativa', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('iniciativa_id')->constrained('iniciativas_comunicacionales')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('trabajo_id')->nullable()->constrained('trabajos_comunicacionales')->restrictOnDelete();
            $table->text('comentario');
            $table->boolean('es_interno')->default(true);
            $table->foreignId('entregable_id')->nullable()->constrained('entregables_trabajo')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['iniciativa_id', 'created_at'], 'idx_comentarios_iniciativa_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comentarios_iniciativa');
    }
};
