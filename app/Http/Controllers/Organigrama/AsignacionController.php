<?php

namespace App\Http\Controllers\Organigrama;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organigrama\AsignacionRequest;
use App\Http\Requests\Organigrama\EstructuraListadoRequest;
use App\Http\Requests\Organigrama\FinalizarVigenciaRequest;
use App\Models\Organigrama\Asignacion;
use App\Services\Organigrama\AsignacionService;
use App\Services\Organigrama\ListadosEstructura;
use App\Services\Organigrama\OpcionesAdministrativas;
use App\Services\Organigrama\VigenciaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AsignacionController extends Controller
{
    public function index(EstructuraListadoRequest $request, ListadosEstructura $listados, OpcionesAdministrativas $opciones): View
    {
        $filtros = $request->validated();

        return view('organigrama::asignaciones.index', [
            'asignaciones' => $listados->asignaciones($filtros)->paginate(15)->withQueryString(),
            'filtros' => $filtros, 'empleados' => $opciones->empleados(), 'puestos' => $opciones->puestos(),
        ]);
    }

    public function create(EstructuraListadoRequest $request, OpcionesAdministrativas $opciones): View
    {
        $filtros = $request->validated();
        $puestoOrigenId = $filtros['puesto_id'] ?? null;

        return $this->formulario(new Asignacion([
            'empleado_id' => $filtros['empleado_id'] ?? null, 'puesto_id' => $puestoOrigenId,
            'fecha_inicio' => today()->toDateString(),
        ]), $opciones, $puestoOrigenId === null ? null : (int) $puestoOrigenId);
    }

    public function store(AsignacionRequest $request, AsignacionService $service): RedirectResponse
    {
        $asignacion = $service->guardar(new Asignacion, $request->safe()->except('puesto_origen_id'));
        $puestoOrigenId = $request->validated('puesto_origen_id');

        return ($puestoOrigenId === null ? to_route('organigrama.asignaciones.show', $asignacion) : to_route('organigrama.puestos.show', $puestoOrigenId))
            ->with('success', 'Asignación registrada correctamente.');
    }

    public function show(Asignacion $asignacion): View
    {
        return view('organigrama::asignaciones.show', ['asignacion' => $asignacion->load(['empleado', 'puesto.cargo', 'puesto.departamento'])]);
    }

    public function edit(Asignacion $asignacion, OpcionesAdministrativas $opciones): View
    {
        return $this->formulario($asignacion->load(['empleado', 'puesto.cargo', 'puesto.departamento']), $opciones);
    }

    public function update(AsignacionRequest $request, Asignacion $asignacion, AsignacionService $service): RedirectResponse
    {
        $service->guardar($asignacion, $request->validated());

        return to_route('organigrama.asignaciones.show', $asignacion)->with('success', 'Fechas y designación de la asignación actualizadas.');
    }

    public function finalizar(FinalizarVigenciaRequest $request, Asignacion $asignacion, VigenciaService $service): RedirectResponse
    {
        $resultado = $service->finalizar($asignacion, $request->validated('fecha_fin'));

        return to_route('organigrama.asignaciones.show', $asignacion)->with('success', $resultado->cerrada_en
            ? 'La asignación se finalizó de inmediato.'
            : 'Fecha de finalización de la asignación registrada.');
    }

    private function formulario(Asignacion $asignacion, OpcionesAdministrativas $opciones, ?int $puestoOrigenId = null): View
    {
        $soloVacantes = ! $asignacion->exists && $asignacion->empleado_id !== null;

        return view('organigrama::asignaciones.form', [
            'asignacion' => $asignacion,
            'empleados' => $opciones->empleados(),
            'puestos' => $opciones->puestos(soloVacantes: $soloVacantes),
            'soloVacantes' => $soloVacantes,
            'puestoOrigenId' => $puestoOrigenId,
        ]);
    }
}
