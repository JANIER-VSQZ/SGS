<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avisos_vencimiento_trabajo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trabajo_id')->constrained('trabajos_comunicacionales')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('fecha_limite');
            $table->dateTime('encolado_en');

            $table->unique(
                ['trabajo_id', 'usuario_id', 'fecha_limite'],
                'avisos_vencimiento_trabajo_usuario_fecha_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_vencimiento_trabajo');
    }
};
