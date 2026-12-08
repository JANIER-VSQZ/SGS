<?php

declare(strict_types=1);

namespace App\Http\Controllers\Solicitudes;

use App\Actions\Solicitudes\Entregables\Publicaciones\ActualizarPublicacion;
use App\Actions\Solicitudes\Entregables\Publicaciones\CancelarPublicacion;
use App\Actions\Solicitudes\Entregables\Publicaciones\ConfirmarPublicacion;
use App\Actions\Solicitudes\Entregables\Publicaciones\RegistrarPublicacion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Entregables\CancelarPublicacionRequest;
use App\Http\Requests\Solicitudes\Entregables\ConfirmarPublicacionRequest;
use App\Http\Requests\Solicitudes\Entregables\StorePublicacionRequest;
use App\Http\Requests\Solicitudes\Entregables\UpdatePublicacionRequest;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;

class PublicacionController extends Controller
{
    public function store(
        StorePublicacionRequest $request,
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        RegistrarPublicacion $registrar,
    ): RedirectResponse {
        $datos = $request->validated();

        $registrar->execute(
            $trabajo, $entregable, $request->user(), $datos, (int) $datos['version'],
        );

        return $this->volver($trabajo, 'Se registró la publicación.');
    }

    public function update(
        UpdatePublicacionRequest $request,
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        int $publicacionId,
        ActualizarPublicacion $actualizar,
    ): RedirectResponse {
        $datos = $request->validated();

        $actualizar->execute(
            $trabajo, $entregable, $publicacionId, $request->user(), $datos, (int) $datos['version'],
        );

        return $this->volver($trabajo, 'Se actualizó la publicación.');
    }

    public function confirmar(
        ConfirmarPublicacionRequest $request,
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        int $publicacionId,
        ConfirmarPublicacion $confirmar,
    ): RedirectResponse {
        $datos = $request->validated();

        $confirmar->execute(
            $trabajo,
            $entregable,
            $publicacionId,
            $request->user(),
            Date::parse($datos['fecha_publicacion'], config('app.timezone')),
            $datos['url_publicacion'],
            (int) $datos['version'],
        );

        return $this->volver($trabajo, 'Se confirmó la publicación.');
    }

    public function cancelar(
        CancelarPublicacionRequest $request,
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        int $publicacionId,
        CancelarPublicacion $cancelar,
    ): RedirectResponse {
        $datos = $request->validated();

        $cancelar->execute(
            $trabajo,
            $entregable,
            $publicacionId,
            $request->user(),
            $datos['motivo'],
            (int) $datos['version'],
        );

        return $this->volver($trabajo, 'Se canceló la publicación.');
    }

    private function volver(TrabajoComunicacional $trabajo, string $mensaje): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $mensaje]);

        return back(fallback: route('trabajos.show', ['trabajo' => $trabajo->codigo]));
    }
}
