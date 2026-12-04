<?php

use App\Models\Modulo;
use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Patrocinador;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\ModuloSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);
});

function usuarioProyectos(string $rol): User
{
    $usuario = User::factory()->create();
    $usuario->roles()->attach(Role::query()->where('nombre', $rol)->firstOrFail());

    return $usuario;
}

test('muestra el catálogo y pagina los proyectos que coinciden con el nombre y el estado', function () {
    Proyecto::factory()->count(16)->sequence(fn ($secuencia) => [
        'nombre' => sprintf('Proyecto territorial %02d', $secuencia->index),
    ])->create();
    $inactivo = Proyecto::factory()->inactivo()->create(['nombre' => 'Proyecto territorial archivado']);
    Proyecto::factory()->create(['nombre' => 'Comunicación comunitaria']);

    $this->actingAs(usuarioProyectos('comunicaciones'));

    $this->get(route('catalogos.proyectos.index', [
        'buscar' => 'territorial',
        'estado' => 'activo',
        'page' => 2,
    ]))->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->component('Catalogos/Proyectos/index')
        ->where('filtros', ['buscar' => 'territorial', 'estado' => 'activo'])
        ->where('permisos', ['crear' => true, 'editar' => true, 'cambiarEstado' => true])
        ->where('proyectos.total', 16)
        ->where('proyectos.current_page', 2)
        ->has('proyectos.data', 1)
        ->where('proyectos.data.0.nombre', 'Proyecto territorial 15')
        ->where('modulos', fn ($modulos) => collect($modulos)->contains(fn (array $modulo) => $modulo['grupo'] === 'Catálogos'
            && $modulo['url'] === route('catalogos.proyectos.index')))
        ->etc());

    $this->get(route('catalogos.proyectos.index', [
        'buscar' => 'territorial',
        'estado' => 'inactivo',
    ]))->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->has('proyectos.data', 1)
        ->where('proyectos.data.0.id', $inactivo->id)
        ->etc());
});

test('corrige la ruta del catálogo en una base sembrada con el nombre anterior', function () {
    $modulo = Modulo::query()->where('ruta', 'catalogos.proyectos.index')->sole();
    $modulo->update(['ruta' => 'Catalogos.Proyectos.index', 'activo' => false]);

    $this->seed(ModuloSeeder::class);
    $this->seed(ModuloSeeder::class);

    $this->assertDatabaseHas($modulo, ['ruta' => 'catalogos.proyectos.index', 'activo' => false]);
    expect($modulo->refresh()->ruta)->toBe('catalogos.proyectos.index');
    expect(Modulo::query()->where('nombre', 'Proyectos')->count())->toBe(1);
});

test('permite consultar el catálogo con el rol de solo lectura y rechaza los cambios', function () {
    $proyecto = Proyecto::factory()->create(['nombre' => 'Proyecto existente']);
    $this->actingAs(usuarioProyectos('solo_lectura'));

    $this->get(route('catalogos.proyectos.index'))->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->where('permisos', ['crear' => false, 'editar' => false, 'cambiarEstado' => false])
        ->etc());

    $this->postJson(route('catalogos.proyectos.store'), ['nombre' => 'Proyecto nuevo'])->assertForbidden();
    $this->putJson(route('catalogos.proyectos.update', $proyecto), ['nombre' => 'Proyecto renombrado'])->assertForbidden();
    $this->patchJson(route('catalogos.proyectos.estado', $proyecto), ['activo' => false])->assertForbidden();

    $this->assertDatabaseCount(Proyecto::class, 1);
    $this->assertDatabaseHas($proyecto, ['nombre' => 'Proyecto existente', 'activo' => true]);
});

test('rechaza la consulta del catálogo si el rol no tiene el permiso de proyectos', function () {
    $this->actingAs(usuarioProyectos(Role::SOLICITANTE))
        ->get(route('catalogos.proyectos.index'))
        ->assertForbidden();
});

