<?php

namespace App\Models\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Catalogos\EstadoAprobacion;
use App\Models\Solicitudes\Catalogos\EstadoEjecucion;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/** @property CarbonInterface|null $fecha_entrega_acordada */
#[Fillable([
    'tipo_servicio_id',
    'prioridad_id',
    'indicaciones_adicionales',
    'fecha_entrega_solicitada',
    'titulo',
])]
#[Hidden(['indicaciones_adicionales', 'motivo_rechazo', 'motivo_cancelacion'])]
class TrabajoComunicacional extends Model
{
    use SoftDeletes;

    protected $table = 'trabajos_comunicacionales';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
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

    /** @return BelongsTo<EstadoAprobacion, $this> */
    public function estadoAprobacion(): BelongsTo
    {
        return $this->belongsTo(EstadoAprobacion::class, 'estado_aprobacion_id');
    }

    /** @return BelongsTo<EstadoEjecucion, $this> */
    public function estadoEjecucion(): BelongsTo
    {
        return $this->belongsTo(EstadoEjecucion::class, 'estado_ejecucion_id');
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
        $query->whereRelation('estadoAprobacion', 'codigo', CodigoEstadoAprobacion::PENDIENTE->value);
    }

    /** @param Builder<static> $query */
    public function scopeAceptados(Builder $query): void
    {
        $query->whereRelation('estadoAprobacion', 'codigo', CodigoEstadoAprobacion::ACEPTADA->value);
    }

    /** @param Builder<static> $query */
    public function scopeRechazados(Builder $query): void
    {
        $query->whereRelation('estadoAprobacion', 'codigo', CodigoEstadoAprobacion::RECHAZADA->value);
    }

    /** @param Builder<static> $query */
    public function scopeEnCurso(Builder $query): void
    {
        $query->whereRelation('estadoEjecucion', 'codigo', CodigoEstadoEjecucion::EN_CURSO->value);
    }

    /** @param Builder<static> $query */
    public function scopeTerminados(Builder $query): void
    {
        $query->whereRelation('estadoEjecucion', 'codigo', CodigoEstadoEjecucion::TERMINADO->value);
    }

    /** @param Builder<static> $query */
    public function scopeCancelados(Builder $query): void
    {
        $query->whereRelation('estadoEjecucion', 'codigo', CodigoEstadoEjecucion::CANCELADO->value);
    }

    /** @param Builder<static> $query */
    public function scopeVencidos(Builder $query): void
    {
        $query->aceptados()
            ->where($query->qualifyColumn('fecha_entrega_acordada'), '<', now()->startOfSecond())
            ->whereHas('estadoEjecucion', fn (Builder $estado) => $estado->whereIn('codigo', EstadoEjecucion::CODIGOS_PENDIENTES));
    }

    /** @param Builder<static> $query */
    public function scopeAsignadosA(Builder $query, int $usuarioId): void
    {
        $query->whereHas('asignaciones', fn (Builder $asignaciones) => $asignaciones->activas()->deUsuario($usuarioId));
    }

    public function estaAceptado(): bool
    {
        return $this->estadoAprobacion?->codigo === CodigoEstadoAprobacion::ACEPTADA;
    }

    public function estaRechazado(): bool
    {
        return $this->estadoAprobacion?->codigo === CodigoEstadoAprobacion::RECHAZADA;
    }

    public function estaTerminado(): bool
    {
        return $this->estadoEjecucion?->codigo === CodigoEstadoEjecucion::TERMINADO;
    }

    public function estaVencido(): bool
    {
        return $this->fecha_entrega_acordada?->lt(now()->startOfSecond()) === true
            && $this->estaAceptado()
            && in_array($this->estadoEjecucion?->codigo, EstadoEjecucion::CODIGOS_PENDIENTES, true);
    }
}
