<?php

namespace App\Models\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Trabajos\TrabajoComunicacionalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property CodigoEstadoAprobacion|null $estado_aprobacion
 * @property CodigoEstadoEjecucion|null $estado_ejecucion
 * @property CarbonInterface|null $fecha_inicio_solicitada
 * @property CarbonInterface $fecha_entrega_solicitada
 * @property CarbonInterface|null $fecha_entrega_acordada
 * @property CarbonInterface|null $fecha_cancelacion
 * @property CarbonInterface|null $fecha_inicio_programada
 * @property CarbonInterface|null $fecha_inicio_real
 * @property CarbonInterface|null $fecha_finalizacion
 */
#[Fillable([
    'tipo_servicio_id',
    'prioridad_id',
    'indicaciones_adicionales',
    'fecha_inicio_solicitada',
    'fecha_entrega_solicitada',
    'titulo',
])]
#[Hidden(['indicaciones_adicionales', 'motivo_rechazo', 'motivo_cancelacion', 'indicaciones_internas'])]
class TrabajoComunicacional extends Model
{
    /** @use HasFactory<TrabajoComunicacionalFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'trabajos_comunicacionales';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'estado_aprobacion' => CodigoEstadoAprobacion::class,
            'estado_ejecucion' => CodigoEstadoEjecucion::class,
            'fecha_inicio_solicitada' => 'datetime',
            'fecha_entrega_solicitada' => 'datetime',
            'fecha_entrega_acordada' => 'datetime',
            'fecha_inicio_programada' => 'datetime',
            'fecha_inicio_real' => 'datetime',
            'fecha_finalizacion' => 'datetime',
            'fecha_evaluacion' => 'datetime',
            'fecha_cancelacion' => 'datetime',
        ];
    }

    /** @return BelongsTo<IniciativaComunicacional, $this> */
    public function iniciativa(): BelongsTo
    {
        return $this->belongsTo(IniciativaComunicacional::class, 'iniciativa_id');
    }

    /** @return BelongsTo<TipoServicio, $this> */
    public function tipoServicio(): BelongsTo
    {
        return $this->belongsTo(TipoServicio::class, 'tipo_servicio_id');
    }

    /** @return BelongsTo<Prioridad, $this> */
    public function prioridad(): BelongsTo
    {
        return $this->belongsTo(Prioridad::class, 'prioridad_id');
    }

    /** @return BelongsTo<Prioridad, $this> */
    public function prioridadOperativa(): BelongsTo
    {
        return $this->belongsTo(Prioridad::class, 'prioridad_operativa_id');
    }

