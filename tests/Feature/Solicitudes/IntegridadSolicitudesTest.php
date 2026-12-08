<?php

use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use App\Models\Solicitudes\Trabajos\DetalleVideo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Seeders\Solicitudes\ModalidadCoberturaSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoCoberturaSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Database\Seeders\Solicitudes\UsoArchivoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('la base de datos rechaza duplicados de claves y detalles únicos', function (string $modelo, array $seeders) {
    $this->seed($seeders);
    $primero = $modelo::factory()->create();

    expect(fn () => $primero->replicate()->save())->toThrow(UniqueConstraintViolationException::class);

    $this->assertDatabaseCount($modelo, 1);
})->with([
    'código de iniciativa' => [IniciativaComunicacional::class, []],
    'código de trabajo' => [TrabajoComunicacional::class, [TipoServicioSeeder::class, PrioridadSeeder::class]],
    'una solicitud por iniciativa' => [Solicitud::class, []],
    'una planificación por iniciativa' => [PlanificacionComunicacional::class, []],
    'un detalle de cobertura por trabajo' => [DetalleCobertura::class, [TipoServicioSeeder::class, PrioridadSeeder::class, ModalidadCoberturaSeeder::class]],
    'un detalle de video por trabajo' => [DetalleVideo::class, [TipoServicioSeeder::class, PrioridadSeeder::class]],
]);

test('la tabla intermedia protege la clave compuesta y elimina solo las asociaciones al borrar una cobertura', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, ModalidadCoberturaSeeder::class, TipoCoberturaSeeder::class]);
    $cobertura = DetalleCobertura::factory()->create();
    $tipo = TipoCobertura::query()->where('nombre', 'Audiovisual')->sole();
    $cobertura->tiposCobertura()->attach($tipo);
    $asociacion = ['cobertura_id' => $cobertura->id, 'tipo_cobertura_id' => $tipo->id];

    expect(fn () => $cobertura->tiposCobertura()->attach($tipo))->toThrow(UniqueConstraintViolationException::class);
    $this->assertDatabaseHas('detalle_cobertura_tipo', $asociacion);

    $cobertura->delete();

    $this->assertDatabaseMissing('detalle_cobertura_tipo', $asociacion);
    $this->assertModelExists($tipo);
    $this->assertDatabaseHas(TrabajoComunicacional::class, ['id' => $cobertura->trabajo_id]);
});

test('la clave única de la versión anterior impide ramificar una cadena', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, UsoArchivoSeeder::class]);
    $uso = UsoArchivo::query()->where('codigo', 'informe_cobertura')->sole();
    $primera = EntregableArchivo::factory()->for($uso, 'usoArchivo')->create();
    $segunda = EntregableArchivo::factory()->siguienteDe($primera)->create();

    expect(fn () => $segunda->replicate()->save())->toThrow(UniqueConstraintViolationException::class);

    expect($primera->versionSiguiente()->sole()->is($segunda))->toBeTrue();
});

test('la clave foránea del creador rechaza una referencia a un usuario inexistente', function () {
    $iniciativa = IniciativaComunicacional::factory()->create();
    $usuarioInexistente = User::query()->max('id') + 1;

    expect(fn () => DB::table('iniciativas_comunicacionales')->where('id', $iniciativa->id)
        ->update(['creado_por' => $usuarioInexistente]))->toThrow(function (QueryException $error) {
            expect($error->errorInfo[0])->toBe('23000');
            if (DB::getDriverName() === 'mysql') {
                expect((int) $error->errorInfo[1])->toBe(1452);
            } else {
                expect(strtolower($error->errorInfo[2]))->toContain('foreign key');
            }
        });

    $this->assertDatabaseHas($iniciativa, ['creado_por' => $iniciativa->creado_por]);
});

test('la eliminación física de una iniciativa con una solicitud está restringida', function () {
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    $solicitud = $iniciativa->solicitud()->sole();

    expect(fn () => $iniciativa->forceDelete())->toThrow(function (QueryException $error) {
        expect($error->errorInfo[0])->toBe('23000');
        if (DB::getDriverName() === 'mysql') {
            expect((int) $error->errorInfo[1])->toBe(1451);
        } else {
            expect(strtolower($error->errorInfo[2]))->toContain('foreign key');
        }
    });

    $this->assertModelExists($iniciativa);
    $this->assertModelExists($solicitud);
});

test('los estados de trabajo son obligatorios y el estado histórico del entregable es opcional', function () {
    foreach ([
        'trabajos_comunicacionales' => ['estado_aprobacion' => false, 'estado_ejecucion' => false],
        'entregables_trabajo' => ['estado_ejecucion' => true],
    ] as $tabla => $estados) {
        $columnas = collect(Schema::getColumns($tabla))->keyBy('name');
        foreach ($estados as $estado => $admiteNulo) {
            expect($columnas->has($estado))->toBeTrue();
            expect($columnas[$estado]['nullable'])->toBe($admiteNulo);
            expect($columnas[$estado]['default'])->toBeNull();
            expect($columnas->has($estado.'_id'))->toBeFalse();
        }
    }

    expect(Schema::hasTable('estados_aprobacion'))->toBeFalse();
    expect(Schema::hasTable('estados_ejecucion'))->toBeFalse();
});
