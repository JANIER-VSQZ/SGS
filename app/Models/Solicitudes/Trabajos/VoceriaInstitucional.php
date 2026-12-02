<?php

namespace App\Models\Solicitudes\Trabajos;

use Database\Factories\Solicitudes\Trabajos\VoceriaInstitucionalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['nombre', 'cargo', 'disponibilidad'])]
class VoceriaInstitucional extends Model
{
    /** @use HasFactory<VoceriaInstitucionalFactory> */
    use HasFactory;

    protected $table = 'vocerias_institucionales';

    /** @return BelongsTo<DetalleCobertura, $this> */
    public function cobertura(): BelongsTo
    {
        return $this->belongsTo(DetalleCobertura::class, 'cobertura_id');
    }
}
