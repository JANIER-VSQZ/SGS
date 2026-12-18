<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\Solicitudes\ResumenPublicacionesDelDia;
use App\Services\Solicitudes\Entregables\PublicacionesProgramadasDelDia;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class NotificarPublicacionesDelDia extends Command implements Isolatable
{
    protected $signature = 'publicaciones:notificar-del-dia';

    protected $description = 'Encola el resumen diario de publicaciones para los responsables principales de los trabajos';

    protected $isolated = true;

    public function handle(PublicacionesProgramadasDelDia $publicaciones): int
    {
        $cola = Queue::connection('database');

        if (! $cola instanceof DatabaseQueue || $cola->getDatabase() !== DB::connection()) {
            $this->error('La cola database debe usar la misma conexión de base de datos que el SGS.');

            return self::FAILURE;
        }

        $hoy = today();
        $fecha = $hoy->toDateString();
        $responsables = $publicaciones->responsables($hoy)
            ->whereNotExists(function (Builder $aviso) use ($fecha): void {
                $aviso->selectRaw('1')
                    ->from('avisos_publicaciones_diarias')
                    ->whereColumn('usuario_id', 'users.id')
                    ->where('fecha', $fecha);
            })
            ->lazyById(200);

        $encolados = 0;

        foreach ($responsables as $responsable) {
            if ($this->encolar($responsable, $fecha)) {
                $encolados++;
            }
        }

        $this->info("Resúmenes de publicaciones encolados: {$encolados}");

        return self::SUCCESS;
    }

    private function encolar(User $responsable, string $fecha): bool
    {
        try {
            DB::transaction(function () use ($responsable, $fecha): void {
                DB::table('avisos_publicaciones_diarias')->insert([
                    'usuario_id' => $responsable->id,
                    'fecha' => $fecha,
                    'encolado_en' => now(),
                ]);

                $responsable->notify((new ResumenPublicacionesDelDia($fecha))
                    ->onConnection('database')
                    ->beforeCommit());
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }
}
