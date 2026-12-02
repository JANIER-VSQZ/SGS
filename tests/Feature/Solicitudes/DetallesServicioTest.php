<?php

use App\Enums\Solicitudes\OrientacionVideo;
use App\Enums\Solicitudes\TipoProduccionVideo;
use App\Enums\Solicitudes\UnidadMedida;
use App\Models\Organigrama\DepartamentoGeografico;
use App\Models\Solicitudes\Catalogos\DimensionProducto;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use App\Models\Solicitudes\Catalogos\TipoProducto;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Models\Solicitudes\Trabajos\DetalleVideo;
use App\Models\Solicitudes\Trabajos\MomentoClave;
use App\Models\Solicitudes\Trabajos\PersonaTestimonio;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\Solicitudes\Trabajos\VoceriaInstitucional;
use Database\Seeders\Solicitudes\DimensionProductoSeeder;
use Database\Seeders\Solicitudes\ModalidadCoberturaSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoCoberturaSeeder;
use Database\Seeders\Solicitudes\TipoProductoSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;

test('recupera una cobertura presencial desde su municipio, trabajo y tipos de cobertura', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, ModalidadCoberturaSeeder::class, TipoCoberturaSeeder::class]);
    $departamento = DepartamentoGeografico::query()->create(['nombre' => 'Departamento de prueba']);
    $municipio = $departamento->municipios()->create(['nombre' => 'Municipio de prueba']);
    $tipos = TipoCobertura::query()->whereIn('nombre', ['Fotográfica', 'Audiovisual'])->orderBy('id')->get();

    $trabajo = TrabajoComunicacional::factory()->deCobertura()
        ->has(DetalleCobertura::factory()->presencial()->requiereTransporte()->requiereHospedaje()
            ->for($municipio, 'municipio')
            ->state(['fecha_inicio_evento' => '2027-03-12 09:00:00'])
            ->hasAttached($tipos, [], 'tiposCobertura')
            ->has(MomentoClave::factory(), 'momentosClave')
            ->has(VoceriaInstitucional::factory(), 'vocerias')
            ->has(PersonaTestimonio::factory(), 'personasTestimonios'), 'detalleCobertura')
        ->has(EntregableTrabajo::factory()->pendiente(), 'entregables')
        ->create();

    $cobertura = $trabajo->detalleCobertura()->with(['municipio', 'modalidad', 'tiposCobertura', 'momentosClave', 'vocerias', 'personasTestimonios'])->sole();
    $momento = $cobertura->momentosClave->sole();
    expect($cobertura->trabajo->is($trabajo))->toBeTrue();
    expect($municipio->coberturasComunicacionales()->sole()->is($cobertura))->toBeTrue();
    expect($cobertura->municipio->is($municipio))->toBeTrue();
    expect($cobertura->modalidad->nombre)->toBe('Presencial');
    expect($cobertura->modalidad->coberturas()->sole()->is($cobertura))->toBeTrue();
    expect($cobertura->requiere_transporte)->toBeTrue();
    expect($cobertura->requiere_hospedaje)->toBeTrue();
    expect($cobertura->enlace_ubicacion)->toStartWith('https://mapas.example.test/');
    expect($cobertura->enlace_reunion_virtual)->toBeNull();
    expect($cobertura->fecha_fin_actividad->toDateTimeString())->toBe('2027-03-12 12:00:00');
    expect($momento->fecha_inicio->betweenIncluded($cobertura->fecha_inicio_evento, $cobertura->fecha_fin_actividad))->toBeTrue();
    expect($momento->cobertura->is($cobertura))->toBeTrue();
    expect($cobertura->vocerias->sole()->cobertura->is($cobertura))->toBeTrue();
    expect($cobertura->personasTestimonios->sole()->cobertura->is($cobertura))->toBeTrue();
    expect($cobertura->tiposCobertura()->orderBy('tipos_cobertura.id')->pluck('tipos_cobertura.id')->all())->toBe($tipos->modelKeys());
    foreach ($tipos as $tipo) {
        expect($tipo->coberturas()->sole()->is($cobertura))->toBeTrue();
    }
    expect($trabajo->entregables()->sole()->trabajo->is($trabajo))->toBeTrue();
});

test('la cobertura híbrida conserva los datos de sede y de reunión remota', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, ModalidadCoberturaSeeder::class]);

    $cobertura = DetalleCobertura::factory()->virtual()->hibrida()
        ->create(['lugar_evento' => 'Sala comunitaria de prueba'])->refresh();

    expect($cobertura->modalidad->nombre)->toBe('Híbrida');
    expect($cobertura->lugar_evento)->toBe('Sala comunitaria de prueba');
    expect($cobertura->enlace_ubicacion)->toStartWith('https://mapas.example.test/');
    expect($cobertura->enlace_reunion_virtual)->toStartWith('https://reuniones.example.test/');
});

