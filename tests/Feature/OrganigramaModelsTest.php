<?php

use App\Models\Organigrama\Asignacion;
use App\Models\Organigrama\RelacionJerarquica;
use App\Models\User;
use App\Services\Organigrama\VigenciaService;
use Carbon\CarbonImmutable;
use Database\Factories\RelacionJerarquicaFactory;

test('a user can be linked to the employee of an assignment', function () {
    $asignacion = Asignacion::factory()->create();
    $empleado = $asignacion->empleado;

    $usuario = User::factory()->for($empleado)->create();

    expect($usuario->empleado->is($empleado))->toBeTrue();
    expect($empleado->user->is($usuario))->toBeTrue();
});

test('un cierre inmediato excluye su día final de la vigencia', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 12:00:00'));
    $normal = Asignacion::factory()->create([
        'fecha_inicio' => '2026-11-30',
        'fecha_fin' => '2026-12-01',
    ]);
    $cerrada = Asignacion::factory()->create(['fecha_inicio' => '2026-11-30']);
    $cerradaElMismoDia = Asignacion::factory()->create(['fecha_inicio' => '2026-12-01']);

    app(VigenciaService::class)->finalizar($cerrada, '2026-12-01');
    app(VigenciaService::class)->finalizar($cerradaElMismoDia, '2026-12-01');

    expect(Asignacion::query()->vigentesEn('2026-11-30')->orderBy('id')->pluck('id')->all())
        ->toBe([$normal->id, $cerrada->id]);
    expect(Asignacion::query()->vigentesEn('2026-12-01')->pluck('id')->all())
        ->toBe([$normal->id]);
    expect(Asignacion::query()->finalizadasEn('2026-12-01')->orderBy('id')->pluck('id')->all())
        ->toBe([$cerrada->id, $cerradaElMismoDia->id]);
    expect(Asignacion::query()->coincidentesCon('2026-11-30', '2026-12-01')->orderBy('id')->pluck('id')->all())
        ->toBe([$normal->id, $cerrada->id]);
});

test('the hierarchy factory creates a relationship between two positions', function () {
    $relacion = RelacionJerarquicaFactory::new()->create();

    expect($relacion)->toBeInstanceOf(RelacionJerarquica::class);
    expect($relacion->superior->is($relacion->subordinado))->toBeFalse();
});
