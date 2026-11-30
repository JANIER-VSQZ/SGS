<?php

namespace App\Http\Controllers\Organigrama;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organigrama\CambiarEstadoRequest;
use App\Http\Requests\Organigrama\ListadoRequest;
use App\Http\Requests\Organigrama\PuestoRequest;
use App\Models\Organigrama\Puesto;
use App\Services\Organigrama\ListadosAdministrativos;
use App\Services\Organigrama\OpcionesAdministrativas;
use App\Services\Organigrama\RegistroOrganizacionalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PuestoController extends Controller
{
    public function index(ListadoRequest $request, ListadosAdministrativos $listados, OpcionesAdministrativas $opciones): View
    {
        $filtros = $request->validated();

        return view('organigrama::puestos.index', [
            'puestos' => $listados->puestos($filtros)->paginate(15)->withQueryString(),
            'filtros' => $filtros, 'departamentos' => $opciones->departamentos(), 'cargos' => $opciones->cargos(),
        ]);
    }

    public function create(OpcionesAdministrativas $opciones): View
    {
        return $this->formulario(new Puesto, $opciones);
    }

    public function store(PuestoRequest $request, RegistroOrganizacionalService $service): RedirectResponse
    {
        $puesto = $service->guardar(new Puesto, $request->validated());

        return to_route('organigrama.puestos.show', $puesto)->with('success', 'Puesto registrado correctamente.');
    }

    public function show(Puesto $puesto): View
    {
        $puesto->load(['cargo', 'departamento', 'asignacionVigente.empleado']);

        return view('organigrama::puestos.show', [
            'puesto' => $puesto,
            'historial' => $puesto->asignaciones()->with('empleado')->orderByDesc('fecha_inicio')
                ->orderByDesc('id')->paginate(10, ['*'], 'historial')->withQueryString(),
            'superiores' => $puesto->relacionesComoSubordinado()->vigentes()->with(['superior.cargo', 'superior.departamento'])
                ->orderBy('tipo')->orderBy('id')->paginate(10, ['*'], 'superiores')->withQueryString(),
            'subordinados' => $puesto->relacionesComoSuperior()->vigentes()->with(['subordinado.cargo', 'subordinado.departamento'])
                ->orderBy('tipo')->orderBy('id')->paginate(10, ['*'], 'subordinados')->withQueryString(),
        ]);
    }

    public function edit(Puesto $puesto, OpcionesAdministrativas $opciones): View
    {
        return $this->formulario($puesto, $opciones);
    }

    public function update(PuestoRequest $request, Puesto $puesto, RegistroOrganizacionalService $service): RedirectResponse
    {
        $service->guardar($puesto, $request->validated());

        return to_route('organigrama.puestos.show', $puesto)->with('success', 'Puesto actualizado correctamente.');
    }

    public function estado(CambiarEstadoRequest $request, Puesto $puesto, RegistroOrganizacionalService $service): RedirectResponse
    {
        $service->guardar($puesto, $request->validated());

        return to_route('organigrama.puestos.show', $puesto)->with('success', $puesto->estado->value === 'inactivo'
            ? 'Puesto desactivado.' : 'Puesto reactivado.');
    }

    private function formulario(Puesto $puesto, OpcionesAdministrativas $opciones): View
    {
        return view('organigrama::puestos.form', [
            'puesto' => $puesto, 'cargos' => $opciones->cargos(true, $puesto->cargo_id),
            'departamentos' => $opciones->departamentos(true, $puesto->departamento_id),
        ]);
    }
}
