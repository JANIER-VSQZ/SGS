<?php

use App\Actions\Usuarios\CambiarEstadoUsuario;
use App\Actions\Usuarios\CambiarRolUsuario;
use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Empleado;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\MenuService;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\ModuloSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);
});

function rolUsuarios(string $nombre): Role
{
    return Role::query()->where('nombre', $nombre)->firstOrFail();
}

/** @param array<string, mixed> $atributos */
function cuentaUsuarios(string $rol, array $atributos = []): User
{
    $usuario = User::factory()->create($atributos);
    $usuario->roles()->attach(rolUsuarios($rol));

    return $usuario;
}

/** @param list<array{correo: string, tipo: string, es_principal: bool}> $correos */
function empleadoUsuarios(array $correos = [], EstadoRegistro $estado = EstadoRegistro::Activo): Empleado
{
    $empleado = Empleado::factory()->withoutAfterCreating()->create(['estado' => $estado]);
    $empleado->correos()->createMany($correos);

    return $empleado;
}

/** @return array{correo: string, tipo: string, es_principal: bool} */
function correoUsuarios(string $correo, string $tipo = 'institucional', bool $principal = true): array
{
    return ['correo' => $correo, 'tipo' => $tipo, 'es_principal' => $principal];
}

test('muestra el módulo y sus indicadores a un administrador', function () {
    $admin = cuentaUsuarios('administrador');
    $empleado = empleadoUsuarios();
    $inactivo = cuentaUsuarios('solicitante', ['is_active' => false, 'empleado_id' => $empleado->id]);
    empleadoUsuarios();

    $this->actingAs($admin)->get(route('admin.usuarios.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('admin/usuarios/index')
            ->where('indicadores', ['registrados' => 2, 'activos' => 1, 'inactivos' => 1, 'empleados_sin_cuenta' => 1])
            ->has('usuarios.data', 2)
            ->where('modulos', fn ($modulos) => in_array(route('admin.usuarios.index'), collect($modulos)->pluck('url')->all(), true))
            ->etc());

    $this->get(route('admin.usuarios.index', ['q' => $inactivo->email]))
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->where('usuarios.data.0.empleado', $empleado->nombre_completo)
            ->missing('usuarios.data.0.password')
            ->missing('usuarios.data.0.remember_token')
            ->missing('usuarios.data.0.token')
            ->etc());
});

test('restringe todas las operaciones y el menú a administradores', function (string $rol) {
    Notification::fake();
    $actor = cuentaUsuarios($rol);
    $usuario = cuentaUsuarios('solicitante');
    $empleado = empleadoUsuarios([correoUsuarios('empleado@example.org')]);

    $this->actingAs($actor)->get(route('admin.usuarios.index'))->assertForbidden();
    $this->postJson(route('admin.usuarios.store'), ['empleado_id' => $empleado->id])->assertForbidden();
    $this->patchJson(route('admin.usuarios.rol', $usuario), ['role_id' => rolUsuarios('administrador')->id])->assertForbidden();
    $this->patchJson(route('admin.usuarios.rol', ['user' => $usuario->id + 1]), ['role_id' => rolUsuarios('administrador')->id])->assertForbidden();
    $this->patchJson(route('admin.usuarios.estado', $usuario), ['is_active' => false])->assertForbidden();
    $this->postJson(route('admin.usuarios.restablecer', $usuario))->assertForbidden();

    expect(array_column(app(MenuService::class)->obtenerModulos($actor), 'url'))->not->toContain(route('admin.usuarios.index'));
    $this->assertDatabaseMissing(User::class, ['empleado_id' => $empleado->id]);
    $this->assertDatabaseHas($usuario, ['is_active' => true]);
    expect($usuario->hasRole('solicitante'))->toBeTrue();
    Notification::assertNothingSent();
})->with(['solicitante', 'comunicaciones', 'solo_lectura']);

test('el permiso directo no concede acceso sin el rol de administrador', function () {
    $actor = cuentaUsuarios('comunicaciones');
    $permiso = Permission::query()->where('nombre', 'usuarios.ver')->firstOrFail();
    rolUsuarios('comunicaciones')->permissions()->attach($permiso);

    $this->actingAs($actor)->get(route('admin.usuarios.index'))->assertForbidden();

    expect(array_column(app(MenuService::class)->obtenerModulos($actor), 'url'))->not->toContain(route('admin.usuarios.index'));
});

