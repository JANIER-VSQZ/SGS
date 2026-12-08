<?php

declare(strict_types=1);

namespace App\Http\Controllers\Solicitudes;

use App\Actions\Solicitudes\Entregables\ActualizarEntregable;
use App\Actions\Solicitudes\Entregables\EliminarEntregable;
use App\Actions\Solicitudes\Entregables\RegistrarEntrega;
use App\Actions\Solicitudes\Entregables\RegistrarEntregable;
use App\Actions\Solicitudes\Entregables\RegistrarImpresion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Entregables\EliminarEntregableRequest;
use App\Http\Requests\Solicitudes\Entregables\RegistrarEntregaRequest;
use App\Http\Requests\Solicitudes\Entregables\RegistrarImpresionRequest;
use App\Http\Requests\Solicitudes\Entregables\StoreEntregableRequest;
use App\Http\Requests\Solicitudes\Entregables\UpdateEntregableRequest;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Services\Solicitudes\Iniciativas\AlmacenamientoAdjuntos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EntregableTrabajoController extends Controller
{
    public function store(
        StoreEntregableRequest $request,
        TrabajoComunicacional $trabajo,
        RegistrarEntregable $registrar,
    ): RedirectResponse {
        $datos = $request->validated();
        $registrar->execute($trabajo, $request->user(), $datos, (int) $datos['version']);

        return $this->volver($trabajo, 'Se registró el entregable.');
    }

    public function update(
        UpdateEntregableRequest $request,
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        ActualizarEntregable $actualizar,
    ): RedirectResponse {
        $datos = $request->validated();
        $actualizar->execute($trabajo, $entregable, $request->user(), $datos, (int) $datos['version']);

        return $this->volver($trabajo, 'Se actualizó el entregable.');
    }

    public function destroy(
        EliminarEntregableRequest $request,
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        EliminarEntregable $eliminar,
    ): RedirectResponse {
        $eliminar->execute($trabajo, $entregable, $request->user(), (int) $request->validated('version'));

        return $this->volver($trabajo, 'Se eliminó el entregable.');
    }

    public function impresion(
        RegistrarImpresionRequest $request,
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        RegistrarImpresion $registrar,
    ): RedirectResponse {
        $datos = $request->validated();

        $registrar->execute(
            $trabajo,
            $entregable,
            $request->user(),
            (int) $datos['cantidad_impresiones'],
            Date::parse($datos['fecha_impresion'], config('app.timezone')),
            (int) $datos['version'],
            $datos['motivo'] ?? null,
        );

        return $this->volver($trabajo, 'Se guardó la impresión.');
    }

    public function entrega(
        RegistrarEntregaRequest $request,
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        RegistrarEntrega $registrar,
    ): RedirectResponse {
        $datos = $request->validated();

        $registrar->execute(
            $trabajo,
            $entregable,
            $request->user(),
            Date::parse($datos['fecha_entrega'], config('app.timezone')),
            (int) $datos['version'],
        );

        return $this->volver($trabajo, 'Se registró la entrega.');
    }

    public function descargar(
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        int $adjunto,
        AlmacenamientoAdjuntos $archivos,
    ): StreamedResponse|RedirectResponse {
        abort_unless($entregable->trabajo_id === $trabajo->id, 404);

        return $this->abrirAdjunto($entregable, $adjunto, 'descargar', $archivos);
    }

    public function descargarParaSolicitante(
        IniciativaComunicacional $iniciativa,
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        int $adjunto,
        AlmacenamientoAdjuntos $archivos,
    ): StreamedResponse|RedirectResponse {
        abort_unless(
            $trabajo->iniciativa_id === $iniciativa->id
                && $entregable->trabajo_id === $trabajo->id,
            404,
        );

        return $this->abrirAdjunto($entregable, $adjunto, 'descargarParaSolicitante', $archivos);
    }

    private function abrirAdjunto(
        EntregableTrabajo $entregable,
        int $adjunto,
        string $habilidad,
        AlmacenamientoAdjuntos $archivos,
    ): StreamedResponse|RedirectResponse {
        $asociacion = $entregable->asociacionesArchivos()
            ->with('archivo')
            ->findOrFail($adjunto);
        Gate::authorize($habilidad, [$entregable, $asociacion]);

        $archivo = $asociacion->archivo;

        if (! $archivo->esArchivoExterno()) {
            return $archivos->descargar($archivo);
        }

        $url = $archivo->url_externa;

        abort_unless(
            is_string($url) && Validator::make(
                ['url' => $url],
                ['url' => ['required', 'url:http,https', 'max:2048']],
            )->passes(),
            404,
        );

        return redirect()->away($url, 302, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function volver(TrabajoComunicacional $trabajo, string $mensaje): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $mensaje]);

        return back(fallback: route('trabajos.show', ['trabajo' => $trabajo->codigo]));
    }
}
