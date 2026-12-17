<?php

declare(strict_types=1);

use App\Models\Role;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Notifications\Solicitudes\TrabajoProximoAVencer;
use App\Notifications\Solicitudes\TrabajoVencido;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed([AccessControlSeeder::class, SolicitudesSeeder::class]);
    config(['queue.connections.database.connection' => null]);
});

function responsableParaAvisosVencimiento(): User
{
    return User::factory()->hasAttached(
        Role::query()->where('nombre', Role::COMUNICACIONES)->sole(),
        [],
        'roles',
    )->create();
}

test('encola una vez cada tipo de aviso para un plazo y prioriza la fecha acordada', function (): void {
    $ahora = Date::parse('2027-03-20 10:00:00');
    $this->travelTo($ahora);
    $responsable = responsableParaAvisosVencimiento();
    $iniciativa = IniciativaComunicacional::factory()->conPlanificacion()->create();
    $fabrica = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->aceptado();
    $trabajo = $fabrica->create([
        'fecha_entrega_solicitada' => $ahora->copy()->subDay(),
        'fecha_entrega_acordada' => $ahora->copy()->addDay(),
    ]);
    $asignaciones = AsignacionTrabajo::factory()->for($responsable, 'usuario');
    $asignaciones->for($trabajo, 'trabajo')->create();
    $asignaciones->for($fabrica->create(), 'trabajo')->desasignada()->create();

    Notification::fake();

    $this->artisan('trabajos:notificar-vencidos')->assertSuccessful();
    $this->artisan('trabajos:notificar-vencimientos', ['--proximos' => true])->assertSuccessful();
    $this->artisan('trabajos:notificar-vencimientos', ['--proximos' => true])->assertSuccessful();

    Notification::assertSentTo($responsable, TrabajoProximoAVencer::class);
    Notification::assertCount(1);

    $this->travelTo($ahora->copy()->addDay()->addSecond());
    $this->artisan('trabajos:notificar-vencidos')->assertSuccessful();
    $this->artisan('trabajos:notificar-vencidos')->assertSuccessful();

    Notification::assertSentTo($responsable, TrabajoVencido::class);
    Notification::assertCount(2);
    $this->assertDatabaseCount('avisos_vencimiento_trabajo', 2);
});

test('el worker omite el recordatorio cuando el plazo se reprograma después del encolado', function (): void {
    $ahora = Date::parse('2027-03-20 10:00:00');
    $this->travelTo($ahora);
    $responsable = responsableParaAvisosVencimiento();
    $trabajo = TrabajoComunicacional::factory()
        ->for(IniciativaComunicacional::factory()->conSolicitud(), 'iniciativa')
        ->aceptado()->create([
            'fecha_entrega_solicitada' => $ahora->copy()->addHour(),
            'fecha_entrega_acordada' => null,
        ]);
    AsignacionTrabajo::factory()->for($responsable, 'usuario')->for($trabajo, 'trabajo')->create();
    $transporte = Mail::mailer('array')->getSymfonyTransport();

    $this->artisan('trabajos:notificar-vencimientos', ['--proximos' => true])->assertSuccessful();
    $this->assertDatabaseCount('jobs', 1);

    $trabajo->forceFill(['fecha_entrega_acordada' => $ahora->copy()->addDays(2)])->saveOrFail();
    $this->artisan('queue:work', [
        'connection' => 'database',
        '--queue' => 'default',
        '--once' => true,
    ])->assertSuccessful();

    expect($transporte->messages())->toHaveCount(0);
    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 0);
});
