<?php

namespace App\Models\Solicitudes\Iniciativas;

use App\Models\Solicitudes\Catalogos\Efemeride;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Iniciativas\PlanificacionComunicacionalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property CarbonInterface|null $fecha_ocurrencia */
#[Fillable(['efemerides_id', 'fecha_ocurrencia'])]
class PlanificacionComunicacional extends Model
{
    /** @use HasFactory<PlanificacionComunicacionalFactory> */
    use HasFactory;

    protected $table = 'planificaciones_comunicacionales';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_ocurrencia' => 'datetime',
        ];
    }

    /** @return BelongsTo<IniciativaComunicacional, $this> */
    public function iniciativa(): BelongsTo
    {
        return $this->belongsTo(IniciativaComunicacional::class, 'iniciativa_id');
    }

    /** @return BelongsTo<Efemeride, $this> */
    public function efemeride(): BelongsTo
    {
        return $this->belongsTo(Efemeride::class, 'efemerides_id');
    }
}
