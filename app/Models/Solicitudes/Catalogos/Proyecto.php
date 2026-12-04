<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Organigrama\Empleado;
use App\Models\Solicitudes\Archivos\RecursoComunicacional;
use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use Database\Factories\Solicitudes\Catalogos\ProyectoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'descripcion', 'patrocinador_id', 'fecha_finalizacion', 'activo'])]
#[UseFactory(ProyectoFactory::class)]
class Proyecto extends Model
{
    use FiltraPorActivo;

    /** @use HasFactory<ProyectoFactory> */
    use HasFactory;

    protected $table = 'proyectos';

    protected $attributes = [
        'activo' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_finalizacion' => 'date:Y-m',
            'activo' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Empleado, $this> */
    public function empleados(): BelongsToMany
    {
        return $this->belongsToMany(Empleado::class);
    }

    /** @param Builder<static> $query */
    public function scopeAsignablesA(Builder $query, ?Empleado $empleado): void
    {
        $query->where(function (Builder $proyectos) use ($empleado): void {
            $proyectos->activos();

            if ($empleado !== null) {
                $proyectos->orWhereAttachedTo($empleado, 'empleados');
            }
        });
    }

    /** @return BelongsTo<Patrocinador, $this> */
    public function patrocinador(): BelongsTo
    {
        return $this->belongsTo(Patrocinador::class, 'patrocinador_id');
    }

    /** @return HasMany<IniciativaComunicacional, $this> */
    public function iniciativas(): HasMany
    {
        return $this->hasMany(IniciativaComunicacional::class, 'proyecto_id');
    }

    /** @return HasMany<Efemeride, $this> */
    public function efemerides(): HasMany
    {
        return $this->hasMany(Efemeride::class, 'proyecto_id');
    }

    /** @return HasMany<RecursoComunicacional, $this> */
    public function recursos(): HasMany
    {
        return $this->hasMany(RecursoComunicacional::class, 'proyecto_id');
    }
}
