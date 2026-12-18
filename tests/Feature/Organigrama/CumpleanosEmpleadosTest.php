<?php

declare(strict_types=1);

use App\Models\Organigrama\Empleado;
use App\Notifications\Organigrama\CumpleanosEmpleados;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Notification;

test('felicita a quienes cumplen años y avisa al resto una vez al día', function (): void {
    $this->travelTo(Date::parse('2027-02-28 08:00:00'));
    config(['queue.connections.database.connection' => null]);

    $fabrica = Empleado::factory()->withoutAfterCreating();

    $ana = $fabrica->create([
        'nombres' => 'Ana',
        'apellidos' => 'Prueba',
        'fecha_nacimiento' => '1996-02-29',
    ]);
    $ana->correos()->create([
        'correo' => fake()->unique()->safeEmail(),
        'tipo' => 'institucional',
        'es_principal' => true,
    ]);

    $beatriz = $fabrica->create([
        'nombres' => 'Beatriz',
        'apellidos' => 'Prueba',
        'fecha_nacimiento' => '1994-02-28',
    ]);
    $beatriz->correos()->create([
        'correo' => fake()->unique()->safeEmail(),
        'tipo' => 'institucional',
        'es_principal' => true,
    ]);

    $sinPrincipal = $fabrica->create(['fecha_nacimiento' => '1996-05-01']);
    $sinPrincipal->correos()->create([
        'correo' => fake()->unique()->safeEmail(),
        'tipo' => 'institucional',
        'es_principal' => false,
    ]);

    $inactivo = $fabrica->inactivo()->create([
        'nombres' => 'Carlos',
        'apellidos' => 'Prueba',
        'fecha_nacimiento' => '1995-02-28',
    ]);
    $inactivo->correos()->create([
        'correo' => fake()->unique()->safeEmail(),
        'tipo' => 'personal',
        'es_principal' => true,
    ]);

    $destinataria = $fabrica->create(['fecha_nacimiento' => '1996-12-04']);
    $correoPrincipal = fake()->unique()->safeEmail();
    $destinataria->correos()->createMany([
        ['correo' => $correoPrincipal, 'tipo' => 'personal', 'es_principal' => true],
        ['correo' => fake()->unique()->safeEmail(), 'tipo' => 'institucional', 'es_principal' => false],
    ]);

    Notification::fake();

    $this->artisan('organigrama:notificar-cumpleanos')
        ->expectsOutput('Avisos de cumpleaños encolados: 3')
        ->assertSuccessful();
    $this->artisan('organigrama:notificar-cumpleanos')
        ->expectsOutput('Avisos de cumpleaños encolados: 0')
        ->assertSuccessful();

    expect($destinataria->routeNotificationForMail())->toBe(strtolower($correoPrincipal));

    Notification::assertSentTo(
        $destinataria,
        CumpleanosEmpleados::class,
        fn (CumpleanosEmpleados $aviso, array $canales): bool => $canales === ['mail']
            && $aviso->toMail($destinataria)->introLines === [
                'Hoy celebramos el cumpleaños de:',
                'Ana Prueba',
                'Beatriz Prueba',
                'Les deseamos un feliz cumpleaños.',
            ],
    );
    foreach ([$ana, $beatriz] as $cumpleanero) {
        Notification::assertSentTo(
            $cumpleanero,
            CumpleanosEmpleados::class,
            function (CumpleanosEmpleados $aviso, array $canales) use ($cumpleanero): bool {
                $mensaje = $aviso->toMail($cumpleanero);

                return $canales === ['mail']
                    && $mensaje->subject === '¡Feliz cumpleaños! | SGS ASONOG'
                    && $mensaje->greeting === 'Hola, '.$cumpleanero->nombre_completo
                    && $mensaje->introLines === [
                        'Hoy es tu cumpleaños y en ASONOG queremos felicitarte.',
                        'Te deseamos un día lleno de alegría. ¡Disfruta tu celebración!',
                    ];
            },
        );
    }

    Notification::assertNotSentTo($sinPrincipal, CumpleanosEmpleados::class);
    Notification::assertNotSentTo($inactivo, CumpleanosEmpleados::class);
    Notification::assertSentTimes(CumpleanosEmpleados::class, 3);
    $this->assertDatabaseCount('avisos_cumpleanos_empleados', 3);
});
