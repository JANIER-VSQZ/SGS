<?php

use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Catalogos\DimensionProducto;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use App\Models\Solicitudes\Trabajos\MomentoClave;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Database\Seeders\Solicitudes\ModalidadCoberturaSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Database\Seeders\Solicitudes\TipoServicioUsoArchivoSeeder;
use Database\Seeders\Solicitudes\UsoArchivoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('MySQL rechaza cambios que infringen el CHECK declarado en la migración', function (
    Closure $crear,
    array $seeders,
    array $cambio,
    string $restriccion,
) {
    $this->seed($seeders);
    $registro = $crear();

    expect(fn () => DB::table($registro->getTable())->where('id', $registro->id)->update($cambio))
        ->toThrow(function (QueryException $error) use ($restriccion) {
            expect((int) $error->errorInfo[1])->toBe(3819);
            expect($error->errorInfo[2])->toContain($restriccion);
        });
})->skip(fn () => DB::getDriverName() !== 'mysql', 'La migración solo instala este CHECK en MySQL.')->with([
    'dimensiones positivas' => [
        fn () => DimensionProducto::factory()->create(), [],
        ['ancho' => 0], 'chk_dimensiones_positivas',
    ],
    'origen de iniciativa válido' => [
        fn () => IniciativaComunicacional::factory()->create(), [],
        ['origen' => 'importacion'], 'chk_iniciativas_origen',
    ],
    'finalización posterior al inicio del trabajo' => [
        fn () => TrabajoComunicacional::factory()->terminado()->create([
            'fecha_inicio_real' => '2026-11-30 08:00:00',
            'fecha_finalizacion' => '2026-11-30 12:00:00',
        ]), [TipoServicioSeeder::class, PrioridadSeeder::class],
        ['fecha_finalizacion' => '2026-11-30 07:59:59'], 'chk_trabajos_rango_ejecucion',
    ],
    'desasignación posterior a la asignación' => [
        fn () => AsignacionTrabajo::factory()->activa()->create(['fecha_asignacion' => '2026-11-30 08:00:00']),
        [TipoServicioSeeder::class, PrioridadSeeder::class],
        ['fecha_desasignacion' => '2026-11-30 07:59:59'], 'chk_asignaciones_rango_fechas',
    ],
    'fin de cobertura posterior al inicio' => [
        fn () => DetalleCobertura::factory()->create(['fecha_inicio_evento' => '2027-03-12 09:00:00']),
        [TipoServicioSeeder::class, PrioridadSeeder::class, ModalidadCoberturaSeeder::class],
        ['fecha_fin_actividad' => '2027-03-12 08:59:59'], 'chk_coberturas_rango_fechas',
    ],
    'fin del momento posterior al inicio' => [
        fn () => MomentoClave::factory()->create(['fecha_inicio' => '2027-03-12 09:00:00']),
        [TipoServicioSeeder::class, PrioridadSeeder::class, ModalidadCoberturaSeeder::class],
        ['fecha_fin' => '2027-03-12 08:59:59'], 'chk_momentos_clave_rango_fechas',
    ],
    'cantidad máxima no inferior al mínimo' => [
        fn () => TipoServicioUsoArchivo::query()->whereRelation('usoArchivo', 'codigo', 'agenda')->sole(),
        [TipoServicioSeeder::class, UsoArchivoSeeder::class, TipoServicioUsoArchivoSeeder::class],
        ['cantidad_minima' => 2, 'cantidad_maxima' => 1], 'chk_requisitos_archivo_cantidades',
    ],
    'ámbito de requisito válido' => [
        fn () => TipoServicioUsoArchivo::query()->whereRelation('usoArchivo', 'codigo', 'agenda')->sole(),
        [TipoServicioSeeder::class, UsoArchivoSeeder::class, TipoServicioUsoArchivoSeeder::class],
        ['ambito' => 'publicacion'], 'chk_requisitos_archivo_ambito',
    ],
    'versión positiva' => [
        fn () => EntregableArchivo::factory()->for(UsoArchivo::query()->where('codigo', 'informe_cobertura')->sole(), 'usoArchivo')->create(),
        [TipoServicioSeeder::class, PrioridadSeeder::class, UsoArchivoSeeder::class],
        ['version' => 0], 'chk_entregable_archivo_version_positiva',
    ],
]);

test('MySQL en modo estricto rechaza tamaños de archivo negativos', function () {
    $this->seed([TipoServicioSeeder::class, UsoArchivoSeeder::class, TipoServicioUsoArchivoSeeder::class]);
    $requisito = TipoServicioUsoArchivo::query()->whereRelation('usoArchivo', 'codigo', 'agenda')->sole();

    expect(fn () => $requisito->update(['tamano_maximo_bytes' => -1]))->toThrow(function (QueryException $error) {
        expect($error->errorInfo[0])->toBe('22003');
        expect((int) $error->errorInfo[1])->toBe(1264);
    });
})->skip(fn () => DB::getDriverName() !== 'mysql', 'El entero sin signo se comprueba en MySQL.');
