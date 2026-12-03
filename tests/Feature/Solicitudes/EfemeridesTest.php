<?php

use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\ModuloSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);
});

function usuarioEfemerides(string $rol): User
{
    $usuario = User::factory()->create();
    $usuario->roles()->attach(Role::query()->where('nombre', $rol)->firstOrFail());

    return $usuario;
}

test('filtra y pagina las efemérides por fecha y muestra el catálogo en el menú', function () {
    $proyecto = Proyecto::factory()->inactivo()->create(['nombre' => 'Educación ambiental']);
    Efemeride::factory()->recurrente()->for($proyecto, 'proyecto')->count(16)
        ->sequence(fn ($secuencia) => [
            'nombre' => sprintf('Jornada ambiental %02d', $secuencia->index + 1),
            'fecha' => sprintf('2027-05-%02d', 16 - $secuencia->index),
        ])->create();
    Efemeride::factory()->institucional()->inactivo()->create(['nombre' => 'Jornada ambiental archivada']);
    Efemeride::factory()->institucional()->create(['nombre' => 'Encuentro comunitario']);

    $respuesta = $this->actingAs(usuarioEfemerides('comunicaciones'))
        ->get(route('catalogos.efemerides.index', ['buscar' => 'ambiental', 'estado' => 'activo', 'page' => 2]));

    $respuesta->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->component('Catalogos/Efemerides/index')
        ->where('filtros', ['buscar' => 'ambiental', 'estado' => 'activo'])
        ->where('permisos', ['crear' => true, 'editar' => true, 'cambiarEstado' => true])
        ->where('efemerides.total', 16)
        ->where('efemerides.current_page', 2)
        ->has('efemerides.data', 1)
        ->where('efemerides.data.0.nombre', 'Jornada ambiental 01')
        ->where('efemerides.data.0.fecha', '2027-05-16')
        ->where('efemerides.data.0.es_recurrente', true)
        ->where('efemerides.data.0.proyecto.nombre', $proyecto->nombre)
        ->where('efemerides.prev_page_url', route('catalogos.efemerides.index', ['buscar' => 'ambiental', 'estado' => 'activo', 'page' => 1]))
        ->where('proyectos', [['id' => $proyecto->id, 'nombre' => $proyecto->nombre, 'activo' => false]])
        ->where('modulos', fn ($modulos) => collect($modulos)->contains(fn (array $modulo) => $modulo['grupo'] === 'Catálogos'
            && $modulo['url'] === route('catalogos.efemerides.index')))
        ->etc());
});

test('permite consultar efemérides institucionales con el rol de solo lectura y rechaza cambios', function () {
    $efemeride = Efemeride::factory()->institucional()->create(['nombre' => 'Jornada institucional']);
    $this->actingAs(usuarioEfemerides('solo_lectura'));

    $this->get(route('catalogos.efemerides.index'))->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('permisos', ['crear' => false, 'editar' => false, 'cambiarEstado' => false])
        ->where('proyectos', [])
        ->where('efemerides.data.0.proyecto', null)
        ->etc());

    $this->postJson(route('catalogos.efemerides.store'))->assertForbidden();
    $this->putJson(route('catalogos.efemerides.update', $efemeride))->assertForbidden();
    $this->patchJson(route('catalogos.efemerides.estado', $efemeride), ['activo' => false])->assertForbidden();

    $this->assertDatabaseCount(Efemeride::class, 1);
    $this->assertDatabaseHas($efemeride, ['nombre' => 'Jornada institucional', 'activo' => true]);
});

test('rechaza la consulta del catálogo a un rol sin permiso', function () {
    $this->actingAs(usuarioEfemerides(Role::SOLICITANTE))
        ->get(route('catalogos.efemerides.index'))
        ->assertForbidden();
});

