<?php

namespace App\Http\Controllers\Organigrama;

use App\Enums\TipoRelacion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organigrama\EstructuraListadoRequest;
use App\Http\Requests\Organigrama\FinalizarVigenciaRequest;
use App\Http\Requests\Organigrama\RelacionJerarquicaRequest;
use App\Models\Organigrama\RelacionJerarquica;
use App\Services\Organigrama\ListadosEstructura;
use App\Services\Organigrama\OpcionesAdministrativas;
use App\Services\Organigrama\RelacionJerarquicaService;
use App\Services\Organigrama\VigenciaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RelacionJerarquicaController extends Controller
{
    public function index(EstructuraListadoRequest $request, ListadosEstructura $listados, OpcionesAdministrativas $opciones): View
    {
        $filtros = $request->validated();

        return view('organigrama::relaciones.index', [
            'relaciones' => $listados->relaciones($filtros)->paginate(15)->withQueryString(),
            'filtros' => $filtros, 'puestos' => $opciones->puestos(), 'tipos' => $this->tipos(),
        ]);
    }

    public function create(EstructuraListadoRequest $request, OpcionesAdministrativas $opciones): View
    {
        $filtros = $request->validated();
        $puestoOrigenId = $filtros['puesto_subordinado_id'] ?? $filtros['puesto_superior_id'] ?? null;

        return $this->formulario(new RelacionJerarquica([
            'puesto_superior_id' => $filtros['puesto_superior_id'] ?? null,
            'puesto_subordinado_id' => $filtros['puesto_subordinado_id'] ?? null,
            'fecha_inicio' => today()->toDateString(), 'tipo' => TipoRelacion::Directa,
        ]), $opciones, $puestoOrigenId === null ? null : (int) $puestoOrigenId);
    }

    public function store(RelacionJerarquicaRequest $request, RelacionJerarquicaService $service): RedirectResponse
    {
        $relacion = $service->guardar(new RelacionJerarquica, $request->safe()->except('puesto_origen_id'));
        $puestoOrigenId = $request->validated('puesto_origen_id');

        return ($puestoOrigenId === null ? to_route('organigrama.jerarquias.show', $relacion) : to_route('organigrama.puestos.show', $puestoOrigenId))
            ->with('success', 'Relación jerárquica registrada correctamente.');
    }

    public function show(RelacionJerarquica $relacion): View
    {
        return view('organigrama::relaciones.show', ['relacion' => $relacion->load(['superior.cargo', 'superior.departamento', 'subordinado.cargo', 'subordinado.departamento'])]);
    }

    public function edit(RelacionJerarquica $relacion, OpcionesAdministrativas $opciones): View
    {
        return $this->formulario($relacion, $opciones);
    }

    public function update(RelacionJerarquicaRequest $request, RelacionJerarquica $relacion, RelacionJerarquicaService $service): RedirectResponse
    {
        $resultado = $service->guardar($relacion, $request->validated());

        return to_route('organigrama.jerarquias.show', $resultado)->with('success', $resultado->id === $relacion->id
            ? 'Fechas de la relación actualizadas.' : 'Relación modificada. El tramo anterior se conservó en el historial.');
    }

    public function finalizar(FinalizarVigenciaRequest $request, RelacionJerarquica $relacion, VigenciaService $service): RedirectResponse
    {
        $service->finalizar($relacion, $request->validated('fecha_fin'));

        return to_route('organigrama.jerarquias.show', $relacion)->with('success', $relacion->cerrada_en
            ? 'La relación se finalizó de inmediato.'
            : 'Fecha de finalización de la relación registrada.');
    }

    private function formulario(RelacionJerarquica $relacion, OpcionesAdministrativas $opciones, ?int $puestoOrigenId = null): View
    {
        return view('organigrama::relaciones.form', [
            'relacion' => $relacion,
            'puestos' => $opciones->puestos(),
            'tipos' => $this->tipos(),
            'puestoOrigenId' => $puestoOrigenId,
        ]);
    }

    /** @return array<string, string> */
    private function tipos(): array
    {
        return collect(TipoRelacion::cases())->mapWithKeys(fn (TipoRelacion $tipo) => [$tipo->value => $tipo->etiqueta()])->all();
    }
}
