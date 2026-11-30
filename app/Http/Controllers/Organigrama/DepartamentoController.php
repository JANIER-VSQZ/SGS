<?php

namespace App\Http\Controllers\Organigrama;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organigrama\CambiarEstadoRequest;
use App\Http\Requests\Organigrama\DepartamentoRequest;
use App\Http\Requests\Organigrama\ListadoRequest;
use App\Models\Organigrama\Departamento;
use App\Services\Organigrama\ListadosAdministrativos;
use App\Services\Organigrama\RegistroOrganizacionalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DepartamentoController extends Controller
{
    private const VISTA = ['recurso' => 'departamentos', 'singular' => 'departamento'];

    public function index(ListadoRequest $request, ListadosAdministrativos $listados): View
    {
        $filtros = $request->validated();

        return view('organigrama::catalogos.index', self::VISTA + [
            'registros' => $listados->departamentos($filtros)->paginate(15)->withQueryString(), 'filtros' => $filtros,
        ]);
    }

    public function create(): View
    {
        return view('organigrama::catalogos.form', self::VISTA + ['registro' => new Departamento]);
    }

    public function store(DepartamentoRequest $request, RegistroOrganizacionalService $service): RedirectResponse
    {
        $departamento = $service->guardar(new Departamento, $request->validated());

        return to_route('organigrama.departamentos.show', $departamento)->with('success', 'Departamento registrado correctamente.');
    }

    public function show(Departamento $departamento): View
    {
        return view('organigrama::catalogos.show', self::VISTA + [
            'registro' => $departamento,
            'puestos' => $departamento->puestos()->with(['cargo', 'departamento', 'asignacionVigente.empleado'])
                ->orderBy('codigo')->paginate(15)->withQueryString(),
        ]);
    }

    public function edit(Departamento $departamento): View
    {
        return view('organigrama::catalogos.form', self::VISTA + ['registro' => $departamento]);
    }

    public function update(DepartamentoRequest $request, Departamento $departamento, RegistroOrganizacionalService $service): RedirectResponse
    {
        $service->guardar($departamento, $request->validated());

        return to_route('organigrama.departamentos.show', $departamento)->with('success', 'Departamento actualizado correctamente.');
    }

    public function estado(CambiarEstadoRequest $request, Departamento $departamento, RegistroOrganizacionalService $service): RedirectResponse
    {
        $service->guardar($departamento, $request->validated());

        return to_route('organigrama.departamentos.show', $departamento)->with('success', $departamento->estado->value === 'inactivo'
            ? 'Departamento desactivado.' : 'Departamento reactivado.');
    }
}