test('registra una efeméride institucional y permite editar su fecha, recurrencia y proyecto', function () {
    $catalogo = route('catalogos.efemerides.index');
    $proyecto = Proyecto::factory()->create();
    $this->actingAs(usuarioEfemerides('comunicaciones'))->from($catalogo);

    $this->post(route('catalogos.efemerides.store'), [
        'nombre' => 'Jornada ambiental',
        'fecha' => '2027-06-05',
        'es_recurrente' => false,
        'activo' => false,
    ])->assertRedirect($catalogo)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    $efemeride = Efemeride::query()->sole();
    expect($efemeride->fecha->toDateString())->toBe('2027-06-05');
    $this->assertDatabaseHas($efemeride, [
        'nombre' => 'Jornada ambiental',
        'descripcion' => null,
        'proyecto_id' => null,
        'es_recurrente' => false,
        'activo' => true,
    ]);

    $this->put(route('catalogos.efemerides.update', $efemeride), [
        'nombre' => 'Jornada de educación ambiental',
        'descripcion' => 'Encuentro con las comunidades.',
        'fecha' => '2027-06-07',
        'es_recurrente' => true,
        'proyecto_id' => $proyecto->id,
        'activo' => false,
    ])->assertRedirect($catalogo)->assertSessionHasNoErrors();

    expect($efemeride->refresh()->fecha->toDateString())->toBe('2027-06-07');
    $this->assertDatabaseHas($efemeride, [
        'nombre' => 'Jornada de educación ambiental',
        'descripcion' => 'Encuentro con las comunidades.',
        'es_recurrente' => true,
        'proyecto_id' => $proyecto->id,
        'activo' => true,
    ]);

    $this->put(route('catalogos.efemerides.update', $efemeride), [
        'nombre' => 'Jornada de educación ambiental',
        'fecha' => '2027-06-07',
        'es_recurrente' => true,
        'descripcion' => '',
        'proyecto_id' => null,
    ])->assertRedirect($catalogo)->assertSessionHasNoErrors();

    $this->assertDatabaseHas($efemeride, ['descripcion' => null, 'proyecto_id' => null]);
});

test('desactiva y reactiva una efeméride sin romper su vínculo con una planificación', function () {
    $efemeride = Efemeride::factory()->institucional()->create();
    $planificacion = PlanificacionComunicacional::factory()->conEfemeride($efemeride)->create();
    $catalogo = route('catalogos.efemerides.index');
    $this->actingAs(usuarioEfemerides('comunicaciones'))->from($catalogo);

    $this->patch(route('catalogos.efemerides.estado', $efemeride), ['activo' => false])
        ->assertRedirect($catalogo)->assertSessionHasNoErrors();

    $this->assertDatabaseHas($efemeride, ['activo' => false]);
    $this->assertDatabaseHas($planificacion, ['efemerides_id' => $efemeride->id]);

    $this->patch(route('catalogos.efemerides.estado', $efemeride), ['activo' => true])
        ->assertRedirect($catalogo)->assertSessionHasNoErrors();

    $this->assertDatabaseHas($efemeride, ['activo' => true]);
});

test('rechaza fechas inválidas, proyectos inexistentes y estados fuera del catálogo', function () {
    $efemeride = Efemeride::factory()->institucional()->create();
    $this->actingAs(usuarioEfemerides('comunicaciones'));

    $this->postJson(route('catalogos.efemerides.store'), [
        'nombre' => 'Jornada ambiental',
        'fecha' => '2027-02-30',
        'proyecto_id' => 999,
        'es_recurrente' => 'anual',
    ])->assertUnprocessable()->assertJsonValidationErrors(['fecha', 'proyecto_id', 'es_recurrente']);

    $this->patchJson(route('catalogos.efemerides.estado', $efemeride), ['activo' => 'pendiente'])
        ->assertUnprocessable()->assertJsonValidationErrors('activo');

    $this->getJson(route('catalogos.efemerides.index', ['estado' => 'pendiente']))
        ->assertUnprocessable()->assertJsonValidationErrors('estado');

    $this->assertDatabaseCount(Efemeride::class, 1);
    $this->assertDatabaseHas($efemeride, ['activo' => true]);
});
