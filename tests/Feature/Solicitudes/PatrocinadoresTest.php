<?php

use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Patrocinador;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(AccessControlSeeder::class);
});

function usuarioPatrocinadores(string $rol): User
{
    $usuario = User::factory()->create();
    $usuario->roles()->attach(Role::query()->where('nombre', $rol)->firstOrFail());

    return $usuario;
}

test('registra, edita y cambia el estado de un patrocinador sin desvincular sus proyectos', function () {
    $catalogo = route('catalogos.proyectos.index');
    $this->actingAs(usuarioPatrocinadores('comunicaciones'))->from($catalogo);

    $this->post(route('catalogos.patrocinadores.store'), ['nombre' => 'Fundación local', 'activo' => false])
        ->assertRedirect($catalogo)
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Patrocinador registrado correctamente.');

    $patrocinador = Patrocinador::query()->sole();
    $this->assertDatabaseHas($patrocinador, ['nombre' => 'Fundación local', 'activo' => true]);
    $proyecto = Proyecto::factory()->for($patrocinador)->create();

    $this->put(route('catalogos.patrocinadores.update', $patrocinador), ['nombre' => 'Fundación comunitaria', 'activo' => false])
        ->assertRedirect($catalogo)
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Patrocinador actualizado correctamente.');
    $this->assertDatabaseHas($patrocinador, ['nombre' => 'Fundación comunitaria', 'activo' => true]);

    $this->patch(route('catalogos.patrocinadores.estado', $patrocinador), ['activo' => false])
        ->assertRedirect($catalogo)
        ->assertInertiaFlash('toast.message', 'Patrocinador desactivado.');
    $this->assertDatabaseHas($proyecto, ['patrocinador_id' => $patrocinador->id]);

    $this->get($catalogo)->assertInertia(fn (Assert $pagina) => $pagina
        ->where('patrocinadores.0.nombre', 'Fundación comunitaria')
        ->where('patrocinadores.0.activo', false)
        ->where('proyectos.data.0.patrocinador.activo', false)
        ->etc());

    $this->patch(route('catalogos.patrocinadores.estado', $patrocinador), ['activo' => true])
        ->assertRedirect($catalogo)
        ->assertInertiaFlash('toast.message', 'Patrocinador activado.');
    $this->assertDatabaseHas($patrocinador, ['activo' => true]);
});

test('permite consultar patrocinadores con el rol de solo lectura y bloquea su mantenimiento', function () {
    $activo = Patrocinador::factory()->create(['nombre' => 'Fundación A']);
    $inactivo = Patrocinador::factory()->inactivo()->create(['nombre' => 'Fundación B']);
    $this->actingAs(usuarioPatrocinadores('solo_lectura'));

    $this->get(route('catalogos.proyectos.index'))->assertInertia(fn (Assert $pagina) => $pagina
        ->where('permisosPatrocinadores', ['ver' => true, 'crear' => false, 'editar' => false, 'cambiarEstado' => false])
        ->where('patrocinadores', [
            ['id' => $activo->id, 'nombre' => 'Fundación A', 'activo' => true],
            ['id' => $inactivo->id, 'nombre' => 'Fundación B', 'activo' => false],
        ])
        ->etc());

    $this->postJson(route('catalogos.patrocinadores.store'), ['nombre' => 'Otro patrocinador'])->assertForbidden();
    $this->putJson(route('catalogos.patrocinadores.update', $activo), ['nombre' => 'Otro nombre'])->assertForbidden();
    $this->patchJson(route('catalogos.patrocinadores.estado', $activo), ['activo' => false])->assertForbidden();
    $this->assertDatabaseCount(Patrocinador::class, 2);
    $this->assertDatabaseHas($activo, ['nombre' => 'Fundación A', 'activo' => true]);
});

test('valida el nombre y el estado al mantener un patrocinador', function () {
    $patrocinador = Patrocinador::factory()->create(['nombre' => 'Fundación original']);
    $otro = Patrocinador::factory()->create(['nombre' => 'Otra fundación']);
    $this->actingAs(usuarioPatrocinadores(Role::ADMINISTRADOR))->from(route('catalogos.proyectos.index'));

    $this->postJson(route('catalogos.patrocinadores.store'), ['nombre' => $patrocinador->nombre])
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->putJson(route('catalogos.patrocinadores.update', $patrocinador), ['nombre' => $otro->nombre])
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->patchJson(route('catalogos.patrocinadores.estado', $patrocinador), ['activo' => 'pendiente'])
        ->assertUnprocessable()->assertJsonValidationErrors('activo');

    $this->put(route('catalogos.patrocinadores.update', $patrocinador), ['nombre' => $patrocinador->nombre])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas($patrocinador, ['nombre' => 'Fundación original', 'activo' => true]);
});
