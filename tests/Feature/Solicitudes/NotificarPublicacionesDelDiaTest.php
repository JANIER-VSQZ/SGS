<?php

declare(strict_types=1);

use App\Models\Role;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\Solicitudes\SolicitudesSeeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->travelTo(Date::parse('2027-03-18 08:00:00'));
    $this->seed([AccessControlSeeder::class, SolicitudesSeeder::class]);
    config([
        'mail.default' => 'array',
        'queue.connections.database.connection' => null,
    ]);
});

function usuarioParaResumenDePublicaciones(): User
{
    $rol = Role::query()->where('nombre', Role::COMUNICACIONES)->sole();

    return User::factory()->hasAttached($rol, [], 'roles')->create();
}

function publicacionParaResumen(
    TrabajoComunicacional $trabajo,
    string $entregable,
    string $fecha,
): Publicacion {
    return Publicacion::factory()->programada()
        ->for(EntregableTrabajo::factory()->for($trabajo, 'trabajo')->paraPublicacion()->state([
            'nombre' => $entregable,
        ]), 'entregable')
        ->create(['fecha_programada' => $fecha]);
}

test('el worker envía un resumen diario por responsable principal con sus publicaciones agrupadas', function (): void {
    $responsable = usuarioParaResumenDePublicaciones();
    $otroResponsable = usuarioParaResumenDePublicaciones();
    $colaborador = usuarioParaResumenDePublicaciones();
    $iniciativa = IniciativaComunicacional::factory()->conSolicitud()->create();
    $fabrica = TrabajoComunicacional::factory()->for($iniciativa, 'iniciativa')->aceptado();
    $video = $fabrica->create(['titulo' => 'Video de la feria']);
    $grafico = $fabrica->terminado()->create(['titulo' => 'Arte de la convocatoria']);
    $otroTrabajo = $fabrica->create(['titulo' => 'Difusión del taller']);
    $cancelado = $fabrica->cancelado()->create(['titulo' => 'Trabajo cancelado']);

    $asignaciones = AsignacionTrabajo::factory()->principal();
    $asignaciones->for($video, 'trabajo')->for($responsable, 'usuario')->create();
    $asignaciones->for($grafico, 'trabajo')->for($responsable, 'usuario')->create();
    $asignaciones->for($otroTrabajo, 'trabajo')->for($otroResponsable, 'usuario')->create();
    $asignaciones->for($cancelado, 'trabajo')->for($responsable, 'usuario')->create();
    AsignacionTrabajo::factory()->colaborador()->for($video, 'trabajo')->for($colaborador, 'usuario')->create();

    publicacionParaResumen($video, 'Corte principal', '2027-03-18 09:00:00')
        ->responsable()->associate($colaborador)->saveOrFail();
    publicacionParaResumen($video, 'Corte vertical', '2027-03-18 11:30:00');
    publicacionParaResumen($grafico, 'Arte cuadrado', '2027-03-18 23:59:59');
    publicacionParaResumen($otroTrabajo, 'Aviso del taller', '2027-03-18 12:00:00');
    publicacionParaResumen($video, 'Publicación de mañana', '2027-03-19 00:00:00');
    publicacionParaResumen($cancelado, 'Publicación de trabajo cancelado', '2027-03-18 15:00:00');

    $transporte = Mail::mailer('array')->getSymfonyTransport();

    $this->artisan('publicaciones:notificar-del-dia')->assertSuccessful();
    $this->artisan('publicaciones:notificar-del-dia')->assertSuccessful();
    $this->assertDatabaseCount('avisos_publicaciones_diarias', 2);
    $this->assertDatabaseCount('jobs', 2);

    $this->artisan('queue:work', [
        'connection' => 'database',
        '--queue' => 'default',
        '--stop-when-empty' => true,
        '--sleep' => 0,
    ])->assertSuccessful();

    expect($transporte->messages())->toHaveCount(2);
    $correos = $transporte->messages()->mapWithKeys(function ($entregado): array {
        $mensaje = $entregado->getOriginalMessage();

        return [$mensaje->getTo()[0]->getAddress() => $mensaje];
    });
    expect($correos->keys()->all())->toEqualCanonicalizing([$responsable->email, $otroResponsable->email]);

    $contenido = $correos[$responsable->email]->getHtmlBody();
    expect($contenido)
        ->toContain('Trabajo: Video de la feria', 'Trabajo: Arte de la convocatoria', 'Corte principal', 'Corte vertical', 'Arte cuadrado')
        ->not->toContain('Trabajo: Difusión del taller', 'Publicación de mañana', 'Trabajo cancelado');
    expect(substr_count($contenido, 'Trabajo: Video de la feria'))->toBe(1);
    expect($correos[$otroResponsable->email]->getHtmlBody())
        ->toContain('Trabajo: Difusión del taller')
        ->not->toContain('Trabajo: Video de la feria');

    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 0);
});

test('el resumen omite publicaciones reprogramadas después del encolado', function (): void {
    $responsable = usuarioParaResumenDePublicaciones();
    $trabajo = TrabajoComunicacional::factory()->aceptado()
        ->for(IniciativaComunicacional::factory()->conPlanificacion(), 'iniciativa')
        ->create();
    AsignacionTrabajo::factory()->principal()->for($trabajo, 'trabajo')->for($responsable, 'usuario')->create();
    $publicacion = publicacionParaResumen($trabajo, 'Video institucional', '2027-03-18 09:00:00');
    $transporte = Mail::mailer('array')->getSymfonyTransport();

    $this->artisan('publicaciones:notificar-del-dia')->assertSuccessful();
    $this->assertDatabaseCount('jobs', 1);

    $publicacion->update(['fecha_programada' => '2027-03-19 09:00:00']);
    $this->artisan('queue:work', [
        'connection' => 'database',
        '--queue' => 'default',
        '--once' => true,
    ])->assertSuccessful();

    expect($transporte->messages())->toHaveCount(0);
    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 0);
});
