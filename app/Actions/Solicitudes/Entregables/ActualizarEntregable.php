<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Entregables;

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\Iniciativas\AlmacenamientoAdjuntos;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActualizarEntregable
{
    public function __construct(
        private readonly OperacionEntregable $operacion,
        private readonly AlmacenamientoAdjuntos $archivos,
    ) {}

    /** @param array<string, mixed> $datos Datos validados por UpdateEntregableRequest. */
    public function execute(
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        User $actor,
        array $datos,
        int $version,
    ): void {
        DB::transaction(function () use ($trabajo, $entregable, $actor, $datos, $version): void {
            [$actor, $iniciativa, $trabajo] = $this->operacion->bloquearTrabajo($trabajo, $actor);
            $entregable = $this->operacion->bloquearEntregable($trabajo, $entregable, $actor, 'update');
            $this->operacion->validarVersion($iniciativa, $version);

            $campos = $this->operacion->camposEntregable($datos);
            $nuevos = $datos['archivos'] ?? [];
            $bajas = array_values(array_unique(array_map('intval', $datos['archivos_eliminados'] ?? [])));
            $impreso = $this->operacion->tieneDatosImpresion($entregable);
            $entregado = $this->operacion->tieneDatosEntrega($entregable);

            if ($entregable->requiereImpresion() && ! $campos['se_imprime'] && $impreso) {
                throw ValidationException::withMessages(['se_imprime' => 'El entregable ya tiene datos de impresión.']);
            }

            if ($entregable->requiereEntrega() && ! $campos['se_entrega'] && $entregado) {
                throw ValidationException::withMessages(['se_entrega' => 'El entregable ya tiene datos de entrega.']);
            }

            if ($entregable->requierePublicacion() && ! $campos['se_publica']
                && $this->operacion->tienePublicacionesSinCancelar($entregable)) {
                throw ValidationException::withMessages([
                    'se_publica' => 'Hay publicaciones registradas que impiden quitar este destino.',
                ]);
            }

            if (($nuevos !== [] || $bajas !== [])
                && ($impreso || $entregado || $entregable->publicaciones()->publicadas()->exists())) {
                throw ValidationException::withMessages([
                    'archivos' => 'Los archivos se conservan después de imprimir, entregar o publicar el producto.',
                ]);
            }

            $this->operacion->validarAdjuntos($trabajo, $entregable, $nuevos, $bajas);
            $antes = $entregable->getAttributes();
            $entregable->fill($campos);
            $cambios = $entregable->getDirty();

            if ($cambios === [] && $nuevos === [] && $bajas === []) {
                return;
            }

            if ($cambios !== []) {
                $this->operacion->guardar($entregable);
            }

            $this->operacion->retirarAdjuntos($entregable, $bajas);
            $agregados = $this->archivos->adjuntarAEntregable($entregable, $actor, $nuevos);
            $cambiosVisibles = Arr::except($cambios, ['descripcion', 'observaciones']);

            $this->operacion->registrarEvento(
                $trabajo,
                $actor,
                $entregable,
                'entregable_actualizado',
                'Se actualizó un entregable.',
                Arr::only($antes, array_keys($cambiosVisibles)),
                [
                    ...$cambiosVisibles,
                    'campos_modificados' => array_keys($cambios),
                    'adjuntos_retirados' => $bajas,
                    'adjuntos_agregados' => $agregados,
                ],
            );
        });
    }
}
