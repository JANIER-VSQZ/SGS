<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitante_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('fecha_envio');
            $table->foreignId('iniciativa_id')->unique()->constrained('iniciativas_comunicacionales')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes');
    }
};
