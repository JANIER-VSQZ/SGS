<?php

use App\Models\Organigrama\Asignacion;
use App\Models\Organigrama\RelacionJerarquica;
use App\Models\User;
use Database\Factories\RelacionJerarquicaFactory;

test('a user can be linked to the employee of an assignment', function () {
    $asignacion = Asignacion::factory()->create();
    $empleado = $asignacion->empleado;

    $usuario = User::factory()->for($empleado)->create();

    expect($usuario->empleado->is($empleado))->toBeTrue();
});

test('the hierarchy factory creates a relationship between two positions', function () {
    $relacion = RelacionJerarquicaFactory::new()->create();

    expect($relacion)->toBeInstanceOf(RelacionJerarquica::class);
    expect($relacion->superior->is($relacion->subordinado))->toBeFalse();
});
