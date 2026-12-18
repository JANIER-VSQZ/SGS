<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iniciativas_comunicacionales', function (Blueprint $table): void {
            $table->dateTime('fecha_inicio')->nullable();
            $table->dateTime('fecha_finalizacion')->nullable();
        });

        Schema::table('trabajos_comunicacionales', function (Blueprint $table): void {
            $table->dateTime('fecha_inicio_solicitada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('trabajos_comunicacionales', function (Blueprint $table): void {
            $table->dropColumn('fecha_inicio_solicitada');
        });

        Schema::table('iniciativas_comunicacionales', function (Blueprint $table): void {
            $table->dropColumn(['fecha_inicio', 'fecha_finalizacion']);
        });
    }
};
