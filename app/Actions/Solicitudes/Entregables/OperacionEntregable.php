<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Entregables;

use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\HistorialService;
use App\Services\Solicitudes\Iniciativas\AlmacenamientoAdjuntos;
use App\Services\Solicitudes\Iniciativas\RequisitosAdjuntos;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OperacionEntregable
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private readonly HistorialService $historial,
        private readonly RequisitosAdjuntos $requisitos,
        private readonly AlmacenamientoAdjuntos $archivos,
    ) {}

    /** @return array{User, IniciativaComunicacional, TrabajoComunicacional} */
    public function bloquearTrabajo(TrabajoComunicacional $trabajo, User $actor): array
    {
        $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
        $iniciativa = IniciativaComunicacional::query()
            ->lockForUpdate()->findOrFail($trabajo->iniciativa_id);
        $trabajo = $iniciativa->trabajos()->lockForUpdate()->findOrFail($trabajo->id);
        $trabajo->setRelation('iniciativa', $iniciativa);

        return [$actor, $iniciativa, $trabajo];
    }

    public function bloquearEntregable(
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        User $actor,
        string $habilidad,
    ): EntregableTrabajo {
        $entregable = $trabajo->entregables()->lockForUpdate()->findOrFail($entregable->id);
        $entregable->setRelation('trabajo', $trabajo);
        Gate::forUser($actor)->authorize($habilidad, $entregable);

        return $entregable;
    }

    public function validarVersion(IniciativaComunicacional $iniciativa, int $version): void
    {
        if ((int) $iniciativa->historial()->max('id') !== $version) {
            throw ValidationException::withMessages([
                'version' => 'La iniciativa cambió. Recarga el trabajo antes de guardar.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public function camposEntregable(array $datos): array
    {
        $destinos = [
            'se_publica' => (bool) $datos['se_publica'],
            'se_imprime' => (bool) $datos['se_imprime'],
            'se_entrega' => (bool) $datos['se_entrega'],
        ];

        if (! in_array(true, $destinos, true)) {
            throw ValidationException::withMessages([
                'destinos' => 'Selecciona al menos un destino.',
            ]);
        }

        return [...Arr::only($datos, ['nombre', 'descripcion', 'observaciones']), ...$destinos];
    }

    /**
     * @param list<array{
     *     uso_archivo_id: int|string,
     *     archivo?: UploadedFile|null,
     *     url_externa?: string|null
     * }> $nuevos
     * @param  list<int>  $bajas
     */
    public function validarAdjuntos(
        TrabajoComunicacional $trabajo,
        ?EntregableTrabajo $entregable,
        array $nuevos = [],
        array $bajas = [],
        bool $validarMinimos = false,
    ): void {
        $validator = Validator::make([], []);
        $this->requisitos->validarEntregable(
            $validator, $trabajo, $entregable, $nuevos, $bajas, $validarMinimos,
        );

        if ($validator->errors()->isNotEmpty()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }
    }

    /** @param list<int> $ids */
    public function retirarAdjuntos(EntregableTrabajo $entregable, array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $adjuntos = $entregable->asociacionesArchivos()
            ->whereKey($ids)->orderBy('archivo_id')->orderBy('id')->get();

        if ($adjuntos->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'archivos_eliminados' => 'Uno de los adjuntos ya no pertenece a este entregable.',
            ]);
        }

        foreach ($adjuntos as $adjunto) {
            if ($adjunto->version_anterior_id !== null || $adjunto->versionSiguiente()->exists()) {
                throw ValidationException::withMessages([
                    'archivos_eliminados' => 'Este adjunto forma parte de un historial de archivos y debe conservarse.',
                ]);
            }

            $this->archivos->quitar($adjunto);
        }
    }

    public function tieneDatosImpresion(EntregableTrabajo $entregable): bool
    {
        return $entregable->fecha_impresion !== null
            || $entregable->impreso_por !== null
            || $entregable->cantidad_impresiones !== null;
    }

    public function tieneDatosEntrega(EntregableTrabajo $entregable): bool
    {
        return $entregable->fecha_entrega !== null || $entregable->entregado_por !== null;
    }

    public function tienePublicacionesSinCancelar(EntregableTrabajo $entregable): bool
    {
        return $entregable->publicaciones()
            ->where(fn ($query) => $query->whereNull('estado')
                ->orWhere('estado', '!=', EstadoPublicacion::CANCELADA->value))
            ->exists();
    }

    public function fechaReal(CarbonInterface $fecha, string $campo): CarbonImmutable
    {
        $local = CarbonImmutable::instance($fecha)->setTimezone(config('app.timezone'));

        if ($local->year < 1000 || $local->isAfter(now())) {
            throw ValidationException::withMessages([
                $campo => 'Indica una fecha válida que no esté en el futuro.',
            ]);
        }

        return $local;
    }

    public function guardar(Model $modelo): void
    {
        if (! $modelo->save()) {
            throw new RuntimeException('No se pudo guardar el registro.');
        }
    }

    /**
     * @param  array<string, mixed>|null  $antes
     * @param  array<string, mixed>|null  $despues
     */
    public function registrarEvento(
        TrabajoComunicacional $trabajo,
        User $actor,
        EntregableTrabajo $entregable,
        string $accion,
        string $descripcion,
        ?array $antes = null,
        ?array $despues = null,
    ): void {
        $this->historial->registrarTrabajo(
            trabajo: $trabajo,
            usuario: $actor,
            accion: $accion,
            descripcion: $descripcion,
            valoresAnteriores: $antes,
            valoresNuevos: $despues,
            entregable: $entregable,
        );
    }
}
