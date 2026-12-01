<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dimensiones_productos', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 100);
            $table->decimal('ancho', 10, 2);
            $table->decimal('alto', 10, 2);
            $table->string('unidad_medida', 20);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::getConnection()->statement(
                'ALTER TABLE dimensiones_productos ADD CONSTRAINT chk_dimensiones_positivas CHECK (ancho > 0 AND alto > 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dimensiones_productos');
    }
};
