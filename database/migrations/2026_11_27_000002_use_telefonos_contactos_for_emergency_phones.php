<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('telefonos_contactos')) {
            Schema::create('telefonos_contactos', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('contacto_emergencia_id')->constrained('contactos_emergencia')->cascadeOnDelete();
                $table->string('numero', 25);
                $table->boolean('es_principal')->default(false);
                $table->timestamps();
                $table->unique(['contacto_emergencia_id', 'numero'], 'uq_telefono_contacto');
            });
        }

        if (! Schema::hasColumn('contactos_emergencia', 'telefono')) {
            return;
        }

        DB::transaction(function (): void {
            DB::table('contactos_emergencia')->whereNotNull('telefono')
                ->select('id', 'telefono', 'created_at', 'updated_at')
                ->chunkById(200, function ($contactos): void {
                    foreach ($contactos as $contacto) {
                        $numero = trim($contacto->telefono);
                        $telefonos = DB::table('telefonos_contactos')->where('contacto_emergencia_id', $contacto->id);

                        if ($numero !== '' && ! (clone $telefonos)->where('numero', $numero)->exists()) {
                            $telefonos->insert([
                                'contacto_emergencia_id' => $contacto->id,
                                'numero' => $numero,
                                'es_principal' => ! $telefonos->where('es_principal', true)->exists(),
                                'created_at' => $contacto->created_at,
                                'updated_at' => $contacto->updated_at,
                            ]);
                        }
                    }
                });
        });
    }

    public function down(): void
    {
        // The table may predate this migration and contains independent phone records.
    }
};
