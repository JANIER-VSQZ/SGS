<?php

use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\User;
use Database\Seeders\Solicitudes\PlataformaSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Database\Seeders\Solicitudes\UsoArchivoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('la ampliación y su reversión conservan entregables, publicaciones y adjuntos históricos', function (): void {
    config(['database.connections.migracion_entregables' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'foreign_key_constraints' => true,
    ]]);

    DB::usingConnection('migracion_entregables', function (): void {
        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();

        $entregables = require database_path('migrations/2026_12_07_154226_ampliar_entregables_trabajo_para_gestion.php');
        $publicaciones = require database_path('migrations/2026_12_07_154235_ampliar_publicaciones_para_gestion_manual.php');
        $publicaciones->down();
        $entregables->down();

        $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, PlataformaSeeder::class, UsoArchivoSeeder::class]);
        $entregable = EntregableTrabajo::factory()->paraPublicacionEImpresion()->terminado()->make([
            'cantidad_impresiones' => 40,
            'fecha_entrega' => '2026-12-01 10:00:00',
        ]);
        unset($entregable->se_entrega);
        $entregable->save();
        $publicacion = Publicacion::factory()->for($entregable, 'entregable')->programada()->create([
            'fecha_programada' => '2026-12-03 10:00:00',
        ]);
        $uso = UsoArchivo::query()->where('codigo', 'producto_final')->sole();
        $adjunto = EntregableArchivo::factory()->for($entregable, 'entregable')->for($uso, 'usoArchivo')->create();

        $entregables->up();
        $publicaciones->up();

        $this->assertDatabaseHas($entregable, [
            'estado_ejecucion' => 'terminado',
            'fecha_entrega' => '2026-12-01 10:00:00',
            'cantidad_impresiones' => 40,
            'se_entrega' => false,
            'fecha_impresion' => null,
            'creado_por' => null,
            'impreso_por' => null,
            'entregado_por' => null,
        ]);
        $this->assertDatabaseHas($publicacion, [
            'entregable_id' => $entregable->id,
            'fecha_programada' => '2026-12-03 10:00:00',
            'estado' => 'programada',
            'responsable_id' => null,
        ]);

        $publicaciones->down();
        $entregables->down();

        expect(Schema::hasColumn('entregables_trabajo', 'se_entrega'))->toBeFalse()
            ->and(Schema::hasColumn('publicaciones', 'responsable_id'))->toBeFalse();
        $this->assertModelExists($entregable);
        $this->assertModelExists($publicacion);
        $this->assertDatabaseHas($adjunto, ['entregable_id' => $entregable->id, 'archivo_id' => $adjunto->archivo_id]);
    });
});

test('el esquema acepta entregas directas y publicaciones sin fecha e impide repetir sus envíos', function (): void {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, PlataformaSeeder::class]);
    $usuario = User::factory()->create();
    $entregable = EntregableTrabajo::factory()->paraUsoInterno()->create([
        'se_entrega' => true,
        'estado_ejecucion' => null,
        'fecha_limite' => null,
        'creado_por' => $usuario->id,
        'envio' => '019af05b-e000-7000-8000-000000000001',
    ])->refresh();
    $entregablePublicable = EntregableTrabajo::factory()->paraPublicacion()->create();
    $publicacion = Publicacion::factory()->for($entregablePublicable, 'entregable')->pendiente()->create([
        'fecha_programada' => null,
        'responsable_id' => $usuario->id,
        'envio' => '019af05b-e000-7000-8000-000000000002',
    ])->refresh();

    $this->assertDatabaseHas($entregable, ['se_entrega' => true, 'se_publica' => false, 'se_imprime' => false]);
    expect($publicacion->estado)->toBe(EstadoPublicacion::PENDIENTE);
    expect($publicacion->fecha_programada)->toBeNull();
    expect(fn () => $entregable->replicate()->save())->toThrow(UniqueConstraintViolationException::class);
    expect(fn () => $publicacion->replicate()->save())->toThrow(UniqueConstraintViolationException::class);
    expect(fn () => $usuario->delete())->toThrow(QueryException::class);
    $this->assertModelExists($usuario);
});

test('la reversión de entregables se detiene si eliminaría datos de la nueva gestión', function (): void {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $entregable = EntregableTrabajo::factory()->create(['se_entrega' => true]);
    $migracion = require database_path('migrations/2026_12_07_154226_ampliar_entregables_trabajo_para_gestion.php');

    expect(fn () => $migracion->down())->toThrow(RuntimeException::class, 'La reversión de entregables');

    $this->assertDatabaseHas($entregable, ['se_entrega' => true]);
});

test('la reversión de publicaciones se detiene si una publicación todavía carece de fecha programada', function (): void {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, PlataformaSeeder::class]);
    $publicacion = Publicacion::factory()->pendiente()->create(['fecha_programada' => null]);
    $migracion = require database_path('migrations/2026_12_07_154235_ampliar_publicaciones_para_gestion_manual.php');

    expect(fn () => $migracion->down())->toThrow(RuntimeException::class, 'La reversión de publicaciones');

    $this->assertDatabaseHas($publicacion, ['fecha_programada' => null]);
});