test('registra, edita y cambia el estado de un proyecto conservando sus referencias', function () {
    $catalogo = route('catalogos.proyectos.index');
    $this->actingAs(usuarioProyectos('comunicaciones'))->from($catalogo);

    $this->post(route('catalogos.proyectos.store'), ['nombre' => 'Proyecto nuevo', 'activo' => false])
        ->assertRedirect($catalogo)
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Proyecto registrado correctamente.');

    $proyecto = Proyecto::query()->where('nombre', 'Proyecto nuevo')->sole();
    $this->assertDatabaseHas($proyecto, [
        'activo' => true, 'descripcion' => null, 'patrocinador_id' => null, 'fecha_finalizacion' => null,
    ]);
    $efemeride = Efemeride::factory()->for($proyecto, 'proyecto')->create();

    $this->put(route('catalogos.proyectos.update', $proyecto), ['nombre' => 'Proyecto renombrado', 'activo' => false])
        ->assertRedirect($catalogo)
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Proyecto actualizado correctamente.');
    $this->assertDatabaseHas($proyecto, ['nombre' => 'Proyecto renombrado', 'activo' => true]);

    $this->patch(route('catalogos.proyectos.estado', $proyecto), ['activo' => false])
        ->assertRedirect($catalogo)
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Estado actualizado correctamente.');
    $this->assertDatabaseHas($proyecto, ['activo' => false]);
    $this->assertDatabaseHas($efemeride, ['proyecto_id' => $proyecto->id]);

    $this->patch(route('catalogos.proyectos.estado', $proyecto), ['activo' => true])
        ->assertRedirect($catalogo)
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas($proyecto, ['activo' => true]);
});

