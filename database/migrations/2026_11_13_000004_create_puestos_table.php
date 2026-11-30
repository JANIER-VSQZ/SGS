<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('puestos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->collation(DB::getDriverName() === 'sqlite' ? 'nocase' : 'utf8mb4_unicode_ci')->unique();
            $table->foreignId('cargo_id')->constrained('cargos')->restrictOnDelete();
            $table->foreignId('departamento_id')->constrained('departamentos')->restrictOnDelete();
            $table->enum('estado', ['activo', 'inactivo'])->default('activo')->index();
            $table->text('descripcion')->nullable();
            $table->timestamps();
            $table->index('cargo_id');
            $table->index(['departamento_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('puestos');
    }
};
