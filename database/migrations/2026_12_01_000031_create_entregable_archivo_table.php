<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entregable_archivo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entregable_id')->constrained('entregables_trabajo')->restrictOnDelete();
            $table->foreignId('archivo_id')->constrained('archivos')->restrictOnDelete();
            $table->foreignId('uso_archivo_id')->constrained('usos_archivos')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('es_interno')->default(true);
            $table->text('observaciones')->nullable();
            $table->foreignId('version_anterior_id')->nullable()->unique()->constrained('entregable_archivo')->restrictOnDelete();
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::getConnection()->statement(
                'ALTER TABLE entregable_archivo ADD CONSTRAINT chk_entregable_archivo_version_positiva CHECK (version > 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('entregable_archivo');
    }
};
