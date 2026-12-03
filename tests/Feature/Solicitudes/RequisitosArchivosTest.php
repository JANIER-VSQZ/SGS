<?php

use App\Enums\Solicitudes\AmbitoArchivo;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Enums\Solicitudes\EtapaRequeridaArchivo;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Database\Seeders\Solicitudes\UsoArchivoSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

test('los requisitos conservan el JSON, los casts y valores predeterminados de la tabla', function () {
    $this->seed([TipoServicioSeeder::class, UsoArchivoSeeder::class]);
    $servicio = TipoServicio::query()->where('codigo', CodigoTipoServicio::COBERTURA)->sole();
    $uso = UsoArchivo::query()->where('codigo', 'agenda')->sole();
    $formatos = ['application/pdf', 'image/jpeg'];

    $id = DB::table('tipo_servicio_uso_archivo')->insertGetId([
        'tipo_servicio_id' => $servicio->id,
        'uso_archivo_id' => $uso->id,
        'ambito' => 'trabajo',
        'etapa_requerida' => 'envio',
        'formatos_permitidos' => json_encode($formatos, JSON_THROW_ON_ERROR),
        'tamano_maximo_bytes' => 2_000_000,
    ]);
    $requisito = TipoServicioUsoArchivo::query()->findOrFail($id);

    expect($requisito->ambito)->toBe(AmbitoArchivo::TRABAJO);
    expect($requisito->etapa_requerida)->toBe(EtapaRequeridaArchivo::ENVIO);
    expect($requisito->formatos_permitidos)->toBe($formatos);
    expect($requisito->tamano_maximo_bytes)->toBe(2_000_000);
    expect($requisito->cantidad_minima)->toBe(0);
    expect($requisito->cantidad_maxima)->toBeNull();
    expect($requisito->permite_enlace_externo)->toBeFalse();
    expect($servicio->requisitosArchivos()->sole()->is($requisito))->toBeTrue();
    expect($uso->requisitosArchivos()->sole()->is($requisito))->toBeTrue();
});

test('la clave compuesta admite etapas y ámbitos distintos y rechaza la misma combinación', function () {
    $this->seed([TipoServicioSeeder::class, UsoArchivoSeeder::class]);
    $servicio = TipoServicio::query()->where('codigo', CodigoTipoServicio::COBERTURA)->sole();
    $uso = UsoArchivo::query()->where('codigo', 'agenda')->sole();
    $base = [
        'tipo_servicio_id' => $servicio->id,
        'uso_archivo_id' => $uso->id,
        'cantidad_minima' => 1,
        'cantidad_maxima' => 2,
        'permite_enlace_externo' => true,
    ];
    $envio = TipoServicioUsoArchivo::query()->create($base + [
        'etapa_requerida' => EtapaRequeridaArchivo::ENVIO,
        'ambito' => AmbitoArchivo::TRABAJO,
    ]);
    $otraEtapa = TipoServicioUsoArchivo::query()->create($base + [
        'etapa_requerida' => EtapaRequeridaArchivo::APROBACION,
        'ambito' => AmbitoArchivo::TRABAJO,
    ]);
    $otroAmbito = TipoServicioUsoArchivo::query()->create($base + [
        'etapa_requerida' => EtapaRequeridaArchivo::ENVIO,
        'ambito' => AmbitoArchivo::INICIATIVA,
    ]);

    expect(fn () => $envio->replicate()->save())->toThrow(UniqueConstraintViolationException::class);
    expect($servicio->requisitosArchivos()->orderBy('id')->pluck('id')->all())->toBe([$envio->id, $otraEtapa->id, $otroAmbito->id]);
    expect($envio->refresh()->permite_enlace_externo)->toBeTrue();
});
