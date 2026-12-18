<?php

namespace App\Http\Controllers\Catalogos;

use App\Actions\Solicitudes\Catalogos\Plataformas\ActualizarPlataformas;
use App\Actions\Solicitudes\Catalogos\Plataformas\CambiarEstadoPlataformas;
use App\Actions\Solicitudes\Catalogos\Plataformas\CrearPlataforma;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Catalogos\Plataformas\StorePlataformaRequest;
use App\Http\Requests\Solicitudes\Catalogos\Plataformas\UpdateEstadoPlataformaRequest;
use App\Http\Requests\Solicitudes\Catalogos\Plataformas\UpdatePlataformaRequest;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Services\Solicitudes\ListadoCatalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PlataformaController extends Controller
{
    public function index(Request $request, ListadoCatalogo $listado): Response
    {
        Gate::authorize('viewAny', Plataforma::class);

        $filtros = $request->validate([...ListadoCatalogo::FILTROS]);
        $query = Plataforma::query()
            ->select(['id', 'nombre', 'activo'])
            ->orderByDesc('id');


        return Inertia::render('Catalogos/Plataformas/index', [
            'registros' => $listado->paginar($query, $filtros),
            'filtros' => $filtros,
            'permisos' => [
                'crear' => Gate::allows('create', Plataforma::class),
                'editar' => Gate::allows('plataformas.editar'),
                'cambiarEstado' => Gate::allows('plataformas.cambiar_estado'),
            ],
        ]);
    }

    public function store(
        StorePlataformaRequest $request,
        CrearPlataforma $action,
    ): RedirectResponse {
        $action->execute($request->datos());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Plataforma registrada correctamente.',
        ]);

        return back();
    }

    public function update(
        UpdatePlataformaRequest $request,
        Plataforma $plataforma,
        ActualizarPlataformas $action,
    ): RedirectResponse {
        $action->execute($plataforma, $request->datos());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Plataforma actualizada correctamente.',
        ]);

        return back();
    }

    public function updateEstado(
        UpdateEstadoPlataformaRequest $request,
        Plataforma $plataforma,
        CambiarEstadoPlataformas $action,
    ): RedirectResponse {
        $activo = $request->boolean('activo');
        $action->execute($plataforma, $activo);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $activo ? 'Plataforma activada.' : 'Plataforma desactivada.',
        ]);

        return back();
    }
}
