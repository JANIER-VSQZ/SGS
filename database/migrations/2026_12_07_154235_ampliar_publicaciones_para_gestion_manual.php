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
        Schema::table('publicaciones', function (Blueprint $table): void {
            $table->foreignId('responsable_id')->nullable();
            $table->uuid('envio')->nullable();

            $table->dateTime('fecha_programada')->nullable()->change();
            $table->foreign('responsable_id')->references('id')->on('users')->restrictOnDelete();
            $table->unique(['entregable_id', 'responsable_id', 'envio'], 'uq_publicacion_envio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $datosIncompatibles = DB::table('publicaciones')
            ->whereNull('fecha_programada')
            ->orWhereNotNull('responsable_id')
            ->orWhereNotNull('envio');

        if ($datosIncompatibles->exists()) {
            throw new RuntimeException('La reversión de publicaciones perdería datos o dejaría la fecha programada vacía.');
        }

        $restaurarIndiceEntregable = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)
            && ! Schema::hasIndex('publicaciones', ['entregable_id']);

        Schema::table('publicaciones', function (Blueprint $table) use ($restaurarIndiceEntregable): void {
            if ($restaurarIndiceEntregable) {
                $table->index('entregable_id', 'publicaciones_entregable_id_foreign');
            }

            $table->dropUnique('uq_publicacion_envio');
            $table->dropForeign(['responsable_id']);
            $table->dateTime('fecha_programada')->nullable(false)->change();
            $table->dropColumn(['responsable_id', 'envio']);
        });
    }
};
