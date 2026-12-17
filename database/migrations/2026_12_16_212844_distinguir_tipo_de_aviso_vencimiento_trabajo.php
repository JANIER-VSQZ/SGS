<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const string INDICE_VENCIDO = 'avisos_vencimiento_trabajo_usuario_fecha_unique';

    private const string INDICE_POR_TIPO = 'avisos_vencimiento_trabajo_usuario_fecha_tipo_unique';

    public function up(): void
    {
        Schema::table('avisos_vencimiento_trabajo', function (Blueprint $table): void {
            $table->string('tipo', 12)->default('vencido');
            $table->unique(['trabajo_id', 'usuario_id', 'fecha_limite', 'tipo'], self::INDICE_POR_TIPO);
            $table->dropUnique(self::INDICE_VENCIDO);
        });
    }

    public function down(): void
    {
        if (DB::table('avisos_vencimiento_trabajo')->where('tipo', '<>', 'vencido')->exists()) {
            throw new RuntimeException('La reversión eliminaría el control de avisos próximos a vencer.');
        }

        Schema::table('avisos_vencimiento_trabajo', function (Blueprint $table): void {
            $table->unique(['trabajo_id', 'usuario_id', 'fecha_limite'], self::INDICE_VENCIDO);
            $table->dropUnique(self::INDICE_POR_TIPO);
            $table->dropColumn('tipo');
        });
    }
};
