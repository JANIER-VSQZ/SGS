<?php

use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Proyecto;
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

test('filtra las efemérides por el proyecto de la consulta y conserva la fecha del evento', function (): void {
    $this->seed(AccessControlSeeder::class);
    $rol = Role::query()->where('nombre', Role::COMUNICACIONES)->sole();
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();
    $proyecto = Proyecto::factory()->create();
    $efemeride = Efemeride::factory()->noRecurrente()->for($proyecto, 'proyecto')
        ->create(['fecha' => '2026-12-11']);
    Efemeride::factory()->noRecurrente()->institucional()->create(['fecha' => '2026-12-11']);

    $this->actingAs($usuario)
        ->getJson(route('calendario.eventos', [
            'inicio' => '2026-12-07',
            'fin' => '2026-12-14',
            'tipo' => 'efemeride',
            'proyecto_id' => $proyecto->id,
        ]))
        ->assertOk()
        ->assertJsonCount(1, 'eventos')
        ->assertJsonPath('eventos.0.origen_id', $efemeride->id)
        ->assertJsonPath('eventos.0.inicio', '2026-12-11')
        ->assertJsonPath('eventos.0.dia_completo', true);
});
