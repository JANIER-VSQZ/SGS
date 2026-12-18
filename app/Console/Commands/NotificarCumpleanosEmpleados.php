<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Organigrama\Empleado;
use App\Notifications\Organigrama\CumpleanosEmpleados;
use App\Services\Organigrama\CumpleanosService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Consulta;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class NotificarCumpleanosEmpleados extends Command implements Isolatable
{
    protected $signature = 'organigrama:notificar-cumpleanos';

    protected $description = 'Encola el aviso de los cumpleaños de hoy para el personal activo';

    protected $isolated = true;

    /**
     * Execute the console command.
     */
    public function handle(CumpleanosService $cumpleanos): int
    {
        $hoy = CarbonImmutable::instance(today());
        $nombres = $cumpleanos->nombresCumpleanosEn($hoy);

        if ($nombres === []) {
            $this->info('Hoy no hay cumpleaños del personal activo.');

            return self::SUCCESS;
        }

        $cola = Queue::connection('database');

        if (! $cola instanceof DatabaseQueue || $cola->getDatabase() !== DB::connection()) {
            $this->error('La cola database debe usar la misma conexion de base de datos que el SGS.');

            return self::FAILURE;
        }

        $fecha = $hoy->toDateString();
        $aviso = (new CumpleanosEmpleados($fecha, $nombres))
            ->onConnection('database')
            ->beforeCommit();

        $empleados = Empleado::query()->activos()
            ->whereHas('correos', fn (Builder $correos): Builder => $correos->where('es_principal', true))
            ->whereNotExists(function (Consulta $consulta) use ($fecha): void {
                $consulta->selectRaw('1')
                    ->from('avisos_cumpleanos_empleados')
                    ->whereColumn('empleado_id', 'empleados.id')
                    ->where('fecha', $fecha);
            })
            ->with('correos')
            ->lazyById(200);

        $encolados = 0;

        foreach ($empleados as $empleado) {
            if ($empleado->routeNotificationForMail() !== null && $this->encolar($empleado, $fecha, $aviso)) {
                $encolados++;
            }
        }

        $this->info("Avisos de cumpleaños encolados: {$encolados}");

        return self::SUCCESS;
    }

    private function encolar(Empleado $empleado, string $fecha, CumpleanosEmpleados $aviso): bool
    {
        try {
            DB::transaction(function () use ($empleado, $fecha, $aviso): void {
                DB::table('avisos_cumpleanos_empleados')->insert([
                    'empleado_id' => $empleado->id,
                    'fecha' => $fecha,
                    'encolado_en' => now(),
                ]);

                $empleado->notify($aviso);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }
}
