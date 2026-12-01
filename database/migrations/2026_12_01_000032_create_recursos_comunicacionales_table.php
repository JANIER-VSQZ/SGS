<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recursos_comunicacionales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('archivo_id')->constrained('archivos')->restrictOnDelete();
            $table->foreignId('uso_archivo_id')->constrained('usos_archivos')->restrictOnDelete();
            $table->foreignId('proyecto_id')->nullable()->constrained('proyectos')->restrictOnDelete();
            $table->string('nombre', 150);
            $table->boolean('activo')->default(true);
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recursos_comunicacionales');
    }
};
