<?php

namespace App\Http\Controllers\Organigrama;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organigrama\OrganigramaRequest;
use App\Services\GeneradorOrganigramaService;
use App\Services\OpcionesAdministrativas;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class OrganigramaController extends Controller
{
    public function index(OrganigramaRequest $request, GeneradorOrganigramaService $generador, OpcionesAdministrativas $opciones): View
    {
        $publico = $request->user()->cannot('empleados.gestionar');
        $filtros = $request->validated();
        $datos = $this->generarDatos($generador, $filtros, $publico);
        $nodoEnfocado = isset($filtros['puesto_id'])
            ? collect($datos['nodos'])->firstWhere('puesto_id', (int) $filtros['puesto_id'])
            : null;
        $niveles = collect($datos['niveles_disponibles'])->mapWithKeys(fn (int $nivel) => [$nivel => 'Hasta nivel '.$nivel]);
        if ($datos['nivel'] !== null && ! $niveles->has($datos['nivel'])) {
            $niveles->put($datos['nivel'], 'Hasta nivel '.$datos['nivel'].(empty($datos['nodos']) ? ' (sin puestos)' : ''));
        }

        return view('organigrama::organigrama.index', [
            'datos' => $datos, 'niveles' => $niveles->sortKeys(), 'nodoEnfocado' => $nodoEnfocado,
            'filtros' => $filtros, 'departamentos' => $opciones->departamentos(), 'publico' => $publico,
        ]);
    }

    public function datos(OrganigramaRequest $request, GeneradorOrganigramaService $generador): JsonResponse
    {
        $publico = $request->user()->cannot('empleados.gestionar');

        return response()->json($this->generarDatos($generador, $request->validated(), $publico))
            ->header('Cache-Control', 'private, no-store');
    }

    private function generarDatos(GeneradorOrganigramaService $generador, array $filtros, bool $publico): array
    {
        return $generador->generar(
            $filtros['fecha'] ?? today()->toDateString(),
            isset($filtros['departamento_id']) ? (int) $filtros['departamento_id'] : null,
            isset($filtros['nivel']) ? (int) $filtros['nivel'] : null,
            ! $publico && isset($filtros['puesto_id']) ? (int) $filtros['puesto_id'] : null,
            publico: $publico,
        );
    }
}
