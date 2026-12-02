<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'descripcion', 'fecha', 'proyecto_id', 'activo', 'es_recurrente'])]
class Efemeride extends Model
{
    use FiltraPorActivo;

    protected $table = 'efemerides';

    protected $attributes = [
        'activo' => true,
        'es_recurrente' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'es_recurrente' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    /** @return BelongsTo<Proyecto, $this> */
    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    /** @return HasMany<PlanificacionComunicacional, $this> */
    public function planificaciones(): HasMany
    {
        return $this->hasMany(PlanificacionComunicacional::class, 'efemerides_id');
    }
}
