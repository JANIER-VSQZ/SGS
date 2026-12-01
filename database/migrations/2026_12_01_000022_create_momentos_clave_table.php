<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('momentos_clave', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->foreignId('cobertura_id')->constrained('detalles_cobertura')->restrictOnDelete();
            $table->dateTime('fecha_inicio')->nullable();
            $table->dateTime('fecha_fin')->nullable();
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::getConnection()->statement(
                'ALTER TABLE momentos_clave ADD CONSTRAINT chk_momentos_clave_rango_fechas CHECK (fecha_fin >= fecha_inicio)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('momentos_clave');
    }
};
