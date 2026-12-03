<?php

namespace App\Http\Controllers\Catalogos;

use App\Actions\Solicitudes\Proyectos\ActualizarProyecto;
use App\Actions\Solicitudes\Proyectos\CambiarEstadoProyecto;
use App\Actions\Solicitudes\Proyectos\CrearProyecto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Proyectos\StoreProyectoRequest;
use App\Http\Requests\Solicitudes\Proyectos\UpdateEstadoProyectoRequest;
use App\Http\Requests\Solicitudes\Proyectos\UpdateProyectoRequest;
use App\Models\Solicitudes\Catalogos\Patrocinador;
use App\Models\Solicitudes\Catalogos\Proyecto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProyectoController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Proyecto::class);

        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:150'],
            'estado' => ['nullable', 'in:activo,inactivo'],
        ]);

        $query = Proyecto::query();
        $buscar = $filtros['buscar'] ?? '';
        $estado = $filtros['estado'] ?? null;

        if ($buscar !== '') {
            $query->whereLike('nombre', '%'.$buscar.'%');
        }

        if ($estado !== null) {
            $query->where('activo', $estado === 'activo');
        }

        $permisos = [
            'crear' => Gate::allows('create', Proyecto::class),
            'editar' => Gate::allows('proyectos.editar'),
            'cambiarEstado' => Gate::allows('proyectos.cambiar_estado'),
        ];
        $permisosPatrocinadores = [
            'ver' => Gate::allows('viewAny', Patrocinador::class),
            'crear' => Gate::allows('create', Patrocinador::class),
            'editar' => Gate::allows('patrocinadores.editar'),
            'cambiarEstado' => Gate::allows('patrocinadores.cambiar_estado'),
        ];

        return Inertia::render('Catalogos/Proyectos/index', [
            'proyectos' => $query
                ->with('patrocinador:id,nombre,activo')
                ->orderBy('nombre')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString(),
            'filtros' => $filtros,
            'permisos' => $permisos,
            'permisosPatrocinadores' => $permisosPatrocinadores,
            'patrocinadores' => fn () => $permisosPatrocinadores['ver'] || $permisos['crear'] || $permisos['editar']
                ? Patrocinador::query()->orderBy('nombre')->get(['id', 'nombre', 'activo'])
                : [],
        ]);
    }

    public function store(
        StoreProyectoRequest $request,
        CrearProyecto $action
    ): RedirectResponse {
        $action->execute($request->datos());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Proyecto registrado correctamente.']);

        return back();
    }

    public function update(
        UpdateProyectoRequest $request,
        Proyecto $proyecto,
        ActualizarProyecto $action
    ): RedirectResponse {
        $action->execute($proyecto, $request->datos());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Proyecto actualizado correctamente.']);

        return back();
    }

    public function updateEstado(
        UpdateEstadoProyectoRequest $request,
        Proyecto $proyecto,
        CambiarEstadoProyecto $action
    ): RedirectResponse {
        $action->execute(
            $proyecto,
            $request->boolean('activo')
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado actualizado correctamente.']);

        return back();
    }
}
