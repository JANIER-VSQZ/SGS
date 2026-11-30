<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('departamentos_geograficos')) {
            Schema::create('departamentos_geograficos', function (Blueprint $table): void {
                $table->id();
                $table->string('nombre', 100)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('municipios')) {
            Schema::create('municipios', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('departamento_id')->constrained('departamentos_geograficos')->restrictOnDelete();
                $table->string('nombre', 100);
                $table->timestamps();
                $table->unique(['departamento_id', 'nombre'], 'uq_municipio_departamento');
            });
        }

        foreach (['parentescos' => false, 'tipos_vinculacion' => true] as $tabla => $conDescripcion) {
            if (! Schema::hasTable($tabla)) {
                Schema::create($tabla, function (Blueprint $table) use ($conDescripcion): void {
                    $table->id();
                    $table->string('nombre', 100)->unique();
                    if ($conDescripcion) {
                        $table->text('descripcion')->nullable();
                    }
                    $table->enum('estado', ['activo', 'inactivo'])->default('activo');
                    $table->timestamps();
                });
            }
        }

        if (! Schema::hasTable('sedes')) {
            Schema::create('sedes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('municipio_id')->constrained('municipios')->restrictOnDelete();
                $table->string('nombre', 100)->unique();
                $table->string('direccion', 255)->nullable();
                $table->text('descripcion')->nullable();
                $table->enum('estado', ['activo', 'inactivo'])->default('activo');
                $table->timestamps();
            });
        }

        foreach ([
            'municipio_residencia_id' => ['municipios', 'fk_empleado_municipio'],
            'sede_id' => ['sedes', 'fk_empleado_sede'],
            'tipo_vinculacion_id' => ['tipos_vinculacion', 'fk_empleado_vinculacion'],
        ] as $columna => [$tabla, $indice]) {
            if (! Schema::hasColumn('empleados', $columna)) {
                Schema::table('empleados', function (Blueprint $table) use ($columna, $tabla, $indice): void {
                    $table->foreignId($columna)->nullable()->constrained($tabla, indexName: $indice)->restrictOnDelete();
                });
            }
        }

        if (! Schema::hasTable('correos_empleados')) {
            Schema::create('correos_empleados', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
                $table->string('correo', 254);
                $table->enum('tipo', ['personal', 'institucional']);
                $table->boolean('es_principal')->default(false);
                $table->timestamps();
                $table->unique(['empleado_id', 'correo'], 'uq_correo_empleado');
            });
        }

        if (! Schema::hasTable('telefonos_empleados')) {
            Schema::create('telefonos_empleados', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
                $table->string('numero', 25);
                $table->boolean('es_principal')->default(false);
                $table->timestamps();
                $table->unique(['empleado_id', 'numero'], 'uq_telefono_empleado');
            });
        }

        if (! Schema::hasTable('contactos_emergencia')) {
            Schema::create('contactos_emergencia', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
                $table->foreignId('parentesco_id')->constrained('parentescos')->restrictOnDelete();
                $table->string('nombres', 100);
                $table->string('apellidos', 100);
                $table->foreignId('municipio_residencia_id')->constrained('municipios')->restrictOnDelete();
                $table->string('telefono', 25)->nullable();
                $table->unsignedSmallInteger('prioridad')->default(1);
                $table->text('observaciones')->nullable();
                $table->timestamps();
                $table->unique(['empleado_id', 'prioridad'], 'uq_contacto_prioridad');
            });
        } elseif (! Schema::hasColumn('contactos_emergencia', 'telefono')) {
            Schema::table('contactos_emergencia', function (Blueprint $table): void {
                $table->string('telefono', 25)->nullable()->after('municipio_residencia_id');
            });
        }
    }

    public function down(): void
    {
        // The profile tables may predate this migration and may contain user data.
        // Keep them intact so a rollback cannot erase employee information.
    }
};
