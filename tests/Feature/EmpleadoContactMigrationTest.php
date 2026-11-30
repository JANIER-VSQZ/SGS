<?php

use App\Models\Organigrama\Empleado;
use Illuminate\Support\Facades\Schema;

test('legacy contacts are preserved without changing existing primary contacts or duplicating records', function () {
    $migration = require database_path('migrations/2026_11_30_144803_remove_legacy_contact_columns_from_empleados_table.php');
    $migration->down();

    $empleado = Empleado::factory()->withoutAfterCreating()->create();
    $empleado->correos()->create(['correo' => 'principal@example.com', 'tipo' => 'institucional', 'es_principal' => true]);
    $empleado->telefonos()->create(['numero' => '2222-0000', 'es_principal' => true]);
    $empleado->telefonos()->create(['numero' => '2222-0001', 'es_principal' => false]);
    $empleado->forceFill(['correo_electronico' => ' legado@example.com ', 'telefono' => '2222-0001'])->save();
    $conContactoAntiguo = Empleado::factory()->withoutAfterCreating()->create();
    $conContactoAntiguo->forceFill(['correo_electronico' => 'nuevo@example.com', 'telefono' => '2222-0002'])->save();

    $migration->up();

    expect(Schema::getColumnListing('empleados'))->not->toContain('correo_electronico', 'telefono');
    expect($empleado->correos()->pluck('es_principal', 'correo')->all())->toEqual([
        'principal@example.com' => true,
        'legado@example.com' => false,
    ]);
    expect($empleado->telefonos()->pluck('es_principal', 'numero')->all())->toEqual([
        '2222-0000' => true,
        '2222-0001' => false,
    ]);
    $this->assertDatabaseHas('correos_empleados', [
        'empleado_id' => $conContactoAntiguo->id,
        'correo' => 'nuevo@example.com',
        'tipo' => 'personal',
        'es_principal' => true,
    ]);
    $this->assertDatabaseHas('telefonos_empleados', [
        'empleado_id' => $conContactoAntiguo->id,
        'numero' => '2222-0002',
        'es_principal' => true,
    ]);
});

test('legacy columns remain intact when a contact is too long for the destination', function () {
    $migration = require database_path('migrations/2026_11_30_144803_remove_legacy_contact_columns_from_empleados_table.php');
    $migration->down();

    $empleado = Empleado::factory()->withoutAfterCreating()->create();
    $telefono = str_repeat('1', 26);
    $empleado->forceFill(['correo_electronico' => 'guardado@example.com', 'telefono' => $telefono])->save();

    expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'excede el tamaño');

    $this->assertDatabaseHas('empleados', [
        'id' => $empleado->id,
        'correo_electronico' => 'guardado@example.com',
        'telefono' => $telefono,
    ]);
    $this->assertDatabaseMissing('correos_empleados', ['empleado_id' => $empleado->id]);
});

test('rollback restores the preferred contacts to the legacy columns', function () {
    $migration = require database_path('migrations/2026_11_30_144803_remove_legacy_contact_columns_from_empleados_table.php');
    $empleado = Empleado::factory()->withoutAfterCreating()->create();
    $empleado->correos()->create(['correo' => 'secundario@example.com', 'tipo' => 'personal']);
    $empleado->correos()->create(['correo' => 'principal@example.com', 'tipo' => 'institucional', 'es_principal' => true]);
    $empleado->telefonos()->create(['numero' => '2222-0003', 'es_principal' => true]);

    $migration->down();

    $this->assertDatabaseHas('empleados', [
        'id' => $empleado->id,
        'correo_electronico' => 'principal@example.com',
        'telefono' => '2222-0003',
    ]);
    expect($empleado->correos()->count())->toBe(2);
    expect($empleado->telefonos()->count())->toBe(1);
});
