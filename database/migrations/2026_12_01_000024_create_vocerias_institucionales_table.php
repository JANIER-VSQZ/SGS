<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vocerias_institucionales', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 150);
            $table->string('cargo', 150);
            $table->string('disponibilidad', 150);
            $table->foreignId('cobertura_id')->constrained('detalles_cobertura')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vocerias_institucionales');
    }
};
