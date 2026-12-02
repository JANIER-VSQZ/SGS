<?php

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Enums\Solicitudes\TipoAlmacenamiento;
use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Catalogos\EstadoAprobacion;
use App\Models\Solicitudes\Catalogos\EstadoEjecucion;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Support\Carbon;

test('el vencimiento requiere un trabajo aceptado con entrega acordada pasada y ejecucion pendiente', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:00:00.500000'));

    $creador = User::factory()->create();
    $iniciativa = new IniciativaComunicacional([
        'nombre_actividad' => 'Actividad de prueba',
        'objetivo_comunicacional' => 'Informar a la comunidad',
    ]);
    $iniciativa->forceFill(['codigo' => 'INI-PRUEBA', 'origen' => OrigenIniciativa::SOLICITUD]);
    $iniciativa->creador()->associate($creador);
    $iniciativa->save();

    $tipoServicio = TipoServicio::query()->create(['nombre' => 'Video', 'codigo' => CodigoTipoServicio::VIDEO]);
    $prioridad = Prioridad::query()->create(['nombre' => 'Normal', 'codigo' => 'normal']);
    $estadosAprobacion = collect(CodigoEstadoAprobacion::cases())->mapWithKeys(
        fn (CodigoEstadoAprobacion $codigo) => [$codigo->value => EstadoAprobacion::query()->create(['nombre' => $codigo->value, 'codigo' => $codigo])]
    );
    $estadosEjecucion = collect(CodigoEstadoEjecucion::cases())->mapWithKeys(
        fn (CodigoEstadoEjecucion $codigo) => [$codigo->value => EstadoEjecucion::query()->create(['nombre' => $codigo->value, 'codigo' => $codigo])]
    );

    $casos = [
        'sin-iniciar' => ['aceptada', 'sin_iniciar', '2026-11-30 08:00:00'],
        'en-curso' => ['aceptada', 'en_curso', '2026-11-30 08:00:00'],
        'en-pausa' => ['aceptada', 'en_pausa', '2026-11-30 08:00:00'],
        'pendiente' => ['pendiente', 'sin_iniciar', '2026-11-30 08:00:00'],
        'requiere-cambios' => ['requiere_cambios', 'sin_iniciar', '2026-11-30 08:00:00'],
        'rechazado' => ['rechazada', 'sin_iniciar', '2026-11-30 08:00:00'],
        'terminado' => ['aceptada', 'terminado', '2026-11-30 08:00:00'],
        'cancelado' => ['aceptada', 'cancelado', '2026-11-30 08:00:00'],
        'sin-acuerdo' => ['aceptada', 'en_curso', null],
        'fecha-futura' => ['aceptada', 'en_curso', '2026-12-02 09:00:00'],
        'fecha-actual' => ['aceptada', 'en_curso', '2026-12-01 09:00:00'],
    ];

    foreach ($casos as $codigo => [$aprobacion, $ejecucion, $fechaEntrega]) {
        $trabajo = new TrabajoComunicacional([
            'titulo' => $codigo,
            'tipo_servicio_id' => $tipoServicio->getKey(),
            'prioridad_id' => $prioridad->getKey(),
            'fecha_entrega_solicitada' => '2026-11-30 08:00:00',
        ]);
        $trabajo->forceFill(['codigo' => $codigo, 'fecha_entrega_acordada' => $fechaEntrega]);
        $trabajo->estadoAprobacion()->associate($estadosAprobacion[$aprobacion]);
        $trabajo->estadoEjecucion()->associate($estadosEjecucion[$ejecucion]);
        $iniciativa->trabajos()->save($trabajo);
    }

    $vencidos = TrabajoComunicacional::query()->vencidos()->orderBy('codigo')->pluck('codigo')->all();
    $vencidosPorModelo = TrabajoComunicacional::query()->with(['estadoAprobacion', 'estadoEjecucion'])
        ->orderBy('codigo')->get()->filter->estaVencido()->pluck('codigo')->all();

    expect($vencidos)->toBe(['en-curso', 'en-pausa', 'sin-iniciar']);
    expect($vencidosPorModelo)->toBe($vencidos);
});

test('protege los metadatos internos de archivo al rellenar y serializar el modelo', function () {
    $archivo = new Archivo([
        'nombre_original' => 'archivo.pdf',
        'tipo_almacenamiento' => TipoAlmacenamiento::ENLACE_EXTERNO,
        'subido_por' => 25,
        'ruta_archivo' => 'interno/archivo.pdf',
        'disco' => 'privado',
        'url_externa' => 'https://example.test/archivo.pdf',
    ]);

    expect($archivo->esArchivoExterno())->toBeTrue();
    expect(array_intersect(['subido_por', 'ruta_archivo', 'disco'], array_keys($archivo->getAttributes())))
        ->toBeEmpty();

    $archivo->forceFill(['ruta_archivo' => 'interno/archivo.pdf', 'disco' => 'privado']);

    expect(array_intersect(['nombre_original', 'ruta_archivo', 'disco', 'url_externa'], array_keys($archivo->toArray())))
        ->toBeEmpty();
});
