<?php

namespace App\Http\Controllers\Solicitudes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Calendario\ListarEventosCalendarioRequest;
use App\Models\User;
use App\Services\Solicitudes\Calendario\ConsultaCalendario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Response;
use Inertia\Inertia;

class CalendarioController extends Controller
{
    public function index():Response{
        return Inertia::render("Solicitudes/Calendario/index");
    }

    public function eventos(
        ListarEventosCalendarioRequest $request,
        ConsultaCalendario $consulta,
    ): JsonResponse {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 403);

        return response()->json(
            $consulta->eventos($usuario, $request->validated()),
            headers: ['cache-control' => 'private, no-store'],
        );
    }
}
