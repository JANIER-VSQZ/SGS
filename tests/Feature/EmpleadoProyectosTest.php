<?php

use App\Models\Organigrama\DepartamentoGeografico;
use App\Models\Organigrama\Empleado;
use App\Models\Organigrama\Municipio;
use App\Models\Organigrama\Parentesco;
use App\Models\Organigrama\Sede;
use App\Models\Organigrama\TipoVinculacion;
use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(AccessControlSeeder::class);

    $rol = Role::query()->where('nombre', 'comunicaciones')->sole();
    $this->actingAs(User::factory()->hasAttached($rol, [], 'roles')->create());
});

/**
 * @return array{
 *     nombres: string, apellidos: string, fecha_nacimiento: string, estado: string,
 *     tipo_vinculacion_id: int, departamento_geografico_id: int, municipio_residencia_id: int, sede_id: int,
 *     correos: list<array{correo: string, tipo: string}>, telefonos: list<array{numero: string}>,
 *     contactos_emergencia: list<array{nombres: string, apellidos: string, parentesco_id: int, municipio_residencia_id: int}>
 * }
 */
function datosDeRegistroParaEmpleadoConProyectos(): array
{
    $departamento = DepartamentoGeografico::query()->create(['nombre' => 'Cortés']);
    $municipio = Municipio::query()->create(['nombre' => 'San Pedro Sula', 'departamento_id' => $departamento->id]);
    $sede = Sede::query()->create(['nombre' => 'Oficina central', 'municipio_id' => $municipio->id]);
    $vinculacion = TipoVinculacion::query()->create(['nombre' => 'Permanente']);
    $parentesco = Parentesco::query()->create(['nombre' => 'Hermana']);

    return [
        'nombres' => 'Ana',
        'apellidos' => 'Reyes',
        'fecha_nacimiento' => '1992-05-12',
        'estado' => 'activo',
        'tipo_vinculacion_id' => $vinculacion->id,
        'departamento_geografico_id' => $departamento->id,
        'municipio_residencia_id' => $municipio->id,
        'sede_id' => $sede->id,
        'correos' => [['correo' => 'ana@example.com', 'tipo' => 'personal']],
        'telefonos' => [['numero' => '+504 9999-0000']],
        'contactos_emergencia' => [[
            'nombres' => 'Elena',
            'apellidos' => 'Reyes',
            'parentesco_id' => $parentesco->id,
            'municipio_residencia_id' => $municipio->id,
        ]],
    ];
}

test('la ficha muestra los proyectos del empleado, incluidos los inactivos ya vinculados', function () {
    $activo = Proyecto::factory()->create(['nombre' => 'Acceso a agua potable']);
    $historico = Proyecto::factory()->inactivo()->create(['nombre' => 'Viveros comunitarios']);
    $ajeno = Proyecto::factory()->create(['nombre' => 'Mejora de carreteras']);
    $empleado = Empleado::factory()->hasAttached([$historico, $activo], [], 'proyectos')->create();
    $otro = Empleado::factory()->hasAttached($ajeno, [], 'proyectos')->create();
    $sinProyectos = Empleado::factory()->create();

    $this->get(route('organigrama.empleados.show', $empleado))
        ->assertOk()
        ->assertViewIs('organigrama::empleados.show')
        ->assertSeeTextInOrder([$activo->nombre, $historico->nombre])
        ->assertDontSeeText($ajeno->nombre);

    $this->get(route('organigrama.empleados.show', $sinProyectos))
        ->assertOk()
        ->assertSeeText('No hay proyectos asignados.');

    expect($activo->empleados()->sole()->is($empleado))->toBeTrue();
    expect($ajeno->empleados()->sole()->is($otro))->toBeTrue();
});

