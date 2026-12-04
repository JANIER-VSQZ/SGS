<?php

use App\Models\Organigrama\Asignacion;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\ModuloSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('an administrator can sign in and open the organigrama administration panel', function () {
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);
    $administrador = User::factory()->create();
    $administrador->roles()->attach(Role::where('nombre', 'administrador')->firstOrFail());

    $this->get(route('organigrama.dashboard'))->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => $administrador->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($administrador);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->where('modulos', fn ($modulos) => collect($modulos)->contains(
            fn (array $modulo): bool => $modulo['nombre'] === 'Administración de organigrama'
                && $modulo['url'] === route('organigrama.dashboard')
        )));

    $this->get(route('organigrama.dashboard'))
        ->assertOk()
        ->assertViewIs('organigrama::dashboard')
        ->assertSee(route('organigrama.empleados.index'));
});

test('a reader who requests the employee list before signing in lands on the main dashboard', function () {
    $this->seed(AccessControlSeeder::class);
    $lector = User::factory()->create();
    $lector->roles()->attach(Role::where('nombre', 'solo_lectura')->firstOrFail());

    $empleados = route('organigrama.empleados.index');
    $this->get($empleados)->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => $lector->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($lector);
    $this->get(route('dashboard'))->assertOk();
    $this->get($empleados)->assertForbidden();
});

test('only allowed roles can access the administrative graph and employee photos', function (string $rol) {
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);
    Storage::fake('local')->put('empleados/foto.jpg', 'photo');
    $asignacion = Asignacion::factory()->create();
    $asignacion->empleado->update(['fotografia' => 'empleados/foto.jpg']);
    $administrador = User::factory()->create();
    $administrador->roles()->attach(Role::where('nombre', $rol)->firstOrFail());
    $lector = User::factory()->create();
    $rolLector = Role::where('nombre', 'solo_lectura')->firstOrFail();
    $lector->roles()->attach($rolLector);

    $estructura = route('organigrama.estructura', ['puesto_id' => $asignacion->puesto_id]);

    $this->actingAs($administrador)->get($estructura)
        ->assertOk()
        ->assertViewHas('publico', false)
        ->assertViewHas('nodoEnfocado.fotografia_url', route('organigrama.empleados.fotografia', $asignacion->empleado));

    $this->get(route('organigrama.dashboard'))->assertOk();

    $this->get(route('organigrama.index'))
        ->assertOk()
        ->assertViewHas('publico', true)
        ->assertDontSee('data-graph-export', false);

    $this->actingAs($lector)->get(route('organigrama.index'))
        ->assertOk()
        ->assertViewHas('publico', true)
        ->assertViewHas('datos.nodos.0.fotografia_url', fn ($fotografia) => $fotografia === null)
        ->assertDontSee(route('organigrama.dashboard'));

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('modulos', fn ($modulos) => collect($modulos)
            ->where('grupo', 'Organigrama')
            ->pluck('url')
            ->values()
            ->all() === [route('organigrama.index')]));

    $this->get(route('organigrama.dashboard'))->assertForbidden();
    $this->get($estructura)->assertForbidden();
})->with(['administrador', 'comunicaciones']);

test('guests must sign in to view the organigrama', function () {
    $this->get(route('organigrama.index'))->assertRedirect(route('login'));
});

test('login and organigrama use the same dark appearance preference', function () {
    $this->withUnencryptedCookie('appearance', 'dark')->get(route('login'))
        ->assertOk()
        ->assertSee('data-appearance="dark"', false)
        ->assertSee('class="dark"', false);

    $this->actingAs(User::factory()->create())->get(route('organigrama.index'))
        ->assertOk()
        ->assertSee('data-appearance="dark"', false)
        ->assertSee('class="dark"', false);
});

test('management permissions alone do not allow an unrelated role to edit organigrama', function () {
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);
    $usuario = User::factory()->create();
    $rol = Role::where('nombre', 'solicitante')->firstOrFail();
    $rol->permissions()->attach(Permission::whereIn('nombre', ['organigrama.ver', 'empleados.gestionar'])->pluck('id'));
    $usuario->roles()->attach($rol);

    $this->actingAs($usuario)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('modulos', fn ($modulos) => collect($modulos)
            ->where('grupo', 'Organigrama')
            ->pluck('url')
            ->values()
            ->all() === [route('organigrama.index')]));

    $this->get(route('organigrama.dashboard'))->assertForbidden();
    $this->post(route('organigrama.empleados.store'))->assertForbidden();
});

test('an inactive administrator is redirected to sign in before accessing organigrama', function () {
    $this->seed(AccessControlSeeder::class);
    $administrador = User::factory()->create(['is_active' => false]);
    $administrador->roles()->attach(Role::where('nombre', 'administrador')->firstOrFail());

    $this->actingAs($administrador)->get(route('organigrama.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('an administrator can open an assignment through the organigrama routes', function () {
    $this->seed(AccessControlSeeder::class);
    $usuario = User::factory()->create(['is_active' => true]);
    $usuario->roles()->attach(Role::where('nombre', 'administrador')->firstOrFail());
    $asignacion = Asignacion::factory()->create();

    $this->withoutVite()->actingAs($usuario)
        ->get(route('organigrama.asignaciones.show', $asignacion))
        ->assertOk()
        ->assertViewIs('organigrama::asignaciones.show')
        ->assertSee($asignacion->empleado->nombre_completo);
});

test('employee photos require permission to manage employees', function () {
    $this->seed(AccessControlSeeder::class);
    $usuario = User::factory()->create(['is_active' => true]);
    $role = Role::where('nombre', 'comunicaciones')->firstOrFail();
    $role->permissions()->detach($role->permissions()->where('nombre', 'empleados.gestionar')->firstOrFail());
    $usuario->roles()->attach($role);
    $empleado = Asignacion::factory()->create()->empleado;

    $this->actingAs($usuario)
        ->get(route('organigrama.empleados.fotografia', $empleado))
        ->assertForbidden();
});
