<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisiones_solicitud', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitudes')->restrictOnDelete();
            $table->foreignId('revisor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('ronda');
            $table->unsignedBigInteger('version_revisada');
            $table->string('decision', 24);
            $table->text('motivo')->nullable();
            $table->foreignId('reenvio_id')->nullable()->constrained('historial_iniciativas')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['solicitud_id', 'ronda']);
        });

        Schema::create('observaciones_revision', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('revision_id')->constrained('revisiones_solicitud')->restrictOnDelete();
            $table->foreignId('trabajo_id')->nullable()->constrained('trabajos_comunicacionales')->nullOnDelete();
            $table->foreignId('iniciativa_archivo_id')->nullable()->constrained('iniciativa_archivo')->nullOnDelete();
            $table->foreignId('trabajo_archivo_id')->nullable()->constrained('trabajo_archivo')->nullOnDelete();
            $table->string('tipo', 24);
            $table->string('campo', 80)->nullable();
            $table->string('accion_archivo', 16)->nullable();
            $table->json('referencia')->nullable();
            $table->text('descripcion');
            $table->boolean('atendida')->default(false);
            $table->text('respuesta')->nullable();
            $table->foreignId('revision_resolucion_id')->nullable()->constrained('revisiones_solicitud')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observaciones_revision');
        Schema::dropIfExists('revisiones_solicitud');
    }
};
