<?php

use App\Enums\Solicitudes\AmbitoArchivo;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Enums\Solicitudes\EtapaRequeridaArchivo;
use App\Enums\Solicitudes\UnidadMedida;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Catalogos\DimensionProducto;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use Database\Seeders\Solicitudes\SolicitudesSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Database\Seeders\Solicitudes\TipoServicioUsoArchivoSeeder;
use Database\Seeders\Solicitudes\UsoArchivoSeeder;

test('inicializa los catálogos y requisitos opcionales de solicitudes', function () {
    $this->seed(SolicitudesSeeder::class);

    $this->assertDatabaseCount([
        'prioridades' => 4,
        'tipos_servicio' => 3,
        'plataformas' => 11,
        'modalidades_cobertura' => 3,
        'tipos_cobertura' => 7,
        'tipos_producto' => 31,
        'dimensiones_productos' => 19,
        'usos_archivos' => 27,
        'tipo_servicio_uso_archivo' => 25,
        'users' => 0,
        'trabajos_comunicacionales' => 0,
    ]);
    expect(Prioridad::query()->orderBy('nivel')->pluck('nivel', 'codigo')->all())->toBe([
        'baja' => 1, 'normal' => 2, 'alta' => 3, 'urgente' => 4,
    ]);
    expect(Prioridad::activos()->count())->toBe(4);
    $this->assertEqualsCanonicalizing(
        CodigoTipoServicio::cases(),
        TipoServicio::activos()->pluck('codigo')->all(),
    );
    expect(UsoArchivo::activos()->orderBy('codigo')->pluck('codigo')->all())->toBe([
        'agenda', 'archivo_editable', 'archivo_impresion', 'audio', 'autorizacion', 'borrador',
        'contenido_textual', 'contexto', 'evidencia_publicacion', 'fotografias_editadas',
        'fotografias_originales', 'fotografias_referencia', 'guion', 'guion_tecnico',
        'informe_cobertura', 'linea_grafica', 'logotipo', 'manual_marca', 'musica', 'nota_conceptual', 'otro', 'producto_final',
        'referencia_visual', 'storyboard', 'terminos_referencia', 'video_final', 'video_original',
    ]);
    $this->assertDatabaseHas(DimensionProducto::class, [
        ['nombre' => 'Hoja carta', 'ancho' => '8.50', 'alto' => '11.00', 'unidad_medida' => UnidadMedida::PULGADAS],
        ['nombre' => 'Full HD horizontal', 'ancho' => 1920, 'alto' => 1080, 'unidad_medida' => UnidadMedida::PIXELES],
        ['nombre' => 'Presentación panorámica', 'ancho' => 1920, 'alto' => 1080, 'unidad_medida' => UnidadMedida::PIXELES],
    ]);

    $requisitos = TipoServicioUsoArchivo::query()->with(['tipoServicio', 'usoArchivo'])->get();
    expect($requisitos->pluck('cantidad_minima')->unique()->all())->toBe([0]);
    expect($requisitos->every(fn (TipoServicioUsoArchivo $requisito) => $requisito->cantidad_maxima === null
        || $requisito->cantidad_maxima >= $requisito->cantidad_minima))->toBeTrue();

    $contextos = $requisitos->where('usoArchivo.codigo', 'contexto');
    expect($contextos->pluck('tipoServicio.codigo')->all())->toEqualCanonicalizing(CodigoTipoServicio::cases());
    foreach ($contextos as $contexto) {
        expect($contexto->etapa_requerida)->toBe(EtapaRequeridaArchivo::ENVIO)
            ->and($contexto->ambito)->toBe(AmbitoArchivo::INICIATIVA)
            ->and($contexto->cantidad_maxima)->toBe(5)
            ->and($contexto->permite_enlace_externo)->toBeTrue();
    }

    $video = $requisitos->firstWhere('usoArchivo.codigo', 'video_original');
    expect($video->tipoServicio->codigo)->toBe(CodigoTipoServicio::VIDEO);
    expect($video->etapa_requerida)->toBe(EtapaRequeridaArchivo::EJECUCION);
    expect($video->ambito)->toBe(AmbitoArchivo::TRABAJO);
    expect($video->cantidad_maxima)->toBeNull();
    expect($video->permite_enlace_externo)->toBeTrue();

    $editable = $requisitos->firstWhere('usoArchivo.codigo', 'archivo_editable');
    expect($editable->tipoServicio->codigo)->toBe(CodigoTipoServicio::PRODUCTO_GRAFICO);
    expect($editable->etapa_requerida)->toBe(EtapaRequeridaArchivo::ENTREGA);
    expect($editable->ambito)->toBe(AmbitoArchivo::ENTREGABLE);
    expect($editable->permite_enlace_externo)->toBeTrue();
});

