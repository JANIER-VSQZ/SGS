<?php

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Illuminate\Support\Carbon;

test('los borrados lógicos se pueden restaurar y el historial conserva sus referencias', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    $solicitud = $iniciativa->solicitud()->sole();
    $trabajo = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->recycle($iniciativa->creador)->create();
    $entregable = EntregableTrabajo::factory()->for($trabajo, 'trabajo')->create();
    $comentario = ComentarioIniciativa::factory()->deEntregable($entregable)->create();
    $historial = HistorialIniciativa::factory()->deEntregable($entregable)->create();

    $iniciativa->delete();

    $this->assertNotSoftDeleted($trabajo);
    $this->assertNotSoftDeleted($entregable);
    $this->assertNotSoftDeleted($comentario);
    $this->assertModelExists($solicitud);
    expect($trabajo->refresh()->iniciativa)->toBeNull();

    $trabajo->delete();
    $entregable->delete();
    $comentario->delete();

    foreach ([$iniciativa, $trabajo, $entregable, $comentario] as $registro) {
        $this->assertSoftDeleted($registro);
        expect($registro->deleted_at->toDateTimeString())->toBe('2026-12-01 10:00:00');
        expect($registro->newQuery()->whereKey($registro->id)->exists())->toBeFalse();
        expect($registro->newQuery()->withTrashed()->whereKey($registro->id)->sole()->is($registro))->toBeTrue();
        expect($registro->newQuery()->onlyTrashed()->whereKey($registro->id)->sole()->is($registro))->toBeTrue();
    }
    expect($entregable->comentarios()->exists())->toBeFalse();
    expect($historial->refresh()->iniciativa->is($iniciativa))->toBeTrue();
    expect($historial->trabajo->is($trabajo))->toBeTrue();
    expect($historial->entregable->is($entregable))->toBeTrue();

    foreach ([$iniciativa, $trabajo, $entregable, $comentario] as $registro) {
        $registro->restore();
        $this->assertNotSoftDeleted($registro);
        expect($registro->newQuery()->whereKey($registro->id)->sole()->is($registro))->toBeTrue();
    }
    expect($entregable->comentarios()->sole()->is($comentario))->toBeTrue();
});
