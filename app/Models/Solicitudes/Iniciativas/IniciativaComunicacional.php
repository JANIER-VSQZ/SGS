<?php

namespace App\Models\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\OrigenIniciativa;
use App\Models\Solicitudes\Archivos\IniciativaArchivo;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Iniciativas\IniciativaComunicacionalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property OrigenIniciativa|null $origen
 * @property CarbonInterface|null $fecha_inicio
 * @property CarbonInterface|null $fecha_finalizacion
 */
#[Fillable([
    'proyecto_id',
    'nombre_actividad',
    'fecha_inicio',
    'fecha_finalizacion',
    'descripcion',
    'objetivo_comunicacional',
    'publico_objetivo',
    'mensaje_principal',
    'observaciones',
])]
#[Hidden(['observaciones'])]
#[UseFactory(IniciativaComunicacionalFactory::class)]
class IniciativaComunicacional extends Model
{
    /** @use HasFactory<IniciativaComunicacionalFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'iniciativas_comunicacionales';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'origen' => OrigenIniciativa::class,
            'fecha_inicio' => 'datetime',
            'fecha_finalizacion' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /** @return BelongsTo<Proyecto, $this> */
    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    /** @return HasOne<Solicitud, $this> */
    public function solicitud(): HasOne
    {
        return $this->hasOne(Solicitud::class, 'iniciativa_id');
    }

    /** @return HasOne<PlanificacionComunicacional, $this> */
    public function planificacion(): HasOne
    {
        return $this->hasOne(PlanificacionComunicacional::class, 'iniciativa_id');
    }

    /** @return HasMany<TrabajoComunicacional, $this> */
    public function trabajos(): HasMany
    {
        return $this->hasMany(TrabajoComunicacional::class, 'iniciativa_id');
    }

    /** @return HasMany<ComentarioIniciativa, $this> */
    public function comentarios(): HasMany
    {
        return $this->hasMany(ComentarioIniciativa::class, 'iniciativa_id');
    }

    /** @return HasMany<HistorialIniciativa, $this> */
    public function historial(): HasMany
    {
        return $this->hasMany(HistorialIniciativa::class, 'iniciativa_id');
    }

    /** @return HasMany<IniciativaArchivo, $this> */
    public function asociacionesArchivos(): HasMany
    {
        return $this->hasMany(IniciativaArchivo::class, 'iniciativa_id');
    }

    /** @param Builder<static> $query */
    public function scopeSolicitudes(Builder $query): void
    {
        $query->where($query->qualifyColumn('origen'), OrigenIniciativa::SOLICITUD->value);
    }

    /** @param Builder<static> $query */
    public function scopePlanificaciones(Builder $query): void
    {
        $query->where($query->qualifyColumn('origen'), OrigenIniciativa::PLANIFICACION->value);
    }

    /** @param Builder<static> $query */
    public function scopeDeProyecto(Builder $query, int $proyectoId): void
    {
        $query->where($query->qualifyColumn('proyecto_id'), $proyectoId);
    }

    /** @param Builder<static> $query */
    public function scopeDeCreador(Builder $query, int $creadorId): void
    {
        $query->where($query->qualifyColumn('creado_por'), $creadorId);
    }

    public function esSolicitud(): bool
    {
        return $this->origen === OrigenIniciativa::SOLICITUD;
    }

    public function esPlanificacion(): bool
    {
        return $this->origen === OrigenIniciativa::PLANIFICACION;
    }

    public function admiteFechaEnPeriodo(?CarbonInterface $fecha): bool
    {
        return $fecha === null || (
            ($this->fecha_inicio === null || $fecha->greaterThanOrEqualTo($this->fecha_inicio))
            && ($this->fecha_finalizacion === null || $fecha->lessThanOrEqualTo($this->fecha_finalizacion))
        );
    }
}
