<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\User;
use App\Notifications\Solicitudes\SolicitudAceptada;
use App\Notifications\Solicitudes\SolicitudRechazada;
use App\Notifications\Solicitudes\SolicitudRequiereCambios;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Services\Solicitudes\HistorialService;
use App\Services\Solicitudes\Iniciativas\RevisionesSolicitud;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ResolverSolicitud
{
    public function __construct(
        private HistorialService $historial,
        private RevisionesSolicitud $revisiones,
        private IniciativaPolicy $policy,
    ) {}

    /**
     * @param  list<array{tipo: string, campo?: string|null, trabajo_id?: int|string|null, adjunto_id?: int|string|null, accion_archivo?: string|null, descripcion: string}>  $observaciones
     * @param  list<int|string>  $confirmadas
     */
    public function execute(
        IniciativaComunicacional $iniciativa,
        User $usuario,
        Aprobacion $decision,
        int $version,
        ?string $motivo,
        array $observaciones = [],
        array $confirmadas = [],
    ): void {
        DB::transaction(function () use ($iniciativa, $usuario, $decision, $version, $motivo, $observaciones, $confirmadas): void {
            $usuario = User::query()->lockForUpdate()->findOrFail($usuario->id);
            $iniciativa = IniciativaComunicacional::query()->lockForUpdate()->findOrFail($iniciativa->id);
            Gate::forUser($usuario)->authorize('decidirSolicitud', $iniciativa);
            $trabajos = $iniciativa->trabajos()->evaluablesParaAprobacion()->orderBy('id')->lockForUpdate()->get();

            if ((int) $iniciativa->historial()->max('id') !== $version || $trabajos->isEmpty()) {
                throw ValidationException::withMessages(['version' => 'La solicitud cambió o ya no tiene trabajos por evaluar.']);
            }

            $motivoRechazo = trim($motivo ?? '');
            $motivo = $decision === Aprobacion::RECHAZADA ? $motivoRechazo : null;
            abort_unless(in_array($decision, [Aprobacion::ACEPTADA, Aprobacion::RECHAZADA, Aprobacion::REQUIERE_CAMBIOS], true), 422);
            if ($motivo === '') {
                throw ValidationException::withMessages(['motivo' => 'Escribe el motivo del rechazo.']);
            }

            $requiereCambios = $decision === Aprobacion::REQUIERE_CAMBIOS;
            if ($requiereCambios && ($observaciones === [] || ! $this->policy->trabajosEnEtapa($iniciativa, Aprobacion::PENDIENTE, Aprobacion::EN_REVISION))) {
                throw ValidationException::withMessages(['observaciones' => 'Agrega observaciones válidas a una solicitud cuyos trabajos activos estén pendientes o en revisión.']);
            }

            $iniciativa->setRelation('trabajos', $trabajos);
            $iniciativa->loadMissing(['asociacionesArchivos.archivo', 'trabajos.tipoServicio', 'trabajos.asociacionesArchivos.archivo']);
            $revision = $this->revisiones->registrar($iniciativa, $usuario, $decision, $version, $motivo, $requiereCambios ? $observaciones : [], $confirmadas);
            $estadosAnteriores = $trabajos->mapWithKeys(fn ($trabajo): array => [$trabajo->id => $trabajo->estado_aprobacion?->value])->all();
            $fecha = now()->toDateTimeString();

            foreach ($trabajos as $trabajo) {
                $trabajo->estado_aprobacion = $decision;
                $trabajo->evaluador()->associate($usuario);
                $trabajo->fecha_evaluacion = $fecha;
                $trabajo->motivo_rechazo = $motivo;
                if (! $trabajo->save()) {
                    throw new RuntimeException('No se pudo registrar la decisión del trabajo.');
                }

                if (! $requiereCambios) {
                    $rechazado = $decision === Aprobacion::RECHAZADA;
                    $this->historial->registrarTrabajo(
                        $trabajo,
                        $usuario,
                        $rechazado ? 'trabajo_rechazado' : 'trabajo_aceptado',
                        $rechazado ? 'Se rechazó el trabajo.' : 'Se aprobó el trabajo.',
                        ['estado_aprobacion' => $estadosAnteriores[$trabajo->id], 'version' => $version],
                        ['estado_aprobacion' => $decision->value, 'motivo_rechazo' => $motivo, 'revision_id' => $revision->id],
                    );
                }
            }

            if ($requiereCambios) {
                $this->historial->registrarIniciativa(
                    $iniciativa, $usuario, 'cambios_solicitados', 'Comunicaciones solicitó cambios.',
                    ['version' => $version, 'estados_trabajos' => $estadosAnteriores],
                    ['estado_aprobacion' => $decision->value, 'revision_id' => $revision->id],
                );
            }
            if ($confirmadas !== []) {
                $this->historial->registrarIniciativa(
                    $iniciativa, $usuario, 'observaciones_confirmadas', 'Comunicaciones confirmó observaciones resueltas.',
                    valoresNuevos: ['version_revisada' => $version, 'revision_id' => $revision->id, 'observaciones' => array_map('intval', $confirmadas)],
                );
            }

            $solicitante = $iniciativa->solicitud?->solicitante;

            if ($solicitante === null || ! $solicitante->is_active) {
                return;
            }
            $url = route('solicitudes.show', ['codigo' => $iniciativa->codigo]);

            $notificacion = match ($decision) {
                Aprobacion::ACEPTADA => new SolicitudAceptada(
                    nombreActividad: $iniciativa->nombre_actividad,
                    url: $url,
                ),
                Aprobacion::RECHAZADA => new SolicitudRechazada(
                    nombreActividad: $iniciativa->nombre_actividad,
                    motivo: $motivoRechazo,
                    url: $url,
                ),
                Aprobacion::REQUIERE_CAMBIOS => new SolicitudRequiereCambios(
                    iniciativaId: $iniciativa->id,
                    revisionId: $revision->id,
                    nombreActividad: $iniciativa->nombre_actividad,
                    observaciones: array_column($observaciones, 'descripcion'),
                    url: route('solicitudes.corregir', ['iniciativa' => $iniciativa->codigo]),
                ),
            };

            DB::afterCommit(static function () use ($solicitante, $notificacion): void {
                try {
                    $solicitante->notify($notificacion);
                } catch (Throwable $error) {
                    report($error);
                }
            });
        });
    }
}
