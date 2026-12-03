<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('proyectos', function (Blueprint $table): void {
            $table->text('descripcion')->nullable();
            $table->foreignId('patrocinador_id')->nullable()->constrained('patrocinadores')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proyectos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('patrocinador_id');
            $table->dropColumn('descripcion');
        });
    }
};
