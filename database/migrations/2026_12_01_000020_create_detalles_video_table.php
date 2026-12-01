<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalles_video', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo_produccion', 50);
            $table->foreignId('trabajo_id')->unique()->constrained('trabajos_comunicacionales')->restrictOnDelete();
            $table->unsignedInteger('duracion_estimada_segundos')->nullable();
            $table->string('formato_video', 50)->nullable();
            $table->string('orientacion', 30)->nullable();
            $table->boolean('requiere_grabacion')->default(false);
            $table->boolean('requiere_subtitulos')->default(false);
            $table->boolean('requiere_locucion')->default(false);
            $table->string('resolucion', 30)->nullable();
            $table->string('relacion_aspecto', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_video');
    }
};
