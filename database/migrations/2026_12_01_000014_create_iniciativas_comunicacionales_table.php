<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iniciativas_comunicacionales', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 50)->unique();
            $table->string('origen', 30);
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('proyecto_id')->nullable()->constrained('proyectos')->restrictOnDelete();
            $table->string('nombre_actividad');
            $table->text('descripcion')->nullable();
            $table->text('objetivo_comunicacional');
            $table->text('publico_objetivo')->nullable();
            $table->text('mensaje_principal')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::getConnection()->statement(
                "ALTER TABLE iniciativas_comunicacionales ADD CONSTRAINT chk_iniciativas_origen CHECK (origen IN ('solicitud', 'planificacion'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('iniciativas_comunicacionales');
    }
};
