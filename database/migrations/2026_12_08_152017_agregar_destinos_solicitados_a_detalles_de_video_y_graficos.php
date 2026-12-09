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
        Schema::table('detalles_video', function (Blueprint $table): void {
            $table->boolean('requiere_publicacion')->default(false);
            $table->foreignId('plataforma_publicacion_id')->nullable()->constrained('plataformas')->restrictOnDelete();
            $table->dateTime('fecha_publicacion_programada')->nullable();
            $table->boolean('requiere_impresion')->default(false);
            $table->unsignedInteger('cantidad_impresiones_solicitadas')->nullable();
        });

        Schema::table('detalles_productos_graficos', function (Blueprint $table): void {
            $table->boolean('requiere_publicacion')->default(false);
            $table->foreignId('plataforma_publicacion_id')->nullable()->constrained('plataformas')->restrictOnDelete();
            $table->dateTime('fecha_publicacion_programada')->nullable();
            $table->boolean('requiere_impresion')->default(false);
            $table->unsignedInteger('cantidad_impresiones_solicitadas')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['detalles_productos_graficos', 'detalles_video'] as $detalle) {
            Schema::table($detalle, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('plataforma_publicacion_id');
                $table->dropColumn([
                    'requiere_publicacion', 'fecha_publicacion_programada',
                    'requiere_impresion', 'cantidad_impresiones_solicitadas',
                ]);
            });
        }
    }
};
