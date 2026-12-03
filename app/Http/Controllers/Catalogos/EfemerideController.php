<?php

namespace App\Http\Controllers\Catalogos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Catalogos\Efemerides\StoreEfemerideRequest;
use App\Http\Requests\Solicitudes\Catalogos\Efemerides\UpdateEfemerideRequest;
use App\Http\Requests\Solicitudes\Catalogos\Efemerides\UpdateEstadoEfemerideRequest;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Proyecto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EfemerideController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Efemeride::class);

        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:150'],
            'estado' => ['nullable', 'in:activo,inactivo'],
        ]);

        $query = Efemeride::query();
        $buscar = $filtros['buscar'] ?? '';
        $estado = $filtros['estado'] ?? null;

        if ($buscar !== '') {
            $query->whereLike('nombre', '%'.$buscar.'%');
        }

        if ($estado !== null) {
            $query->where('activo', $estado === 'activo');
        }

        $efemerides = $query
            ->with('proyecto:id,nombre')
            ->withCasts(['fecha' => 'date:Y-m-d'])
            ->orderBy('fecha')
            ->orderBy('id')
            ->paginate(15, ['id', 'nombre', 'descripcion', 'fecha', 'proyecto_id', 'es_recurrente', 'activo'])
            ->withQueryString();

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
                ? Proyecto::query()->orderBy('nombre')->get(['id', 'nombre', 'activo'])
                : [],
        ]);
    }

    public function store(StoreEfemerideRequest $request): RedirectResponse
    {
        Efemeride::create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Efeméride registrada correctamente.',
        ]);

        return back();
    }

    public function update(UpdateEfemerideRequest $request, Efemeride $efemeride): RedirectResponse
    {
        $efemeride->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Efeméride actualizada correctamente.',
        ]);

        return back();
    }

    public function updateEstado(UpdateEstadoEfemerideRequest $request, Efemeride $efemeride): RedirectResponse
    {
        $activo = $request->boolean('activo');
        $efemeride->update(['activo' => $activo]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $activo ? 'Efeméride activada.' : 'Efeméride desactivada.',
        ]);

        return back();
    }
}
