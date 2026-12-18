<?php

use App\Models\Modulo;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\ModuloSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);
});

function usuarioMantenimiento(string $rol): User
{
    return User::factory()->hasAttached(Role::query()->where('nombre', $rol)->sole(), [], 'roles')->create();
}

dataset('catalogos retirados', [
    'prioridades',
    'modalidades-cobertura',
    'dimensiones-producto',
    'tipos-producto',
    'usos-archivo',
]);

test('crea activo, edita conservando el valor único y cambia de estado explícitamente', function () {
    $index = route('catalogos.tipos-cobertura.index');
    $this->actingAs(usuarioMantenimiento('comunicaciones'))->from($index);

    $this->post(route('catalogos.tipos-cobertura.store'), [
        'nombre' => ' Registro original ',
        'descripcion' => ' Cobertura fotográfica. ',
        'activo' => false,
    ])->assertRedirect($index)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    $registro = TipoCobertura::query()->sole();
    $this->assertDatabaseHas($registro, [
        'nombre' => 'Registro original', 'descripcion' => 'Cobertura fotográfica.', 'activo' => true,
    ]);

    $this->put(route('catalogos.tipos-cobertura.update', $registro), [
        'nombre' => 'Registro original', 'descripcion' => '', 'activo' => false,
    ])->assertRedirect($index)->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');
    $this->assertDatabaseHas($registro, ['nombre' => 'Registro original', 'descripcion' => null, 'activo' => true]);

    $estado = route('catalogos.tipos-cobertura.estado', $registro);
    $this->patchJson($estado, ['activo' => 'inactivo'])->assertUnprocessable()->assertJsonValidationErrors('activo');
    $this->patch($estado, ['activo' => false])->assertRedirect($index)->assertSessionHasNoErrors();
    $this->patch($estado, ['activo' => false])->assertRedirect($index)->assertSessionHasNoErrors();
    $this->assertDatabaseHas($registro, ['activo' => false]);
    expect(TipoCobertura::query()->activos()->whereKey($registro)->exists())->toBeFalse();

    $this->patch($estado, ['activo' => true])->assertRedirect($index)->assertSessionHasNoErrors();
    expect(TipoCobertura::query()->activos()->whereKey($registro)->exists())->toBeTrue();
});

test('aplica búsqueda, estado y paginación de servidor y comparte el acceso en el menú', function () {
    TipoCobertura::factory()->count(16)->sequence(fn ($secuencia) => [
        'nombre' => sprintf('Consejo %02d', $secuencia->index + 1),
    ])->create();
    TipoCobertura::factory()->inactivo()->create(['nombre' => 'Consejo inactivo']);
    TipoCobertura::factory()->create(['nombre' => 'Otro elemento']);

    $base = 'catalogos.tipos-cobertura.index';
    $filtros = ['buscar' => 'Consejo', 'estado' => 'activo'];
    $this->actingAs(usuarioMantenimiento(Role::ADMINISTRADOR))
        ->get(route($base, [...$filtros, 'page' => 2]))
        ->assertOk()->assertInertia(fn (Assert $vista) => $vista
        ->component('Catalogos/TiposCobertura/index')
        ->where('filtros', $filtros)
        ->missing('estadisticas')
        ->where('registros.total', 16)
        ->where('registros.current_page', 2)
        ->where('registros.prev_page_url', route($base, [...$filtros, 'page' => 1]))
        ->has('registros.data', 1)
        ->where('registros.data.0.nombre', 'Consejo 16')
        ->where('modulos', fn ($modulos) => collect($modulos)->contains(
            fn (array $modulo) => $modulo['grupo'] === 'Catálogos' && $modulo['url'] === route($base),
        ))->etc());
});

