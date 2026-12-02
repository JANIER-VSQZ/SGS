<?php

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Seeders\Solicitudes\PlataformaSeeder;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Illuminate\Support\Carbon;

test('los entregables persisten sus estados y se filtran por responsable y destino', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));
    $responsable = User::factory()->create();
    $trabajo = TrabajoComunicacional::factory()->recycle($responsable)->aceptado()->create();
    $base = EntregableTrabajo::factory()->for($trabajo, 'trabajo');
    $interno = $base->pendiente()->paraUsoInterno()->create()->refresh();
    $paraPublicar = $base->enCurso()->paraPublicacion()->for($responsable, 'responsable')->create()->refresh();
    $ambos = $base->terminado()->paraPublicacionEImpresion()->for($responsable, 'responsable')
        ->create(['cantidad_impresiones' => 40])->refresh();
    $paraImprimir = $base->cancelado()->paraImpresion()->create()->refresh();

    expect($trabajo->entregables()->orderBy('id')->pluck('id')->all())
        ->toBe([$interno->id, $paraPublicar->id, $ambos->id, $paraImprimir->id]);
    expect($trabajo->entregables()->pendientes()->orderBy('id')->pluck('id')->all())->toBe([$interno->id, $paraPublicar->id]);
    expect($trabajo->entregables()->terminados()->pluck('id')->all())->toBe([$ambos->id]);
    expect($trabajo->entregables()->paraPublicacion()->orderBy('id')->pluck('id')->all())->toBe([$paraPublicar->id, $ambos->id]);
    expect($trabajo->entregables()->paraImpresion()->orderBy('id')->pluck('id')->all())->toBe([$ambos->id, $paraImprimir->id]);
    expect($trabajo->entregables()->deResponsable($responsable->id)->orderBy('id')->pluck('id')->all())->toBe([$paraPublicar->id, $ambos->id]);
    expect($responsable->entregablesComunicacionales()->orderBy('id')->pluck('id')->all())->toBe([$paraPublicar->id, $ambos->id]);
    expect($interno->responsable)->toBeNull();
    expect($paraPublicar->responsable->is($responsable))->toBeTrue();
    expect($paraImprimir->estado_ejecucion)->toBe(CodigoEstadoEjecucion::CANCELADO);
    expect($paraPublicar->estado_ejecucion)->toBe(CodigoEstadoEjecucion::EN_CURSO);
    expect($paraPublicar->requierePublicacion())->toBeTrue();
    expect($paraPublicar->requiereImpresion())->toBeFalse();
    expect($paraPublicar->cantidad_impresiones)->toBeNull();
    expect($ambos->requiereImpresion())->toBeTrue();
    expect($ambos->cantidad_impresiones)->toBe(40);
    expect($ambos->fecha_entrega->toDateTimeString())->toBe('2026-12-01 10:00:00');
    expect($paraImprimir->fecha_entrega)->toBeNull();
    $this->assertDatabaseHas($interno, ['se_publica' => false, 'se_imprime' => false, 'cantidad_impresiones' => null]);
});

test('un entregable admite publicaciones repetidas en una plataforma y en plataformas distintas', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class, PlataformaSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));
    $publicador = User::factory()->create();
    $entregable = EntregableTrabajo::factory()->recycle($publicador)->terminado()->paraPublicacion()->create();
    $web = Plataforma::query()->where('nombre', 'Sitio web institucional')->sole();
    $social = Plataforma::query()->where('nombre', 'Facebook')->sole();
    $base = Publicacion::factory()->for($entregable, 'entregable');
    $pendiente = $base->for($web, 'plataforma')->pendiente()->create()->refresh();
    $programada = $base->for($web, 'plataforma')->programada()->create()->refresh();
    $publicada = $base->for($social, 'plataforma')->for($publicador, 'publicador')->publicada()->create()->refresh();
    $cancelada = $base->for($social, 'plataforma')->cancelada()->create()->refresh();

    expect($entregable->publicaciones()->pendientes()->pluck('id')->all())->toBe([$pendiente->id]);
    expect($entregable->publicaciones()->programadas()->pluck('id')->all())->toBe([$programada->id]);
    expect($entregable->publicaciones()->publicadas()->pluck('id')->all())->toBe([$publicada->id]);
    expect($entregable->publicaciones()->canceladas()->pluck('id')->all())->toBe([$cancelada->id]);
    expect($web->publicaciones()->orderBy('id')->pluck('id')->all())->toBe([$pendiente->id, $programada->id]);
    expect($social->publicaciones()->orderBy('id')->pluck('id')->all())->toBe([$publicada->id, $cancelada->id]);
    expect($publicada->estado)->toBe(EstadoPublicacion::PUBLICADA);
    expect($publicada->entregable->is($entregable))->toBeTrue();
    expect($publicada->plataforma->is($social))->toBeTrue();
    expect($publicada->publicador->is($publicador))->toBeTrue();
    expect($publicador->publicacionesComunicacionales()->sole()->is($publicada))->toBeTrue();
    expect($programada->fecha_programada->toDateTimeString())->toBe('2026-12-03 10:00:00');
    expect($publicada->fecha_publicacion->toDateTimeString())->toBe('2026-12-01 10:00:00');
    foreach ([$pendiente, $programada, $cancelada] as $publicacion) {
        expect($publicacion->publicador)->toBeNull();
        expect($publicacion->fecha_publicacion)->toBeNull();
        expect($publicacion->url_publicacion)->toBeNull();
    }
});
