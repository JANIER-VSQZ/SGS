<?php

declare(strict_types=1);

namespace App\Http\Controllers\Solicitudes;

use App\Actions\Solicitudes\Iniciativas\GuardarIniciativa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\GuardarSolicitudRequest;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\Iniciativas\DatosIniciativa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SolicitudController extends Controller
{
    public function index(Request $request, DatosIniciativa $datos): Response
    {
        $solicitudes = $this->propias($request->user())
            ->with(['solicitud', 'proyecto:id,nombre', 'trabajos.tipoServicio:id,nombre'])
            ->orderByDesc(
                Solicitud::query()->select('fecha_envio')
                    ->whereColumn('solicitudes.iniciativa_id', 'iniciativas_comunicacionales.id')
            )
            ->orderByDesc('id')
            ->paginate(15)
            ->through(fn (IniciativaComunicacional $iniciativa):array =>[
                'codigo' => $iniciativa->codigo,
                'nombre_actividad' => $iniciativa->nombre_actividad,
                'proyecto' => $iniciativa->proyecto?->nombre,
                'fecha_envio' => $iniciativa->solicitud?->fecha_envio->format('Y-m-d\TH:i'),
                'trabajos' => $iniciativa->trabajos->map(
                    fn (TrabajoComunicacional $trabajo): array => $datos->trabajoBasico($trabajo)
                ),
            ]);

        return Inertia::render('Solicitudes/MisSolicitudes/index', [
            'solicitudes' => $solicitudes,
            'puedeCrear' => Gate::allows('create', IniciativaComunicacional::class),
        ]);
    }

    public function create(Request $request, DatosIniciativa $datos):Response
    {
        Gate::authorize('create', IniciativaComunicacional::class);

        $usuario = $request->user();

        return Inertia::render('Solicitudes/MisSolicitudes/create',[
            'catalogos' => $datos->catalogos(true),
            'envio' => (string) Str::uuid(),
            'persona' => [
                'nombre' => $usuario->name,
                'empleado' => $usuario->empleado?->nombre_completo,
            ],

        ]);
    }

    public function store(GuardarSolicitudRequest $request, GuardarIniciativa $guardar): RedirectResponse
    {
        $usuario = $request->user();
        $iniciativa = $guardar->Registrar($usuario, $request->validated());

        abort_unless(
            $iniciativa->esSolicitud() && $iniciativa->solicitud?->solicitante_id===$usuario->id,
            409
        );

        Inertia::flash('toast', [
            'type' => 'succes',
            'message' => 'solicitud registrada correctamente.',
        ]);

        return to_route('solicitudes.show', ['codigo' => $iniciativa->codigo]);

    }

    public function show(Request $request, string $codigo, DatosIniciativa $datos): Response{
        $iniciativa = $this->propias($request->user())
            ->where('codigo', $codigo)
            ->firstOrFail();
        
        Gate::authorize('view', $iniciativa);

        Return Inertia::render('Solicitudes/MisSolicitudes/show', [
            'iniciativa' => $datos->detalle($iniciativa, $request->user()),
            'catalogos' => $datos->catalogos(false),
        ]);
    }

    /** @return Builder<IniciativaComunicacional> */
    private function propias(User $usuario): Builder
    {
        return IniciativaComunicacional::query()
            ->solicitudes()
            ->whereRelation('solicitud', 'solicitante_id', $usuario->id);
    }
}
