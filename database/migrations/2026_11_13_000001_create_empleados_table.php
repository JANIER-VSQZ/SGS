<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleados', function (Blueprint $table) {
            $table->id();
            $table->string('nombres', 120);
            $table->string('apellidos', 120);
            $table->date('fecha_nacimiento');
            $table->string('correo_electronico')->nullable();
            $table->string('telefono', 40)->nullable();
            $table->string('fotografia')->nullable();
            $table->enum('estado', ['activo', 'inactivo'])->default('activo')->index();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->index(['apellidos', 'nombres']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