test('exige un permiso específico aunque el actor sea administrador', function () {
    $admin = cuentaUsuarios('administrador');
    $usuario = cuentaUsuarios('solicitante');
    $permiso = Permission::query()->where('nombre', 'usuarios.cambiar_estado')->firstOrFail();
    rolUsuarios('administrador')->permissions()->detach($permiso);

    $this->actingAs($admin)->patchJson(route('admin.usuarios.estado', $usuario), ['is_active' => false])
        ->assertForbidden();

    $this->assertDatabaseHas($usuario, ['is_active' => true]);
});

test('redirige al inicio de sesión a un visitante', function () {
    $this->get(route('admin.usuarios.index'))->assertRedirect(route('login'));
    $this->postJson(route('admin.usuarios.store'))->assertUnauthorized();
});

test('busca, filtra y pagina las cuentas por rol y estado', function () {
    $admin = cuentaUsuarios('administrador');
    $solicitante = rolUsuarios('solicitante');
    User::factory()->count(16)->create(['name' => 'Persona de prueba'])
        ->each(fn (User $usuario) => $usuario->roles()->attach($solicitante));
    cuentaUsuarios('solicitante', ['name' => 'Persona de prueba inactiva', 'is_active' => false]);
    cuentaUsuarios('comunicaciones', ['name' => 'Persona de prueba de otro rol']);

    $this->actingAs($admin)->get(route('admin.usuarios.index', [
        'q' => 'Persona de prueba', 'estado' => 'activo', 'rol' => $solicitante->id, 'page' => 2,
    ]))->assertInertia(fn (Assert $pagina) => $pagina
        ->where('usuarios.total', 16)
        ->where('usuarios.current_page', 2)
        ->has('usuarios.data', 1)
        ->where('usuarios.data.0.nombre', 'Persona de prueba')
        ->etc());
});

test('muestra solo empleados sin cuenta y explica la disponibilidad', function () {
    $admin = cuentaUsuarios('administrador');
    $vinculado = empleadoUsuarios();
    cuentaUsuarios('solicitante', ['empleado_id' => $vinculado->id, 'email' => 'Ocupado@example.org']);
    $duplicado = empleadoUsuarios([correoUsuarios('ocupado@example.org')]);
    $invalido = empleadoUsuarios([correoUsuarios('invalido')]);
    $sinCorreo = empleadoUsuarios([correoUsuarios('otro@example.org', 'personal', false)]);
    $inactivo = empleadoUsuarios([correoUsuarios('inactivo@example.org')], EstadoRegistro::Inactivo);
    $disponible = empleadoUsuarios([correoUsuarios('disponible@example.org')]);

    $respuesta = $this->actingAs($admin)->get(route('admin.usuarios.index', ['tab' => 'empleados']));

    $respuesta->assertInertia(fn (Assert $pagina) => $pagina
        ->has('empleados.data', 5)
        ->where('empleados.data', fn ($filas) => collect($filas)->pluck('motivo', 'id')->sortKeys()->all() === [
            $duplicado->id => 'correo_duplicado',
            $invalido->id => 'correo_invalido',
            $sinCorreo->id => 'sin_correo',
            $inactivo->id => 'empleado_inactivo',
            $disponible->id => null,
        ])
        ->where('usuarios', null)
        ->etc());
});

