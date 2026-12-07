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
        Schema::table('trabajos_comunicacionales', function (Blueprint $table): void {
            $table->foreignId('prioridad_operativa_id')
                ->nullable()
                ->constrained('prioridades')
                ->restrictOnDelete();

            $table->text('indicaciones_internas')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trabajos_comunicacionales', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('prioridad_operativa_id');
            $table->dropColumn('indicaciones_internas');
        });
    }
};
