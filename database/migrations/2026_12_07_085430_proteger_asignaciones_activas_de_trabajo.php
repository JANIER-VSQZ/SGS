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
        $activas = DB::table('asignaciones_trabajo')->selectRaw('1')->whereNull('fecha_desasignacion');

        if ((clone $activas)->groupBy('trabajo_id', 'usuario_id')->havingRaw('COUNT(*) > 1')->exists()
            || $activas->where('es_responsable_principal', true)->groupBy('trabajo_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Corrige las asignaciones activas duplicadas antes de aplicar la migración.');
        }

        Schema::table('asignaciones_trabajo', function (Blueprint $table): void {
            $table->unsignedBigInteger('usuario_activo_id')
                ->nullable()
                ->virtualAs('CASE WHEN fecha_desasignacion IS NULL THEN usuario_id END');

            $table->unsignedBigInteger('trabajo_principal_activo_id')
                ->nullable()
                ->virtualAs('CASE WHEN fecha_desasignacion IS NULL AND es_responsable_principal = 1 THEN trabajo_id END');

            $table->unique(['trabajo_id', 'usuario_activo_id'], 'uq_asignaciones_usuario_activo');
            $table->unique('trabajo_principal_activo_id', 'uq_asignaciones_principal_activo');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('asignaciones_trabajo', function (Blueprint $table): void {
            $table->dropUnique('uq_asignaciones_usuario_activo');
            $table->dropUnique('uq_asignaciones_principal_activo');

            $table->dropColumn([
                'usuario_activo_id',
                'trabajo_principal_activo_id',
            ]);
        });
    }
};
