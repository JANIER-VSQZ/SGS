<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subido_por')->constrained('users')->restrictOnDelete();
            $table->string('nombre_original');
            $table->string('ruta_archivo', 1024)->nullable();
            $table->string('disco', 80)->nullable();
            $table->string('extension', 20)->nullable();
            $table->string('mime_type')->nullable();
            $table->string('tipo_almacenamiento', 30);
            $table->string('proveedor', 80)->nullable();
            $table->text('url_externa')->nullable();
            $table->unsignedBigInteger('tamano_bytes')->nullable();
            $table->char('hash_sha256', 64)->nullable();
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos');
    }
};
