<?php

namespace App\Http\Controllers\Organigrama;

use App\Http\Controllers\Controller;
use App\Models\Organigrama\Cargo;
use App\Models\Organigrama\Departamento;
use App\Models\Organigrama\Empleado;
use App\Models\Organigrama\Puesto;
use App\Services\Organigrama\CumpleanosService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(CumpleanosService $cumpleanos): View
    {
        return view('organigrama::dashboard', ['indicadores' => [
            ['people', 'Empleados activos', Empleado::activos()->count()],
            ['building', 'Departamentos', Departamento::count()],
            ['briefcase', 'Cargos', Cargo::count()],
            ['position', 'Puestos', Puesto::count()],
            ['assignment', 'Vacantes activas', Puesto::activos()->whereDoesntHave('asignacionVigente')->count()],
        ], 'cumpleanos' => array_slice($cumpleanos->proximos(), 0, 5)]);
    }
}
