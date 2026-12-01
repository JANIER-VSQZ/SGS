<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trabajo_archivo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trabajo_id')->constrained('trabajos_comunicacionales')->restrictOnDelete();
            $table->foreignId('archivo_id')->constrained('archivos')->restrictOnDelete();
            $table->foreignId('uso_archivo_id')->constrained('usos_archivos')->restrictOnDelete();
            $table->boolean('es_interno')->default(true);
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trabajo_archivo');
    }
};
