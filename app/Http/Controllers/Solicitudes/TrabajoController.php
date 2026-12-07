<?php

namespace App\Http\Controllers\Solicitudes;

use App\Http\Controllers\Controller;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Services\Solicitudes\Iniciativas\AlmacenamientoAdjuntos;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrabajoController extends Controller
{
    public function descargar(
        TrabajoComunicacional $trabajo,
        int $adjunto,
        AlmacenamientoAdjuntos $archivos,
    ): StreamedResponse {
        $asociacion = $trabajo->asociacionesArchivos()
            ->with('archivo')
            ->findOrFail($adjunto);

        Gate::authorize('descargar', [$trabajo, $asociacion]);

        return $archivos->descargar($asociacion->archivo);
    }
}
