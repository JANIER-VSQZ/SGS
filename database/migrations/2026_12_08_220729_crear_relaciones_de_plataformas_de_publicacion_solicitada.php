<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('detalle_video_plataforma', function (Blueprint $table): void {
            $table->foreignId('detalle_video_id')->constrained('detalles_video')->cascadeOnDelete();
            $table->foreignId('plataforma_id')->constrained('plataformas')->restrictOnDelete();
            $table->primary(['detalle_video_id', 'plataforma_id']);
        });

        Schema::create('detalle_grafico_plataforma', function (Blueprint $table): void {
            $table->foreignId('detalle_producto_grafico_id')->constrained('detalles_productos_graficos')->cascadeOnDelete();
            $table->foreignId('plataforma_id')->constrained('plataformas')->restrictOnDelete();
            $table->primary(['detalle_producto_grafico_id', 'plataforma_id']);
        });

        DB::table('detalle_video_plataforma')->insertUsing(
            ['detalle_video_id', 'plataforma_id'],
            DB::table('detalles_video')->select('id', 'plataforma_publicacion_id')
                ->where('requiere_publicacion', true)->whereNotNull('plataforma_publicacion_id'),
        );
        DB::table('detalle_grafico_plataforma')->insertUsing(
            ['detalle_producto_grafico_id', 'plataforma_id'],
            DB::table('detalles_productos_graficos')->select('id', 'plataforma_publicacion_id')
                ->where('requiere_publicacion', true)->whereNotNull('plataforma_publicacion_id'),
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_grafico_plataforma');
        Schema::dropIfExists('detalle_video_plataforma');
    }
};
