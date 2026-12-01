<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estados_aprobacion', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 100);
            $table->boolean('activo')->default(true);
            $table->string('codigo', 50)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estados_aprobacion');
    }
};
