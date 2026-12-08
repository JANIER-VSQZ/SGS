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
        Schema::table('entregables_trabajo', function (Blueprint $table): void {
            $table->boolean('se_entrega')->default(false);
            $table->dateTime('fecha_impresion')->nullable();
            $table->foreignId('creado_por')->nullable();
            $table->foreignId('impreso_por')->nullable();
            $table->foreignId('entregado_por')->nullable();
            $table->uuid('envio')->nullable();

            $table->string('estado_ejecucion', 50)->nullable()->change();
            $table->dateTime('fecha_limite')->nullable()->change();
            $table->foreign('creado_por')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('impreso_por')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('entregado_por')->references('id')->on('users')->restrictOnDelete();
            $table->unique(['trabajo_id', 'creado_por', 'envio'], 'uq_entregable_envio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $datosIncompatibles = DB::table('entregables_trabajo')
            ->whereNull('estado_ejecucion')
            ->orWhereNull('fecha_limite')
            ->orWhere('se_entrega', true)
            ->orWhereNotNull('fecha_impresion')
            ->orWhereNotNull('creado_por')
            ->orWhereNotNull('impreso_por')
            ->orWhereNotNull('entregado_por')
            ->orWhereNotNull('envio');

        if ($datosIncompatibles->exists()) {
            throw new RuntimeException('La reversión de entregables perdería datos o dejaría campos obligatorios vacíos.');
        }

        $restaurarIndiceTrabajo = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)
            && ! Schema::hasIndex('entregables_trabajo', ['trabajo_id']);

        Schema::table('entregables_trabajo', function (Blueprint $table) use ($restaurarIndiceTrabajo): void {
            if ($restaurarIndiceTrabajo) {
                $table->index('trabajo_id', 'entregables_trabajo_trabajo_id_foreign');
            }

            $table->dropUnique('uq_entregable_envio');
            $table->dropForeign(['creado_por']);
            $table->dropForeign(['impreso_por']);
            $table->dropForeign(['entregado_por']);
            $table->string('estado_ejecucion', 50)->nullable(false)->change();
            $table->dateTime('fecha_limite')->nullable(false)->change();
            $table->dropColumn(['se_entrega', 'fecha_impresion', 'creado_por', 'impreso_por', 'entregado_por', 'envio']);
        });
    }
};
