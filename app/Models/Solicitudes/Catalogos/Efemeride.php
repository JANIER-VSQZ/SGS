<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Catalogos\EfemerideFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CarbonInterface|null $fecha */
#[Fillable(['nombre', 'descripcion', 'fecha', 'dia', 'mes', 'dias_anticipacion', 'proyecto_id', 'activo', 'es_recurrente'])]
#[Hidden(['fecha_original'])]
#[UseFactory(EfemerideFactory::class)]
class Efemeride extends Model
{
    use FiltraPorActivo;

    /** @use HasFactory<EfemerideFactory> */
    use HasFactory;

    protected $table = 'efemerides';

    protected $attributes = [
        'activo' => true,
        'es_recurrente' => false,
        'dias_anticipacion' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date:Y-m-d',
            'dia' => 'integer',
            'mes' => 'integer',
            'dias_anticipacion' => 'integer',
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
