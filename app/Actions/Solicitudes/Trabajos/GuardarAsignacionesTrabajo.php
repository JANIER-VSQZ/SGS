<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Trabajos;

use App\Models\Role;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Notifications\Solicitudes\TrabajoAsignado;
use App\Notifications\Solicitudes\TrabajoDesasignado;
use App\Services\Solicitudes\HistorialService;
use App\Services\Solicitudes\Trabajos\AvisosTrabajo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class GuardarAsignacionesTrabajo
{
    public function __construct(
        private readonly HistorialService $historial,
        private readonly AvisosTrabajo $avisos,
    ) {}

    /** @param list<int> $responsablesIds */
    public function execute(
        TrabajoComunicacional $trabajo,
        User $actor,
        array $responsablesIds,
        int $principalId,
        int $version,
        ?string $motivo = null,
    ): void {
        if ($responsablesIds === [] || count($responsablesIds) !== count(array_unique($responsablesIds))) {
            throw ValidationException::withMessages([
                'responsables_ids' => 'Selecciona al menos un responsable y evita repetir usuarios.',
            ]);
        }

        if (! in_array($principalId, $responsablesIds, true)) {
            throw ValidationException::withMessages([
                'responsable_principal_id' => 'El responsable principal debe pertenecer al equipo.',
            ]);
        }

        DB::transaction(function () use ($trabajo, $actor, $responsablesIds, $principalId, $version, $motivo): void {
            $usuarios = User::query()
                ->whereKey([$actor->id, ...$responsablesIds])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actorActual = $usuarios->get($actor->id);
            abort_unless($actorActual instanceof User, 403);

            $iniciativa = IniciativaComunicacional::query()
                ->lockForUpdate()->findOrFail($trabajo->iniciativa_id);
            $trabajo = $iniciativa->trabajos()->lockForUpdate()->findOrFail($trabajo->id);
            $activas = $trabajo->asignaciones()->activas()->orderBy('id')->lockForUpdate()->get();

            $primeraAsignacion = $activas->isEmpty();
            Gate::forUser($actorActual)->authorize($primeraAsignacion ? 'asignar' : 'reasignar', $trabajo);

            if ((int) $iniciativa->historial()->max('id') !== $version) {
                throw ValidationException::withMessages([
                    'version' => 'La iniciativa cambió. Recarga el trabajo antes de guardar.',
                ]);
            }

            if (! $iniciativa->trabajos()->disponiblesParaEjecucion()->whereKey($trabajo->id)->exists()) {
                throw ValidationException::withMessages([
                    'trabajo' => 'El trabajo ya no admite cambios de responsables.',
                ]);
            }

            foreach ($responsablesIds as $usuarioId) {
                $responsable = $usuarios->get($usuarioId);

                if (
                    $responsable === null
                    || ! $responsable->hasPermission('trabajos.ejecutar')
                    || $responsable->hasRole(Role::ADMINISTRADOR)
                ) {
                    throw ValidationException::withMessages([
                        'responsables_ids' => 'Selecciona responsables activos y autorizados para ejecutar trabajos.',
                    ]);
                }
            }

            $activasPorUsuario = $activas->keyBy('usuario_id');

            $porCerrar = $activas->filter(
                fn (AsignacionTrabajo $asignacion): bool => ! in_array((int) $asignacion->usuario_id, $responsablesIds, true)
                    || $asignacion->es_responsable_principal !== ((int) $asignacion->usuario_id === $principalId),
            );

            $porCerrarPorUsuario = $porCerrar->keyBy('usuario_id');

            $porAbrir = array_filter(
                $responsablesIds,
                fn (int $usuarioId): bool => ! $activasPorUsuario->has($usuarioId) || $porCerrarPorUsuario->has($usuarioId),
            );

            if ($porCerrar->isEmpty() && $porAbrir === []) {
                return;
            }

            $motivo = trim($motivo ?? '');
            if ($porCerrar->isNotEmpty() && $motivo === '') {
                throw ValidationException::withMessages([
                    'motivo' => 'Indica el motivo del cambio de responsables.',
                ]);
            }

            $fecha = now()->startOfSecond();
            $asignacionesAbiertas = [];

            foreach ($porCerrar as $asignacion) {
                $asignacion->fecha_desasignacion = $fecha;
                $asignacion->desasignador()->associate($actorActual);
                $asignacion->motivo_desasignacion = $motivo;

                if (! $asignacion->save()) {
                    throw new RuntimeException('No se pudo cerrar la asignación.');
                }
            }

            foreach ($porAbrir as $usuarioId) {
                $asignacion = $trabajo->asignaciones()->make();
                $asignacion->usuario()->associate($usuarios[$usuarioId]);
                $asignacion->asignador()->associate($actorActual);
                $asignacion->fecha_asignacion = $fecha;
                $asignacion->es_responsable_principal = $usuarioId === $principalId;

                if (! $asignacion->save()) {
                    throw new RuntimeException('No se pudo guardar la asignación.');
                }

                $asignacionesAbiertas[] = $asignacion->id;
            }

            $this->historial->registrarTrabajo(
                trabajo: $trabajo,
                usuario: $actorActual,
                accion: $primeraAsignacion ? 'trabajo_asignado' : 'trabajo_reasignado',
                descripcion: $primeraAsignacion ? 'Se asignaron responsables al trabajo.' : 'Se cambiaron los responsables del trabajo.',
                valoresAnteriores: [
                    'responsables_ids' => $activas->pluck('usuario_id')->all(),
                    'responsable_principal_id' => $activas->firstWhere('es_responsable_principal', true)?->usuario_id,
                    'asignaciones_cerradas_ids' => $porCerrar->modelKeys(),
                ],
                valoresNuevos: [
                    'responsables_ids' => $responsablesIds,
                    'responsable_principal_id' => $principalId,
                    'asignaciones_abiertas_ids' => $asignacionesAbiertas,
                ],
            );
            $anteriores = $activas->map(fn (AsignacionTrabajo $asignacion): int => $asignacion->usuario_id)->all();

            $this->avisos->enviar(
                array_values(array_diff($responsablesIds, $anteriores)),
                new TrabajoAsignado($trabajo, $iniciativa),
            );

            $this->avisos->enviar(
                array_values(array_diff($anteriores, $responsablesIds)),
                new TrabajoDesasignado($trabajo, $iniciativa),
            );
        }, 3);
    }
}
