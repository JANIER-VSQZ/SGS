<?php

namespace App\Models\Solicitudes\Entregables;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Entregables\EntregableTrabajoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property CodigoEstadoEjecucion|null $estado_ejecucion
 * @property CarbonInterface|null $fecha_limite
 * @property CarbonInterface|null $fecha_entrega
 * @property CarbonInterface|null $fecha_impresion
 *
 * @phpstan-type EstadoDestino 'no_aplica'|'pendiente'|'realizado'
 */
#[Fillable([
    'nombre',
    'descripcion',
    'se_publica',
    'se_imprime',
    'se_entrega',
    'observaciones',
])]
#[Hidden(['observaciones'])]
class EntregableTrabajo extends Model
{
    /** @use HasFactory<EntregableTrabajoFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'entregables_trabajo';

    protected $attributes = [
        'se_publica' => false,
        'se_imprime' => false,
        'se_entrega' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'estado_ejecucion' => CodigoEstadoEjecucion::class,
            'fecha_limite' => 'datetime',
            'fecha_entrega' => 'datetime',
            'fecha_impresion' => 'datetime',
            'se_publica' => 'boolean',
            'se_imprime' => 'boolean',
            'se_entrega' => 'boolean',
            'cantidad_impresiones' => 'integer',
        ];
    }

    /** @return BelongsTo<TrabajoComunicacional, $this> */
    public function trabajo(): BelongsTo
    {
        return $this->belongsTo(TrabajoComunicacional::class, 'trabajo_id');
    }

    /** @return BelongsTo<User, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /** @return BelongsTo<User, $this> */
    public function impresor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impreso_por');
    }

    /** @return BelongsTo<User, $this> */
    public function entregador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entregado_por');
    }

    /** @return BelongsTo<DetalleProductoGrafico, $this> */
    public function detalleGrafico(): BelongsTo
    {
        return $this->belongsTo(DetalleProductoGrafico::class, 'detalle_producto_grafico_id');
    }

    /** @return HasMany<Publicacion, $this> */
    public function publicaciones(): HasMany
    {
        return $this->hasMany(Publicacion::class, 'entregable_id');
    }

    /** @return HasMany<EntregableArchivo, $this> */
    public function asociacionesArchivos(): HasMany
    {
        return $this->hasMany(EntregableArchivo::class, 'entregable_id');
    }

    /** @return HasMany<EntregableArchivo, $this> */
    public function archivosCompartibles(): HasMany
    {
        return $this->asociacionesArchivos()
            ->noInternos()
            ->whereDoesntHave('versionSiguiente');
    }

    /** @return HasMany<ComentarioIniciativa, $this> */
    public function comentarios(): HasMany
    {
        return $this->hasMany(ComentarioIniciativa::class, 'entregable_id');
    }

    /** @return HasMany<HistorialIniciativa, $this> */
    public function historial(): HasMany
    {
        return $this->hasMany(HistorialIniciativa::class, 'entregable_id');
    }

    /** @param Builder<static> $query */
    public function scopePendientes(Builder $query): void
    {
        $query->whereIn($query->qualifyColumn('estado_ejecucion'), CodigoEstadoEjecucion::CODIGOS_PENDIENTES);
    }

    /** @param Builder<static> $query */
    public function scopeTerminados(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado_ejecucion'), CodigoEstadoEjecucion::TERMINADO->value);
    }

    /** @param Builder<static> $query */
    public function scopeParaPublicacion(Builder $query): void
    {
        $query->where($query->qualifyColumn('se_publica'), true);
    }

    /** @param Builder<static> $query */
    public function scopeParaImpresion(Builder $query): void
    {
        $query->where($query->qualifyColumn('se_imprime'), true);
    }

    /** @param Builder<static> $query */
    public function scopeDeResponsable(Builder $query, int $usuarioId): void
    {
        $query->where($query->qualifyColumn('responsable_id'), $usuarioId);
    }

    public function requierePublicacion(): bool
    {
        return $this->se_publica;
    }

    public function requiereImpresion(): bool
    {
        return $this->se_imprime;
    }

    public function requiereEntrega(): bool
    {
        return $this->se_entrega;
    }

    public function impresionRealizada(): bool
    {
        return $this->requiereImpresion()
            && $this->fecha_impresion !== null
            && $this->impreso_por !== null
            && ($this->cantidad_impresiones ?? 0) > 0;
    }

    public function entregaRealizada(): bool
    {
        return $this->requiereEntrega()
            && $this->fecha_entrega !== null
            && $this->entregado_por !== null;
    }

    public function publicacionRealizada(): bool
    {
        if (! $this->requierePublicacion()) {
            return false;
        }

        $hayPublicacionConfirmada = false;

        foreach ($this->loadMissing('publicaciones')->publicaciones as $publicacion) {
            if ($publicacion->estado === EstadoPublicacion::CANCELADA) {
                continue;
            }

            if (! $publicacion->estaConfirmada()) {
                return false;
            }

            $hayPublicacionConfirmada = true;
        }

        return $hayPublicacionConfirmada;
    }

    /** @return array{publicacion: EstadoDestino, impresion: EstadoDestino, entrega: EstadoDestino} */
    public function estadoDestinos(): array
    {
        return [
            'publicacion' => $this->estadoDestino($this->requierePublicacion(), $this->publicacionRealizada()),
            'impresion' => $this->estadoDestino($this->requiereImpresion(), $this->impresionRealizada()),
            'entrega' => $this->estadoDestino($this->requiereEntrega(), $this->entregaRealizada()),
        ];
    }

    public function tieneOperacionesPendientes(): bool
    {
        return in_array('pendiente', $this->estadoDestinos(), true);
    }

    public function destinosCompletados(): bool
    {
        $destinos = $this->estadoDestinos();

        return in_array('realizado', $destinos, true) && ! in_array('pendiente', $destinos, true);
    }

    /** @return EstadoDestino */
    private function estadoDestino(bool $requerido, bool $realizado): string
    {
        return match (true) {
            ! $requerido => 'no_aplica',
            $realizado => 'realizado',
            default => 'pendiente',
        };
    }
}
