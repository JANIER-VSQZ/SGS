<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Notifications\Solicitudes\TrabajoProximoAVencer;
use App\Notifications\Solicitudes\TrabajoVencido;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Consulta;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class NotificarTrabajosVencidos extends Command implements Isolatable
{
    private const string FECHA_LIMITE = 'COALESCE(trabajos_comunicacionales.fecha_entrega_acordada, trabajos_comunicacionales.fecha_entrega_solicitada)';

    protected $signature = 'trabajos:notificar-vencimientos {--proximos : Avisa de los plazos que vencen en las próximas 24 horas}';

    protected $aliases = ['trabajos:notificar-vencidos'];

    protected $description = 'Encola avisos de vencimiento para los responsables activos';

    protected $isolated = true;

    public function handle(): int
    {
        $cola = Queue::connection('database');

        if (! $cola instanceof DatabaseQueue || $cola->getDatabase() !== DB::connection()) {
            $this->error('La cola database debe usar la misma conexión de base de datos que el SGS.');

            return self::FAILURE;
        }

        $ahora = now()->startOfSecond();
        $proximos = (bool) $this->option('proximos');
        $tipo = $proximos ? 'proximo' : 'vencido';
        $asignaciones = AsignacionTrabajo::query()
            ->activas()
            ->whereHas('usuario', fn (Builder $usuario): Builder => $usuario->where('is_active', true))
            ->whereHas('trabajo', function (Builder $trabajo) use ($ahora, $proximos, $tipo): void {
                if ($proximos) {
                    $trabajo->disponiblesParaEjecucion()
                        ->whereRaw(self::FECHA_LIMITE.' > ? AND '.self::FECHA_LIMITE.' <= ?', [
                            $ahora,
                            $ahora->copy()->addDay(),
                        ]);
                } else {
                    $trabajo->conOrigenOperativo()->vencidos($ahora);
                }

                $trabajo->whereNotExists(function (Consulta $aviso) use ($tipo): void {
                    $aviso->selectRaw('1')
                        ->from('avisos_vencimiento_trabajo')
                        ->where('tipo', $tipo)
                        ->whereColumn('trabajo_id', 'trabajos_comunicacionales.id')
                        ->whereColumn('usuario_id', 'asignaciones_trabajo.usuario_id')
                        ->whereRaw('fecha_limite = '.self::FECHA_LIMITE);
                });
            })
            ->with(['trabajo.iniciativa', 'usuario'])
            ->lazyById(200);

        $encolados = 0;

        foreach ($asignaciones as $asignacion) {
            if ($this->encolar($asignacion, $tipo)) {
                $encolados++;
            }
        }

        $this->info("Avisos de vencimiento encolados: {$encolados}");

        return self::SUCCESS;
    }

    private function encolar(AsignacionTrabajo $asignacion, string $tipo): bool
    {
        $usuario = $asignacion->usuario;
        $trabajo = $asignacion->trabajo;
        $iniciativa = $trabajo?->iniciativa;

        if ($usuario === null || $trabajo === null || $iniciativa === null) {
            return false;
        }

        $fechaLimite = $trabajo->fechaLimite()->toDateTimeString();

        $notificacion = $tipo === 'proximo'
            ? new TrabajoProximoAVencer($trabajo, $iniciativa)
            : new TrabajoVencido(
                trabajoId: $trabajo->id,
                nombreActividad: $iniciativa->nombre_actividad,
                tituloTrabajo: $trabajo->titulo,
                fechaLimite: $fechaLimite,
                url: route('trabajos.show', ['trabajo' => $trabajo->codigo]),
            );
        $notificacion->onConnection('database')->beforeCommit();

        try {
            DB::transaction(function () use ($usuario, $trabajo, $fechaLimite, $notificacion, $tipo): void {
                DB::table('avisos_vencimiento_trabajo')->insert([
                    'trabajo_id' => $trabajo->id,
                    'usuario_id' => $usuario->id,
                    'fecha_limite' => $fechaLimite,
                    'encolado_en' => now(),
                    'tipo' => $tipo,
                ]);

                $usuario->notify($notificacion);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }
}
