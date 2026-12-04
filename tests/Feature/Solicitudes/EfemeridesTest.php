<?php

use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\ModuloSeeder;
use Illuminate\Support\Facades\DB;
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
            'dia' => 16 - $secuencia->index,
            'mes' => 5,
        ])->create();
    Efemeride::factory()->institucional()->inactivo()->create(['nombre' => 'Jornada ambiental archivada']);
    Efemeride::factory()->institucional()->create(['nombre' => 'Encuentro comunitario']);

    $filtros = ['buscar' => 'ambiental', 'estado' => 'activo', 'recurrencia' => 'anual'];
    Efemeride::factory()->noRecurrente()->institucional()->create(['nombre' => 'Jornada ambiental única']);
    $respuesta = $this->actingAs(usuarioEfemerides(Role::ADMINISTRADOR))
        ->get(route('catalogos.efemerides.index', [...$filtros, 'page' => 2]));

    $respuesta->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
        ->component('Catalogos/Efemerides/index')
        ->where('filtros', $filtros)
        ->where('permisos', ['crear' => true, 'editar' => true, 'cambiarEstado' => true])
        ->missing('estadisticas')
        ->where('efemerides.total', 16)
        ->where('efemerides.current_page', 2)
        ->has('efemerides.data', 1)
        ->where('efemerides.data.0.nombre', 'Jornada ambiental 01')
        ->where('efemerides.data.0.fecha', null)
        ->where('efemerides.data.0.dia', 16)
        ->where('efemerides.data.0.mes', 5)
        ->where('efemerides.data.0.es_recurrente', true)
        ->where('efemerides.data.0.proyecto.nombre', $proyecto->nombre)
        ->where('efemerides.prev_page_url', route('catalogos.efemerides.index', [...$filtros, 'page' => 1]))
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
        'dia' => 29,
        'mes' => 2,
        'dias_anticipacion' => 14,
        'es_recurrente' => true,
        'proyecto_id' => $proyecto->id,
        'activo' => false,
    ])->assertRedirect($catalogo)->assertSessionHasNoErrors();

    $this->assertDatabaseHas($efemeride, [
        'nombre' => 'Jornada de educación ambiental',
        'descripcion' => 'Encuentro con las comunidades.',
        'es_recurrente' => true,
        'fecha' => null,
        'dia' => 29,
        'mes' => 2,
        'dias_anticipacion' => 14,
        'proyecto_id' => $proyecto->id,
        'activo' => true,
    ]);

    $this->put(route('catalogos.efemerides.update', $efemeride), [
        'nombre' => 'Jornada de educación ambiental',
        'fecha' => '2028-02-29',
        'es_recurrente' => false,
        'descripcion' => '',
        'proyecto_id' => null,
    ])->assertRedirect($catalogo)->assertSessionHasNoErrors();

    expect($efemeride->refresh()->fecha?->toDateString())->toBe('2028-02-29');
    $this->assertDatabaseHas($efemeride, [
        'descripcion' => null,
        'proyecto_id' => null,
        'es_recurrente' => false,
        'dia' => null,
        'mes' => null,
        'dias_anticipacion' => 0,
    ]);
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

