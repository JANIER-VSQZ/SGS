<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planificaciones_comunicacionales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('iniciativa_id')->unique()->constrained('iniciativas_comunicacionales')->restrictOnDelete();
            $table->foreignId('efemerides_id')->nullable()->constrained('efemerides')->restrictOnDelete();
            $table->dateTime('fecha_ocurrencia')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planificaciones_comunicacionales');
    }
};
