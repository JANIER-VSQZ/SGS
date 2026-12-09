<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Iniciativas;

use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Services\Solicitudes\Iniciativas\AlmacenamientoAdjuntos;
use App\Services\Solicitudes\Iniciativas\CambiosSolicitud;
use Illuminate\Validation\ValidationException;

class GuardarAdjuntosIniciativa
{
    public function __construct(
        private readonly AlmacenamientoAdjuntos $archivos,
        private readonly IniciativaPolicy $policy,
        private readonly CambiosSolicitud $cambios,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<string>  $rutasNuevas
     * @return array<string, string>
     */
    public function execute(
        IniciativaComunicacional|TrabajoComunicacional $registro,
        User $usuario,
        array $datos,
        string $prefijo,
        array &$rutasNuevas,
        bool $reenvio,
    ): array {
        $eliminados = array_unique(array_map('intval', $datos['archivos_eliminados'] ?? []));
        if ($reenvio) {
            $originales = array_map('intval', array_column($datos['archivos'] ?? [], 'reemplaza_id'));
            if (count($originales) !== count(array_unique($originales)) || array_diff($originales, $eliminados) !== []) {
                throw ValidationException::withMessages([$prefijo.'archivos' => 'Cada reemplazo debe corresponder a un adjunto retirado de esta sección.']);
            }
        }

        foreach ($eliminados as $id) {
            $asociacion = $registro->asociacionesArchivos()->with('archivo')->find((int) $id);
            if ($asociacion === null || ($reenvio && $asociacion->es_interno) || ! $this->policy->verAdjunto($usuario, $asociacion)) {
                throw ValidationException::withMessages([$prefijo.'archivos_eliminados' => 'El adjunto seleccionado no está disponible en este registro.']);
            }

            $this->archivos->quitar($asociacion);
        }
        $reemplazos = [];
        foreach ($this->archivos->adjuntar($registro, $usuario, $datos['archivos'] ?? [], $rutasNuevas) as $original => $nuevo) {
            $reemplazos[$this->cambios->claveAdjunto($registro, $original)] = $this->cambios->claveAdjunto($registro, $nuevo);
        }

        return $reemplazos;
    }

    public function retirarNoInternos(TrabajoComunicacional $trabajo): void
    {
        foreach ($trabajo->asociacionesArchivos()->noInternos()->get() as $adjunto) {
            $this->archivos->quitar($adjunto);
        }
    }
}