    /** @return BelongsTo<User, $this> */
    public function evaluador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluado_por');
    }

    /** @return BelongsTo<User, $this> */
    public function cancelador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelado_por');
    }

    /** @return HasOne<DetalleCobertura, $this> */
    public function detalleCobertura(): HasOne
    {
        return $this->hasOne(DetalleCobertura::class, 'trabajo_id');
    }

    /** @return HasOne<DetalleVideo, $this> */
    public function detalleVideo(): HasOne
    {
        return $this->hasOne(DetalleVideo::class, 'trabajo_id');
    }

    /** @return HasMany<DetalleProductoGrafico, $this> */
    public function detallesGraficos(): HasMany
    {
        return $this->hasMany(DetalleProductoGrafico::class, 'trabajo_id');
    }

    /** @return HasMany<AsignacionTrabajo, $this> */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(AsignacionTrabajo::class, 'trabajo_id');
    }

    /** @return HasMany<EntregableTrabajo, $this> */
    public function entregables(): HasMany
    {
        return $this->hasMany(EntregableTrabajo::class, 'trabajo_id');
    }

    /** @return HasMany<ComentarioIniciativa, $this> */
    public function comentarios(): HasMany
    {
        return $this->hasMany(ComentarioIniciativa::class, 'trabajo_id');
    }

    /** @return HasMany<HistorialIniciativa, $this> */
    public function historial(): HasMany
    {
        return $this->hasMany(HistorialIniciativa::class, 'trabajo_id');
    }

    /** @return HasMany<TrabajoArchivo, $this> */
    public function asociacionesArchivos(): HasMany
    {
        return $this->hasMany(TrabajoArchivo::class, 'trabajo_id');
    }

    /** @param Builder<static> $query */
    public function scopeDeIniciativa(Builder $query, int $iniciativaId): void
    {
        $query->where($query->qualifyColumn('iniciativa_id'), $iniciativaId);
    }

    /** @param Builder<static> $query */
    public function scopeDeTipoServicio(Builder $query, CodigoTipoServicio $tipoServicio): void
    {
        $query->whereRelation('tipoServicio', 'codigo', $tipoServicio->value);
    }

    /** @param Builder<static> $query */
    public function scopePendientesDeAprobacion(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado_aprobacion'), CodigoEstadoAprobacion::PENDIENTE->value);
    }

    /** @param Builder<static> $query */
    public function scopeAceptados(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado_aprobacion'), CodigoEstadoAprobacion::ACEPTADA->value);
    }

    /** @param Builder<static> $query */
    public function scopeConOrigenOperativo(Builder $query): void
    {
        $query->aceptados()->whereHas('iniciativa', function (Builder $iniciativa): void {
            $iniciativa->where(function (Builder $origen): void {
                $origen
                    ->where(fn (Builder $solicitudes): Builder => $solicitudes->solicitudes()->has('solicitud'))
                    ->orWhere(fn (Builder $planificaciones): Builder => $planificaciones->planificaciones()->has('planificacion'));
            });
        });
    }

    /** @param Builder<static> $query */
    public function scopeDisponiblesParaEjecucion(Builder $query): void
    {
        $query->conOrigenOperativo()
            ->whereIn($query->qualifyColumn('estado_ejecucion'), CodigoEstadoEjecucion::CODIGOS_PENDIENTES);
    }

    /** @param Builder<static> $query */
    public function scopeRechazados(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado_aprobacion'), CodigoEstadoAprobacion::RECHAZADA->value);
    }

    /** @param Builder<static> $query */
    public function scopeEnCurso(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado_ejecucion'), CodigoEstadoEjecucion::EN_CURSO->value);
    }

    /** @param Builder<static> $query */
    public function scopeTerminados(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado_ejecucion'), CodigoEstadoEjecucion::TERMINADO->value);
    }

    /** @param Builder<static> $query */
    public function scopeCancelados(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado_ejecucion'), CodigoEstadoEjecucion::CANCELADO->value);
    }

    /** @param Builder<static> $query */
    public function scopeVencidos(Builder $query, ?CarbonInterface $referencia = null): void
    {
        $ahora = ($referencia ?? now())->copy()->startOfSecond();
        $acordada = $query->qualifyColumn('fecha_entrega_acordada');
        $solicitada = $query->qualifyColumn('fecha_entrega_solicitada');

        $query->aceptados()
            ->where(fn (Builder $entrega) => $entrega
                ->where($acordada, '<', $ahora)
                ->orWhere(fn (Builder $sinAcuerdo) => $sinAcuerdo
                    ->whereNull($acordada)
                    ->where($solicitada, '<', $ahora)))
            ->whereIn($query->qualifyColumn('estado_ejecucion'), CodigoEstadoEjecucion::CODIGOS_PENDIENTES);
    }

    /** @param Builder<static> $query */
    public function scopeAsignadosA(Builder $query, int $usuarioId): void
    {
        $query->whereHas('asignaciones', fn (Builder $asignaciones) => $asignaciones->activas()->deUsuario($usuarioId));
    }

    public function estaAceptado(): bool
    {
        return $this->estado_aprobacion === CodigoEstadoAprobacion::ACEPTADA;
    }

    public function estaRechazado(): bool
    {
        return $this->estado_aprobacion === CodigoEstadoAprobacion::RECHAZADA;
    }

    public function estaTerminado(): bool
    {
        return $this->estado_ejecucion === CodigoEstadoEjecucion::TERMINADO;
    }

    public function fechaLimite(): CarbonInterface
    {
        return $this->fecha_entrega_acordada ?? $this->fecha_entrega_solicitada;
    }

    public function estaVencido(?CarbonInterface $referencia = null): bool
    {
        $ahora = ($referencia ?? now())->copy()->startOfSecond();

        return $this->estaAceptado()
            && in_array($this->estado_ejecucion, CodigoEstadoEjecucion::CODIGOS_PENDIENTES, true)
            && $this->fechaLimite()->lt($ahora);
    }

    public function marcarCancelado(User $actor, CarbonInterface $fecha, string $motivo): void
    {
        $this->estado_ejecucion = CodigoEstadoEjecucion::CANCELADO;
        $this->cancelador()->associate($actor);
        $this->fecha_cancelacion = $fecha;
        $this->motivo_cancelacion = $motivo;
    }

    /** @param Builder<static> $query */
    public function scopeEvaluablesParaAprobacion(Builder $query): void
    {
        $query
            ->whereIn($query->qualifyColumn('estado_aprobacion'), [
                CodigoEstadoAprobacion::PENDIENTE->value,
                CodigoEstadoAprobacion::EN_REVISION->value,
            ])
            ->where(
                $query->qualifyColumn('estado_ejecucion'),
                CodigoEstadoEjecucion::SIN_INICIAR->value,
            );
    }
}
