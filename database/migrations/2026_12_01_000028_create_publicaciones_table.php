<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publicaciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entregable_id')->constrained('entregables_trabajo')->restrictOnDelete();
            $table->foreignId('plataforma_id')->constrained('plataformas')->restrictOnDelete();
            $table->foreignId('publicado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('fecha_programada');
            $table->dateTime('fecha_publicacion')->nullable();
            $table->text('url_publicacion')->nullable();
            $table->string('estado', 30)->nullable();
            $table->text('texto_publicacion');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['estado', 'fecha_programada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publicaciones');
    }
};