test('crea una cuenta activa con los datos del empleado y envía un enlace de Fortify', function (array $correos, string $elegido) {
    Notification::fake();
    $admin = cuentaUsuarios('administrador');
    $empleado = empleadoUsuarios($correos);

    $respuesta = $this->actingAs($admin)->post(route('admin.usuarios.store'), [
        'empleado_id' => $empleado->id,
        'name' => 'Nombre manipulado',
        'email' => 'manipulado@example.org',
        'password' => 'contrasena-fija',
        'role_id' => rolUsuarios('administrador')->id,
        'is_active' => false,
    ]);

    $respuesta->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.usuarios.index', ['q' => $elegido]))
        ->assertInertiaFlash('toast.type', 'success');
    $usuario = $empleado->user()->sole();
    expect($usuario->name)->toBe($empleado->nombre_completo);
    expect($usuario->email)->toBe($elegido);
    expect($usuario->is_active)->toBeTrue();
    expect($usuario->roles()->pluck('nombre')->all())->toBe(['solicitante']);
    expect(Hash::check('contrasena-fija', $usuario->password))->toBeFalse();
    Notification::assertSentTo($usuario, ResetPassword::class,
        fn (ResetPassword $notificacion): bool => Password::broker(config('fortify.passwords'))->tokenExists($usuario, $notificacion->token));
})->with([
    'institucional principal antes que institucional y personal principal' => [[
        correoUsuarios('personal@example.org', 'personal'),
        correoUsuarios('secundario@example.org', 'institucional', false),
        correoUsuarios('Principal@Example.org'),
    ], 'principal@example.org'],
    'institucional antes que personal principal' => [[
        correoUsuarios('personal@example.org', 'personal'),
        correoUsuarios('institucional@example.org', 'institucional', false),
    ], 'institucional@example.org'],
    'personal principal cuando no hay correo institucional' => [[
        correoUsuarios('no-principal@example.org', 'personal', false),
        correoUsuarios('personal@example.org', 'personal'),
    ], 'personal@example.org'],
]);

