<?php

namespace App\Http\Controllers\Organigrama;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organigrama\CambiarEstadoRequest;
use App\Http\Requests\Organigrama\EmpleadoRequest;
use App\Http\Requests\Organigrama\ListadoRequest;
use App\Models\Organigrama\Empleado;
use App\Services\Organigrama\EmpleadoService;
use App\Services\Organigrama\ListadosAdministrativos;
use App\Services\Organigrama\OpcionesAdministrativas;
use App\Services\Organigrama\OpcionesEmpleado;
use App\Services\Organigrama\RegistroOrganizacionalService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmpleadoController extends Controller
{
    public function index(ListadoRequest $request, ListadosAdministrativos $listados, OpcionesAdministrativas $opciones): View
    {
        $filtros = $request->validated();

        return view('organigrama::empleados.index', [
            'empleados' => $listados->empleados($filtros)->paginate(15)->withQueryString(),
            'filtros' => $filtros, 'departamentos' => $opciones->departamentos(), 'puestos' => $opciones->puestos(),
        ]);
    }

    public function create(OpcionesEmpleado $opciones): View
    {
        return view('organigrama::empleados.form', ['empleado' => new Empleado, ...$opciones->paraFormulario()]);
    }

    public function store(EmpleadoRequest $request, EmpleadoService $service): RedirectResponse
    {
        $empleado = $service->guardar(new Empleado, $request->safe()->except(['fotografia', 'eliminar_fotografia']), $request->file('fotografia'));

        return to_route('organigrama.empleados.show', $empleado)->with('success', 'Empleado registrado correctamente.');
    }

    public function show(Empleado $empleado): View
    {
        $empleado->load([
            'municipioResidencia.departamentoGeografico', 'sede.municipio.departamentoGeografico', 'tipoVinculacion',
            'correos', 'telefonos', 'contactosEmergencia.parentesco', 'contactosEmergencia.municipioResidencia.departamentoGeografico',
            'contactosEmergencia.telefonos',
            'asignacionesVigentes.puesto.cargo', 'asignacionesVigentes.puesto.departamento',
            'proyectos' => fn (BelongsToMany $proyectos) => $proyectos
                ->select('proyectos.id', 'proyectos.nombre', 'proyectos.activo')
                ->orderBy('proyectos.nombre')->orderBy('proyectos.id'),
        ]);

        return view('organigrama::empleados.show', [
            'empleado' => $empleado,
            'superiores' => $this->personalRelacionado($empleado, 'relacionesComoSuperior', 'puesto_subordinado_id'),
            'subordinados' => $this->personalRelacionado($empleado, 'relacionesComoSubordinado', 'puesto_superior_id'),
            'historial' => $empleado->asignaciones()->with(['puesto.cargo', 'puesto.departamento'])
                ->orderByDesc('fecha_inicio')->orderByDesc('id')->paginate(10, ['*'], 'historial')->withQueryString(),
        ]);
    }

    /**
     * @param  'relacionesComoSuperior'|'relacionesComoSubordinado'  $relacion
     * @param  'puesto_superior_id'|'puesto_subordinado_id'  $columnaPuesto
     * @return Collection<int, Empleado>
     */
    private function personalRelacionado(Empleado $empleado, string $relacion, string $columnaPuesto): Collection
    {
        $puestos = $empleado->asignacionesVigentes->pluck('puesto_id')->unique();
        if ($puestos->isEmpty()) {
            return new Collection;
        }

        return Empleado::query()->whereKeyNot($empleado->getKey())
            ->whereHas("asignacionesVigentes.puesto.{$relacion}", fn (Builder $query) => $query
                ->scopes('vigentes')->whereIn($columnaPuesto, $puestos))
            ->orderBy('nombres')->orderBy('apellidos')->orderBy('id')
            ->get(['id', 'nombres', 'apellidos']);
    }

    public function edit(Empleado $empleado, OpcionesEmpleado $opciones): View
    {
        $empleado->load(['correos', 'telefonos', 'contactosEmergencia.telefonos', 'proyectos:id']);

        return view('organigrama::empleados.form', ['empleado' => $empleado, ...$opciones->paraFormulario($empleado)]);
    }

    public function update(EmpleadoRequest $request, Empleado $empleado, EmpleadoService $service): RedirectResponse
    {
        $service->guardar($empleado, $request->safe()->except(['fotografia', 'eliminar_fotografia']),
            $request->file('fotografia'), $request->boolean('eliminar_fotografia'));

        return to_route('organigrama.empleados.show', $empleado)->with('success', 'Información del empleado actualizada.');
    }

    public function estado(CambiarEstadoRequest $request, Empleado $empleado, RegistroOrganizacionalService $service): RedirectResponse
    {
        $service->guardar($empleado, $request->validated());

        return to_route('organigrama.empleados.show', $empleado)->with('success', $empleado->estado->value === 'inactivo'
            ? 'Empleado desactivado.' : 'Empleado reactivado.');
    }
}