test('persiste el formato, duración y geometría que corresponden al tipo de video', function (
    string $orientar,
    string $producir,
    OrientacionVideo $orientacion,
    TipoProduccionVideo $produccion,
    string $resolucion,
    string $aspecto,
    bool $grabacion,
) {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);

    $video = DetalleVideo::factory()->{$orientar}()->{$producir}()->create([
        'duracion_estimada_segundos' => 90,
        'requiere_subtitulos' => true,
        'requiere_locucion' => false,
    ])->refresh();

    $this->assertDatabaseHas($video, [
        'orientacion' => $orientacion->value,
        'tipo_produccion' => $produccion->value,
        'duracion_estimada_segundos' => 90,
        'formato_video' => 'mp4',
    ]);
    expect($video->orientacion)->toBe($orientacion);
    expect($video->tipo_produccion)->toBe($produccion);
    expect($video->resolucion)->toBe($resolucion);
    expect($video->relacion_aspecto)->toBe($aspecto);
    expect($video->requiere_grabacion)->toBe($grabacion);
    expect($video->requiere_subtitulos)->toBeTrue();
    expect($video->requiere_locucion)->toBeFalse();
    expect($video->trabajo->detalleVideo->is($video))->toBeTrue();
})->with([
    'horizontal y producción' => ['horizontal', 'deProduccion', OrientacionVideo::HORIZONTAL, TipoProduccionVideo::PRODUCCION, '1920x1080', '16:9', true],
    'vertical y edición' => ['vertical', 'deEdicion', OrientacionVideo::VERTICAL, TipoProduccionVideo::EDICION, '1080x1920', '9:16', false],
    'cuadrado y producción con edición' => ['cuadrado', 'deProduccionYEdicion', OrientacionVideo::CUADRADO, TipoProduccionVideo::PRODUCCION_EDICION, '1080x1080', '1:1', true],
]);

test('reutiliza una dimensión física sin perder decimales y relaciona cada entregable con su detalle', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, TipoProductoSeeder::class, DimensionProductoSeeder::class]);
    $trabajo = TrabajoComunicacional::factory()->deProductoGrafico()->create();
    $hoja = DimensionProducto::query()->where('nombre', 'Hoja carta')->sole();
    $afiche = TipoProducto::query()->where('nombre', 'Afiche')->sole();

    $digital = DetalleProductoGrafico::factory()->digital()->for($trabajo, 'trabajo')->create();
    $impresos = DetalleProductoGrafico::factory()->for($trabajo, 'trabajo')->for($hoja, 'dimension')
        ->for($afiche, 'tipoProducto')->count(2)->create();
    $entregable = EntregableTrabajo::factory()->for($impresos->first(), 'detalleGrafico')->paraImpresion()->create();

    expect($digital->dimension->unidad_medida)->toBe(UnidadMedida::PIXELES);
    expect($digital->tipoProducto->nombre)->toBe('Post para redes sociales');
    expect($hoja->unidad_medida)->toBe(UnidadMedida::PULGADAS);
    expect($hoja->ancho)->toBe('8.50');
    expect($hoja->alto)->toBe('11.00');
    expect($hoja->detallesGraficos()->orderBy('id')->pluck('id')->all())->toBe($impresos->modelKeys());
    expect($afiche->detallesGraficos()->orderBy('id')->pluck('id')->all())->toBe($impresos->modelKeys());
    expect($trabajo->detallesGraficos()->orderBy('id')->pluck('id')->all())->toBe([$digital->id, ...$impresos->modelKeys()]);
    expect($entregable->trabajo->is($trabajo))->toBeTrue();
    expect($entregable->detalleGrafico->is($impresos->first()))->toBeTrue();
    expect($impresos->first()->entregables()->sole()->is($entregable))->toBeTrue();
});

test('las factories rechazan un detalle de otro servicio y una pieza gráfica de otro trabajo', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, TipoProductoSeeder::class, DimensionProductoSeeder::class]);
    $cobertura = TrabajoComunicacional::factory()->deCobertura()->create();
    $producto = DetalleProductoGrafico::factory()->impreso()->create();

    expect(fn () => DetalleVideo::factory()->for($cobertura, 'trabajo')->create())
        ->toThrow(InvalidArgumentException::class, 'requiere un trabajo de tipo video');
    expect(fn () => EntregableTrabajo::factory()->for($cobertura, 'trabajo')->for($producto, 'detalleGrafico')->create())
        ->toThrow(InvalidArgumentException::class, 'debe pertenecer al trabajo');

    $this->assertDatabaseEmpty(DetalleVideo::class);
    $this->assertDatabaseEmpty(EntregableTrabajo::class);
});