test('rechaza crear una cuenta si el correo seleccionado falta o es inválido', function (array $correos) {
    Notification::fake();
    $admin = cuentaUsuarios('administrador');
    $empleado = empleadoUsuarios($correos);

    $this->actingAs($admin)->postJson(route('admin.usuarios.store'), ['empleado_id' => $empleado->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('empleado_id')
        ->assertJsonPath('errors.empleado_id.0', 'El empleado necesita un correo elegible y válido. Actualiza sus datos en el módulo de empleados.');

    $this->assertDatabaseMissing(User::class, ['empleado_id' => $empleado->id]);
    Notification::assertNothingSent();
})->with([
    'sin correo' => [[]],
    'personal sin principal' => [[correoUsuarios('personal@example.org', 'personal', false)]],
    'institucional inválido' => [[correoUsuarios('no-es-correo')]],
]);

test('rechaza correos que pertenecen a otra cuenta incluso si difieren en mayúsculas', function () {
    Notification::fake();
    $admin = cuentaUsuarios('administrador');
    cuentaUsuarios('solicitante', ['email' => 'Preexistente@example.org']);
    $empleado = empleadoUsuarios([correoUsuarios('preexistente@example.org')]);

    $this->actingAs($admin)->postJson(route('admin.usuarios.store'), ['empleado_id' => $empleado->id])
        ->assertUnprocessable()
        ->assertJsonPath('errors.empleado_id.0', 'El correo seleccionado ya está vinculado a otra cuenta.');

    $this->assertDatabaseMissing(User::class, ['empleado_id' => $empleado->id]);
    Notification::assertNothingSent();
});

test('rechaza empleados inexistentes, inactivos o que ya tienen una cuenta', function (string $caso, string $mensaje) {
    Notification::fake();
    $admin = cuentaUsuarios('administrador');
    $empleado = empleadoUsuarios([correoUsuarios('empleado@example.org')], EstadoRegistro::Inactivo);
    if ($caso === 'vinculado') {
        $empleado->update(['estado' => EstadoRegistro::Activo]);
        cuentaUsuarios('solicitante', ['empleado_id' => $empleado->id]);
    }
    $id = $caso === 'inexistente' ? $empleado->id + 1 : $empleado->id;

    $this->actingAs($admin)->postJson(route('admin.usuarios.store'), ['empleado_id' => $id])
        ->assertUnprocessable()
        ->assertJsonPath('errors.empleado_id.0', $mensaje);

    $this->assertDatabaseCount(User::class, $caso === 'vinculado' ? 2 : 1);
    Notification::assertNothingSent();
})->with([
    'no existe' => ['inexistente', 'Selecciona un empleado existente.'],
    'está inactivo' => ['inactivo', 'Selecciona un empleado existente y activo.'],
    'ya tiene una cuenta' => ['vinculado', 'El empleado ya tiene una cuenta.'],
]);

test('revierte la creación si no puede asignarse el rol solicitante', function () {
    Notification::fake();
    $admin = cuentaUsuarios('administrador');
    $empleado = empleadoUsuarios([correoUsuarios('empleado@example.org')]);
    rolUsuarios('solicitante')->delete();

    $this->actingAs($admin)->postJson(route('admin.usuarios.store'), ['empleado_id' => $empleado->id])
        ->assertNotFound();

    $this->assertDatabaseMissing(User::class, ['empleado_id' => $empleado->id]);
    Notification::assertNothingSent();
});

test('reemplaza los roles anteriores y aplica los permisos y el menú de inmediato', function () {
    $admin = cuentaUsuarios('administrador');
    $usuario = cuentaUsuarios('solicitante');
    $usuario->roles()->attach(rolUsuarios('solo_lectura'));

    $this->actingAs($admin)->patch(route('admin.usuarios.rol', $usuario), ['role_id' => rolUsuarios('administrador')->id])
        ->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    expect($usuario->roles()->pluck('nombre')->all())->toBe(['administrador']);
    expect($usuario->hasPermission('usuarios.crear'))->toBeTrue();
    expect(array_column(app(MenuService::class)->obtenerModulos($usuario), 'url'))->toContain(route('admin.usuarios.index'));
});

test('rechaza un rol inexistente sin cambiar los roles actuales', function () {
    $admin = cuentaUsuarios('administrador');
    $usuario = cuentaUsuarios('solicitante');

    $this->actingAs($admin)->patchJson(route('admin.usuarios.rol', $usuario), ['role_id' => 999999])
        ->assertUnprocessable()->assertJsonValidationErrors('role_id');

    expect($usuario->roles()->pluck('nombre')->all())->toBe(['solicitante']);
});

test('un administrador no puede cambiar su rol administrativo ni desactivar su cuenta', function () {
    $admin = cuentaUsuarios('administrador');
    cuentaUsuarios('administrador');

    $this->actingAs($admin)->patchJson(route('admin.usuarios.rol', $admin), ['role_id' => rolUsuarios('solicitante')->id])
        ->assertUnprocessable()->assertJsonPath('errors.role_id.0', 'No puedes quitarte tu propio rol de administrador.');
    $this->patchJson(route('admin.usuarios.estado', $admin), ['is_active' => false])
        ->assertUnprocessable()->assertJsonPath('errors.is_active.0', 'No puedes desactivar tu propia cuenta.');

    expect($admin->hasRole('administrador'))->toBeTrue();
    $this->assertDatabaseHas($admin, ['is_active' => true]);
});

test('conserva al último administrador activo aunque exista otro inactivo', function () {
    $admin = cuentaUsuarios('administrador');
    cuentaUsuarios('administrador', ['is_active' => false]);

    $this->actingAs($admin)->patchJson(route('admin.usuarios.rol', $admin), ['role_id' => rolUsuarios('solicitante')->id])
        ->assertUnprocessable()->assertJsonPath('errors.role_id.0', 'El sistema debe conservar al menos un administrador activo.');
    $this->patchJson(route('admin.usuarios.estado', $admin), ['is_active' => false])
        ->assertUnprocessable()->assertJsonPath('errors.is_active.0', 'El sistema debe conservar al menos un administrador activo.');

    expect($admin->hasRole('administrador'))->toBeTrue();
    $this->assertDatabaseHas($admin, ['is_active' => true]);
});

test('vuelve a comprobar al actor antes de ejecutar un cambio administrativo pendiente', function (string $revocacion) {
    $admin = cuentaUsuarios('administrador');
    $otroAdmin = cuentaUsuarios('administrador');
    $rolSolicitante = rolUsuarios('solicitante');
    if ($revocacion === 'rol') {
        app(CambiarRolUsuario::class)->execute($otroAdmin, $admin, $rolSolicitante->id);
    } else {
        app(CambiarEstadoUsuario::class)->execute($otroAdmin, $admin, false);
    }

    expect(fn () => app(CambiarRolUsuario::class)->execute($admin, $otroAdmin, $rolSolicitante->id))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(CambiarEstadoUsuario::class)->execute($admin, $otroAdmin, false))
        ->toThrow(AuthorizationException::class);

    expect($otroAdmin->hasRole('administrador'))->toBeTrue();
    $this->assertDatabaseHas($otroAdmin, ['is_active' => true]);
})->with(['rol', 'estado']);

test('activa y desactiva cuentas conservando su rol y empleado', function () {
    $admin = cuentaUsuarios('administrador');
    $empleado = empleadoUsuarios();
    $usuario = cuentaUsuarios('comunicaciones', ['empleado_id' => $empleado->id]);
    $tokenAnterior = $usuario->getRememberToken();

    $this->actingAs($admin)->patch(route('admin.usuarios.estado', $usuario), ['is_active' => false])
        ->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');
    $this->assertDatabaseHas($usuario, ['is_active' => false, 'empleado_id' => $empleado->id]);
    expect($usuario->refresh()->getRememberToken())->not->toBe($tokenAnterior);
    $this->patch(route('admin.usuarios.estado', $usuario), ['is_active' => true])
        ->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

    $this->assertDatabaseHas($usuario, ['is_active' => true, 'empleado_id' => $empleado->id]);
    expect($usuario->roles()->pluck('nombre')->all())->toBe(['comunicaciones']);
});

test('no reactiva cuentas de empleados inactivos', function () {
    $admin = cuentaUsuarios('administrador');
    $empleado = empleadoUsuarios(estado: EstadoRegistro::Inactivo);
    $usuario = cuentaUsuarios('solicitante', ['is_active' => false, 'empleado_id' => $empleado->id]);

    $this->actingAs($admin)->patchJson(route('admin.usuarios.estado', $usuario), ['is_active' => true])
        ->assertUnprocessable()->assertJsonValidationErrors('is_active');

    $this->assertDatabaseHas($usuario, ['is_active' => false]);
});

test('revoca las sesiones guardadas en base de datos para que no se recuperen al reactivar', function () {
    config(['session.driver' => 'database']);
    $admin = cuentaUsuarios('administrador');
    $usuario = cuentaUsuarios('solicitante');
    DB::table('sessions')->insert([
        'id' => 'sesion-usuario',
        'user_id' => $usuario->id,
        'payload' => base64_encode(serialize([])),
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)->patch(route('admin.usuarios.estado', $usuario), ['is_active' => false])
        ->assertSessionHasNoErrors();
    $this->patch(route('admin.usuarios.estado', $usuario), ['is_active' => true])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('sessions', ['id' => 'sesion-usuario']);
    $this->assertDatabaseHas($usuario, ['is_active' => true]);
});

test('una cuenta inactiva no puede iniciar sesión con la contraseña correcta', function () {
    $usuario = cuentaUsuarios('solicitante', ['is_active' => false]);

    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('una sesión abierta pierde acceso si se desactiva la cuenta', function (string $ruta) {
    $usuario = cuentaUsuarios('comunicaciones');
    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->get(route($ruta))->assertOk();
    User::query()->whereKey($usuario->id)->update(['is_active' => false]);
    Auth::forgetGuards();

    $this->get(route($ruta))->assertRedirect(route('login'))->assertSessionHasErrors('email');

    $this->assertGuest();
})->with(['dashboard', 'organigrama.empleados.index', 'profile.edit']);

test('una cuenta desactivada durante el segundo factor no completa el inicio de sesión', function () {
    $usuario = User::factory()->withTwoFactor()->create();
    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));
    User::query()->whereKey($usuario->id)->update(['is_active' => false]);

    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect(route('login'))
        ->assertSessionMissing('login.id');

    $this->assertGuest();
});

test('conserva las cuentas administradas aunque se intente borrarlas desde el perfil', function (string $tipo) {
    $atributos = $tipo === 'empleado' ? ['empleado_id' => empleadoUsuarios()->id] : [];
    $usuario = cuentaUsuarios($tipo === 'empleado' ? 'solicitante' : 'administrador', $atributos);

    $this->actingAs($usuario)->delete(route('profile.destroy'), ['password' => 'password'])->assertForbidden();

    $this->assertModelExists($usuario);
    $this->assertAuthenticatedAs($usuario);
})->with(['empleado', 'administrador']);

test('conserva la cuenta si falla el correo y permite reenviar sin duplicarla', function () {
    $admin = cuentaUsuarios('administrador');
    $empleado = empleadoUsuarios([correoUsuarios('empleado@example.org')]);
    Event::listen(NotificationSending::class, function (): never {
        throw new TransportException('Fallo de transporte simulado');
    });

    $this->actingAs($admin)->post(route('admin.usuarios.store'), ['empleado_id' => $empleado->id])
        ->assertRedirect(route('admin.usuarios.index', ['q' => 'empleado@example.org']))
        ->assertInertiaFlash('toast.type', 'error');

    $usuario = $empleado->user()->sole();
    $this->assertDatabaseCount(User::class, 2);
    expect($usuario->hasRole('solicitante'))->toBeTrue();

    $this->post(route('admin.usuarios.restablecer', $usuario))->assertInertiaFlash('toast.message', 'Espera un momento antes de volver a enviar el enlace.');

    $this->travel(61)->seconds();
    Notification::fake();

    $this->post(route('admin.usuarios.restablecer', $usuario))->assertInertiaFlash('toast.type', 'success');

    Notification::assertSentTo($usuario, ResetPassword::class);
    $this->assertDatabaseCount(User::class, 2);
});

test('el alta pública conserva el rol solicitante y reserva los correos elegibles de empleados', function () {
    empleadoUsuarios([correoUsuarios('institucional@example.org', 'institucional', false)]);
    $datos = ['name' => 'Registro público', 'password' => 'password', 'password_confirmation' => 'password'];

    $this->postJson(route('register.store'), [...$datos, 'email' => 'Institucional@Example.org'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->post(route('register.store'), [
        ...$datos,
        'email' => 'Publico@Example.org',
        'role_id' => rolUsuarios('administrador')->id,
    ])->assertSessionHasNoErrors();

    $usuario = User::query()->where('email', 'publico@example.org')->sole();
    expect($usuario->roles()->pluck('nombre')->all())->toBe(['solicitante']);
    expect($usuario->empleado_id)->toBeNull();
});

test('el perfil no permite ocupar un correo elegible de otro empleado', function () {
    empleadoUsuarios([correoUsuarios('institucional@example.org')]);
    $usuario = cuentaUsuarios('solicitante');

    $this->actingAs($usuario)->patchJson(route('profile.update'), [
        'name' => $usuario->name, 'email' => 'Institucional@example.org',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');

    $this->assertDatabaseHas($usuario, ['email' => $usuario->email]);
});

test('los seeders preservan permisos ajenos y limitan los permisos de usuarios al rol administrador', function () {
    $comunicaciones = rolUsuarios('comunicaciones');
    $personalizado = Permission::query()->create(['nombre' => 'personalizado.ver']);
    $permisoUsuarios = Permission::query()->where('nombre', 'usuarios.ver')->firstOrFail();
    $comunicaciones->permissions()->attach([$personalizado->id, $permisoUsuarios->id]);

    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);
    $this->seed([AccessControlSeeder::class, ModuloSeeder::class]);

    expect($comunicaciones->permissions()->pluck('nombre')->all())->toContain('personalizado.ver')->not->toContain('usuarios.ver');
    expect($permisoUsuarios->roles()->pluck('nombre')->all())->toBe(['administrador']);
    $this->assertDatabaseHas('modulos', ['ruta' => 'admin.usuarios.index', 'permission_id' => $permisoUsuarios->id]);
});

test('el seeder concede al administrador solo permisos de consulta de trabajos', function (): void {
    $administrador = rolUsuarios(Role::ADMINISTRADOR);
    $consulta = ['trabajos.ver', 'trabajos.ver_todos'];
    $permisosOperativos = Permission::query()->whereIn('nombre', [
        'trabajos.asignar',
        'trabajos.reasignar',
        'trabajos.gestionar',
        'trabajos.ejecutar',
        'trabajos.cancelar',
    ])->pluck('id')->all();

    expect($permisosOperativos)->toHaveCount(5);
    expect($administrador->permissions()->where('nombre', 'like', 'trabajos.%')->orderBy('nombre')->pluck('nombre')->all())
        ->toBe($consulta);

    $permisoPersonalizado = Permission::query()->create(['nombre' => 'personalizado.ver']);
    $administrador->permissions()->attach([...$permisosOperativos, $permisoPersonalizado->id]);

    $this->seed(AccessControlSeeder::class);

    expect($administrador->permissions()->where('nombre', 'like', 'trabajos.%')->orderBy('nombre')->pluck('nombre')->all())
        ->toBe($consulta);
    expect($administrador->permissions()->whereKey($permisoPersonalizado->id)->exists())->toBeTrue();
});
