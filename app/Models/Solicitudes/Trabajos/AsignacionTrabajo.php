<?php

namespace App\Models\Solicitudes\Trabajos;

use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Trabajos\AsignacionTrabajoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonInterface $fecha_asignacion
 * @property CarbonInterface|null $fecha_desasignacion
 */
#[Fillable(['observaciones'])]
#[Hidden(['observaciones', 'motivo_desasignacion'])]
class AsignacionTrabajo extends Model
{
    /** @use HasFactory<AsignacionTrabajoFactory> */
    use HasFactory;

    protected $table = 'asignaciones_trabajo';

    public $timestamps = false;

    protected $attributes = [
        'es_responsable_principal' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_asignacion' => 'datetime',
            'fecha_desasignacion' => 'datetime',
            'es_responsable_principal' => 'boolean',
        ];
    }

    /** @return BelongsTo<TrabajoComunicacional, $this> */
    public function trabajo(): BelongsTo
    {
        return $this->belongsTo(TrabajoComunicacional::class, 'trabajo_id');
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** @return BelongsTo<User, $this> */
    public function asignador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asignado_por');
    }

    /** @return BelongsTo<User, $this> */
    public function desasignador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'desasignado_por');
    }

    /** @param Builder<static> $query */
    public function scopeActivas(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('fecha_desasignacion'));
    }

    /** @param Builder<static> $query */
    public function scopeFinalizadas(Builder $query): void
    {
        $query->whereNotNull($query->qualifyColumn('fecha_desasignacion'));
    }

    /** @param Builder<static> $query */
    public function scopePrincipales(Builder $query): void
    {
        $query->where($query->qualifyColumn('es_responsable_principal'), true);
    }

    /** @param Builder<static> $query */
    public function scopeDeUsuario(Builder $query, int $usuarioId): void
    {
        $query->where($query->qualifyColumn('usuario_id'), $usuarioId);
    }

    public function esAsignacionActiva(): bool
    {
        return $this->fecha_desasignacion === null;
    }
}
