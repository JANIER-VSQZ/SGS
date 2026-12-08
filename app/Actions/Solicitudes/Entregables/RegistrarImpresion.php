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

class RegistrarImpresion
{
    public function __construct(private readonly OperacionEntregable $operacion) {}

    public function execute(
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        User $actor,
        int $cantidad,
        CarbonInterface $fecha,
        int $version,
        ?string $motivo = null,
    ): void {
        DB::transaction(function () use ($trabajo, $entregable, $actor, $cantidad, $fecha, $version, $motivo): void {
            [$actor, $iniciativa, $trabajo] = $this->operacion->bloquearTrabajo($trabajo, $actor);
            $entregable = $this->operacion->bloquearEntregable($trabajo, $entregable, $actor, 'registrarImpresion');
            $this->operacion->validarVersion($iniciativa, $version);

            if (! $entregable->requiereImpresion()) {
                throw ValidationException::withMessages(['se_imprime' => 'El entregable no requiere impresión.']);
            }

            if ($cantidad < 1 || $cantidad > 4_294_967_295) {
                throw ValidationException::withMessages(['cantidad_impresiones' => 'Indica una cantidad válida.']);
            }

            $correccion = $this->operacion->tieneDatosImpresion($entregable);
            $motivo = trim($motivo ?? '');

            if ($correccion && $motivo === '') {
                throw ValidationException::withMessages(['motivo' => 'Explica la corrección de la impresión.']);
            }

            $campos = ['cantidad_impresiones', 'fecha_impresion', 'impreso_por'];
            $antes = Arr::only($entregable->getAttributes(), $campos);
            $entregable->cantidad_impresiones = $cantidad;
            $entregable->fecha_impresion = $this->operacion->fechaReal($fecha, 'fecha_impresion');
            $entregable->impresor()->associate($actor);

            if (! $entregable->isDirty($campos)) {
                return;
            }

            $this->operacion->guardar($entregable);
            $this->operacion->registrarEvento(
                $trabajo,
                $actor,
                $entregable,
                $correccion ? 'impresion_corregida' : 'impresion_registrada',
                $correccion ? 'Se corrigió la impresión.' : 'Se registró la impresión.',
                $antes,
                [
                    ...Arr::only($entregable->getAttributes(), $campos),
                    ...($motivo !== '' ? ['motivo' => $motivo] : []),
                ],
            );
        });
    }
}
