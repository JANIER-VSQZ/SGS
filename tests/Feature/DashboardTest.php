<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('muestra el dashboard a una cuenta que solo tiene permiso de inicio', function (): void {
    $permiso = Permission::query()->create(['nombre' => 'dashboard.ver']);
    $rol = Role::query()->create(['nombre' => 'acceso_inicio']);
    $rol->permissions()->attach($permiso);
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();

    $respuesta = $this->withoutVite()
        ->actingAs($usuario)
        ->get(route('dashboard'));

    $respuesta->assertOk()
        ->assertHeaderContains('Cache-Control', 'private')
        ->assertHeaderContains('Cache-Control', 'no-store')
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('auth.user.id', $usuario->id)
            ->missing('auth.user.password')
            ->missing('auth.user.two_factor_secret')
            ->has('fechaActual')
            ->where('zonaHoraria', config('app.timezone'))
            ->where('accesosRapidos', [])
            ->where('requiereAtencion', null)
            ->where('proximasActividades', null)
            ->where('misSolicitudes', null)
            ->where('misTrabajos', null)
            ->where('estadoTrabajos', null)
            ->where('actividadReciente', null)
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
            ->where('proximasActividades.eventos', [])
            ->where('estadoTrabajos', null)
            ->where('actividadReciente', [])
            ->etc());
});

test('devuelve 403 cuando el usuario pierde el permiso para ver el dashboard', function (): void {
    $this->seed(AccessControlSeeder::class);
    $rol = Role::query()->where('nombre', Role::SOLICITANTE)->sole();
    $permiso = Permission::query()->where('nombre', 'dashboard.ver')->sole();
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();
    $this->withoutVite()->actingAs($usuario);
    $this->get(route('dashboard'))->assertOk();

    $rol->permissions()->detach($permiso);

    $this->get(route('dashboard'))->assertForbidden();
    $this->assertAuthenticatedAs($usuario);
});
