<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personas_testimonios', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 150);
            $table->string('rol', 100)->nullable();
            $table->string('organizacion', 150);
            $table->string('dato_contacto')->nullable();
            $table->string('responsable_enlace', 150)->nullable();
            $table->foreignId('cobertura_id')->constrained('detalles_cobertura')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personas_testimonios');
    }
};
