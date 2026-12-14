<?php

declare(strict_types=1);

namespace App\Http\Controllers\Solicitudes;

use App\Actions\Solicitudes\Iniciativas\CancelarIniciativa;
use App\Actions\Solicitudes\Iniciativas\GuardarIniciativa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\Iniciativas\CancelarIniciativaRequest;
use App\Http\Requests\Solicitudes\Iniciativas\GuardarIniciativaRequest;
use App\Http\Requests\Solicitudes\Iniciativas\ListarIniciativasRequest;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Policies\Solicitudes\TrabajoPolicy;
use App\Services\Solicitudes\Iniciativas\AlmacenamientoAdjuntos;
use App\Services\Solicitudes\Iniciativas\ConsultaIniciativas;
use App\Services\Solicitudes\Iniciativas\DatosIniciativa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IniciativaController extends Controller
{
    public function index(ListarIniciativasRequest $request, ConsultaIniciativas $consulta): Response
    {
        return Inertia::render('Solicitudes/Iniciativas/index', $consulta->listado($request->user(), $request->validated()));
    }

    public function planificaciones(ListarIniciativasRequest $request, ConsultaIniciativas $consulta): Response
    {
        return Inertia::render('Solicitudes/Iniciativas/index', $consulta->listado($request->user(), $request->validated(), soloPlanificaciones: true));
    }

    public function create(Request $request, DatosIniciativa $datos): Response
    {
        Gate::authorize('create', IniciativaComunicacional::class);

        return $this->formulario($request, $datos);
    }

    public function crearPlanificacion(Request $request, DatosIniciativa $datos): Response
    {
        return $this->formulario($request, $datos, soloPlanificaciones: true);
    }

    private function formulario(Request $request, DatosIniciativa $datos, bool $soloPlanificaciones = false): Response
    {
        $usuario = $request->user();

        return Inertia::render('Solicitudes/Iniciativas/create', [
            'catalogos' => $datos->catalogos(true),
            'puedePlanificar' => Gate::allows('planificar', IniciativaComunicacional::class),
            'soloPlanificaciones' => $soloPlanificaciones,
            'envio' => (string) Str::uuid(),
            'persona' => ['nombre' => $usuario->name, 'empleado' => $usuario->empleado?->nombre_completo],
        ]);
    }

    public function store(GuardarIniciativaRequest $request, GuardarIniciativa $guardar): RedirectResponse
    {
        $iniciativa = $guardar->registrar($request->user(), $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Iniciativa registrada correctamente.']);

        return to_route('iniciativas.show', $iniciativa);
    }

    public function show(
        Request $request,
        IniciativaComunicacional $iniciativa,
        DatosIniciativa $datos,
        TrabajoPolicy $trabajos,
    ): Response {
        Gate::authorize('view', $iniciativa);
        $usuario = $request->user();

        return Inertia::render('Solicitudes/Iniciativas/show', [
            'iniciativa' => $datos->detalle($iniciativa, $usuario),
            'catalogos' => $datos->catalogos(false),
            'trabajosAccesibles' => $trabajos->visiblesPara($usuario)
                ->where('iniciativa_id', $iniciativa->id)
                ->pluck('id')->all(),
        ]);
    }

    public function edit(Request $request, IniciativaComunicacional $iniciativa, DatosIniciativa $datos): Response
    {
        $iniciativa = IniciativaComunicacional::query()->withMax('historial', 'id')->findOrFail($iniciativa->id);
        Gate::authorize('update', $iniciativa);

        return Inertia::render('Solicitudes/Iniciativas/edit', [
            'iniciativa' => $datos->detalle($iniciativa, $request->user(), (int) $iniciativa->getAttribute('historial_max_id')),
            'catalogos' => $datos->catalogos(false),
        ]);
    }

    public function update(GuardarIniciativaRequest $request, IniciativaComunicacional $iniciativa, GuardarIniciativa $guardar): RedirectResponse
    {
        $guardar->actualizar($iniciativa, $request->user(), $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Iniciativa actualizada correctamente.']);

        return to_route('iniciativas.show', $iniciativa);
    }

    public function cancelar(CancelarIniciativaRequest $request, IniciativaComunicacional $iniciativa, CancelarIniciativa $cancelar): RedirectResponse
    {
        $cancelar->execute($iniciativa, $request->user(), $request->validated('motivo'));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se cancelaron los trabajos elegibles de la iniciativa.']);

        return to_route('iniciativas.show', $iniciativa);
    }

    public function descargar(IniciativaComunicacional $iniciativa, int $archivo, AlmacenamientoAdjuntos $archivos): StreamedResponse
    {
        Gate::authorize('view', $iniciativa);

        $generales = $iniciativa->asociacionesArchivos()->where('archivo_id', $archivo)->with('archivo')->get();
        $trabajos = TrabajoArchivo::query()->where('archivo_id', $archivo)->with('archivo')
            ->whereRelation('trabajo', 'iniciativa_id', $iniciativa->id)->get();

        foreach ([...$generales, ...$trabajos] as $adjunto) {
            if (Gate::allows('descargar', [$iniciativa, $adjunto])) {
                return $archivos->descargar($adjunto->archivo);
            }
        }

        abort(404);
    }
}
