<?php

namespace App\Http\Controllers\Organigrama;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organigrama\CumpleanosRequest;
use App\Services\Organigrama\CumpleanosService;
use App\Services\Organigrama\OpcionesAdministrativas;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class CumpleanosController extends Controller
{
    public function datos(CumpleanosRequest $request, CumpleanosService $servicio): JsonResponse
    {
        $filtros = $request->validated();

        return response()->json($servicio->calendario((int) ($filtros['anio'] ?? today()->year), (int) ($filtros['mes'] ?? today()->month),
            $filtros['vista'] ?? 'mensual', isset($filtros['departamento_id']) ? (int) $filtros['departamento_id'] : null))->header('Cache-Control', 'private, no-store');
    }

    public function index(CumpleanosRequest $request, CumpleanosService $servicio, OpcionesAdministrativas $opciones): View
    {
        $filtros = $request->validated();
        $anio = (int) ($filtros['anio'] ?? today()->year);
        $mes = (int) ($filtros['mes'] ?? today()->month);
        $vista = $filtros['vista'] ?? 'mensual';
        $datos = $servicio->calendario($anio, $mes, $vista, isset($filtros['departamento_id']) ? (int) $filtros['departamento_id'] : null);
        $fecha = CarbonImmutable::create($anio, $mes, 1);
        $enlace = function (CarbonImmutable $dia) use ($filtros, $vista): ?string {
            return $dia->year < 1900 || $dia->year > 2100 ? null : route('organigrama.cumpleanos.index', array_merge($filtros, ['anio' => $dia->year, 'mes' => $dia->month, 'vista' => $vista]));
        };

        return view('organigrama::cumpleanos.index', ['datos' => $datos, 'departamentos' => $opciones->departamentos(),
            'anterior' => $enlace($vista === 'anual' ? $fecha->subYear() : $fecha->subMonth()),
            'siguiente' => $enlace($vista === 'anual' ? $fecha->addYear() : $fecha->addMonth())]);
    }
}
