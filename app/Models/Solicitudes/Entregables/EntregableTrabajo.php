<?php

namespace App\Models\Solicitudes\Entregables;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Catalogos\EstadoEjecucion;
use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'nombre',
    'descripcion',
    'fecha_limite',
    'se_publica',
    'se_imprime',
    'cantidad_impresiones',
    'observaciones',
])]
#[Hidden(['observaciones'])]
class EntregableTrabajo extends Model
{
    use SoftDeletes;

    protected $table = 'entregables_trabajo';

    protected $attributes = [
        'se_publica' => false,
        'se_imprime' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_limite' => 'datetime',
            'fecha_entrega' => 'datetime',
            'se_publica' => 'boolean',
            'se_imprime' => 'boolean',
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

    /** @return BelongsTo<EstadoEjecucion, $this> */
    public function estadoEjecucion(): BelongsTo
    {
        return $this->belongsTo(EstadoEjecucion::class, 'estado_ejecucion_id');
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
        $query->whereHas('estadoEjecucion', fn (Builder $estado) => $estado->whereIn('codigo', EstadoEjecucion::CODIGOS_PENDIENTES));
    }

    /** @param Builder<static> $query */
    public function scopeTerminados(Builder $query): void
    {
        $query->whereRelation('estadoEjecucion', 'codigo', CodigoEstadoEjecucion::TERMINADO->value);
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
}
