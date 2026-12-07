<?php

use App\Models\Organigrama\DepartamentoGeografico;
use App\Models\Organigrama\Empleado;
use App\Models\Organigrama\Municipio;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;

beforeEach(function () {
    app()->setLocale('es');
    $this->withoutVite();
});

function usuarioParaRegistrarEmpleado(): User
{
    test()->seed(AccessControlSeeder::class);

    return User::factory()->hasAttached(Role::query()->where('nombre', 'comunicaciones')->sole(), [], 'roles')->create();
}

test('exige los datos obligatorios al registrar un empleado', function (array $datos) {
    $formulario = route('organigrama.empleados.create');
    $mensajes = [
        'tipo_vinculacion_id' => 'Selecciona el tipo de vinculación.',
        'departamento_geografico_id' => 'Selecciona el departamento de residencia.',
        'municipio_residencia_id' => 'Selecciona el municipio de residencia.',
        'sede_id' => 'Selecciona la sede.',
        'correos' => 'Registra al menos un correo electrónico.',
        'telefonos' => 'Registra al menos un teléfono.',
        'contactos_emergencia' => 'Registra al menos un contacto de emergencia.',
    ];

    $respuesta = $this->actingAs(usuarioParaRegistrarEmpleado())->from($formulario)
        ->post(route('organigrama.empleados.store'), $datos);

    $respuesta->assertRedirect($formulario)->assertSessionHasErrors($mensajes);
    $cookie = $respuesta->getCookie(config('session.cookie'));
    $this->withCookie($cookie->getName(), $cookie->getValue())->get($formulario)
        ->assertOk()->assertSeeTextInOrder(array_values($mensajes));
    $this->assertDatabaseEmpty(Empleado::class);
})->with([
    'campos omitidos' => [[]],
    'filas iniciales vacías' => [[
        'tipo_vinculacion_id' => '',
        'departamento_geografico_id' => '',
        'municipio_residencia_id' => '',
        'sede_id' => '',
        'correos' => [['correo' => '', 'tipo' => 'personal']],
        'telefonos' => [['numero' => '']],
        'contactos_presentes' => '1',
        'contactos_emergencia' => [['nombres' => '', 'telefonos' => [['numero' => '']]]],
    ]],
]);

test('muestra los errores de formato y de contacto en sus filas aunque se dejen filas vacías', function () {
    $formulario = route('organigrama.empleados.create');
    $mensajes = [
        'correos.3.correo' => 'Ingresa un correo electrónico válido.',
        'telefonos.4.numero' => 'Ingresa un número de teléfono válido.',
        'contactos_emergencia.2.apellidos' => 'El campo apellidos del contacto es obligatorio.',
        'contactos_emergencia.2.parentesco_id' => 'El campo parentesco del contacto es obligatorio.',
        'contactos_emergencia.2.municipio_residencia_id' => 'El campo municipio de residencia del contacto es obligatorio.',
    ];

    $respuesta = $this->actingAs(usuarioParaRegistrarEmpleado())->from($formulario)
        ->post(route('organigrama.empleados.store'), [
            'correos' => [0 => ['correo' => '', 'tipo' => 'personal'], 3 => ['correo' => 'correo-invalido', 'tipo' => 'personal']],
            'telefonos' => [0 => ['numero' => ''], 4 => ['numero' => 'sin número']],
            'contactos_presentes' => '1',
            'contactos_emergencia' => [2 => ['nombres' => 'Elena']],
        ]);

    $respuesta->assertRedirect($formulario)->assertSessionHasErrors($mensajes);
    $cookie = $respuesta->getCookie(config('session.cookie'));
    $this->withCookie($cookie->getName(), $cookie->getValue())->get($formulario)
        ->assertOk()
        ->assertSeeInOrder([
            'id="correos[3][correo]-help"',
            $mensajes['correos.3.correo'],
            'id="telefonos[4][numero]-help"',
            $mensajes['telefonos.4.numero'],
            'id="contactos_emergencia[2][apellidos]-help"',
            $mensajes['contactos_emergencia.2.apellidos'],
            'id="contactos_emergencia[2][parentesco_id]-help"',
            $mensajes['contactos_emergencia.2.parentesco_id'],
            'id="contactos_emergencia-2-municipio_residencia_id-error"',
            $mensajes['contactos_emergencia.2.municipio_residencia_id'],
        ], false);
    $this->assertDatabaseEmpty(Empleado::class);
});

test('rechaza selecciones de catálogo inexistentes y un municipio de otro departamento', function () {
    $departamento = DepartamentoGeografico::query()->create(['nombre' => 'Cortés']);
    $otroDepartamento = DepartamentoGeografico::query()->create(['nombre' => 'Yoro']);
    $municipio = Municipio::query()->create(['nombre' => 'Olanchito', 'departamento_id' => $otroDepartamento->id]);

    $this->actingAs(usuarioParaRegistrarEmpleado())
        ->post(route('organigrama.empleados.store'), [
            'tipo_vinculacion_id' => 10000,
            'sede_id' => 10000,
            'departamento_geografico_id' => $departamento->id,
            'municipio_residencia_id' => $municipio->id,
        ])
        ->assertSessionHasErrors([
            'tipo_vinculacion_id' => 'El valor seleccionado en tipo de vinculación no existe.',
            'sede_id' => 'El valor seleccionado en sede no existe.',
            'municipio_residencia_id' => 'Selecciona un municipio del departamento geográfico indicado.',
        ]);

    $this->assertDatabaseEmpty(Empleado::class);
});