test('valida los datos obligatorios, las longitudes y los duplicados', function () {
    $existente = TipoCobertura::factory()->create();
    $otro = TipoCobertura::factory()->create(['nombre' => 'Otro registro']);
    $url = route('catalogos.tipos-cobertura.store');
    $this->actingAs(usuarioMantenimiento('comunicaciones'));

    $this->postJson($url)->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->postJson($url, ['nombre' => str_repeat('A', 101), 'descripcion' => str_repeat('A', 10001)])
        ->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'descripcion']);
    $valores = ['nombre' => $existente->nombre, 'descripcion' => 'Cobertura fotográfica.'];
    $this->postJson($url, $valores)->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->putJson(route('catalogos.tipos-cobertura.update', $otro), $valores)
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->assertDatabaseCount(TipoCobertura::class, 2);
});

test('exige el nombre de la plataforma aunque la solicitud incluya una descripción', function (): void {
    $this->actingAs(usuarioMantenimiento(Role::COMUNICACIONES))
        ->postJson(route('catalogos.plataformas.store'), ['descripcion' => 'Descripción sin nombre'])
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');

    $this->assertDatabaseCount(Plataforma::class, 0);
});

test('permite conservar el nombre de la plataforma al editar y rechaza los nombres de otras plataformas', function (): void {
    $plataforma = Plataforma::factory()->create(['nombre' => 'Plataforma original']);
    $otra = Plataforma::factory()->create(['nombre' => 'Otra plataforma']);
    $url = route('catalogos.plataformas.update', $plataforma);

    $this->actingAs(usuarioMantenimiento(Role::COMUNICACIONES))
        ->put($url, ['nombre' => $plataforma->nombre])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->putJson($url, ['nombre' => $otra->nombre])
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');

    $this->assertDatabaseHas($plataforma, ['nombre' => 'Plataforma original']);
});

test('protege todas las rutas de mantenimiento y respeta el rol de solo lectura', function () {
    $registro = TipoCobertura::factory()->create();
    $index = route('catalogos.tipos-cobertura.index');
    $mutaciones = [
        ['POST', route('catalogos.tipos-cobertura.store'), ['nombre' => 'Sin permiso']],
        ['PUT', route('catalogos.tipos-cobertura.update', $registro), ['nombre' => 'Sin permiso']],
        ['PATCH', route('catalogos.tipos-cobertura.estado', $registro), ['activo' => false]],
    ];

    $this->getJson($index)->assertUnauthorized();
    foreach ($mutaciones as [$metodo, $url, $datos]) {
        $this->json($metodo, $url, $datos)->assertUnauthorized();
    }

    $this->actingAs(usuarioMantenimiento(Role::SOLICITANTE));
    $this->getJson($index)->assertForbidden();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $vista) => $vista
        ->where('modulos', fn ($modulos) => ! collect($modulos)->contains('url', $index))->etc());
    foreach ($mutaciones as [$metodo, $url, $datos]) {
        $this->json($metodo, $url, $datos)->assertForbidden();
    }

    $this->actingAs(usuarioMantenimiento('solo_lectura'));
    $this->get($index)->assertOk()->assertInertia(fn (Assert $vista) => $vista
        ->where('permisos', ['crear' => false, 'editar' => false, 'cambiarEstado' => false])->etc());
    foreach ($mutaciones as [$metodo, $url, $datos]) {
        $this->json($metodo, $url, $datos)->assertForbidden();
    }

    $administrador = usuarioMantenimiento(Role::ADMINISTRADOR);
    expect(Gate::forUser($administrador)->allows('view', $registro))->toBeTrue();
    expect(Gate::forUser($administrador)->denies('delete', $registro))->toBeTrue();
    $this->actingAs($administrador)->deleteJson(route('catalogos.tipos-cobertura.update', $registro))->assertMethodNotAllowed();

    $administrador->forceFill(['is_active' => false])->save();
    foreach ([['GET', $index, []], ...$mutaciones] as [$metodo, $url, $datos]) {
        $this->actingAs($administrador)->json($metodo, $url, $datos)->assertForbidden();
    }

    $this->assertDatabaseCount(TipoCobertura::class, 1);
    $this->assertDatabaseHas($registro, ['nombre' => $registro->nombre, 'activo' => true]);
});

