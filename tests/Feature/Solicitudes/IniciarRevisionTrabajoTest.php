<?php

use App\Actions\Solicitudes\Trabajos\IniciarRevisionTrabajo;
use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Seeders\Solicitudes\PrioridadSeeder;
use Database\Seeders\Solicitudes\TipoServicioSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

test('inicia la revisión de un trabajo pendiente y registra el cambio en el historial', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $usuario = User::factory()->create();
    $trabajo = TrabajoComunicacional::factory()->recycle($usuario)->pendiente()->create();

    $resultado = app(IniciarRevisionTrabajo::class)->execute($trabajo, $usuario);

    expect($resultado->is($trabajo))->toBeTrue();
    expect($resultado->estado_aprobacion)->toBe(CodigoEstadoAprobacion::EN_REVISION);
    $this->assertDatabaseHas($trabajo, [
        'estado_aprobacion' => 'en_revision',
        'estado_ejecucion' => 'sin_iniciar',
    ]);
    $this->assertDatabaseHas(HistorialIniciativa::class, [
        'iniciativa_id' => $trabajo->iniciativa_id,
        'trabajo_id' => $trabajo->id,
        'usuario_id' => $usuario->id,
        'accion' => 'revision_iniciada',
        'descripcion' => 'Se inició la revisión del trabajo.',
    ]);
    $historial = $trabajo->historial()->sole();
    expect($historial->valores_anteriores)->toBe(['estado_aprobacion' => 'pendiente']);
    expect($historial->valores_nuevos)->toBe(['estado_aprobacion' => 'en_revision']);
});

test('rechaza un segundo inicio de revisión aunque se reutilice el trabajo pendiente original', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $usuario = User::factory()->create();
    $trabajo = TrabajoComunicacional::factory()->recycle($usuario)->pendiente()->create();
    $accion = app(IniciarRevisionTrabajo::class);
    $accion->execute($trabajo, $usuario);

    expect(fn () => $accion->execute($trabajo, $usuario))
        ->toThrow(DomainException::class, 'El trabajo no se encuentra en estado pendiente.');

    $this->assertDatabaseHas($trabajo, ['estado_aprobacion' => 'en_revision']);
    $this->assertDatabaseCount(HistorialIniciativa::class, 1);
});

test('rechaza un trabajo pendiente cuya ejecución está cancelada', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $usuario = User::factory()->create();
    $trabajo = TrabajoComunicacional::factory()->recycle($usuario)->pendiente()->cancelado()->create();

    expect(fn () => app(IniciarRevisionTrabajo::class)->execute($trabajo, $usuario))
        ->toThrow(DomainException::class, 'El trabajo ya no se encuentra sin iniciar.');

    $this->assertDatabaseHas($trabajo, [
        'estado_aprobacion' => 'pendiente',
        'estado_ejecucion' => 'cancelado',
    ]);
    $this->assertDatabaseCount(HistorialIniciativa::class, 0);
});

test('rechaza iniciar la revisión de un trabajo eliminado', function () {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $usuario = User::factory()->create();
    $trabajo = TrabajoComunicacional::factory()->recycle($usuario)->pendiente()->create();
    $trabajo->delete();

    expect(fn () => app(IniciarRevisionTrabajo::class)->execute($trabajo, $usuario))
        ->toThrow(ModelNotFoundException::class);

    $this->assertDatabaseHas($trabajo, ['estado_aprobacion' => 'pendiente']);
    $this->assertDatabaseCount(HistorialIniciativa::class, 0);
});

test('conserva el estado y el historial cuando Eloquent cancela un guardado', function (string $modelo, string $mensaje) {
    $this->seed([TipoServicioSeeder::class, PrioridadSeeder::class]);
    $usuario = User::factory()->create();
    $trabajo = TrabajoComunicacional::factory()->recycle($usuario)->pendiente()->create();
    $modelo::saving(fn (): bool => false);

    expect(fn () => app(IniciarRevisionTrabajo::class)->execute($trabajo, $usuario))
        ->toThrow(RuntimeException::class, $mensaje);

    $this->assertDatabaseHas($trabajo, ['estado_aprobacion' => 'pendiente']);
    $this->assertDatabaseCount(HistorialIniciativa::class, 0);
})->with([
    'guardado del trabajo' => [TrabajoComunicacional::class, 'No se pudo guardar el estado de revisión del trabajo.'],
    'guardado del historial' => [HistorialIniciativa::class, 'No se pudo guardar el historial del trabajo.'],
]);
