<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Archivos\RecursoComunicacional;
use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use Database\Factories\Solicitudes\Catalogos\ProyectoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'descripcion', 'patrocinador_id', 'activo'])]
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
            'activo' => 'boolean',
        ];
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
