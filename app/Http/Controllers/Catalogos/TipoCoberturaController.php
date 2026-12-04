<?php

namespace App\Http\Controllers\Catalogos;

use App\Actions\Solicitudes\Catalogos\TiposCobertura\ActualizarTipoCobertura;
use App\Actions\Solicitudes\Catalogos\TiposCobertura\CambiarEstadoTipoCobertura;
use App\Actions\Solicitudes\Catalogos\TiposCobertura\CrearTipoCobertura;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Catalogos\TiposCobertura\StoreTipoCoberturaRequest;
use App\Http\Requests\Solicitudes\Catalogos\TiposCobertura\UpdateEstadoTipoCoberturaRequest;
use App\Http\Requests\Solicitudes\Catalogos\TiposCobertura\UpdateTipoCoberturaRequest;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use App\Services\Solicitudes\ListadoCatalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TipoCoberturaController extends Controller
{
    public function index(Request $request, ListadoCatalogo $listado): Response
    {
        Gate::authorize('viewAny', TipoCobertura::class);

        $filtros = $request->validate(ListadoCatalogo::FILTROS);
        $query = TipoCobertura::query()->select(['id', 'nombre', 'descripcion', 'activo'])->orderBy('nombre');

        return Inertia::render('Catalogos/TiposCobertura/index', [
            'registros' => $listado->paginar($query, $filtros, ['nombre', 'descripcion']),
            'filtros' => $filtros,
            'permisos' => [
                'crear' => Gate::allows('create', TipoCobertura::class),
                'editar' => Gate::allows('tipos_cobertura.editar'),
                'cambiarEstado' => Gate::allows('tipos_cobertura.cambiar_estado'),
            ],
        ]);
    }

    public function store(StoreTipoCoberturaRequest $request, CrearTipoCobertura $action): RedirectResponse
    {
        $action->execute($request->datos());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Servicio de cobertura registrado correctamente.']);

        return back();
    }

    public function update(UpdateTipoCoberturaRequest $request, TipoCobertura $tipoCobertura, ActualizarTipoCobertura $action): RedirectResponse
    {
        $action->execute($tipoCobertura, $request->datos());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Servicio de cobertura actualizado correctamente.']);

        return back();
    }

    public function updateEstado(UpdateEstadoTipoCoberturaRequest $request, TipoCobertura $tipoCobertura, CambiarEstadoTipoCobertura $action): RedirectResponse
    {
        $activo = $request->boolean('activo');
        $action->execute($tipoCobertura, $activo);

        Inertia::flash('toast', ['type' => 'success', 'message' => $activo ? 'Servicio de cobertura activado.' : 'Servicio de cobertura desactivado.']);

        return back();
    }
}