test('registra el 29 de febrero recurrente sin año ni fecha específica', function () {
    $this->actingAs(usuarioEfemerides('comunicaciones'));

    $this->post(route('catalogos.efemerides.store'), [
        'nombre' => 'Jornada bisiesta',
        'es_recurrente' => true,
        'dia' => 29,
        'mes' => 2,
        'dias_anticipacion' => 65535,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas(Efemeride::class, [
        'nombre' => 'Jornada bisiesta', 'es_recurrente' => true, 'dia' => 29, 'mes' => 2,
        'fecha' => null, 'dias_anticipacion' => 65535, 'activo' => true,
    ]);
});

test('valida campos y combinaciones de recurrencia', function (array $datos, array $errores) {
    $this->actingAs(usuarioEfemerides('comunicaciones'))
        ->postJson(route('catalogos.efemerides.store'), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors($errores);

    $this->assertDatabaseEmpty(Efemeride::class);
})->with([
    'recurrente incompleta' => [['es_recurrente' => true], ['nombre', 'dia', 'mes']],
    'febrero inválido' => [['nombre' => 'Febrero', 'es_recurrente' => true, 'dia' => 31, 'mes' => 2], ['dia']],
    'abril inválido' => [['nombre' => 'Abril', 'es_recurrente' => true, 'dia' => 31, 'mes' => 4], ['dia']],
    'mes inválido' => [['nombre' => 'Mes', 'es_recurrente' => true, 'dia' => 1, 'mes' => 13], ['mes']],
    'fecha incompatible' => [['nombre' => 'Mixta', 'es_recurrente' => true, 'dia' => 1, 'mes' => 5, 'fecha' => '2027-05-01'], ['fecha']],
    'día y mes incompatibles' => [['nombre' => 'Mixta', 'es_recurrente' => false, 'dia' => 1, 'mes' => 5], ['dia', 'mes', 'fecha']],
    'año no bisiesto' => [['nombre' => 'Febrero', 'es_recurrente' => false, 'fecha' => '2027-02-29'], ['fecha']],
    'anticipación negativa' => [['nombre' => 'Jornada', 'es_recurrente' => false, 'fecha' => '2027-01-01', 'dias_anticipacion' => -1], ['dias_anticipacion']],
    'anticipación fuera de rango' => [['nombre' => 'Jornada', 'es_recurrente' => false, 'fecha' => '2027-01-01', 'dias_anticipacion' => 65536], ['dias_anticipacion']],
    'anticipación fraccionaria' => [['nombre' => 'Jornada', 'es_recurrente' => false, 'fecha' => '2027-01-01', 'dias_anticipacion' => 2.5], ['dias_anticipacion']],
]);

test('conserva un proyecto inactivo ya vinculado e impide añadirlo en nuevas asociaciones', function () {
    $proyecto = Proyecto::factory()->inactivo()->create();
    $efemeride = Efemeride::factory()->for($proyecto, 'proyecto')->create();
    $otra = Efemeride::factory()->institucional()->create();
    $datos = ['nombre' => 'Jornada', 'es_recurrente' => false, 'fecha' => '2027-01-01', 'proyecto_id' => $proyecto->id];
    $this->actingAs(usuarioEfemerides('comunicaciones'));

    $this->postJson(route('catalogos.efemerides.store'), $datos)->assertUnprocessable()->assertJsonValidationErrors('proyecto_id');
    $this->putJson(route('catalogos.efemerides.update', $otra), $datos)->assertUnprocessable()->assertJsonValidationErrors('proyecto_id');
    $this->put(route('catalogos.efemerides.update', $efemeride), $datos)->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas($efemeride, ['proyecto_id' => $proyecto->id]);
});

test('rechaza las peticiones directas de invitados, solicitantes y cuentas inactivas', function () {
    $efemeride = Efemeride::factory()->create();
    $operaciones = [
        ['GET', route('catalogos.efemerides.index')],
        ['POST', route('catalogos.efemerides.store')],
        ['PUT', route('catalogos.efemerides.update', $efemeride)],
        ['PATCH', route('catalogos.efemerides.estado', $efemeride)],
    ];
    $solicitante = usuarioEfemerides(Role::SOLICITANTE);
    $inactivo = usuarioEfemerides(Role::ADMINISTRADOR);
    $inactivo->forceFill(['is_active' => false])->save();

    foreach ($operaciones as [$metodo, $url]) {
        $this->json($metodo, $url)->assertUnauthorized();
        $this->actingAs($solicitante)->json($metodo, $url)->assertForbidden();
        $this->actingAs($inactivo)->json($metodo, $url)->assertForbidden();
    }
});

test('migra fechas históricas conservando el día, mes y fecha de origen', function () {
    $migracion = require database_path('migrations/2026_12_03_145908_add_recurrence_fields_to_efemerides_table.php');
    $migracion->down();

    $recurrente = DB::table('efemerides')->insertGetId(['nombre' => 'Conmemoración', 'fecha' => '2024-02-29', 'es_recurrente' => true]);
    $unica = DB::table('efemerides')->insertGetId(['nombre' => 'Encuentro', 'fecha' => '2024-11-08', 'es_recurrente' => false]);

    $migracion->up();

    $this->assertDatabaseHas(Efemeride::class, [
        'id' => $recurrente, 'fecha_original' => '2024-02-29', 'fecha' => null, 'dia' => 29, 'mes' => 2, 'dias_anticipacion' => 0,
    ]);
    $this->assertDatabaseHas(Efemeride::class, [
        'id' => $unica, 'fecha' => '2024-11-08', 'dia' => null, 'mes' => null,
    ]);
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
