<?php

namespace App\Http\Controllers\Catalogos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Patrocinadores\StorePatrocinadorRequest;
use App\Http\Requests\Solicitudes\Patrocinadores\UpdateEstadoPatrocinadorRequest;
use App\Http\Requests\Solicitudes\Patrocinadores\UpdatePatrocinadorRequest;
use App\Models\Solicitudes\Catalogos\Patrocinador;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PatrocinadorController extends Controller
{
    public function store(StorePatrocinadorRequest $request): RedirectResponse
    {
        Patrocinador::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Patrocinador registrado correctamente.']);

        return back();
    }

    public function update(UpdatePatrocinadorRequest $request, Patrocinador $patrocinador): RedirectResponse
    {
        $patrocinador->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Patrocinador actualizado correctamente.']);

        return back();
    }

    public function updateEstado(UpdateEstadoPatrocinadorRequest $request, Patrocinador $patrocinador): RedirectResponse
    {
        $activo = $request->boolean('activo');
        $patrocinador->update(['activo' => $activo]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $activo ? 'Patrocinador activado.' : 'Patrocinador desactivado.']);

        return back();
    }
}
