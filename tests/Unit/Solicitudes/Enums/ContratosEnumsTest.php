<?php

use App\Enums\Solicitudes\AmbitoArchivo;
use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Enums\Solicitudes\EstadoPublicacion;
use App\Enums\Solicitudes\EtapaRequeridaArchivo;
use App\Enums\Solicitudes\OrientacionVideo;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Enums\Solicitudes\TipoAlmacenamiento;
use App\Enums\Solicitudes\TipoProduccionVideo;
use App\Enums\Solicitudes\UnidadMedida;

test('conserva los valores que se guardan en la base de datos', function (string $enum, array $codigos) {
    $this->assertEqualsCanonicalizing($codigos, array_column($enum::cases(), 'value'));
})->with([
    'origen de iniciativa' => [OrigenIniciativa::class, ['solicitud', 'planificacion']],
    'aprobación' => [CodigoEstadoAprobacion::class, ['pendiente', 'en_revision', 'requiere_cambios', 'aceptada', 'rechazada', 'retirada']],
    'ejecución' => [CodigoEstadoEjecucion::class, ['sin_iniciar', 'en_curso', 'en_pausa', 'terminado', 'cancelado']],
    'servicio' => [CodigoTipoServicio::class, ['cobertura', 'video', 'producto_grafico']],
    'almacenamiento' => [TipoAlmacenamiento::class, ['administrado', 'enlace_externo']],
    'ámbito de archivo' => [AmbitoArchivo::class, ['iniciativa', 'trabajo', 'entregable']],
    'etapa de archivo' => [EtapaRequeridaArchivo::class, ['envio', 'aprobacion', 'ejecucion', 'entrega']],
    'unidad de medida' => [UnidadMedida::class, ['px', 'mm', 'cm', 'm', 'in']],
    'orientación de video' => [OrientacionVideo::class, ['horizontal', 'vertical', 'cuadrado']],
    'producción de video' => [TipoProduccionVideo::class, ['produccion', 'edicion', 'produccion_edicion']],
]);

test('la ejecución pendiente comprende únicamente los estados no terminales', function () {
    $this->assertEqualsCanonicalizing([
        CodigoEstadoEjecucion::SIN_INICIAR,
        CodigoEstadoEjecucion::EN_CURSO,
        CodigoEstadoEjecucion::EN_PAUSA,
    ], CodigoEstadoEjecucion::CODIGOS_PENDIENTES);

    expect(CodigoEstadoEjecucion::tryFrom('vencido'))->toBeNull();
});

test('las opciones de publicación exponen los códigos persistidos y sus etiquetas', function () {
    expect(EstadoPublicacion::opciones())->toBe([
        ['value' => 'pendiente', 'etiqueta' => 'Pendiente'],
        ['value' => 'programada', 'etiqueta' => 'Programada'],
        ['value' => 'publicada', 'etiqueta' => 'Publicada'],
        ['value' => 'cancelada', 'etiqueta' => 'Cancelada'],
    ]);
});
