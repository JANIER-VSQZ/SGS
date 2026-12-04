<?php

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Modulo;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\ModuloSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;

beforeEach(function () {
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class, SolicitudesSeeder::class]);

    $rol = Role::query()->where('nombre', Role::ADMINISTRADOR)->sole();
    $this->actingAs(User::factory()->hasAttached($rol, [], 'roles')->create());
});

test('retira el listado del mantenimiento de tipos de servicio', function () {
    $this->getJson('/catalogos/tipos-servicio')->assertNotFound();
});

test('retira la edición y la reactivación de tipos de servicio y conserva sus vínculos', function () {
    $servicio = TipoServicio::query()->where('codigo', CodigoTipoServicio::COBERTURA)->sole();
    $trabajo = TrabajoComunicacional::factory()->for($servicio, 'tipoServicio')->create();
    $requisito = $servicio->requisitosArchivos()->firstOrFail();
    $servicio->update(['activo' => false]);
    $url = "/catalogos/tipos-servicio/{$servicio->id}";

    $this->putJson($url, ['nombre' => 'Otro nombre', 'codigo' => 'radio'])->assertNotFound();
    $this->patchJson("{$url}/estado", ['activo' => true])->assertNotFound();

    $this->assertDatabaseHas($servicio, ['nombre' => $servicio->nombre, 'codigo' => 'cobertura', 'activo' => false]);
    $this->assertDatabaseHas($trabajo, ['tipo_servicio_id' => $servicio->id]);
    $this->assertDatabaseHas($requisito, ['tipo_servicio_id' => $servicio->id]);
});

test('retira el alta y la desactivación de tipos de servicio', function () {
    $servicio = TipoServicio::query()->where('codigo', CodigoTipoServicio::VIDEO)->sole();

    $this->postJson('/catalogos/tipos-servicio', ['nombre' => 'Radio', 'codigo' => 'radio'])->assertNotFound();
    $this->patchJson("/catalogos/tipos-servicio/{$servicio->id}/estado", ['activo' => false])->assertNotFound();

    $this->assertDatabaseCount(TipoServicio::class, 3);
    $this->assertDatabaseHas($servicio, ['activo' => true]);
});

test('los seeders aprovisionan los servicios estructurales sin registrar su mantenimiento', function () {
    expect(TipoServicio::query()->activos()->get()->pluck('codigo')->all())->toEqualCanonicalizing(CodigoTipoServicio::cases());
    $this->assertDatabaseMissing(Modulo::class, ['ruta' => 'catalogos.tipos-servicio.index']);
    $this->assertDatabaseMissing(Permission::class, ['nombre' => 'tipos_servicio.ver']);
});