test('permite asignar varios proyectos desde el registro de un empleado', function () {
    $proyectos = Proyecto::factory()->count(2)->create();
    $inactivo = Proyecto::factory()->inactivo()->create(['nombre' => 'Proyecto archivado']);

    $this->get(route('organigrama.empleados.create'))
        ->assertOk()
        ->assertSee('name="proyecto_ids[]"', false)
        ->assertSee('aria-multiselectable="true"', false)
        ->assertSeeText($proyectos->first()->nombre)
        ->assertDontSeeText($inactivo->nombre);

    $this->post(route('organigrama.empleados.store'), [
        ...datosDeRegistroParaEmpleadoConProyectos(),
        'proyectos_presentes' => '1',
        'proyecto_ids' => $proyectos->modelKeys(),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $empleado = Empleado::query()->sole();
    expect($empleado->proyectos()->get()->modelKeys())->toEqualCanonicalizing($proyectos->modelKeys());
});

test('permite registrar un empleado con el selector de proyectos vacío', function () {
    $datos = datosDeRegistroParaEmpleadoConProyectos();

    $this->post(route('organigrama.empleados.store'), [
        ...$datos,
        'proyectos_presentes' => '1',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $empleado = Empleado::query()->sole();
    expect($empleado->only(['tipo_vinculacion_id', 'municipio_residencia_id', 'sede_id']))->toBe([
        'tipo_vinculacion_id' => $datos['tipo_vinculacion_id'],
        'municipio_residencia_id' => $datos['municipio_residencia_id'],
        'sede_id' => $datos['sede_id'],
    ]);
    expect($empleado->correos()->sole()->correo)->toBe('ana@example.com');
    expect($empleado->telefonos()->sole()->numero)->toBe('+504 9999-0000');
    expect($empleado->contactosEmergencia()->sole()->nombres)->toBe('Elena');
    $this->assertDatabaseEmpty('empleado_proyecto');
});

test('editar un empleado conserva los vínculos omitidos y permite actualizar o vaciar la selección', function () {
    $historico = Proyecto::factory()->inactivo()->create(['nombre' => 'Educación ambiental']);
    $retirado = Proyecto::factory()->create();
    $nuevo = Proyecto::factory()->create();
    $noDisponible = Proyecto::factory()->inactivo()->create(['nombre' => 'Proyecto histórico ajeno']);
    $empleado = Empleado::factory()->hasAttached([$historico, $retirado], [], 'proyectos')->create();
    $url = route('organigrama.empleados.update', $empleado);
    $datos = ['nombres' => 'Ana', 'apellidos' => 'Reyes', 'fecha_nacimiento' => '1992-05-12'];

    $this->get(route('organigrama.empleados.edit', $empleado))
        ->assertOk()
        ->assertSee('aria-multiselectable="true"', false)
        ->assertSeeText($historico->nombre)
        ->assertDontSeeText($noDisponible->nombre);

    $this->put($url, $datos)->assertRedirect()->assertSessionHasNoErrors();
    expect($empleado->proyectos()->get()->modelKeys())->toEqualCanonicalizing([$historico->id, $retirado->id]);

    $this->put($url, [...$datos, 'proyecto_ids' => [$historico->id, $nuevo->id]])
        ->assertRedirect()->assertSessionHasNoErrors();
    expect($empleado->proyectos()->get()->modelKeys())->toEqualCanonicalizing([$historico->id, $nuevo->id]);

    $this->put($url, [...$datos, 'proyectos_presentes' => '1'])
        ->assertRedirect()->assertSessionHasNoErrors();
    expect($empleado->proyectos()->exists())->toBeFalse();
});

test('rechaza proyectos inexistentes, inactivos ajenos y duplicados sin modificar las asignaciones', function () {
    $activo = Proyecto::factory()->create();
    $inactivo = Proyecto::factory()->inactivo()->create();
    Empleado::factory()->hasAttached($inactivo, [], 'proyectos')->create();
    $empleado = Empleado::factory()->hasAttached($activo, [], 'proyectos')->create();
    $url = route('organigrama.empleados.update', $empleado);
    $datos = ['nombres' => 'Ana', 'apellidos' => 'Reyes', 'fecha_nacimiento' => '1992-05-12'];

    $this->putJson($url, [...$datos, 'proyecto_ids' => [$activo->id, $inactivo->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('proyecto_ids');
    $this->putJson($url, [...$datos, 'proyecto_ids' => [10000]])
        ->assertUnprocessable()->assertJsonValidationErrors('proyecto_ids');
    $this->putJson($url, [...$datos, 'proyecto_ids' => [$activo->id, (string) $activo->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('proyecto_ids.1');

    expect($empleado->proyectos()->sole()->is($activo))->toBeTrue();
});

test('conserva la integridad de la tabla relacional y evita vínculos duplicados', function () {
    $proyecto = Proyecto::factory()->create();
    $empleado = Empleado::factory()->hasAttached($proyecto, [], 'proyectos')->create();

    expect(fn () => DB::table('empleado_proyecto')->insert(['empleado_id' => $empleado->id, 'proyecto_id' => $proyecto->id]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('empleado_proyecto')->insert(['empleado_id' => $empleado->id, 'proyecto_id' => 10000]))
        ->toThrow(QueryException::class);

    $this->assertDatabaseCount('empleado_proyecto', 1);
});

test('solo se pueden ver y modificar las vinculaciones desde el mantenimiento autorizado', function () {
    $proyecto = Proyecto::factory()->create();
    $empleado = Empleado::factory()->create();
    $rol = Role::query()->where('nombre', 'solo_lectura')->sole();
    $this->actingAs(User::factory()->hasAttached($rol, [], 'roles')->create());

    $this->get(route('organigrama.empleados.show', $empleado))->assertForbidden();
    $this->putJson(route('organigrama.empleados.update', $empleado), ['proyecto_ids' => [$proyecto->id]])
        ->assertForbidden();

    $this->assertDatabaseEmpty('empleado_proyecto');
});
