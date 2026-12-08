<?php

namespace App\Models\Solicitudes\Entregables;

use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Entregables\PublicacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property EstadoPublicacion|null $estado
 * @property CarbonInterface|null $fecha_programada
 * @property CarbonInterface|null $fecha_publicacion
 */
#[Fillable(['plataforma_id', 'fecha_programada', 'texto_publicacion', 'observaciones'])]
#[Hidden(['observaciones'])]
class Publicacion extends Model
{
    /** @use HasFactory<PublicacionFactory> */
    use HasFactory;

    protected $table = 'publicaciones';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_programada' => 'datetime',
            'fecha_publicacion' => 'datetime',
            'estado' => EstadoPublicacion::class,
        ];
    }

    /** @return BelongsTo<EntregableTrabajo, $this> */
    public function entregable(): BelongsTo
    {
        return $this->belongsTo(EntregableTrabajo::class, 'entregable_id');
    }

    /** @return BelongsTo<Plataforma, $this> */
    public function plataforma(): BelongsTo
    {
        return $this->belongsTo(Plataforma::class, 'plataforma_id');
    }

    /** @return BelongsTo<User, $this> */
    public function publicador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publicado_por');
    }

    /** @return BelongsTo<User, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /** @param Builder<static> $query */
    public function scopePendientes(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado'), EstadoPublicacion::PENDIENTE->value);
    }

    /** @param Builder<static> $query */
    public function scopeProgramadas(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado'), EstadoPublicacion::PROGRAMADA->value);
    }

    /** @param Builder<static> $query */
    public function scopePublicadas(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado'), EstadoPublicacion::PUBLICADA->value);
    }

    /** @param Builder<static> $query */
    public function scopeCanceladas(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado'), EstadoPublicacion::CANCELADA->value);
    }

    public function estaConfirmada(): bool
    {
        return $this->estado === EstadoPublicacion::PUBLICADA
            && $this->fecha_publicacion !== null
            && $this->publicado_por !== null;
    }
}
