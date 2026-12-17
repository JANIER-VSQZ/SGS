<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Iniciativas;

use App\Actions\Solicitudes\Trabajos\GuardarTrabajosIniciativa;
use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Models\Role;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Notifications\Solicitudes\NuevaSolicitud;
use App\Notifications\Solicitudes\SolicitudCorregida;
use App\Services\Solicitudes\HistorialService;
use App\Services\Solicitudes\Iniciativas\AlmacenamientoAdjuntos;
use App\Services\Solicitudes\Iniciativas\CambiosSolicitud;
use App\Services\Solicitudes\Iniciativas\RequisitosAdjuntos;
use App\Services\Solicitudes\Iniciativas\RevisionesSolicitud;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class GuardarIniciativa
{
    public function __construct(
        private AlmacenamientoAdjuntos $archivos,
        private RequisitosAdjuntos $requisitos,
        private HistorialService $historial,
        private RevisionesSolicitud $revisiones,
        private CambiosSolicitud $cambios,
        private GuardarTrabajosIniciativa $trabajos,
        private GuardarAdjuntosIniciativa $adjuntos,
    ) {}

    /** @param array<string, mixed> $datos */
    public function registrar(User $usuario, array $datos): IniciativaComunicacional
    {
        $origen = OrigenIniciativa::from($datos['origen']);
        $codigo = 'INI-'.substr(hash('sha256', $usuario->id.':'.strtolower($datos['envio'])), 0, 40);
        $rutasNuevas = [];

        try {
            return DB::transaction(function () use ($usuario, $datos, $origen, $codigo, &$rutasNuevas): IniciativaComunicacional {
                $usuario = User::query()->lockForUpdate()->findOrFail($usuario->id);
                Gate::forUser($usuario)->authorize($origen === OrigenIniciativa::PLANIFICACION ? 'planificar' : 'create', IniciativaComunicacional::class);

                $existente = IniciativaComunicacional::withTrashed()->where('codigo', $codigo)->first();
                if ($existente !== null) {
                    abort_if($existente->trashed() || $existente->creado_por !== $usuario->id || $existente->origen !== $origen, 409);

                    return $existente;
                }

                $iniciativa = new IniciativaComunicacional($this->camposGenerales($datos));
                $iniciativa->origen = $origen;
                $iniciativa->codigo = $codigo;
                $iniciativa->creador()->associate($usuario);
                $this->guardar($iniciativa);

                if ($iniciativa->esSolicitud()) {
                    $solicitud = $iniciativa->solicitud()->make();
                    $solicitud->solicitante()->associate($usuario);
                    $solicitud->fecha_envio = now();
                    $this->guardar($solicitud);
                } else {
                    $this->guardar($iniciativa->planificacion()->make($datos['planificacion'] ?? []));
                }

                $this->trabajos->execute($iniciativa, $usuario, $datos['trabajos'], $rutasNuevas);
                $this->archivos->adjuntar($iniciativa, $usuario, $datos['archivos'] ?? [], $rutasNuevas);
                $this->historial->registrarIniciativa($iniciativa, $usuario, 'iniciativa_registrada', 'Se registró la iniciativa.');

                if ($iniciativa->esSolicitud()) {
                    $this->avisarRevisionDespuesDeConfirmar($iniciativa);
                }

                return $iniciativa;
            });
        } catch (Throwable $error) {
            $this->archivos->limpiar($rutasNuevas);

            throw $error;
        }
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(IniciativaComunicacional $iniciativa, User $usuario, array $datos): void
    {
        $this->guardarEdicion($iniciativa, $usuario, $datos, false);
    }

    /** @param array<string, mixed> $datos */
    public function reenviar(IniciativaComunicacional $iniciativa, User $usuario, array $datos): void
    {
        $this->guardarEdicion($iniciativa, $usuario, $datos, true);
    }

    /** @param array<string, mixed> $datos */
    private function guardarEdicion(IniciativaComunicacional $iniciativa, User $usuario, array $datos, bool $reenvio): void
    {
        $rutasNuevas = [];

        try {
            DB::transaction(function () use ($iniciativa, $usuario, $datos, $reenvio, &$rutasNuevas): void {
                $usuario = User::query()->lockForUpdate()->findOrFail($usuario->id);
                $iniciativa = IniciativaComunicacional::query()->lockForUpdate()->findOrFail($iniciativa->id);
                $iniciativa->setRelation('trabajos', $iniciativa->trabajos()->orderBy('id')->lockForUpdate()->get());

                $version = (int) $datos['version'];
                if ((int) $iniciativa->historial()->max('id') !== $version) {
                    throw ValidationException::withMessages(['version' => 'La iniciativa cambió desde que abriste el formulario. Vuelve a abrirla para editar la versión actual.']);
                }
                Gate::forUser($usuario)->authorize($reenvio ? 'corregirSolicitud' : 'update', $iniciativa);

                $revision = $reenvio ? $iniciativa->solicitud()->firstOrFail()->ultimaRevision()->firstOrFail() : null;
                $antes = [];
                if ($revision !== null) {
                    $this->revisiones->responder($revision, $datos['respuestas']);
                    $antes = $this->cambios->capturar($iniciativa, $usuario);
                    $iniciativa->setRelation('trabajos', $iniciativa->trabajos->filter(
                        fn (TrabajoComunicacional $trabajo): bool => $trabajo->estado_aprobacion === CodigoEstadoAprobacion::REQUIERE_CAMBIOS,
                    ));
                }

                $validator = Validator::make([], []);
                $this->requisitos->validar($validator, $datos, $iniciativa);
                if ($validator->errors()->isNotEmpty()) {
                    throw new ValidationException($validator);
                }

                $this->guardar($iniciativa->fill($this->camposGenerales($datos)));
                if ($iniciativa->esPlanificacion()) {
                    $this->guardar($iniciativa->planificacion()->firstOrNew()->fill($datos['planificacion'] ?? []));
                }

                $reemplazos = $this->trabajos->execute($iniciativa, $usuario, $datos['trabajos'], $rutasNuevas, $reenvio)
                    + $this->adjuntos->execute($iniciativa, $usuario, $datos, '', $rutasNuevas, $reenvio);
                if ($revision !== null) {
                    $this->cambios->registrarReenvio($iniciativa, $usuario, $revision, $version, $antes, $reemplazos);
                    $this->avisarRevisionDespuesDeConfirmar($iniciativa, corregida: true);
                } else {
                    $this->historial->registrarIniciativa($iniciativa, $usuario, 'iniciativa_actualizada', 'Se actualizó la iniciativa.');
                }
            });
        } catch (Throwable $error) {
            $this->archivos->limpiar($rutasNuevas);

            throw $error;
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function camposGenerales(array $datos): array
    {
        return Arr::only($datos, RevisionesSolicitud::CAMPOS_GENERALES);
    }

    private function avisarRevisionDespuesDeConfirmar(IniciativaComunicacional $iniciativa, bool $corregida = false): void
    {
        DB::afterCommit(function () use ($iniciativa, $corregida): void {
            $this->notificarRevision($iniciativa, $corregida);
        });
    }

    private function notificarRevision(IniciativaComunicacional $iniciativa, bool $corregida): void
    {
        try {
            $iniciativa->loadMissing('solicitud');

            $revisores = User::query()
                ->where('is_active', true)
                ->whereHas('roles', fn (Builder $roles): Builder => $roles
                    ->where('roles.nombre', Role::COMUNICACIONES))
                ->with('roles.permissions')
                ->get()
                ->filter(fn (User $revisor): bool => Gate::forUser($revisor)
                    ->allows('revisarSolicitud', $iniciativa));

            $aviso = $corregida ? SolicitudCorregida::class : NuevaSolicitud::class;

            Notification::send($revisores, new $aviso(
                iniciativaId: $iniciativa->id,
                nombreActividad: $iniciativa->nombre_actividad,
                url: route('solicitudes.aprobaciones.show', ['iniciativa' => $iniciativa->codigo]),
            ));
        } catch (Throwable $error) {
            report($error);
        }
    }

    private function guardar(IniciativaComunicacional|PlanificacionComunicacional|Solicitud $modelo): void
    {
        if (! $modelo->save()) {
            throw new RuntimeException('No se pudo guardar la información de la iniciativa.');
        }
    }
}
