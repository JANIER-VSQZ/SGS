<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\ModuloSeeder;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;

test('el menú de solicitudes muestra el calendario según el permiso del perfil', function (string $perfil, bool $visible): void {
    $this->withoutVite();
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);

    $rol = Role::query()->where('nombre', $perfil)->sole();
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();
    $url = route('calendario.index');
    $modulosEsperados = $visible ? [[
        'nombre' => 'Calendario de actividades',
        'grupo' => 'Solicitudes',
        'icono' => 'CalendarDays',
        'url' => $url,
    ]] : [];

    $this->actingAs($usuario)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->where('modulos', fn (Collection $modulos): bool => $modulos
                ->where('url', $url)->values()->all() === $modulosEsperados)
            ->etc());
})->with([
    'comunicaciones' => [Role::COMUNICACIONES, true],
    'solicitante' => [Role::SOLICITANTE, false],
]);
