<?php

namespace App\Http\Controllers\Catalogos;

use App\Actions\Solicitudes\Catalogos\Efemerides\ActualizarEfemeride;
use App\Actions\Solicitudes\Catalogos\Efemerides\CambiarEstadoEfemeride;
use App\Actions\Solicitudes\Catalogos\Efemerides\CrearEfemeride;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Catalogos\Efemerides\StoreEfemerideRequest;
use App\Http\Requests\Solicitudes\Catalogos\Efemerides\UpdateEfemerideRequest;
use App\Http\Requests\Solicitudes\Catalogos\Efemerides\UpdateEstadoEfemerideRequest;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Services\Solicitudes\ListadoCatalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EfemerideController extends Controller
{
    public function index(Request $request, ListadoCatalogo $listado): Response
    {
        Gate::authorize('viewAny', Efemeride::class);

        $filtros = $request->validate([
            ...ListadoCatalogo::FILTROS,
            'recurrencia' => ['nullable', 'in:anual,unica'],
            'efemeride_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = Efemeride::query()
            ->select(['id', 'nombre', 'descripcion', 'fecha', 'dia', 'mes', 'dias_anticipacion', 'proyecto_id', 'es_recurrente', 'activo'])
            ->with('proyecto:id,nombre')
            ->orderByDesc('es_recurrente')->orderBy('mes')->orderBy('dia')->orderBy('fecha');

        if (isset($filtros['recurrencia'])) {
            $query->where('es_recurrente', $filtros['recurrencia'] === 'anual');
        }

        if (isset($filtros['efemeride_id'])) {
            $query->whereKey((int) $filtros['efemeride_id']);
        }

        $efemerides = $listado->paginar($query, $filtros, ['nombre', 'descripcion']);
        $permisos = [
            'crear' => Gate::allows('create', Efemeride::class),
            'editar' => Gate::allows('efemerides.editar'),
            'cambiarEstado' => Gate::allows('efemerides.cambiar_estado'),
        ];

        return Inertia::render('Catalogos/Efemerides/index', [
            'efemerides' => $efemerides,
            'filtros' => $filtros,
            'permisos' => $permisos,
            'proyectos' => fn () => $permisos['crear'] || $permisos['editar']
                ? Proyecto::query()->activos()
                    ->orWhereIn('id', $efemerides->getCollection()->pluck('proyecto_id')->filter()->unique())
                    ->orderBy('nombre')->get(['id', 'nombre', 'activo'])
                : [],
        ]);
    }

    public function store(StoreEfemerideRequest $request, CrearEfemeride $action): RedirectResponse
    {
        $action->execute($request->datos());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Efeméride registrada correctamente.']);

        return back();
    }

    public function update(UpdateEfemerideRequest $request, Efemeride $efemeride, ActualizarEfemeride $action): RedirectResponse
    {
        $action->execute($efemeride, $request->datos());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Efeméride actualizada correctamente.']);

        return back();
    }

    public function updateEstado(UpdateEstadoEfemerideRequest $request, Efemeride $efemeride, CambiarEstadoEfemeride $action): RedirectResponse
    {
        $activo = $request->boolean('activo');
        $action->execute($efemeride, $activo);

        Inertia::flash('toast', ['type' => 'success', 'message' => $activo ? 'Efeméride activada.' : 'Efeméride desactivada.']);

        return back();
    }
}
