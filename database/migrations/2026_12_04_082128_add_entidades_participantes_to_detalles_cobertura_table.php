<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalles_cobertura', function (Blueprint $table): void {
            $table->text('entidades_participantes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('detalles_cobertura', function (Blueprint $table): void {
            $table->dropColumn('entidades_participantes');
        });
    }
};