test('un usuario con permiso de edición no puede modificar el estado', function () {
    $tipoCobertura = TipoCobertura::factory()->create();
    $rol = Role::query()->create(['nombre' => 'editor_catalogo']);
    $rol->permissions()->attach(Permission::query()->where('nombre', 'tipos_cobertura.editar')->sole());
    $usuario = User::factory()->hasAttached($rol, [], 'roles')->create();

    $this->actingAs($usuario)->put(route('catalogos.tipos-cobertura.update', $tipoCobertura), [
        'nombre' => 'Cobertura revisada', 'activo' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->patchJson(route('catalogos.tipos-cobertura.estado', $tipoCobertura), ['activo' => false])->assertForbidden();
    $this->assertDatabaseHas($tipoCobertura, ['nombre' => 'Cobertura revisada', 'activo' => true]);
});

test('conserva las relaciones históricas de los servicios de cobertura cuando se inactivan', function () {
    $this->seed(SolicitudesSeeder::class);
    $tipoCobertura = TipoCobertura::factory()->create();
    $cobertura = DetalleCobertura::factory()->hasAttached($tipoCobertura, [], 'tiposCobertura')->create();

    $this->actingAs(usuarioMantenimiento('comunicaciones'))
        ->patch(route('catalogos.tipos-cobertura.estado', $tipoCobertura), ['activo' => false])
        ->assertRedirect();

    expect($cobertura->tiposCobertura()->sole()->is($tipoCobertura))->toBeTrue();
    expect($tipoCobertura->refresh()->activo)->toBeFalse();
});

test('las páginas de los catálogos retirados ya no tienen ruta', function (string $segmento) {
    $this->actingAs(usuarioMantenimiento(Role::ADMINISTRADOR))
        ->getJson("/catalogos/{$segmento}")
        ->assertNotFound();
})->with('catalogos retirados');

test('las operaciones de mantenimiento retiradas no están disponibles', function (string $segmento) {
    $base = "/catalogos/{$segmento}";
    $this->actingAs(usuarioMantenimiento(Role::ADMINISTRADOR));

    $this->postJson($base, ['nombre' => 'Registro'])->assertNotFound();
    $this->putJson("{$base}/1", ['nombre' => 'Registro'])->assertNotFound();
    $this->patchJson("{$base}/1/estado", ['activo' => false])->assertNotFound();
})->with('catalogos retirados');

test('permite identificar un servicio de cobertura sin nombre mediante su descripción', function () {
    $this->actingAs(usuarioMantenimiento('comunicaciones'));
    $this->post(route('catalogos.tipos-cobertura.store'), ['descripcion' => 'Servicio de edición en campo.'])
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas(TipoCobertura::class, ['nombre' => null, 'descripcion' => 'Servicio de edición en campo.']);
});

test('los seeders conservan las asignaciones previas y el menú muestra los catálogos habilitados', function () {
    $rol = Role::query()->where('nombre', 'comunicaciones')->sole();
    $permiso = Permission::query()->create(['nombre' => 'prioridades.ver']);
    $rol->permissions()->attach($permiso);
    $moduloAnterior = Modulo::query()->create([
        'nombre' => 'Prioridades',
        'ruta' => 'catalogos.prioridades.index',
        'grupo' => 'Catálogos',
        'permission_id' => $permiso->id,
        'orden' => 33,
        'activo' => true,
    ]);
    $modulos = Modulo::query()->count();

    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);

    expect($rol->permissions()->whereKey($permiso)->exists())->toBeTrue();
    expect(Permission::query()->where('nombre', 'tipos_cobertura.editar')->count())->toBe(1);
    expect(Modulo::query()->count())->toBe($modulos);
    $this->assertDatabaseHas($moduloAnterior, ['activo' => true]);
    $this->actingAs(usuarioMantenimiento('comunicaciones'))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $vista) => $vista->where('modulos', fn ($modulos) => collect($modulos)
            ->where('grupo', 'Catálogos')->pluck('nombre')->all() === ['Proyectos', 'Efemérides', 'Servicios de cobertura', 'Plataformas'])->etc());
});