test('valida los filtros y las mutaciones y permite conservar el nombre del proyecto editado', function () {
    $proyecto = Proyecto::factory()->create(['nombre' => 'Proyecto existente']);
    $otro = Proyecto::factory()->create(['nombre' => 'Otro proyecto']);
    $this->actingAs(usuarioProyectos('comunicaciones'))->from(route('catalogos.proyectos.index'));

    $this->getJson(route('catalogos.proyectos.index', ['estado' => 'pendiente']))
        ->assertUnprocessable()->assertJsonValidationErrors('estado');
    $this->postJson(route('catalogos.proyectos.store'), ['nombre' => $proyecto->nombre])
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->putJson(route('catalogos.proyectos.update', $proyecto), ['nombre' => $otro->nombre])
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->patchJson(route('catalogos.proyectos.estado', $proyecto), ['activo' => 'pendiente'])
        ->assertUnprocessable()->assertJsonValidationErrors('activo');

    $this->put(route('catalogos.proyectos.update', $proyecto), ['nombre' => $proyecto->nombre])
        ->assertRedirect(route('catalogos.proyectos.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount(Proyecto::class, 2);
    $this->assertDatabaseHas($proyecto, ['nombre' => 'Proyecto existente', 'activo' => true]);
});

test('registra y muestra los campos opcionales del proyecto con la finalización expresada por mes', function () {
    $patrocinador = Patrocinador::factory()->create();
    $descripcion = "Descripción del proyecto\nSegunda línea";
    $catalogo = route('catalogos.proyectos.index');
    $this->actingAs(usuarioProyectos('comunicaciones'))->from($catalogo);

    $this->post(route('catalogos.proyectos.store'), [
        'nombre' => 'Proyecto con patrocinio',
        'descripcion' => $descripcion,
        'patrocinador_id' => (string) $patrocinador->id,
        'fecha_finalizacion' => '2027-03',
    ])->assertRedirect($catalogo)->assertSessionHasNoErrors();

    $proyecto = $patrocinador->proyectos()->sole();
    expect($proyecto->patrocinador->is($patrocinador))->toBeTrue();
    $this->assertDatabaseHas($proyecto, ['fecha_finalizacion' => '2027-03-01']);

    $this->get($catalogo)->assertInertia(fn (Assert $pagina) => $pagina
        ->where('proyectos.data.0.descripcion', $descripcion)
        ->where('proyectos.data.0.patrocinador_id', $patrocinador->id)
        ->where('proyectos.data.0.patrocinador.nombre', $patrocinador->nombre)
        ->where('proyectos.data.0.fecha_finalizacion', '2027-03')
        ->etc());
});

test('permite actualizar o quitar los campos opcionales y los conserva si se omiten', function () {
    $patrocinador = Patrocinador::factory()->create();
    $proyecto = Proyecto::factory()->create(['nombre' => 'Proyecto con campos opcionales']);
    $this->actingAs(usuarioProyectos('comunicaciones'))->from(route('catalogos.proyectos.index'));
    $ruta = route('catalogos.proyectos.update', $proyecto);

    $this->put($ruta, [
        'nombre' => $proyecto->nombre,
        'descripcion' => 'Descripción actualizada',
        'patrocinador_id' => $patrocinador->id,
        'fecha_finalizacion' => '2028-02',
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseHas($proyecto, [
        'descripcion' => 'Descripción actualizada',
        'patrocinador_id' => $patrocinador->id,
        'fecha_finalizacion' => '2028-02-01',
    ]);

    $this->put($ruta, ['nombre' => 'Nuevo nombre'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas($proyecto, [
        'nombre' => 'Nuevo nombre',
        'descripcion' => 'Descripción actualizada',
        'patrocinador_id' => $patrocinador->id,
        'fecha_finalizacion' => '2028-02-01',
    ]);

    $this->put($ruta, [
        'nombre' => 'Nuevo nombre',
        'descripcion' => '',
        'patrocinador_id' => null,
        'fecha_finalizacion' => '',
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseHas($proyecto, ['descripcion' => null, 'patrocinador_id' => null, 'fecha_finalizacion' => null]);
});

test('rechaza meses y años de finalización inválidos', function (string $fecha, string $mensaje) {
    $proyecto = Proyecto::factory()->create(['fecha_finalizacion' => '2027-06-01']);
    $this->actingAs(usuarioProyectos('comunicaciones'));
    $datos = ['nombre' => 'Proyecto en validación', 'fecha_finalizacion' => $fecha];

    $this->postJson(route('catalogos.proyectos.store'), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors(['fecha_finalizacion' => $mensaje]);
    $this->putJson(route('catalogos.proyectos.update', $proyecto), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors(['fecha_finalizacion' => $mensaje]);

    $this->assertDatabaseCount(Proyecto::class, 1);
    $this->assertDatabaseHas($proyecto, ['fecha_finalizacion' => '2027-06-01']);
})->with([
    'mes fuera de rango' => ['2027-13', 'Indica un mes y año de finalización válidos en el formato AAAA-MM.'],
    'fecha con día' => ['2027-02-28', 'Indica un mes y año de finalización válidos en el formato AAAA-MM.'],
    'año fuera del rango de MySQL' => ['0999-12', 'El año de finalización debe estar entre 1000 y 9999.'],
]);

test('rechaza una descripción inválida o un patrocinador que no existe', function () {
    $proyecto = Proyecto::factory()->create();
    $datos = [
        'nombre' => 'Proyecto con datos inválidos',
        'descripcion' => ['texto'],
        'patrocinador_id' => 999,
    ];
    $this->actingAs(usuarioProyectos('comunicaciones'));

    $this->postJson(route('catalogos.proyectos.store'), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors(['descripcion', 'patrocinador_id']);
    $this->putJson(route('catalogos.proyectos.update', $proyecto), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors(['descripcion', 'patrocinador_id']);

    $this->assertDatabaseCount(Proyecto::class, 1);
    $this->assertDatabaseHas($proyecto, ['descripcion' => null, 'patrocinador_id' => null]);
});
