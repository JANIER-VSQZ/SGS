<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Entregables\Publicaciones;

use App\Actions\Solicitudes\Entregables\OperacionEntregable;
use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ConfirmarPublicacion
{
    public function __construct(
        private readonly OperacionEntregable $operacion,
        private readonly OperacionPublicacion $publicaciones,
    ) {}

    public function execute(
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        int $publicacionId,
        User $actor,
        CarbonInterface $fecha,
        string $url,
        int $version,
    ): void {
        DB::transaction(function () use ($trabajo, $entregable, $publicacionId, $actor, $fecha, $url, $version): void {
            [$actor, $iniciativa, $trabajo] = $this->operacion->bloquearTrabajo($trabajo, $actor);
            $entregable = $this->operacion->bloquearEntregable($trabajo, $entregable, $actor, 'gestionarPublicaciones');
            $this->operacion->validarVersion($iniciativa, $version);
            $this->publicaciones->validarDestino($entregable);
            $publicacion = $this->publicaciones->bloquearModificable($entregable, $publicacionId);

            $url = trim($url);
            Validator::make(
                ['url_publicacion' => $url],
                ['url_publicacion' => ['required', 'url:http,https', 'max:2048']],
            )->validate();

            $antes = $this->publicaciones->datosHistorial($publicacion);
            $publicacion->estado = EstadoPublicacion::PUBLICADA;
            $publicacion->fecha_publicacion = $this->operacion->fechaReal($fecha, 'fecha_publicacion');
            $publicacion->url_publicacion = $url;
            $publicacion->publicador()->associate($actor);
            $this->operacion->guardar($publicacion);

            $this->operacion->registrarEvento(
                $trabajo,
                $actor,
                $entregable,
                'publicacion_confirmada',
                'Se confirmó una publicación.',
                $antes,
                $this->publicaciones->datosHistorial($publicacion),
            );
        });
    }
}
