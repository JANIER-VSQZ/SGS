<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use App\Models\Role;
use Database\Seeders\AccessControlSeeder;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function (): void {
    $user = User::factory()->create();

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('auth.user.id', $user->id)
            ->has('fechaActual')
            ->where('zonaHoraria', config('app.timezone'))
            ->where('accesosRapidos', [])
            ->where('requiereAtencion', null)
            ->where('misSolicitudes', null)
            ->where('misTrabajos', null)
            ->etc());
});

test('un solicitante recibe sus accesos y el estado vacío de sus solicitudes', function (): void {
    $this->seed(AccessControlSeeder::class);

    $rol = Role::query()->where('nombre', Role::SOLICITANTE)->sole();
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();

    $this->withoutVite();
    $this->actingAs($usuario)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('auth.user.id', $usuario->id)
            ->missing('auth.user.roles')
            ->where('accesosRapidos', ['nueva_solicitud', 'mis_solicitudes'])
            ->where('requiereAtencion.elementos', [])
            ->where('misSolicitudes', [])
            ->where('misTrabajos', null)
            ->etc());
});