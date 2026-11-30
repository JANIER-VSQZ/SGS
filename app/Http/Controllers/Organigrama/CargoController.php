<?php

namespace App\Http\Controllers\Organigrama;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organigrama\CambiarEstadoRequest;
use App\Http\Requests\Organigrama\CargoRequest;
use App\Http\Requests\Organigrama\ListadoRequest;
use App\Models\Organigrama\Cargo;
use App\Services\Organigrama\ListadosAdministrativos;
use App\Services\Organigrama\RegistroOrganizacionalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CargoController extends Controller
{
    private const VISTA = ['recurso' => 'cargos', 'singular' => 'cargo'];

    public function index(ListadoRequest $request, ListadosAdministrativos $listados): View
    {
        $filtros = $request->validated();

        return view('organigrama::catalogos.index', self::VISTA + [
            'registros' => $listados->cargos($filtros)->paginate(15)->withQueryString(), 'filtros' => $filtros,
        ]);
    }

    public function create(): View
    {
        return view('organigrama::catalogos.form', self::VISTA + ['registro' => new Cargo]);
    }

    public function store(CargoRequest $request, RegistroOrganizacionalService $service): RedirectResponse
    {
        $cargo = $service->guardar(new Cargo, $request->validated());

        return to_route('organigrama.cargos.show', $cargo)->with('success', 'Cargo registrado correctamente.');
    }

    public function show(Cargo $cargo): View
    {
        return view('organigrama::catalogos.show', self::VISTA + [
            'registro' => $cargo,
            'puestos' => $cargo->puestos()->with(['cargo', 'departamento', 'asignacionVigente.empleado'])
                ->orderBy('codigo')->paginate(15)->withQueryString(),
        ]);
    }

    public function edit(Cargo $cargo): View
    {
        return view('organigrama::catalogos.form', self::VISTA + ['registro' => $cargo]);
    }

    public function update(CargoRequest $request, Cargo $cargo, RegistroOrganizacionalService $service): RedirectResponse
    {
        $service->guardar($cargo, $request->validated());

        return to_route('organigrama.cargos.show', $cargo)->with('success', 'Cargo actualizado correctamente.');
    }

    public function estado(CambiarEstadoRequest $request, Cargo $cargo, RegistroOrganizacionalService $service): RedirectResponse
    {
        $service->guardar($cargo, $request->validated());

        return to_route('organigrama.cargos.show', $cargo)->with('success', $cargo->estado->value === 'inactivo'
            ? 'Cargo desactivado.' : 'Cargo reactivado.');
    }
}
