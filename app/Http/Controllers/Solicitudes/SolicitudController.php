<?php

declare(strict_types=1);

namespace App\Http\Controllers\Solicitudes;

use App\Actions\Solicitudes\Iniciativas\GuardarIniciativa;
use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitudes\GuardarSolicitudRequest;
use App\Http\Requests\Solicitudes\Iniciativas\ListarIniciativasRequest;
use App\Http\Requests\Solicitudes\ReenviarSolicitudRequest;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\Entregables\ConsultaEntregables;
use App\Services\Solicitudes\Iniciativas\ConsultaIniciativas;
use App\Services\Solicitudes\Iniciativas\DatosIniciativa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SolicitudController extends Controller
{
    public function index(Request $request, DatosIniciativa $datos): Response
    {
        $filtros = $request->validate(['estado_aprobacion' => ['nullable', Rule::enum(Aprobacion::class)]]);
        $estado = $filtros['estado_aprobacion'] ?? '';
        $solicitudes = $this->propias($request->user())
            ->when($estado !== '', fn (Builder $query) => $query->whereRelation('trabajos', 'estado_aprobacion', $estado))
            ->with(['solicitud', 'proyecto:id,nombre', 'trabajos.tipoServicio:id,nombre'])
            ->orderByDesc(
                Solicitud::query()->select('fecha_envio')
                    ->whereColumn('solicitudes.iniciativa_id', 'iniciativas_comunicacionales.id')
            )
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (IniciativaComunicacional $iniciativa): array => [
                'codigo' => $iniciativa->codigo,
                'nombre_actividad' => $iniciativa->nombre_actividad,
                'proyecto' => $iniciativa->proyecto?->nombre,
                'fecha_envio' => $iniciativa->solicitud?->fecha_envio->format('Y-m-d\TH:i'),
                'trabajos' => $iniciativa->trabajos->map(
                    fn (TrabajoComunicacional $trabajo): array => $datos->trabajoBasico($trabajo)
                ),
                'resumen_ejecucion' => $datos->resumenEjecucion($iniciativa->trabajos),
            ]);

        return Inertia::render('Solicitudes/MisSolicitudes/index', [
            'solicitudes' => $solicitudes,
            'puedeCrear' => Gate::allows('create', IniciativaComunicacional::class),
            'puedeVerTodas' => Gate::allows('verTodas', IniciativaComunicacional::class),
            'estado' => $estado,
        ]);
    }

    public function todas(ListarIniciativasRequest $request, ConsultaIniciativas $consulta): Response
    {
        $listado = $consulta->listado($request->user(), $request->validated(), OrigenIniciativa::SOLICITUD);
        $puedeVerPropias = Gate::allows('solicitudes.ver_propias');

        return Inertia::render('Solicitudes/Iniciativas/index', [
            ...$listado,
            'puedeCrear' => $listado['puedeCrear'] && $puedeVerPropias,
            'navegacionSolicitudes' => [
                'puedeVerPropias' => $puedeVerPropias,
            ],
        ]);
    }

    public function create(Request $request, DatosIniciativa $datos): Response
    {
        Gate::authorize('create', IniciativaComunicacional::class);

        $usuario = $request->user();

        return Inertia::render('Solicitudes/MisSolicitudes/create', [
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
            $iniciativa->esSolicitud() && $iniciativa->solicitud?->solicitante_id === $usuario->id,
            409
        );

        Inertia::flash('toast', [
            'type' => 'succes',
            'message' => 'solicitud registrada correctamente.',
        ]);

        return to_route('solicitudes.show', ['codigo' => $iniciativa->codigo]);
    }

    public function show(Request $request, string $codigo, DatosIniciativa $datos, ConsultaEntregables $entregables): Response
    {
        $usuario = $request->user();
        $iniciativa = $this->propias($usuario)
            ->where('codigo', $codigo)
            ->firstOrFail();

        Gate::authorize('view', $iniciativa);

        return Inertia::render('Solicitudes/MisSolicitudes/show', [
            'iniciativa' => $datos->detalle($iniciativa, $usuario),
            'catalogos' => $datos->catalogos(false),
            ...$datos->seguimientoTrabajos($iniciativa, $usuario),
            'entregablesPorTrabajo' => $entregables->paraSolicitud($iniciativa, $usuario),
        ]);
    }

    public function corregir(Request $request, IniciativaComunicacional $iniciativa, DatosIniciativa $datos): Response
    {
        Gate::authorize('corregirSolicitud', $iniciativa);
        $version = (int) $iniciativa->historial()->max('id');
        $detalle = $datos->detalle($iniciativa, $request->user(), $version);
        $detalle['trabajos'] = array_values(array_filter(
            $detalle['trabajos'],
            fn (array $trabajo): bool => $trabajo['estado_aprobacion'] === Aprobacion::REQUIERE_CAMBIOS->value,
        ));

        return Inertia::render('Solicitudes/MisSolicitudes/corregir', [
            'iniciativa' => $detalle,
            'catalogos' => $datos->catalogos(false),
        ]);
    }

    public function reenviar(ReenviarSolicitudRequest $request, IniciativaComunicacional $iniciativa, GuardarIniciativa $guardar): RedirectResponse
    {
        $guardar->reenviar($iniciativa, $request->user(), $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Solicitud reenviada a Comunicaciones.']);

        return to_route('solicitudes.show', ['codigo' => $iniciativa->codigo]);
    }

    /** @return Builder<IniciativaComunicacional> */
    private function propias(User $usuario): Builder
    {
        return IniciativaComunicacional::query()
            ->solicitudes()
            ->whereRelation('solicitud', 'solicitante_id', $usuario->id);
    }
}
