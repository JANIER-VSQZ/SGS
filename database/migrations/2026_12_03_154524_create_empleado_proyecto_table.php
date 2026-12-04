<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleado_proyecto', function (Blueprint $table): void {
            $table->foreignId('empleado_id')->constrained('empleados')->restrictOnDelete();
            $table->foreignId('proyecto_id')->index()->constrained('proyectos')->restrictOnDelete();
            $table->primary(['empleado_id', 'proyecto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_proyecto');
    }
};