test('conserva los registros modificados y desactivados al volver a ejecutar el seeder', function () {
    $this->seed(SolicitudesSeeder::class);

    $prioridad = Prioridad::query()->where('codigo', 'normal')->firstOrFail();
    $prioridad->update(['nombre' => 'Habitual', 'nivel' => 8, 'activo' => false]);
    $plataforma = Plataforma::query()->where('nombre', 'YouTube')->firstOrFail();
    $plataforma->update(['activo' => false]);
    $dimension = DimensionProducto::query()->where('nombre', 'Hoja carta')->firstOrFail();
    $dimension->update(['ancho' => '8.75', 'activo' => false]);
    $personalizada = DimensionProducto::query()->create([
        'nombre' => 'Formato propio',
        'ancho' => 20,
        'alto' => 30,
        'unidad_medida' => UnidadMedida::CENTIMETROS,
    ]);
    $uso = UsoArchivo::query()->where('codigo', 'video_original')->firstOrFail();
    $requisito = TipoServicioUsoArchivo::query()->whereBelongsTo($uso, 'usoArchivo')->firstOrFail();
    $requisito->update(['cantidad_maxima' => 3, 'permite_enlace_externo' => false]);

    $this->seed(SolicitudesSeeder::class);

    $this->assertDatabaseCount([
        'prioridades' => 4,
        'tipos_servicio' => 3,
        'plataformas' => 11,
        'modalidades_cobertura' => 3,
        'tipos_cobertura' => 7,
        'tipos_producto' => 31,
        'dimensiones_productos' => 20,
        'usos_archivos' => 27,
        'tipo_servicio_uso_archivo' => 25,
    ]);
    $this->assertDatabaseHas($prioridad, ['nombre' => 'Habitual', 'nivel' => 8, 'activo' => false]);
    $this->assertDatabaseHas($plataforma, ['activo' => false]);
    $this->assertDatabaseHas($dimension, ['ancho' => '8.75', 'activo' => false]);
    $this->assertDatabaseHas($personalizada, ['ancho' => 20, 'alto' => 30]);
    $this->assertDatabaseHas($requisito, ['cantidad_maxima' => 3, 'permite_enlace_externo' => false]);
});

test('informa el código del servicio faltante y revierte los requisitos parciales', function () {
    $this->seed(UsoArchivoSeeder::class);
    TipoServicio::query()->create(['codigo' => CodigoTipoServicio::COBERTURA, 'nombre' => 'Cobertura']);

    expect(fn () => $this->seed(TipoServicioUsoArchivoSeeder::class))
        ->toThrow(RuntimeException::class, 'Falta el tipo de servicio «video»');

    $this->assertDatabaseEmpty(TipoServicioUsoArchivo::class);
});

test('informa el código del uso de archivo faltante y revierte los requisitos parciales', function () {
    $this->seed(TipoServicioSeeder::class);
    UsoArchivo::query()->create(['codigo' => 'agenda', 'nombre' => 'Agenda']);

    expect(fn () => $this->seed(TipoServicioUsoArchivoSeeder::class))
        ->toThrow(RuntimeException::class, 'Falta el uso de archivo «contexto»');

    $this->assertDatabaseEmpty(TipoServicioUsoArchivo::class);
});
