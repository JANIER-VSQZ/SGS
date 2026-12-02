<?php

namespace App\Http\Controllers\Organigrama;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organigrama\OrganigramaRequest;
use App\Services\Organigrama\GeneradorOrganigramaService;
use App\Services\Organigrama\OpcionesAdministrativas;
use Illuminate\View\View;

class OrganigramaController extends Controller
{
    public function index(OrganigramaRequest $request, GeneradorOrganigramaService $generador, OpcionesAdministrativas $opciones): View
    {
        return $this->mostrar($request->validated(), $generador, $opciones, publico: true);
    }

    public function estructura(OrganigramaRequest $request, GeneradorOrganigramaService $generador, OpcionesAdministrativas $opciones): View
    {
        return $this->mostrar($request->validated(), $generador, $opciones, publico: false);
    }

    /** @param array<string, mixed> $filtros */
    private function mostrar(array $filtros, GeneradorOrganigramaService $generador, OpcionesAdministrativas $opciones, bool $publico): View
    {
        $datos = $generador->generar(
            $filtros['fecha'] ?? today()->toDateString(),
            isset($filtros['departamento_id']) ? (int) $filtros['departamento_id'] : null,
            isset($filtros['nivel']) ? (int) $filtros['nivel'] : null,
            ! $publico && isset($filtros['puesto_id']) ? (int) $filtros['puesto_id'] : null,
            publico: $publico,
        );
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
}
