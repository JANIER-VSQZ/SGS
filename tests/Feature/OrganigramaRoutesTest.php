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
    ])->assertRedirect(route('organigrama.dashboard'));

    $this->assertAuthenticatedAs($administrador);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->where('modulos.1.nombre', 'Administración de organigrama')
        ->where('modulos.1.url', route('organigrama.dashboard')));

    $this->get(route('organigrama.dashboard'))
        ->assertOk()
        ->assertViewIs('organigrama::dashboard')
        ->assertSee(route('organigrama.empleados.index'));
});

test('organigrama uses the project permissions for the administrative graph and employee photos', function () {
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);
    Storage::fake('local')->put('empleados/foto.jpg', 'photo');
    $asignacion = Asignacion::factory()->create();
    $asignacion->empleado->update(['fotografia' => 'empleados/foto.jpg']);
    $administrador = User::factory()->create();
    $administrador->roles()->attach(Role::where('nombre', 'administrador')->firstOrFail());
    $lector = User::factory()->create();
    $rolLector = Role::where('nombre', 'solo_lectura')->firstOrFail();
    $rolLector->permissions()->attach(Permission::where('nombre', 'organigrama.ver')->firstOrFail());
    $lector->roles()->attach($rolLector);

    $url = route('organigrama.index', ['puesto_id' => $asignacion->puesto_id]);

    $this->actingAs($administrador)->get($url)
        ->assertOk()
        ->assertViewHas('publico', false)
        ->assertViewHas('nodoEnfocado.fotografia_url', route('organigrama.empleados.fotografia', $asignacion->empleado));

    $this->actingAs($lector)->get($url)
        ->assertOk()
        ->assertViewHas('publico', true)
        ->assertViewHas('datos.nodos.0.fotografia_url', fn ($fotografia) => $fotografia === null)
        ->assertDontSee(route('organigrama.dashboard'));

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->has('modulos', 2)
        ->where('modulos.1.url', route('organigrama.index')));

    $this->get(route('organigrama.dashboard'))->assertForbidden();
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
