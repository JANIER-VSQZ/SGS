<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Entregables;

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrarEntrega
{
    public function __construct(private readonly OperacionEntregable $operacion) {}

    public function execute(
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        User $actor,
        CarbonInterface $fecha,
        int $version,
    ): void {
        DB::transaction(function () use ($trabajo, $entregable, $actor, $fecha, $version): void {
            [$actor, $iniciativa, $trabajo] = $this->operacion->bloquearTrabajo($trabajo, $actor);
            $entregable = $this->operacion->bloquearEntregable($trabajo, $entregable, $actor, 'registrarEntrega');
            $this->operacion->validarVersion($iniciativa, $version);

            if (! $entregable->requiereEntrega()) {
                throw ValidationException::withMessages(['se_entrega' => 'El entregable no requiere entrega directa.']);
            }

            if ($entregable->entregaRealizada()) {
                throw ValidationException::withMessages(['fecha_entrega' => 'La entrega ya fue registrada.']);
            }

            $this->operacion->validarAdjuntos($trabajo, $entregable, validarMinimos: true);

            if ($iniciativa->esSolicitud()
                && ! $entregable->asociacionesArchivos()->noInternos()
                    ->whereDoesntHave('versionSiguiente')->exists()) {
                throw ValidationException::withMessages([
                    'archivos' => 'Marca al menos un adjunto como compartible con el solicitante.',
                ]);
            }

            $campos = ['fecha_entrega', 'entregado_por'];
            $antes = Arr::only($entregable->getAttributes(), $campos);
            $entregable->fecha_entrega = $this->operacion->fechaReal($fecha, 'fecha_entrega');
            $entregable->entregador()->associate($actor);
            $this->operacion->guardar($entregable);

            $this->operacion->registrarEvento(
                $trabajo,
                $actor,
                $entregable,
                'entrega_registrada',
                'Se registró la entrega directa.',
                $antes,
                Arr::only($entregable->getAttributes(), $campos),
            );
        });
    }
}
