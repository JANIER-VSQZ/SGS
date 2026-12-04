<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Services\Solicitudes\Iniciativas\DatosIniciativa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, DatosIniciativa $datos): Response
    {
        $puedeVerSolicitudes = Gate::allows('solicitudes.ver_propias')
            && Gate::allows('viewAny', IniciativaComunicacional::class);
        
        $solicitudesRecientes = [];

        if ($puedeVerSolicitudes) {
            $solicitudesRecientes = IniciativaComunicacional::query()
                ->solicitudes()
                ->whereRelation('solicitud','solicitante_id', $request->user()->id)
                ->with('trabajos.tipoServicio:id,nombre')
                ->latest()
                ->orderByDesc('id')
                ->limit(3)
                ->get(['id', 'codigo', 'nombre_actividad'])
                ->map(fn (IniciativaComunicacional $iniciativa): array => [
                    'codigo' => $iniciativa->codigo,
                    'nombre_actividad' => $iniciativa->nombre_actividad,
                    'trabajos' => $iniciativa->trabajos->map(
                        fn (TrabajoComunicacional $trabajo): array => $datos->trabajoBasico($trabajo),
                    )->all(),
                ])->all();
        }

        return Inertia::render('dashboard', [
            'puedeVerSolicitudes' => $puedeVerSolicitudes,
            'solicitudesRecientes' => $solicitudesRecientes,
        ]);
    }
}
